<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Services\AuditLog;
use Core\Database;

/**
 * Ex-factory shipments and order closing.
 *
 * A shipment records goods leaving the factory against one production order,
 * per colour / size, valued at the order's price. An order may ship in total
 * up to its quantity plus the excess tolerance (setting
 * shipment_excess_tolerance_pct, 5% by default). A shipment can be cancelled
 * (with a reason) while its order is open.
 *
 * Closing an order freezes what happened: ordered, shipped, short or excess
 * pieces and value, first and last ship dates against the planned ex-factory
 * date (on time or not). The order's status becomes "closed" (no new
 * shipments, subcontract work or edits); reopening (Approve) restores the
 * status it had and keeps the closing row as history.
 *
 * The order's "ex_factory" T&A milestone follows: in progress after the first
 * shipment, completed (on the last ship date) when everything ordered has
 * shipped or the order is closed.
 */
final class ExFactoryService
{
    public const MODES = ['sea' => 'Sea', 'air' => 'Air', 'road' => 'Road / truck', 'courier' => 'Courier'];
    public const CLOSE_TYPES = ['complete' => 'Complete', 'short' => 'Short shipped', 'excess' => 'Excess shipped'];

    public function __construct(private Database $db, private OrderInfo $orders)
    {
    }

    public function tolerancePct(): float
    {
        $v = $this->db->query("SELECT value FROM settings WHERE setting_key = 'shipment_excess_tolerance_pct'")->fetchColumn();
        return $v === false || !is_numeric($v) ? 5.0 : max(0.0, (float) $v);
    }

    // ------------------------------------------------------------------
    // Reading
    // ------------------------------------------------------------------

    public function search(array $f): array
    {
        $where = ['1=1'];
        $args = [];
        foreach (['status' => 's.status', 'ship_mode' => 's.ship_mode'] as $k => $col) {
            if (($f[$k] ?? '') !== '') {
                $where[] = "{$col} = ?";
                $args[] = $f[$k];
            }
        }
        if ((int) ($f['po_id'] ?? 0) > 0) {
            $where[] = 's.po_id = ?';
            $args[] = (int) $f['po_id'];
        }
        if ((int) ($f['buyer_id'] ?? 0) > 0) {
            $where[] = 's.buyer_id = ?';
            $args[] = (int) $f['buyer_id'];
        }
        if (($f['from'] ?? '') !== '') {
            $where[] = 's.ship_date >= ?';
            $args[] = $f['from'];
        }
        if (($f['to'] ?? '') !== '') {
            $where[] = 's.ship_date <= ?';
            $args[] = $f['to'];
        }
        if (($f['q'] ?? '') !== '') {
            $where[] = '(s.shipment_no LIKE ? OR po.po_number LIKE ? OR st.style_code LIKE ? OR s.invoice_no LIKE ? OR s.container_no LIKE ? OR s.vehicle_no LIKE ?)';
            array_push($args, ...array_fill(0, 6, '%' . $f['q'] . '%'));
        }
        return $this->db->query(
            'SELECT s.*, po.po_number, st.style_code, b.buyer_name, ed.document_number
               FROM ex_factory_shipments s
               LEFT JOIN production_orders po ON po.po_id = s.po_id
               LEFT JOIN styles st ON st.style_id = s.style_id
               LEFT JOIN buyers b ON b.buyer_id = s.buyer_id
               LEFT JOIN export_documents ed ON ed.document_id = s.export_document_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY s.ship_date DESC, s.shipment_id DESC LIMIT 500',
            $args
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** Cards: this month's shipments, late open orders, on-time delivery and short shipments of the last 12 months. */
    public function totals(string $today): array
    {
        $month = substr($today, 0, 7) . '-01';
        $shipped = $this->db->query(
            "SELECT currency, COUNT(*) AS n, SUM(total_qty) AS qty, SUM(value) AS value FROM ex_factory_shipments
              WHERE status = 'shipped' AND ship_date >= ? GROUP BY currency ORDER BY currency",
            [$month]
        )->fetchAll(\PDO::FETCH_ASSOC);
        $since = date('Y-m-d', strtotime($today . ' -12 months'));
        $c = $this->db->query(
            "SELECT COUNT(*) AS closed, SUM(on_time = 1) AS on_time, SUM(on_time IS NOT NULL) AS dated,
                    SUM(close_type = 'short') AS short_orders
               FROM order_closings WHERE status = 'closed' AND closed_on >= ?",
            [$since]
        )->fetch(\PDO::FETCH_ASSOC) ?: [];
        $shortValue = $this->db->query(
            "SELECT currency, SUM(short_value) AS value FROM order_closings
              WHERE status = 'closed' AND closed_on >= ? AND close_type = 'short' GROUP BY currency HAVING SUM(short_value) > 0",
            [$since]
        )->fetchAll(\PDO::FETCH_ASSOC);
        $late = 0;
        foreach ($this->orderStatus(false) as $o) {
            $late += $o['late'] ? 1 : 0;
        }
        return [
            'month' => $shipped,
            'late_orders' => $late,
            'otd_pct' => (int) ($c['dated'] ?? 0) > 0 ? round((int) $c['on_time'] / (int) $c['dated'] * 100, 1) : null,
            'closed' => (int) ($c['closed'] ?? 0),
            'short_orders' => (int) ($c['short_orders'] ?? 0),
            'short_value' => $shortValue,
        ];
    }

    /**
     * Every order's shipping position: ordered, cut, sewn, packed, shipped,
     * balance, planned date and lateness. $closed: also closed orders.
     */
    public function orderStatus(bool $closed, int $poId = 0): array
    {
        $today = (string) $this->db->query('SELECT CURDATE()')->fetchColumn();
        $where = $closed ? "LOWER(COALESCE(po.status, '')) != 'cancelled'" : "LOWER(COALESCE(po.status, '')) NOT IN ('cancelled', 'closed')";
        $args = [];
        if ($poId) {
            $where .= ' AND po.po_id = ?';
            $args[] = $poId;
        }
        $rows = $this->db->query(
            "SELECT po.po_id, po.po_number, po.status, po.unit_price,
                    COALESCE(NULLIF(po.quantity_ordered, 0), po.quantity, 0) AS order_qty,
                    COALESCE(po.ex_factory_date, po.required_date, po.due_date) AS planned_date,
                    COALESCE(c.currency_code, 'USD') AS currency,
                    s.style_code, b.buyer_name,
                    COALESCE(cut.q, 0) AS cut_qty, COALESCE(sew.q, 0) AS sewn_qty,
                    COALESCE(fp.q, 0) AS packed_qty, COALESCE(ct.q, 0) AS carton_qty,
                    COALESCE(sh.q, 0) AS shipped_qty, sh.first_date, sh.last_date, COALESCE(sh.n, 0) AS shipments
               FROM production_orders po
               LEFT JOIN styles s ON s.style_id = po.style_id
               LEFT JOIN buyers b ON b.buyer_id = po.buyer_id
               LEFT JOIN currencies c ON c.currency_id = po.currency_id
               LEFT JOIN (SELECT cp.order_id, SUM(ce.cut_quantity) q FROM cutting_executions ce
                            JOIN cutting_plans cp ON cp.plan_id = ce.plan_id GROUP BY cp.order_id) cut ON cut.order_id = po.po_id
               LEFT JOIN (SELECT order_id, SUM(output_qty) q FROM sewing_outputs WHERE order_id IS NOT NULL GROUP BY order_id) sew ON sew.order_id = po.po_id
               LEFT JOIN (SELECT po_number, SUM(qty_packed) q FROM finishing_packing GROUP BY po_number) fp ON fp.po_number COLLATE utf8mb4_unicode_ci = po.po_number COLLATE utf8mb4_unicode_ci
               LEFT JOIN (SELECT order_id, SUM(quantity) q FROM cartons WHERE order_id IS NOT NULL GROUP BY order_id) ct ON ct.order_id = po.po_id
               LEFT JOIN (SELECT po_id, SUM(total_qty) q, MIN(ship_date) first_date, MAX(ship_date) last_date, COUNT(*) n
                            FROM ex_factory_shipments WHERE status = 'shipped' GROUP BY po_id) sh ON sh.po_id = po.po_id
              WHERE {$where}
              ORDER BY (planned_date IS NULL), planned_date, po.po_id DESC",
            $args
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            foreach (['order_qty', 'cut_qty', 'sewn_qty', 'packed_qty', 'carton_qty', 'shipped_qty'] as $k) {
                $r[$k] = (int) $r[$k];
            }
            $r['balance'] = $r['order_qty'] - $r['shipped_qty'];
            $r['shipped_pct'] = $r['order_qty'] > 0 ? round($r['shipped_qty'] / $r['order_qty'] * 100, 1) : 0.0;
            $r['closed'] = strtolower((string) $r['status']) === 'closed';
            $r['late'] = !$r['closed'] && $r['planned_date'] && $r['planned_date'] < $today && $r['balance'] > 0;
            $r['days'] = $r['planned_date'] ? (int) round((strtotime($r['planned_date']) - strtotime($today)) / 86400) : null;
        }
        return $rows;
    }

    /** One order: header, position, per colour / size ordered vs shipped, shipments, closings. */
    public function order(int $poId): ?array
    {
        $o = $this->orders->find($poId);
        if (!$o) {
            return null;
        }
        $pos = $this->orderStatus(true, $poId)[0] ?? null;
        $shipped = [];
        foreach ($this->db->query(
            "SELECT l.color, l.size, SUM(l.qty) q FROM ex_factory_lines l JOIN ex_factory_shipments s ON s.shipment_id = l.shipment_id
              WHERE s.po_id = ? AND s.status = 'shipped' GROUP BY l.color, l.size",
            [$poId]
        )->fetchAll(\PDO::FETCH_ASSOC) as $r) {
            $shipped[OrderInfo::key($r['color'], $r['size'])] = (int) $r['q'];
        }
        $lines = array_map(function ($b) use (&$shipped) {
            $k = OrderInfo::key($b['color'], $b['size']);
            $s = $shipped[$k] ?? 0;
            unset($shipped[$k]);
            return $b + ['shipped' => $s, 'balance' => $b['qty'] - $s];
        }, $this->orders->breakdown($poId));
        $o['position'] = $pos;
        $o['lines'] = $lines;
        $o['shipments'] = $this->search(['po_id' => $poId]);
        $o['closings'] = $this->db->query(
            "SELECT oc.*, CONCAT_WS(' ', u.first_name, u.last_name) AS closed_by_name, CONCAT_WS(' ', r.first_name, r.last_name) AS reopened_by_name
               FROM order_closings oc LEFT JOIN users u ON u.user_id = oc.closed_by LEFT JOIN users r ON r.user_id = oc.reopened_by
              WHERE oc.po_id = ? ORDER BY oc.closing_id DESC",
            [$poId]
        )->fetchAll(\PDO::FETCH_ASSOC);
        $o['closing'] = array_values(array_filter($o['closings'], fn ($c) => $c['status'] === 'closed'))[0] ?? null;
        return $o;
    }

    public function find(int $id): ?array
    {
        $s = $this->db->query(
            "SELECT s.*, po.po_number, po.order_number, st.style_code, st.style_name, b.buyer_name, b.address AS buyer_address,
                    ed.document_number, ed.consignee_name, CONCAT_WS(' ', u.first_name, u.last_name) AS created_by_name
               FROM ex_factory_shipments s
               LEFT JOIN production_orders po ON po.po_id = s.po_id
               LEFT JOIN styles st ON st.style_id = s.style_id
               LEFT JOIN buyers b ON b.buyer_id = s.buyer_id
               LEFT JOIN export_documents ed ON ed.document_id = s.export_document_id
               LEFT JOIN users u ON u.user_id = s.created_by
              WHERE s.shipment_id = ?",
            [$id]
        )->fetch(\PDO::FETCH_ASSOC);
        if (!$s) {
            return null;
        }
        $s['lines'] = $this->db->query('SELECT * FROM ex_factory_lines WHERE shipment_id = ? ORDER BY id', [$id])->fetchAll(\PDO::FETCH_ASSOC);
        return $s;
    }

    /** Export invoices raised for an order, to tie a shipment to. */
    public function exportDocuments(int $poId): array
    {
        return $this->db->query(
            "SELECT document_id, document_number, invoice_number, export_date, invoice_value, currency FROM export_documents
              WHERE order_id = ? AND document_type = 'invoice' ORDER BY document_id DESC",
            [$poId]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    // ------------------------------------------------------------------
    // Writing
    // ------------------------------------------------------------------

    /**
     * Records goods leaving the factory. $in: po_id, ship_date, ship_mode,
     * destination, export_document_id, invoice_no, vehicle_no, driver_name,
     * driver_phone, container_no, seal_no, cartons, gross_weight, cbm, remarks,
     * line_color[], line_size[], line_qty[]. Returns the shipment id.
     */
    public function ship(array $in, int $userId): int
    {
        $poId = (int) ($in['po_id'] ?? 0);
        $order = $this->orders->find($poId) ?? throw new ExFactoryException('Choose the production order.');
        if (!OrderInfo::isOpen($order)) {
            throw new ExFactoryException("Order {$order['po_number']} is {$order['status']}: nothing more can ship against it.");
        }
        $date = (string) ($in['ship_date'] ?? '');
        if (!$this->validDate($date) || $date > $this->today()) {
            throw new ExFactoryException('Enter the ex-factory date (today or earlier).');
        }
        $mode = (string) ($in['ship_mode'] ?? '');
        if (!isset(self::MODES[$mode])) {
            throw new ExFactoryException('Choose how the goods leave: sea, air, road or courier.');
        }
        $docId = (int) ($in['export_document_id'] ?? 0);
        if ($docId && !in_array($docId, array_map('intval', array_column($this->exportDocuments($poId), 'document_id')), true)) {
            throw new ExFactoryException("The export invoice chosen is not one of order {$order['po_number']}'s.");
        }
        $cartons = $this->whole($in['cartons'] ?? 0, 'Cartons');
        $gross = $this->decimal($in['gross_weight'] ?? '', 'Gross weight');
        $cbm = $this->decimal($in['cbm'] ?? '', 'CBM');

        return $this->transaction(function () use ($in, $order, $poId, $date, $mode, $docId, $cartons, $gross, $cbm, $userId) {
            // Lock the order so two shipments cannot both pass the tolerance check
            $this->db->query('SELECT po_id FROM production_orders WHERE po_id = ? FOR UPDATE', [$poId]);
            $room = [];
            foreach ($this->orders->breakdown($poId) as $b) {
                $room[OrderInfo::key($b['color'], $b['size'])] = $b;
            }
            $colors = (array) ($in['line_color'] ?? []);
            $sizes = (array) ($in['line_size'] ?? []);
            $lines = [];
            foreach ((array) ($in['line_qty'] ?? []) as $i => $q) {
                $q = $this->whole($q, 'Quantities');
                if ($q === 0) {
                    continue;
                }
                $color = trim((string) ($colors[$i] ?? '')) ?: null;
                $size = trim((string) ($sizes[$i] ?? '')) ?: null;
                $k = OrderInfo::key($color, $size);
                $b = $room[$k] ?? throw new ExFactoryException('Colour ' . ($color ?? 'all') . ' / size ' . ($size ?? 'all') . " is not on order {$order['po_number']}.");
                if (isset($lines[$k])) {
                    throw new ExFactoryException('Colour ' . ($color ?? 'all') . ' / size ' . ($size ?? 'all') . ' is entered twice.');
                }
                $lines[$k] = ['color' => $b['color'], 'size' => $b['size'], 'qty' => $q];
            }
            if (!$lines) {
                throw new ExFactoryException('Enter the pieces shipped on at least one colour / size.');
            }
            $qty = array_sum(array_column($lines, 'qty'));
            $already = (int) $this->db->query("SELECT COALESCE(SUM(total_qty), 0) FROM ex_factory_shipments WHERE po_id = ? AND status = 'shipped'", [$poId])->fetchColumn();
            $tol = $this->tolerancePct();
            $limit = (int) floor((int) $order['order_qty'] * (1 + $tol / 100));
            if ($already + $qty > $limit) {
                throw new ExFactoryException("Order {$order['po_number']} is for " . number_format((int) $order['order_qty']) . " pcs and may ship up to {$limit} ({$tol}% over); "
                    . number_format($already) . ' already shipped, so at most ' . number_format(max(0, $limit - $already)) . ' more.');
            }

            $prefix = 'EXF-' . substr($date, 0, 4) . '-';
            $last = (int) $this->db->query(
                'SELECT MAX(CAST(SUBSTRING(shipment_no, ?) AS UNSIGNED)) FROM ex_factory_shipments WHERE shipment_no LIKE ? FOR UPDATE',
                [strlen($prefix) + 1, $prefix . '%']
            )->fetchColumn();
            $no = $prefix . sprintf('%04d', $last + 1);
            $price = round((float) $order['unit_price'], 4);
            $id = $this->db->insert('ex_factory_shipments', [
                'shipment_no' => $no, 'po_id' => $poId, 'style_id' => $order['style_id'] ?: null, 'buyer_id' => $order['buyer_id'] ?: null,
                'ship_date' => $date, 'ship_mode' => $mode, 'destination' => $this->text($in['destination'] ?? '', 150) ?? ($order['country_name'] ?? null),
                'export_document_id' => $docId ?: null, 'invoice_no' => $this->text($in['invoice_no'] ?? '', 50),
                'vehicle_no' => $this->text($in['vehicle_no'] ?? '', 30), 'driver_name' => $this->text($in['driver_name'] ?? '', 100),
                'driver_phone' => $this->text($in['driver_phone'] ?? '', 20), 'container_no' => $this->text($in['container_no'] ?? '', 30),
                'seal_no' => $this->text($in['seal_no'] ?? '', 30), 'cartons' => $cartons, 'total_qty' => $qty,
                'gross_weight' => $gross, 'cbm' => $cbm, 'currency' => $order['currency'], 'unit_price' => $price,
                'value' => round($qty * $price, 2), 'remarks' => mb_substr(trim((string) ($in['remarks'] ?? '')), 0, 2000) ?: null,
                'status' => 'shipped', 'created_by' => $userId ?: null,
            ]);
            foreach ($lines as $l) {
                $this->db->insert('ex_factory_lines', ['shipment_id' => $id] + $l);
            }
            $this->syncTna($poId, $userId);
            AuditLog::record('ex_factory_shipment', 'production_order', $poId, "{$no}: {$qty} pcs of {$order['po_number']} shipped by " . self::MODES[$mode] . " on {$date}");
            return $id;
        });
    }

    public function cancel(int $id, string $reason, int $userId): int
    {
        $s = $this->find($id) ?? throw new ExFactoryException('Shipment not found.');
        if ($s['status'] === 'cancelled') {
            throw new ExFactoryException("{$s['shipment_no']} is already cancelled.");
        }
        $order = $this->orders->find((int) $s['po_id']);
        if ($order && !OrderInfo::isOpen($order)) {
            throw new ExFactoryException("Order {$s['po_number']} is {$order['status']}: reopen it before cancelling one of its shipments.");
        }
        $reason = mb_substr(trim($reason), 0, 255);
        if ($reason === '') {
            throw new ExFactoryException('Give the reason for cancelling.');
        }
        $this->transaction(function () use ($s, $reason, $userId) {
            $this->db->update('ex_factory_shipments', [
                'status' => 'cancelled', 'cancel_reason' => $reason, 'cancelled_by' => $userId ?: null, 'cancelled_at' => $this->now(),
            ], ['shipment_id' => $s['shipment_id']]);
            $this->syncTna((int) $s['po_id'], $userId);
            AuditLog::record('cancel_ex_factory_shipment', 'production_order', (int) $s['po_id'], "{$s['shipment_no']} cancelled: {$reason}");
        });
        return (int) $s['po_id'];
    }

    /** Closes an order that has shipped. A short closure needs a reason. Returns the closing id. */
    public function close(int $poId, string $reason, int $userId): int
    {
        $o = $this->order($poId) ?? throw new ExFactoryException('Order not found.');
        if (!OrderInfo::isOpen($o)) {
            throw new ExFactoryException("Order {$o['po_number']} is already {$o['status']}.");
        }
        $p = $o['position'];
        if ($p['shipped_qty'] === 0) {
            throw new ExFactoryException("Nothing has shipped on {$o['po_number']}: cancel the order instead of closing it.");
        }
        $type = $p['balance'] > 0 ? 'short' : ($p['balance'] < 0 ? 'excess' : 'complete');
        $reason = mb_substr(trim($reason), 0, 255);
        if ($type === 'short' && $reason === '') {
            throw new ExFactoryException(number_format($p['balance']) . ' pcs are short: give the reason before closing.');
        }
        $value = (float) $this->db->query("SELECT COALESCE(SUM(value), 0) FROM ex_factory_shipments WHERE po_id = ? AND status = 'shipped'", [$poId])->fetchColumn();
        $planned = $p['planned_date'] ?: null;
        return $this->transaction(function () use ($o, $p, $poId, $type, $reason, $value, $planned, $userId) {
            $id = $this->db->insert('order_closings', [
                'po_id' => $poId, 'closed_on' => $this->today(), 'close_type' => $type,
                'order_qty' => $p['order_qty'], 'shipped_qty' => $p['shipped_qty'], 'balance_qty' => $p['balance'],
                'currency' => $p['currency'], 'shipped_value' => round($value, 2),
                'short_value' => $type === 'short' ? round($p['balance'] * (float) $p['unit_price'], 2) : 0,
                'first_ship_date' => $p['first_date'], 'last_ship_date' => $p['last_date'], 'planned_date' => $planned,
                'on_time' => $planned ? (int) ($p['last_date'] <= $planned) : null,
                'prev_status' => $o['status'], 'reason' => $reason ?: null, 'status' => 'closed', 'closed_by' => $userId ?: null,
            ]);
            $this->db->update('production_orders', ['status' => 'closed'], ['po_id' => $poId]);
            $this->syncTna($poId, $userId);
            AuditLog::record('close_order', 'production_order', $poId, "{$o['po_number']} closed " . self::CLOSE_TYPES[$type] . ": {$p['shipped_qty']} of {$p['order_qty']} pcs shipped" . ($reason ? " ({$reason})" : ''));
            return $id;
        });
    }

    /** Reopens a closed order (Approve): its earlier status comes back; the closing row is kept as reopened. */
    public function reopen(int $poId, string $reason, int $userId): void
    {
        $o = $this->order($poId) ?? throw new ExFactoryException('Order not found.');
        $c = $o['closing'];
        if (strtolower((string) $o['status']) !== 'closed' || !$c) {
            throw new ExFactoryException("Order {$o['po_number']} was not closed here.");
        }
        $reason = mb_substr(trim($reason), 0, 255);
        if ($reason === '') {
            throw new ExFactoryException('Give the reason for reopening.');
        }
        $this->transaction(function () use ($o, $c, $poId, $reason, $userId) {
            $this->db->update('order_closings', [
                'status' => 'reopened', 'reopened_by' => $userId ?: null, 'reopened_at' => $this->now(), 'reopen_reason' => $reason,
            ], ['closing_id' => $c['closing_id']]);
            $prev = (string) ($c['prev_status'] ?: 'in_production');
            $this->db->update('production_orders', ['status' => strtolower($prev) === 'closed' ? 'in_production' : $prev], ['po_id' => $poId]);
            $this->syncTna($poId, $userId);
            AuditLog::record('reopen_order', 'production_order', $poId, "{$o['po_number']} reopened: {$reason}");
        });
    }

    /** Keeps the order's ex_factory milestone in step with its shipments and closing. */
    public function syncTna(int $poId, int $userId): void
    {
        $row = $this->db->query("SELECT id, status, actual_date FROM order_tna WHERE po_id = ? AND milestone_code = 'ex_factory'", [$poId])->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            return;
        }
        $p = $this->orderStatus(true, $poId)[0] ?? null;
        if (!$p) {
            return;
        }
        $done = $p['shipped_qty'] > 0 && ($p['closed'] || $p['balance'] <= 0);
        [$status, $actual] = $done ? ['completed', $p['last_date']] : ($p['shipped_qty'] > 0 ? ['in_progress', null] : ['pending', null]);
        if ($row['status'] !== $status || ($row['actual_date'] ?? null) !== $actual) {
            $this->db->update('order_tna', ['status' => $status, 'actual_date' => $actual, 'updated_by' => $userId ?: null], ['id' => $row['id']]);
        }
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function whole(mixed $v, string $what): int
    {
        $v = trim((string) $v);
        if ($v === '') {
            return 0;
        }
        if (!preg_match('/^\d+$/', $v)) {
            throw new ExFactoryException("{$what} are whole numbers (0 or more).");
        }
        return (int) $v;
    }

    private function decimal(mixed $v, string $what): ?float
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        if (!is_numeric($v) || (float) $v < 0) {
            throw new ExFactoryException("{$what} must be a number, 0 or more.");
        }
        return round((float) $v, 3);
    }

    private function text(mixed $v, int $max): ?string
    {
        return mb_substr(trim((string) $v), 0, $max) ?: null;
    }

    private function today(): string
    {
        return (string) $this->db->query('SELECT CURDATE()')->fetchColumn();
    }

    private function now(): string
    {
        return (string) $this->db->query('SELECT NOW()')->fetchColumn();
    }

    private function validDate(string $d): bool
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $d);
        return $dt && $dt->format('Y-m-d') === $d;
    }

    private function transaction(callable $work): mixed
    {
        if ($this->db->inTransaction()) {
            return $work();
        }
        $this->db->beginTransaction();
        try {
            $r = $work();
            $this->db->commit();
            return $r;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
