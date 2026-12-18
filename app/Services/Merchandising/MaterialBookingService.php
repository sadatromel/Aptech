<?php

declare(strict_types=1);

namespace App\Services\Merchandising;

use App\Services\AuditLog;
use App\Services\Inventory\StockLedger;
use Core\Database;

/**
 * Fabric & trims booking: what a production order needs from its suppliers,
 * what has been booked against that need, and what has come in.
 *
 * The need ("requirement") of an order for a type comes from the order's bulk
 * costing (costing_styles.po_id -> costing_items: fabric lines are fabric,
 * accessory lines are trims), else from the style's BOM (bom_components; a
 * component measured in yards, metres or kg is fabric, anything else trims).
 * Consumption is per garment, so the need is garments x consumption. Fabric
 * is needed per colour of the order (order_breakdowns); trims for the whole
 * order.
 *
 * A booking line that came from a requirement keeps its source and colour,
 * so later proposals offer only what is still unbooked.
 *
 * Confirming, cancelling and receiving keep the order's T&A milestones in
 * step: fabric_booking / trim_booking, fabric_inhouse / trim_inhouse.
 */
final class MaterialBookingService
{
    public const TYPES = ['fabric' => 'Fabric', 'trims' => 'Trims & Accessories'];
    /** Bookings that count as placed with the supplier */
    private const PLACED = ['confirmed', 'partially_received', 'received'];
    private const FABRIC_UNITS = '/^(y(ar)?ds?|yards?|m|mtrs?|meters?|metres?|kgs?|kilograms?)$/i';
    private const EPS = 0.0005;

    public function __construct(private Database $db, private StockLedger $stock)
    {
    }

    // ------------------------------------------------------------------
    // Reading
    // ------------------------------------------------------------------

    /** The production order with its style, buyer and quantity, or null. */
    public function order(int $poId): ?array
    {
        $row = $this->db->query(
            'SELECT po.po_id, po.po_number, po.order_number, po.style_id, po.buyer_id, po.status, po.ex_factory_date,
                    COALESCE(NULLIF(po.quantity_ordered, 0), po.quantity, 0) AS order_qty,
                    s.style_code, s.style_name, b.buyer_name
               FROM production_orders po
               LEFT JOIN styles s ON s.style_id = po.style_id
               LEFT JOIN buyers b ON b.buyer_id = po.buyer_id
              WHERE po.po_id = ?',
            [$poId]
        )->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Production orders a booking can be made for (newest first). */
    public function orders(): array
    {
        return $this->db->query(
            "SELECT po.po_id, po.po_number, po.order_number, po.status, po.ex_factory_date,
                    COALESCE(NULLIF(po.quantity_ordered, 0), po.quantity, 0) AS order_qty,
                    s.style_code, b.buyer_name
               FROM production_orders po
               LEFT JOIN styles s ON s.style_id = po.style_id
               LEFT JOIN buyers b ON b.buyer_id = po.buyer_id
              WHERE COALESCE(po.status, '') NOT IN ('cancelled')
              ORDER BY po.po_id DESC"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** The costing sheet an order's need is read from: the newest one naming the order that is not rejected. */
    public function costingFor(int $poId): ?array
    {
        $row = $this->db->query(
            'SELECT cs.costing_id, cs.currency, cs.status
               FROM costing_styles cst JOIN costing_sheets cs ON cs.costing_id = cst.costing_id
              WHERE cst.po_id = ? AND cs.status <> \'rejected\' ORDER BY cs.costing_id DESC LIMIT 1',
            [$poId]
        )->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * What the order needs of a type, with what is booked and received against it.
     * Each row: key, source, source_id, color, description, item_ref, uom, consumption,
     * gmts_qty, required_qty, unit_price, supplier, booked_qty, received_qty, balance_qty.
     *
     * $placedOnly counts only bookings placed with the supplier (T&A); otherwise drafts
     * count too, so a proposal does not offer what a draft already covers.
     * $exceptBooking leaves one booking out (the one being edited).
     */
    public function requirements(int $poId, string $type, bool $placedOnly = false, int $exceptBooking = 0): array
    {
        $order = $this->order($poId);
        if (!$order) {
            return [];
        }
        $orderQty = (float) $order['order_qty'];
        $colors = $this->db->query(
            "SELECT NULLIF(TRIM(color), '') AS color, SUM(quantity) AS qty FROM order_breakdowns
              WHERE order_id = ? GROUP BY NULLIF(TRIM(color), '') HAVING SUM(quantity) > 0 ORDER BY color",
            [$poId]
        )->fetchAll(\PDO::FETCH_ASSOC);
        if (!$colors) {
            $colors = [['color' => null, 'qty' => $orderQty]];
        }

        $sources = [];
        $costing = $this->costingFor($poId);
        if ($costing) {
            $items = $this->db->query(
                "SELECT id, item_type, item_name, description, fabric_ref, uom, consumption, unit_price, supplier_name
                   FROM costing_items WHERE costing_id = ? AND item_type = ? AND consumption > 0 ORDER BY id",
                [$costing['costing_id'], $type === 'fabric' ? 'fabric' : 'accessory']
            )->fetchAll(\PDO::FETCH_ASSOC);
            foreach ($items as $i) {
                $name = trim((string) $i['item_name']);
                $spec = trim((string) $i['description']);
                $sources[] = [
                    'source' => 'costing', 'source_id' => (int) $i['id'],
                    'description' => mb_substr($name !== '' ? ($spec !== '' ? "{$name} - {$spec}" : $name) : $spec, 0, 255),
                    'item_ref' => $i['fabric_ref'], 'uom' => $i['uom'], 'consumption' => (float) $i['consumption'],
                    'unit_price' => (float) $i['unit_price'], 'supplier' => (string) $i['supplier_name'],
                ];
            }
        } elseif ($order['style_id']) {
            $bomId = $this->db->query(
                "SELECT bom_id FROM boms WHERE style_id = ? AND status != 'obsolete' ORDER BY status = 'approved' DESC, bom_id DESC LIMIT 1",
                [$order['style_id']]
            )->fetchColumn();
            if ($bomId) {
                $parts = $this->db->query(
                    'SELECT component_id, item_name, material_name, material_code, item_code, quantity, unit,
                            COALESCE(NULLIF(unit_price, 0), unit_cost, 0) AS price, supplier
                       FROM bom_components WHERE bom_id = ? AND quantity > 0 ORDER BY component_id',
                    [$bomId]
                )->fetchAll(\PDO::FETCH_ASSOC);
                foreach ($parts as $p) {
                    $isFabric = (bool) preg_match(self::FABRIC_UNITS, trim((string) $p['unit']));
                    if ($isFabric !== ($type === 'fabric')) {
                        continue;
                    }
                    $sources[] = [
                        'source' => 'bom', 'source_id' => (int) $p['component_id'],
                        'description' => mb_substr(trim((string) ($p['material_name'] ?: $p['item_name'])), 0, 255),
                        'item_ref' => $p['material_code'] ?: $p['item_code'], 'uom' => $p['unit'],
                        'consumption' => (float) $p['quantity'], 'unit_price' => (float) $p['price'], 'supplier' => (string) $p['supplier'],
                    ];
                }
            }
        }

        // Booked and received so far, per source line and colour
        $statuses = $placedOnly ? self::PLACED : array_merge(['draft'], self::PLACED);
        $in = implode(',', array_fill(0, count($statuses), '?'));
        $done = [];
        foreach ($this->db->query(
            "SELECT l.source, l.source_id, COALESCE(l.color, '') AS color, SUM(l.booked_qty) AS booked, SUM(l.received_qty) AS received
               FROM material_booking_lines l JOIN material_bookings b ON b.booking_id = l.booking_id
              WHERE b.po_id = ? AND b.booking_type = ? AND b.booking_id != ? AND b.status IN ({$in}) AND l.source != 'manual'
              GROUP BY l.source, l.source_id, COALESCE(l.color, '')",
            array_merge([$poId, $type, $exceptBooking], $statuses)
        )->fetchAll(\PDO::FETCH_ASSOC) as $d) {
            $done["{$d['source']}:{$d['source_id']}:{$d['color']}"] = $d;
        }

        $rows = [];
        foreach ($sources as $s) {
            foreach ($type === 'fabric' ? $colors : [['color' => null, 'qty' => $orderQty]] as $c) {
                $key = "{$s['source']}:{$s['source_id']}:" . ($c['color'] ?? '');
                $required = round((float) $c['qty'] * $s['consumption'], 3);
                $booked = (float) ($done[$key]['booked'] ?? 0);
                $rows[] = $s + [
                    'key' => $key,
                    'color' => $c['color'],
                    'gmts_qty' => (float) $c['qty'],
                    'required_qty' => $required,
                    'booked_qty' => $booked,
                    'received_qty' => (float) ($done[$key]['received'] ?? 0),
                    'balance_qty' => max(0.0, round($required - $booked, 3)),
                ];
            }
        }
        return $rows;
    }

    /**
     * Proposed lines for a new booking: the requirement rows still to book, ticked when
     * the costing names this supplier (or names none).
     */
    public function proposal(int $poId, string $type, int $vendorId): array
    {
        $vendor = $vendorId ? (string) $this->db->query('SELECT vendor_name FROM vendors WHERE vendor_id = ?', [$vendorId])->fetchColumn() : '';
        $lines = [];
        foreach ($this->requirements($poId, $type) as $r) {
            if ($r['balance_qty'] <= self::EPS) {
                continue;
            }
            $supplier = trim($r['supplier']);
            $lines[] = $r + [
                'selected' => $supplier === '' || ($vendor !== '' && strcasecmp($supplier, $vendor) === 0),
                'wastage_pct' => 0.0,
                'book_qty' => $r['balance_qty'],
                'gmts_for_line' => $r['required_qty'] > 0 ? round($r['gmts_qty'] * $r['balance_qty'] / $r['required_qty'], 2) : $r['gmts_qty'],
            ];
        }
        return $lines;
    }

    public function find(int $id): ?array
    {
        $b = $this->db->query(
            "SELECT mb.*, v.vendor_name, v.vendor_code, v.address AS vendor_address, v.contact_person AS vendor_contact,
                    v.phone AS vendor_phone, v.email AS vendor_email,
                    po.po_number, po.order_number, po.ex_factory_date, COALESCE(NULLIF(po.quantity_ordered, 0), po.quantity, 0) AS order_qty,
                    s.style_code, s.style_name, bu.buyer_name,
                    CONCAT_WS(' ', u.first_name, u.last_name) AS created_by_name,
                    CONCAT_WS(' ', cu.first_name, cu.last_name) AS confirmed_by_name
               FROM material_bookings mb
               LEFT JOIN vendors v ON v.vendor_id = mb.vendor_id
               LEFT JOIN production_orders po ON po.po_id = mb.po_id
               LEFT JOIN styles s ON s.style_id = mb.style_id
               LEFT JOIN buyers bu ON bu.buyer_id = mb.buyer_id
               LEFT JOIN users u ON u.user_id = mb.created_by
               LEFT JOIN users cu ON cu.user_id = mb.confirmed_by
              WHERE mb.booking_id = ?",
            [$id]
        )->fetch(\PDO::FETCH_ASSOC);
        if (!$b) {
            return null;
        }
        $b['lines'] = $this->db->query(
            'SELECT l.*, i.item_code, i.item_name FROM material_booking_lines l LEFT JOIN items i ON i.item_id = l.item_id
              WHERE l.booking_id = ? ORDER BY l.line_no, l.line_id',
            [$id]
        )->fetchAll(\PDO::FETCH_ASSOC);
        $b['receipts'] = $this->db->query(
            "SELECT r.*, l.description, l.color, l.uom, l.unit_price, w.warehouse_name, bb.bill_no, CONCAT_WS(' ', u.first_name, u.last_name) AS received_by_name
               FROM material_booking_receipts r
               JOIN material_booking_lines l ON l.line_id = r.line_id
               LEFT JOIN warehouses w ON w.warehouse_id = r.warehouse_id
               LEFT JOIN material_booking_bills bb ON bb.bill_id = r.bill_id
               LEFT JOIN users u ON u.user_id = r.created_by
              WHERE r.booking_id = ? ORDER BY r.receipt_date DESC, r.receipt_id DESC",
            [$id]
        )->fetchAll(\PDO::FETCH_ASSOC);
        return $b;
    }

    /** Bookings for the list page, filtered by type, status, order, vendor and booking date. */
    public function search(array $f): array
    {
        $where = ['1 = 1'];
        $args = [];
        foreach (['booking_type' => 'type', 'status' => 'status', 'po_id' => 'po_id', 'vendor_id' => 'vendor_id'] as $col => $key) {
            if (($f[$key] ?? '') !== '') {
                $where[] = "mb.{$col} = ?";
                $args[] = $f[$key];
            }
        }
        if (!empty($f['from'])) {
            $where[] = 'mb.booking_date >= ?';
            $args[] = $f['from'];
        }
        if (!empty($f['to'])) {
            $where[] = 'mb.booking_date <= ?';
            $args[] = $f['to'];
        }
        if (trim((string) ($f['q'] ?? '')) !== '') {
            $where[] = '(mb.booking_no LIKE ? OR po.po_number LIKE ? OR s.style_code LIKE ?)';
            array_push($args, ...array_fill(0, 3, '%' . trim((string) $f['q']) . '%'));
        }
        return $this->db->query(
            'SELECT mb.*, v.vendor_name, po.po_number, s.style_code, b.buyer_name,
                    (SELECT COUNT(*) FROM material_booking_lines l WHERE l.booking_id = mb.booking_id) AS line_count,
                    (SELECT COALESCE(SUM(l.received_qty * l.unit_price), 0) FROM material_booking_lines l WHERE l.booking_id = mb.booking_id) AS received_value
               FROM material_bookings mb
               LEFT JOIN vendors v ON v.vendor_id = mb.vendor_id
               LEFT JOIN production_orders po ON po.po_id = mb.po_id
               LEFT JOIN styles s ON s.style_id = mb.style_id
               LEFT JOIN buyers b ON b.buyer_id = mb.buyer_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY mb.booking_date DESC, mb.booking_id DESC',
            $args
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** Counts and values for the list page's cards, by currency. */
    public function totals(): array
    {
        $row = $this->db->query(
            "SELECT SUM(status = 'draft') AS drafts,
                    SUM(status IN ('confirmed','partially_received')) AS awaiting,
                    SUM(status = 'received') AS received,
                    SUM(status IN ('confirmed','partially_received') AND delivery_date < CURDATE()) AS late
               FROM material_bookings"
        )->fetch(\PDO::FETCH_ASSOC) ?: [];
        $values = $this->db->query(
            "SELECT mb.currency, SUM(l.booked_qty * l.unit_price) AS booked,
                    SUM(l.received_qty * l.unit_price) AS received
               FROM material_bookings mb JOIN material_booking_lines l ON l.booking_id = mb.booking_id
              WHERE mb.status IN ('confirmed','partially_received','received')
              GROUP BY mb.currency ORDER BY mb.currency"
        )->fetchAll(\PDO::FETCH_ASSOC);
        return array_map('intval', $row) + ['values' => $values];
    }

    /**
     * Each order's booking position per type: requirement rows fully booked and fully
     * received (placed bookings only), booked value, and how many bookings.
     */
    public function orderStatus(): array
    {
        $out = [];
        foreach ($this->orders() as $o) {
            $o['types'] = [];
            foreach (array_keys(self::TYPES) as $type) {
                $req = $this->requirements((int) $o['po_id'], $type, true);
                $o['types'][$type] = [
                    'items' => count($req),
                    'booked' => count(array_filter($req, fn ($r) => $r['booked_qty'] + self::EPS >= $r['required_qty'])),
                    'received' => count(array_filter($req, fn ($r) => $r['received_qty'] + self::EPS >= $r['required_qty'])),
                ];
            }
            $b = $this->db->query(
                "SELECT COUNT(*) AS bookings, SUM(status = 'draft') AS drafts, COALESCE(SUM(CASE WHEN status != 'cancelled' AND status != 'draft' THEN total_amount END), 0) AS value,
                        MAX(currency) AS currency
                   FROM material_bookings WHERE po_id = ? AND status != 'cancelled'",
                [$o['po_id']]
            )->fetch(\PDO::FETCH_ASSOC);
            $out[] = $o + ['bookings' => (int) $b['bookings'], 'drafts' => (int) $b['drafts'], 'value' => (float) $b['value'], 'currency' => $b['currency']];
        }
        return $out;
    }

    // ------------------------------------------------------------------
    // Writing
    // ------------------------------------------------------------------

    /** Creates a draft booking. Returns its id. */
    public function create(array $in, int $userId): int
    {
        [$header, $lines] = $this->validated($in, 0);
        return $this->transaction(function () use ($header, $lines, $userId) {
            $prefix = ($header['booking_type'] === 'fabric' ? 'FB' : 'TB') . '-' . substr($header['booking_date'], 0, 4) . '-';
            $last = (int) $this->db->query(
                'SELECT MAX(CAST(SUBSTRING(booking_no, ?) AS UNSIGNED)) FROM material_bookings WHERE booking_no LIKE ? FOR UPDATE',
                [strlen($prefix) + 1, $prefix . '%']
            )->fetchColumn();
            $number = $prefix . sprintf('%04d', $last + 1);
            $id = $this->db->insert('material_bookings', $header + [
                'booking_no' => $number, 'status' => 'draft', 'created_by' => $userId ?: null,
            ]);
            $this->writeLines($id, $lines);
            AuditLog::record('create_material_booking', 'material_booking', $id, "{$number}: " . count($lines) . ' line(s), ' . number_format($header['total_amount'], 2) . " {$header['currency']}");
            return $id;
        });
    }

    /** Saves a draft booking's header and replaces its lines. */
    public function update(int $id, array $in, int $userId): void
    {
        $b = $this->mustFind($id);
        if ($b['status'] !== 'draft') {
            throw new BookingException("Booking {$b['booking_no']} is " . self::statusLabel($b['status']) . ': only a draft can be edited.');
        }
        // The order and type stay as booked: the lines were proposed for them
        $in['po_id'] = $b['po_id'];
        $in['booking_type'] = $b['booking_type'];
        [$header, $lines] = $this->validated($in, $id);
        $this->transaction(function () use ($id, $b, $header, $lines) {
            $this->db->update('material_bookings', $header, ['booking_id' => $id]);
            $this->db->delete('material_booking_lines', ['booking_id' => $id]);
            $this->writeLines($id, $lines);
            AuditLog::record('update_material_booking', 'material_booking', $id, "{$b['booking_no']}: " . count($lines) . ' line(s), ' . number_format($header['total_amount'], 2) . " {$header['currency']}");
        });
    }

    /** Places a draft booking with the supplier. */
    public function confirm(int $id, int $userId): void
    {
        $b = $this->mustFind($id);
        if ($b['status'] !== 'draft') {
            throw new BookingException("Booking {$b['booking_no']} is already " . self::statusLabel($b['status']) . '.');
        }
        if (!$b['lines']) {
            throw new BookingException('The booking has no lines to confirm.');
        }
        $this->transaction(function () use ($id, $b, $userId) {
            $this->db->update('material_bookings', [
                'status' => 'confirmed', 'confirmed_by' => $userId ?: null, 'confirmed_at' => $this->now(),
            ], ['booking_id' => $id]);
            $this->syncTna((int) $b['po_id'], $b['booking_type'], $userId);
            AuditLog::record('confirm_material_booking', 'material_booking', $id, "{$b['booking_no']} confirmed to {$b['vendor_name']}");
        });
    }

    /** Cancels a booking nothing has been received against. */
    public function cancel(int $id, string $reason, int $userId): void
    {
        $b = $this->mustFind($id);
        if (!in_array($b['status'], ['draft', 'confirmed'], true)) {
            throw new BookingException("Booking {$b['booking_no']} is " . self::statusLabel($b['status']) . ': only a draft or a confirmed booking with nothing received can be cancelled.');
        }
        if ($b['receipts']) {
            throw new BookingException("Goods have been received against {$b['booking_no']}: it cannot be cancelled.");
        }
        $reason = mb_substr(trim($reason), 0, 255);
        if ($reason === '') {
            throw new BookingException('Give the reason for cancelling.');
        }
        $this->transaction(function () use ($id, $b, $reason, $userId) {
            $this->db->update('material_bookings', [
                'status' => 'cancelled', 'cancelled_by' => $userId ?: null, 'cancelled_at' => $this->now(), 'cancel_reason' => $reason,
            ], ['booking_id' => $id]);
            $this->syncTna((int) $b['po_id'], $b['booking_type'], $userId);
            AuditLog::record('cancel_material_booking', 'material_booking', $id, "{$b['booking_no']} cancelled: {$reason}");
        });
    }

    /** Deletes a draft booking. */
    public function delete(int $id): string
    {
        $b = $this->mustFind($id);
        if ($b['status'] !== 'draft') {
            throw new BookingException("Booking {$b['booking_no']} is " . self::statusLabel($b['status']) . ': only a draft can be deleted (cancel it instead).');
        }
        $this->transaction(function () use ($id, $b) {
            $this->db->delete('material_booking_lines', ['booking_id' => $id]);
            $this->db->delete('material_bookings', ['booking_id' => $id]);
            AuditLog::record('delete_material_booking', 'material_booking', $id, "{$b['booking_no']} (draft) deleted");
        });
        return (string) $b['booking_no'];
    }

    /**
     * Records goods received against a placed booking.
     * $in: receipt_date, challan_no, warehouse_id (optional), remarks, qty[line_id] => quantity.
     * Lines linked to an inventory item go into the warehouse's stock when a warehouse is chosen.
     * Returns [lines received, lines put into stock].
     */
    public function receive(int $id, array $in, int $userId): array
    {
        $b = $this->mustFind($id);
        if (!in_array($b['status'], ['confirmed', 'partially_received'], true)) {
            throw new BookingException("Booking {$b['booking_no']} is " . self::statusLabel($b['status']) . ': goods are received against a confirmed booking.');
        }
        $date = (string) ($in['receipt_date'] ?? '');
        if (!$this->validDate($date) || $date < $b['booking_date']) {
            throw new BookingException('Enter the receipt date (on or after the booking date ' . $b['booking_date'] . ').');
        }
        if ($date > substr($this->now(), 0, 10)) {
            throw new BookingException('The receipt date cannot be in the future.');
        }
        $warehouseId = (int) ($in['warehouse_id'] ?? 0);
        if ($warehouseId && !$this->db->query("SELECT 1 FROM warehouses WHERE warehouse_id = ? AND status = 'active'", [$warehouseId])->fetchColumn()) {
            throw new BookingException('Choose an active warehouse, or none.');
        }
        $lines = array_column($b['lines'], null, 'line_id');
        $take = [];
        foreach ((array) ($in['qty'] ?? []) as $lineId => $qty) {
            if (trim((string) $qty) === '' || (float) $qty == 0.0) {
                continue;
            }
            $qty = round((float) $qty, 3);
            $line = $lines[(int) $lineId] ?? null;
            if (!$line) {
                throw new BookingException('A receipt line does not belong to this booking.');
            }
            $open = round((float) $line['booked_qty'] - (float) $line['received_qty'], 3);
            if ($qty < 0) {
                throw new BookingException("{$line['description']}: enter a quantity above zero.");
            }
            if ($qty > $open + self::EPS) {
                throw new BookingException(sprintf('%s: %s %s received is more than the %s %s still due.', $line['description'], $this->num($qty), $line['uom'], $this->num($open), $line['uom']));
            }
            $take[(int) $lineId] = $qty;
        }
        if (!$take) {
            throw new BookingException('Enter the quantity received on at least one line.');
        }
        $challan = mb_substr(trim((string) ($in['challan_no'] ?? '')), 0, 60) ?: null;
        $remarks = mb_substr(trim((string) ($in['remarks'] ?? '')), 0, 255) ?: null;

        return $this->transaction(function () use ($b, $lines, $take, $date, $challan, $remarks, $warehouseId, $userId) {
            $stocked = 0;
            $location = $warehouseId ? $this->stock->locationForWarehouse($warehouseId) : 0;
            foreach ($take as $lineId => $qty) {
                $line = $lines[$lineId];
                $moved = $location && $line['item_id'];
                if ($moved) {
                    $this->stock->move((int) $line['item_id'], $location, $qty, 'in', [
                        'reference_type' => 'purchase', 'reference_id' => (int) $b['booking_id'], 'reference_no' => $b['booking_no'],
                        'unit_cost' => (float) $line['unit_price'], 'remarks' => "Booking {$b['booking_no']}" . ($challan ? ", challan {$challan}" : ''),
                    ]);
                    $stocked++;
                }
                $this->db->insert('material_booking_receipts', [
                    'booking_id' => $b['booking_id'], 'line_id' => $lineId, 'receipt_date' => $date, 'challan_no' => $challan,
                    'quantity' => $qty, 'warehouse_id' => $warehouseId ?: null, 'stock_moved' => $moved ? 1 : 0,
                    'remarks' => $remarks, 'created_by' => $userId ?: null,
                ]);
                $this->db->query('UPDATE material_booking_lines SET received_qty = received_qty + ? WHERE line_id = ?', [$qty, $lineId]);
            }
            $open = (float) $this->db->query(
                'SELECT COALESCE(SUM(GREATEST(booked_qty - received_qty, 0)), 0) FROM material_booking_lines WHERE booking_id = ?',
                [$b['booking_id']]
            )->fetchColumn();
            $this->db->update('material_bookings', ['status' => $open <= self::EPS ? 'received' : 'partially_received'], ['booking_id' => $b['booking_id']]);
            $this->syncTna((int) $b['po_id'], $b['booking_type'], $userId);
            AuditLog::record('receive_material_booking', 'material_booking', (int) $b['booking_id'],
                "{$b['booking_no']}: " . count($take) . ' line(s) received on ' . $date . ($challan ? " (challan {$challan})" : '') . ($stocked ? ", {$stocked} into stock" : ''));
            return [count($take), $stocked];
        });
    }

    // ------------------------------------------------------------------
    // T&A
    // ------------------------------------------------------------------

    /**
     * Sets the order's booking and in-house milestones for a type from its placed bookings:
     * booking  completed when every requirement row is booked (with no requirement: when
     *          any booking is placed), in progress when something is booked, else pending;
     * in-house completed when the booking milestone is and every placed booking is fully
     *          received, in progress when anything has been received, else pending.
     * The actual date is the last confirmation / receipt. Orders without these milestones are left alone.
     */
    public function syncTna(int $poId, string $type, int $userId): void
    {
        $codes = $type === 'fabric' ? ['fabric_booking', 'fabric_inhouse'] : ['trim_booking', 'trim_inhouse'];
        $placed = $this->db->query(
            "SELECT status, confirmed_at FROM material_bookings WHERE po_id = ? AND booking_type = ? AND status IN ('confirmed','partially_received','received')",
            [$poId, $type]
        )->fetchAll(\PDO::FETCH_ASSOC);
        $req = $this->requirements($poId, $type, true);

        $anyBooked = (bool) $placed;
        $fullyBooked = $req
            ? !array_filter($req, fn ($r) => $r['booked_qty'] + self::EPS < $r['required_qty'])
            : $anyBooked;
        $lastConfirmed = $placed ? substr((string) max(array_column($placed, 'confirmed_at')), 0, 10) : null;

        $lastReceipt = $this->db->query(
            "SELECT MAX(r.receipt_date) FROM material_booking_receipts r JOIN material_bookings b ON b.booking_id = r.booking_id
              WHERE b.po_id = ? AND b.booking_type = ? AND b.status != 'cancelled'",
            [$poId, $type]
        )->fetchColumn() ?: null;
        $allReceived = $anyBooked && !array_filter($placed, fn ($p) => $p['status'] !== 'received');

        $set = [
            $codes[0] => $fullyBooked ? ['completed', $lastConfirmed] : ($anyBooked ? ['in_progress', null] : ['pending', null]),
            $codes[1] => $fullyBooked && $allReceived ? ['completed', $lastReceipt] : ($lastReceipt ? ['in_progress', null] : ['pending', null]),
        ];
        foreach ($set as $code => [$status, $actual]) {
            $row = $this->db->query('SELECT id, status, actual_date FROM order_tna WHERE po_id = ? AND milestone_code = ?', [$poId, $code])->fetch(\PDO::FETCH_ASSOC);
            if (!$row || ($row['status'] === $status && ($row['actual_date'] ?? null) === $actual)) {
                continue;
            }
            $this->db->update('order_tna', ['status' => $status, 'actual_date' => $actual, 'updated_by' => $userId ?: null], ['id' => $row['id']]);
        }
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    public static function statusLabel(string $status): string
    {
        return ['draft' => 'Draft', 'confirmed' => 'Confirmed', 'partially_received' => 'Partially received',
            'received' => 'Received', 'cancelled' => 'Cancelled'][$status] ?? $status;
    }

    /**
     * Checks a submitted booking: [header row, lines]. Lines with no description and no
     * quantity (an empty extra row, or an unticked proposal row) are skipped.
     */
    private function validated(array $in, int $bookingId): array
    {
        $type = (string) ($in['booking_type'] ?? '');
        if (!isset(self::TYPES[$type])) {
            throw new BookingException('Choose fabric or trims.');
        }
        $order = $this->order((int) ($in['po_id'] ?? 0));
        if (!$order) {
            throw new BookingException('Choose the production order.');
        }
        $vendorId = (int) ($in['vendor_id'] ?? 0);
        $vendor = $this->db->query('SELECT vendor_name, status FROM vendors WHERE vendor_id = ?', [$vendorId])->fetch(\PDO::FETCH_ASSOC);
        if (!$vendor) {
            throw new BookingException('Choose the supplier.');
        }
        if ($vendor['status'] !== 'active') {
            throw new BookingException("{$vendor['vendor_name']} is {$vendor['status']}: book with an active supplier.");
        }
        $date = (string) ($in['booking_date'] ?? '');
        if (!$this->validDate($date)) {
            throw new BookingException('Enter the booking date.');
        }
        $delivery = (string) ($in['delivery_date'] ?? '');
        if ($delivery !== '' && (!$this->validDate($delivery) || $delivery < $date)) {
            throw new BookingException('The delivery date must be on or after the booking date.');
        }
        $currency = strtoupper(mb_substr(trim((string) ($in['currency'] ?? '')), 0, 10)) ?: 'USD';

        // Requirement rows this booking may book against (its own lines left out)
        $req = array_column($this->requirements((int) $order['po_id'], $type, false, $bookingId), null, 'key');

        $lines = [];
        foreach (array_values((array) ($in['lines'] ?? [])) as $n => $l) {
            if (isset($l['selected']) && !$l['selected']) {
                continue;
            }
            $desc = mb_substr(trim((string) ($l['description'] ?? '')), 0, 255);
            $booked = trim((string) ($l['booked_qty'] ?? ''));
            if ($desc === '' && ($booked === '' || (float) $booked == 0.0)) {
                continue;
            }
            $label = 'Line ' . ($n + 1) . ($desc !== '' ? " ({$desc})" : '');
            if ($desc === '') {
                throw new BookingException("{$label}: enter what is booked.");
            }
            $source = in_array($l['source'] ?? '', ['costing', 'bom'], true) ? $l['source'] : 'manual';
            $sourceId = $source === 'manual' ? null : (int) ($l['source_id'] ?? 0);
            $color = mb_substr(trim((string) ($l['color'] ?? '')), 0, 50) ?: null;
            if ($source !== 'manual') {
                $key = "{$source}:{$sourceId}:" . ($color ?? '');
                if (!isset($req[$key])) {
                    throw new BookingException("{$label}: it is not part of this order's " . strtolower(self::TYPES[$type]) . ' requirement.');
                }
            }
            $gmts = (float) ($l['gmts_qty'] ?? 0);
            $cons = (float) ($l['consumption'] ?? 0);
            $wastage = (float) ($l['wastage_pct'] ?? 0);
            $price = (float) ($l['unit_price'] ?? 0);
            if ($gmts < 0 || $cons < 0 || $price < 0) {
                throw new BookingException("{$label}: quantities and prices cannot be negative.");
            }
            if ($wastage < 0 || $wastage > 100) {
                throw new BookingException("{$label}: wastage is a percentage from 0 to 100.");
            }
            $required = round($gmts * $cons * (1 + $wastage / 100), 3);
            $qty = $booked === '' ? $required : round((float) $booked, 3);
            if ($qty <= 0) {
                throw new BookingException("{$label}: enter the quantity to book (or the garments and consumption).");
            }
            $itemId = (int) ($l['item_id'] ?? 0) ?: null;
            if ($itemId && !$this->db->query('SELECT 1 FROM items WHERE item_id = ?', [$itemId])->fetchColumn()) {
                throw new BookingException("{$label}: the inventory item was not found.");
            }
            $lines[] = [
                'source' => $source, 'source_id' => $sourceId, 'item_id' => $itemId, 'description' => $desc,
                'item_ref' => mb_substr(trim((string) ($l['item_ref'] ?? '')), 0, 100) ?: null, 'color' => $color,
                'gmts_qty' => round($gmts, 2), 'consumption' => round($cons, 4), 'wastage_pct' => round($wastage, 2),
                'required_qty' => $required, 'booked_qty' => $qty, 'uom' => mb_substr(trim((string) ($l['uom'] ?? '')), 0, 20) ?: null,
                'unit_price' => round($price, 4), 'amount' => round($qty * $price, 2),
                'remarks' => mb_substr(trim((string) ($l['remarks'] ?? '')), 0, 255) ?: null,
            ];
        }
        if (!$lines) {
            throw new BookingException('Add at least one line to book.');
        }

        $costing = $this->costingFor((int) $order['po_id']);
        $header = [
            'booking_type' => $type, 'po_id' => (int) $order['po_id'], 'style_id' => $order['style_id'] ?: null,
            'buyer_id' => $order['buyer_id'] ?: null, 'costing_id' => $costing['costing_id'] ?? null, 'vendor_id' => $vendorId,
            'booking_date' => $date, 'delivery_date' => $delivery ?: null, 'currency' => $currency,
            'total_amount' => round(array_sum(array_column($lines, 'amount')), 2),
            'remarks' => trim((string) ($in['remarks'] ?? '')) ?: null,
        ];
        return [$header, $lines];
    }

    private function writeLines(int $bookingId, array $lines): void
    {
        foreach ($lines as $n => $l) {
            $this->db->insert('material_booking_lines', $l + ['booking_id' => $bookingId, 'line_no' => $n + 1]);
        }
    }

    private function mustFind(int $id): array
    {
        $b = $this->find($id);
        if (!$b) {
            throw new BookingException('Booking not found.');
        }
        return $b;
    }

    private function transaction(callable $work): mixed
    {
        if ($this->db->inTransaction()) {
            return $work();
        }
        $this->db->beginTransaction();
        try {
            $result = $work();
            $this->db->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** The factory's clock (the database's; the same as PHP's, see config/timezone.php) */
    private function now(): string
    {
        return (string) $this->db->query('SELECT NOW()')->fetchColumn();
    }

    private function validDate(string $d): bool
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $d);
        return $dt && $dt->format('Y-m-d') === $d;
    }

    private function num(float $n): string
    {
        return rtrim(rtrim(number_format($n, 3, '.', ','), '0'), '.');
    }
}
