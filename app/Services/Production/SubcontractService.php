<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Services\AuditLog;
use App\Services\Finance\FinanceException;
use App\Services\Finance\SubledgerService;
use Core\Database;

/**
 * Subcontract & embellishment work orders: pieces of a production order sent
 * to an outside party for a process (printing, embroidery, washing, ...),
 * received back good or rejected, and billed.
 *
 *   draft ──approve──> approved ──issue──> in_process ──all returned──> completed
 *     │                   │                    └──close (nothing at the subcontractor)──┘
 *     └──────cancel───────┘ (nothing issued)
 *
 * Quantities are per colour / size of the order. A line cannot be issued
 * beyond its work-order quantity, nor received beyond what is at the
 * subcontractor (issued - good - rejected). Work orders of one process
 * cannot together cover more of a colour / size than the order has.
 *
 * Bills pay for good pieces returned: receive challans not billed before,
 * good quantity x the work order's rate, converted to the base currency at
 * the bill's rate, posted as a payable: Journal Dr 5200 Subcontract &
 * Embellishment Charges, Cr 2000 supplier payables (paid from Finance >
 * Subledgers). A bill nothing was paid against can be cancelled (Debit Note)
 * and its challans billed again.
 */
final class SubcontractService
{
    public const PROCESSES = [
        'printing' => 'Printing', 'embroidery' => 'Embroidery', 'washing' => 'Washing',
        'dyeing' => 'Garment dyeing', 'sewing' => 'Sewing (CM)', 'finishing' => 'Finishing', 'other' => 'Other',
    ];

    public const STATUSES = [
        'draft' => 'Draft', 'approved' => 'Approved', 'in_process' => 'In process',
        'completed' => 'Completed', 'cancelled' => 'Cancelled',
    ];

    public function __construct(private Database $db, private OrderInfo $orders, private SubledgerService $subledger)
    {
    }

    public static function statusLabel(string $s): string
    {
        return self::STATUSES[$s] ?? $s;
    }

    // ------------------------------------------------------------------
    // Reading
    // ------------------------------------------------------------------

    /** Work orders for the list, filtered by process, status, order, subcontractor, date and text. */
    public function search(array $f): array
    {
        $where = ['1=1'];
        $args = [];
        foreach (['process' => 'w.process', 'status' => 'w.status'] as $k => $col) {
            if (($f[$k] ?? '') !== '') {
                $where[] = "{$col} = ?";
                $args[] = $f[$k];
            }
        }
        foreach (['po_id' => 'w.po_id', 'vendor_id' => 'w.vendor_id'] as $k => $col) {
            if ((int) ($f[$k] ?? 0) > 0) {
                $where[] = "{$col} = ?";
                $args[] = (int) $f[$k];
            }
        }
        if (($f['from'] ?? '') !== '') {
            $where[] = 'w.wo_date >= ?';
            $args[] = $f['from'];
        }
        if (($f['to'] ?? '') !== '') {
            $where[] = 'w.wo_date <= ?';
            $args[] = $f['to'];
        }
        if (($f['q'] ?? '') !== '') {
            $where[] = '(w.wo_no LIKE ? OR po.po_number LIKE ? OR s.style_code LIKE ? OR w.process_details LIKE ?)';
            array_push($args, ...array_fill(0, 4, '%' . $f['q'] . '%'));
        }
        if (!empty($f['at_vendor'])) {
            $where[] = 'COALESCE(t.issued, 0) > COALESCE(t.good, 0) + COALESCE(t.rejected, 0)';
        }
        return $this->db->query(
            'SELECT w.*, v.vendor_name, po.po_number, s.style_code, b.buyer_name,
                    COALESCE(t.issued, 0) AS issued_qty, COALESCE(t.good, 0) AS good_qty, COALESCE(t.rejected, 0) AS reject_qty,
                    COALESCE(t.issued, 0) - COALESCE(t.good, 0) - COALESCE(t.rejected, 0) AS at_vendor
               FROM subcontract_orders w
               LEFT JOIN (SELECT wo_id, SUM(issued_qty) issued, SUM(good_qty) good, SUM(reject_qty) rejected
                            FROM subcontract_order_lines GROUP BY wo_id) t ON t.wo_id = w.wo_id
               LEFT JOIN vendors v ON v.vendor_id = w.vendor_id
               LEFT JOIN production_orders po ON po.po_id = w.po_id
               LEFT JOIN styles s ON s.style_id = w.style_id
               LEFT JOIN buyers b ON b.buyer_id = w.buyer_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY w.wo_id DESC LIMIT 500',
            $args
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** Cards for the list page. */
    public function totals(string $today): array
    {
        $t = $this->db->query(
            "SELECT SUM(w.status = 'draft') AS drafts,
                    SUM(w.status = 'approved') AS to_issue,
                    SUM(CASE WHEN w.status IN ('approved','in_process') THEN COALESCE(l.issued, 0) - COALESCE(l.good, 0) - COALESCE(l.rejected, 0) ELSE 0 END) AS at_vendor,
                    SUM(w.status = 'in_process' AND w.return_by < ? AND COALESCE(l.issued, 0) > COALESCE(l.good, 0) + COALESCE(l.rejected, 0)) AS overdue,
                    SUM(CASE WHEN w.status != 'cancelled' THEN COALESCE(l.good, 0) ELSE 0 END) AS good,
                    SUM(CASE WHEN w.status != 'cancelled' THEN COALESCE(l.rejected, 0) ELSE 0 END) AS rejected
               FROM subcontract_orders w
               LEFT JOIN (SELECT wo_id, SUM(issued_qty) issued, SUM(good_qty) good, SUM(reject_qty) rejected
                            FROM subcontract_order_lines GROUP BY wo_id) l ON l.wo_id = w.wo_id",
            [$today]
        )->fetch(\PDO::FETCH_ASSOC) ?: [];
        $good = (int) ($t['good'] ?? 0);
        $rej = (int) ($t['rejected'] ?? 0);
        return [
            'drafts' => (int) ($t['drafts'] ?? 0),
            'to_issue' => (int) ($t['to_issue'] ?? 0),
            'at_vendor' => (int) ($t['at_vendor'] ?? 0),
            'overdue' => (int) ($t['overdue'] ?? 0),
            'reject_pct' => $good + $rej > 0 ? round($rej / ($good + $rej) * 100, 2) : null,
            'unbilled' => $this->db->query(
                "SELECT w.currency, SUM(cl.qty * w.rate) AS value, COUNT(DISTINCT w.wo_id) AS orders
                   FROM subcontract_challans c
                   JOIN subcontract_challan_lines cl ON cl.challan_id = c.challan_id
                   JOIN subcontract_orders w ON w.wo_id = c.wo_id
                  WHERE c.direction = 'receive' AND c.bill_id IS NULL
                  GROUP BY w.currency HAVING SUM(cl.qty * w.rate) > 0 ORDER BY w.currency"
            )->fetchAll(\PDO::FETCH_ASSOC),
        ];
    }

    public function find(int $id): ?array
    {
        $w = $this->db->query(
            "SELECT w.*, v.vendor_name, v.vendor_code, v.address AS vendor_address, v.contact_person AS vendor_contact, v.phone AS vendor_phone,
                    po.po_number, po.ex_factory_date, COALESCE(NULLIF(po.quantity_ordered, 0), po.quantity, 0) AS po_qty,
                    s.style_code, s.style_name, b.buyer_name,
                    CONCAT_WS(' ', u.first_name, u.last_name) AS created_by_name,
                    CONCAT_WS(' ', au.first_name, au.last_name) AS approved_by_name
               FROM subcontract_orders w
               LEFT JOIN vendors v ON v.vendor_id = w.vendor_id
               LEFT JOIN production_orders po ON po.po_id = w.po_id
               LEFT JOIN styles s ON s.style_id = w.style_id
               LEFT JOIN buyers b ON b.buyer_id = w.buyer_id
               LEFT JOIN users u ON u.user_id = w.created_by
               LEFT JOIN users au ON au.user_id = w.approved_by
              WHERE w.wo_id = ?",
            [$id]
        )->fetch(\PDO::FETCH_ASSOC);
        if (!$w) {
            return null;
        }
        $w['lines'] = $this->db->query('SELECT * FROM subcontract_order_lines WHERE wo_id = ? ORDER BY line_id', [$id])->fetchAll(\PDO::FETCH_ASSOC);
        $sum = static fn (string $k) => array_sum(array_map(fn ($l) => (int) $l[$k], $w['lines']));
        $w['issued_qty'] = $sum('issued_qty');
        $w['good_qty'] = $sum('good_qty');
        $w['reject_qty'] = $sum('reject_qty');
        $w['at_vendor'] = $w['issued_qty'] - $w['good_qty'] - $w['reject_qty'];
        $returned = $w['good_qty'] + $w['reject_qty'];
        $w['reject_pct'] = $returned > 0 ? round($w['reject_qty'] / $returned * 100, 2) : 0.0;

        $challans = $this->db->query(
            "SELECT c.*, sb.bill_no, CONCAT_WS(' ', u.first_name, u.last_name) AS created_by_name
               FROM subcontract_challans c
               LEFT JOIN subcontract_bills sb ON sb.bill_id = c.bill_id
               LEFT JOIN users u ON u.user_id = c.created_by
              WHERE c.wo_id = ? ORDER BY c.challan_date DESC, c.challan_id DESC",
            [$id]
        )->fetchAll(\PDO::FETCH_ASSOC);
        $lines = $this->db->query(
            'SELECT cl.*, l.color, l.size FROM subcontract_challan_lines cl
               JOIN subcontract_challans c ON c.challan_id = cl.challan_id
               JOIN subcontract_order_lines l ON l.line_id = cl.line_id
              WHERE c.wo_id = ? ORDER BY cl.id',
            [$id]
        )->fetchAll(\PDO::FETCH_ASSOC);
        $byChallan = [];
        foreach ($lines as $l) {
            $byChallan[$l['challan_id']][] = $l;
        }
        foreach ($challans as &$c) {
            $c['lines'] = $byChallan[$c['challan_id']] ?? [];
            $c['qty'] = array_sum(array_column($c['lines'], 'qty'));
            $c['reject_qty'] = array_sum(array_column($c['lines'], 'reject_qty'));
        }
        unset($c);
        $w['challans'] = $challans;
        return $w;
    }

    public function challan(int $woId, int $challanId): ?array
    {
        $w = $this->find($woId);
        if (!$w) {
            return null;
        }
        foreach ($w['challans'] as $c) {
            if ((int) $c['challan_id'] === $challanId) {
                return ['order' => $w, 'challan' => $c];
            }
        }
        return null;
    }

    /**
     * What a work order of $process can still cover on order $poId, per colour /
     * size: [['color', 'size', 'order_qty', 'placed', 'balance']], where placed
     * is on other live work orders of the same process ($exceptWoId left out).
     */
    public function proposal(int $poId, string $process, int $exceptWoId = 0): array
    {
        $placed = [];
        $rows = $this->db->query(
            "SELECT l.color, l.size, SUM(l.qty) AS qty FROM subcontract_order_lines l
               JOIN subcontract_orders w ON w.wo_id = l.wo_id
              WHERE w.po_id = ? AND w.process = ? AND w.status != 'cancelled' AND w.wo_id != ?
              GROUP BY l.color, l.size",
            [$poId, $process, $exceptWoId]
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $k = OrderInfo::key($r['color'], $r['size']);
            $placed[$k] = ($placed[$k] ?? 0) + (int) $r['qty'];
        }
        return array_map(function ($b) use ($placed) {
            $p = $placed[OrderInfo::key($b['color'], $b['size'])] ?? 0;
            return $b + ['order_qty' => $b['qty'], 'placed' => $p, 'balance' => max(0, $b['qty'] - $p)];
        }, $this->orders->breakdown($poId));
    }

    /** Receive challans not on a live bill, with their good pieces and value at the work order's rate. */
    public function unbilled(int $woId): array
    {
        return $this->db->query(
            "SELECT c.challan_id, c.challan_no, c.challan_date, SUM(cl.qty) AS good_qty, SUM(cl.reject_qty) AS reject_qty,
                    ROUND(SUM(cl.qty) * w.rate, 2) AS value
               FROM subcontract_challans c
               JOIN subcontract_challan_lines cl ON cl.challan_id = c.challan_id
               JOIN subcontract_orders w ON w.wo_id = c.wo_id
              WHERE c.wo_id = ? AND c.direction = 'receive' AND c.bill_id IS NULL
              GROUP BY c.challan_id, c.challan_no, c.challan_date, w.rate
             HAVING SUM(cl.qty) > 0
              ORDER BY c.challan_date, c.challan_id",
            [$woId]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** A work order's bills, with what was paid against each (from its payable). */
    public function bills(int $woId): array
    {
        $rows = $this->db->query(
            "SELECT sb.*, ap.paid_amount, a.account_code, a.account_name,
                    (SELECT COUNT(*) FROM subcontract_challans c WHERE c.bill_id = sb.bill_id) AS challans
               FROM subcontract_bills sb
               LEFT JOIN accounts_payable ap ON ap.payable_id = sb.payable_id
               LEFT JOIN chart_of_accounts a ON a.account_id = sb.debit_account_id
              WHERE sb.wo_id = ? ORDER BY sb.bill_date, sb.bill_id",
            [$woId]
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $paid = (float) ($r['paid_amount'] ?? 0);
            $r['paid_amount'] = $paid;
            $r['state'] = $r['status'] === 'cancelled' ? 'cancelled'
                : ($paid + 0.005 >= (float) $r['base_amount'] ? 'paid' : ($paid > 0 ? 'part paid' : 'unpaid'));
        }
        return $rows;
    }

    public function vendors(): array
    {
        return $this->db->query("SELECT vendor_id, vendor_name, vendor_type FROM vendors WHERE status = 'active' ORDER BY vendor_name")->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function currencies(): array
    {
        return $this->db->query("SELECT currency_code FROM currencies WHERE status = 'active' ORDER BY is_base_currency DESC, currency_code")->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function baseCurrency(): string
    {
        return (string) ($this->db->query('SELECT currency_code FROM currencies WHERE is_base_currency = 1 LIMIT 1')->fetchColumn() ?: 'USD');
    }

    /** Base currency per unit of $currency from the currencies table (its rate is units per base), or null. */
    public function tableRate(string $currency): ?float
    {
        if ($currency === $this->baseCurrency()) {
            return 1.0;
        }
        $r = (float) $this->db->query("SELECT exchange_rate FROM currencies WHERE currency_code = ? AND status = 'active'", [$currency])->fetchColumn();
        return $r > 0 ? round(1 / $r, 6) : null;
    }

    // ------------------------------------------------------------------
    // Writing
    // ------------------------------------------------------------------

    /**
     * Creates a draft work order. $in: process, process_details, vendor_id, po_id,
     * wo_date, return_by, currency, rate, reject_allowance_pct, remarks, and the
     * lines as parallel arrays line_color[], line_size[], line_qty[].
     */
    public function create(array $in, int $userId): int
    {
        [$header, $lines] = $this->validated($in, 0);
        return $this->transaction(function () use ($header, $lines, $userId) {
            $prefix = 'SCO-' . substr($header['wo_date'], 0, 4) . '-';
            $last = (int) $this->db->query(
                'SELECT MAX(CAST(SUBSTRING(wo_no, ?) AS UNSIGNED)) FROM subcontract_orders WHERE wo_no LIKE ? FOR UPDATE',
                [strlen($prefix) + 1, $prefix . '%']
            )->fetchColumn();
            $no = $prefix . sprintf('%04d', $last + 1);
            $id = $this->db->insert('subcontract_orders', $header + ['wo_no' => $no, 'status' => 'draft', 'created_by' => $userId ?: null]);
            $this->writeLines($id, $lines);
            AuditLog::record('create_subcontract_order', 'subcontract_order', $id, "{$no}: " . self::PROCESSES[$header['process']] . ", {$header['order_qty']} pcs at {$header['currency']} {$header['rate']}");
            return $id;
        });
    }

    public function update(int $id, array $in, int $userId): void
    {
        $w = $this->mustFind($id);
        if ($w['status'] !== 'draft') {
            throw new SubcontractException("{$w['wo_no']} is " . self::statusLabel($w['status']) . ': only a draft can be edited.');
        }
        [$header, $lines] = $this->validated($in, $id);
        $this->transaction(function () use ($id, $w, $header, $lines) {
            $this->db->update('subcontract_orders', $header, ['wo_id' => $id]);
            $this->db->delete('subcontract_order_lines', ['wo_id' => $id]);
            $this->writeLines($id, $lines);
            AuditLog::record('update_subcontract_order', 'subcontract_order', $id, "{$w['wo_no']}: {$header['order_qty']} pcs at {$header['currency']} {$header['rate']}");
        });
    }

    public function delete(int $id): string
    {
        $w = $this->mustFind($id);
        if ($w['status'] !== 'draft') {
            throw new SubcontractException("{$w['wo_no']} is " . self::statusLabel($w['status']) . ': only a draft can be deleted (cancel it instead).');
        }
        $this->transaction(function () use ($id, $w) {
            $this->db->delete('subcontract_order_lines', ['wo_id' => $id]);
            $this->db->delete('subcontract_orders', ['wo_id' => $id]);
            AuditLog::record('delete_subcontract_order', 'subcontract_order', $id, "{$w['wo_no']} (draft) deleted");
        });
        return (string) $w['wo_no'];
    }

    public function approve(int $id, int $userId): void
    {
        $w = $this->mustFind($id);
        if ($w['status'] !== 'draft') {
            throw new SubcontractException("{$w['wo_no']} is " . self::statusLabel($w['status']) . ': only a draft can be approved.');
        }
        $this->db->update('subcontract_orders', ['status' => 'approved', 'approved_by' => $userId ?: null, 'approved_at' => $this->now()], ['wo_id' => $id]);
        AuditLog::record('approve_subcontract_order', 'subcontract_order', $id, "{$w['wo_no']} approved for {$w['vendor_name']}");
    }

    /** Cancels a draft or approved work order nothing has been issued against. */
    public function cancel(int $id, string $reason, int $userId): void
    {
        $w = $this->mustFind($id);
        if (!in_array($w['status'], ['draft', 'approved'], true) || $w['issued_qty'] > 0) {
            throw new SubcontractException("{$w['wo_no']} is " . self::statusLabel($w['status']) . ': only a work order nothing has been issued against can be cancelled.');
        }
        $reason = mb_substr(trim($reason), 0, 255);
        if ($reason === '') {
            throw new SubcontractException('Give the reason for cancelling.');
        }
        $this->db->update('subcontract_orders', [
            'status' => 'cancelled', 'cancelled_by' => $userId ?: null, 'cancelled_at' => $this->now(), 'cancel_reason' => $reason,
        ], ['wo_id' => $id]);
        AuditLog::record('cancel_subcontract_order', 'subcontract_order', $id, "{$w['wo_no']} cancelled: {$reason}");
    }

    /**
     * Closes a work order short: nothing may still be at the subcontractor. The
     * pieces never sent stay unprocessed (the note says why).
     */
    public function close(int $id, string $note, int $userId): void
    {
        $w = $this->mustFind($id);
        if (!in_array($w['status'], ['approved', 'in_process'], true)) {
            throw new SubcontractException("{$w['wo_no']} is " . self::statusLabel($w['status']) . ': only an approved or in-process work order can be closed.');
        }
        if ($w['issued_qty'] === 0) {
            throw new SubcontractException("Nothing has been issued on {$w['wo_no']}: cancel it instead of closing it.");
        }
        if ($w['at_vendor'] > 0) {
            throw new SubcontractException("{$w['at_vendor']} pcs are still at {$w['vendor_name']}: receive them (good or rejected) before closing.");
        }
        $note = mb_substr(trim($note), 0, 255);
        if ($note === '') {
            throw new SubcontractException('Say why the work order is closed before all its pieces were processed.');
        }
        $this->db->update('subcontract_orders', [
            'status' => 'completed', 'closed_by' => $userId ?: null, 'closed_at' => $this->now(), 'close_note' => $note,
        ], ['wo_id' => $id]);
        AuditLog::record('close_subcontract_order', 'subcontract_order', $id, "{$w['wo_no']} closed at {$w['good_qty']} good / {$w['order_qty']}: {$note}");
    }

    /**
     * Sends pieces to the subcontractor. $in: challan_date, vehicle_no, carrier,
     * remarks, qty[line_id]. Returns the challan id.
     */
    public function issue(int $id, array $in, int $userId): int
    {
        $w = $this->mustFind($id);
        if (!in_array($w['status'], ['approved', 'in_process'], true)) {
            throw new SubcontractException("{$w['wo_no']} is " . self::statusLabel($w['status']) . ': pieces are issued against an approved work order.');
        }
        $date = $this->checkedDate((string) ($in['challan_date'] ?? ''), $w['wo_date'], 'work order');
        return $this->transaction(function () use ($id, $w, $in, $date, $userId) {
            $lines = $this->lockedLines($id);
            $moves = [];
            foreach ((array) ($in['qty'] ?? []) as $lineId => $q) {
                $q = $this->wholeQty($q);
                if ($q === 0) {
                    continue;
                }
                $l = $lines[(int) $lineId] ?? throw new SubcontractException('A quantity was entered for a line that is not on this work order.');
                $left = (int) $l['qty'] - (int) $l['issued_qty'];
                if ($q > $left) {
                    throw new SubcontractException($this->lineName($l) . ": only {$left} pcs are left to issue.");
                }
                $moves[(int) $lineId] = $q;
            }
            if (!$moves) {
                throw new SubcontractException('Enter how many pieces go out on at least one line.');
            }
            $prefix = 'SCI-' . substr($date, 0, 4) . '-';
            $last = (int) $this->db->query(
                "SELECT MAX(CAST(SUBSTRING(challan_no, ?) AS UNSIGNED)) FROM subcontract_challans WHERE direction = 'issue' AND challan_no LIKE ? FOR UPDATE",
                [strlen($prefix) + 1, $prefix . '%']
            )->fetchColumn();
            $no = $prefix . sprintf('%05d', $last + 1);
            $cid = $this->db->insert('subcontract_challans', [
                'wo_id' => $id, 'direction' => 'issue', 'challan_no' => $no, 'challan_date' => $date,
                'vehicle_no' => $this->text($in['vehicle_no'] ?? '', 30), 'carrier' => $this->text($in['carrier'] ?? '', 100),
                'remarks' => $this->text($in['remarks'] ?? '', 255), 'created_by' => $userId ?: null,
            ]);
            foreach ($moves as $lineId => $q) {
                $this->db->insert('subcontract_challan_lines', ['challan_id' => $cid, 'line_id' => $lineId, 'qty' => $q, 'reject_qty' => 0]);
                $this->db->query('UPDATE subcontract_order_lines SET issued_qty = issued_qty + ? WHERE line_id = ?', [$q, $lineId]);
            }
            if ($w['status'] === 'approved') {
                $this->db->update('subcontract_orders', ['status' => 'in_process'], ['wo_id' => $id]);
            }
            AuditLog::record('issue_subcontract', 'subcontract_order', $id, "{$w['wo_no']}: challan {$no}, " . array_sum($moves) . " pcs to {$w['vendor_name']}");
            return $cid;
        });
    }

    /**
     * Records pieces back from the subcontractor. $in: challan_date, challan_no
     * (theirs), remarks, good[line_id], reject[line_id]. Returns the challan id.
     */
    public function receive(int $id, array $in, int $userId): int
    {
        $w = $this->mustFind($id);
        if ($w['status'] !== 'in_process') {
            throw new SubcontractException("{$w['wo_no']} is " . self::statusLabel($w['status']) . ': pieces are received while the work order is in process.');
        }
        $firstIssue = (string) $this->db->query("SELECT MIN(challan_date) FROM subcontract_challans WHERE wo_id = ? AND direction = 'issue'", [$id])->fetchColumn();
        $date = $this->checkedDate((string) ($in['challan_date'] ?? ''), $firstIssue ?: $w['wo_date'], 'first issue');
        return $this->transaction(function () use ($id, $w, $in, $date, $userId) {
            $lines = $this->lockedLines($id);
            $moves = [];
            $ids = array_unique(array_merge(array_keys((array) ($in['good'] ?? [])), array_keys((array) ($in['reject'] ?? []))));
            foreach ($ids as $lineId) {
                $good = $this->wholeQty($in['good'][$lineId] ?? 0);
                $rej = $this->wholeQty($in['reject'][$lineId] ?? 0);
                if ($good + $rej === 0) {
                    continue;
                }
                $l = $lines[(int) $lineId] ?? throw new SubcontractException('A quantity was entered for a line that is not on this work order.');
                $out = (int) $l['issued_qty'] - (int) $l['good_qty'] - (int) $l['reject_qty'];
                if ($good + $rej > $out) {
                    throw new SubcontractException($this->lineName($l) . ": only {$out} pcs are at the subcontractor.");
                }
                $moves[(int) $lineId] = [$good, $rej];
            }
            if (!$moves) {
                throw new SubcontractException('Enter the good or rejected pieces received on at least one line.');
            }
            $cid = $this->db->insert('subcontract_challans', [
                'wo_id' => $id, 'direction' => 'receive', 'challan_no' => $this->text($in['challan_no'] ?? '', 60),
                'challan_date' => $date, 'vehicle_no' => $this->text($in['vehicle_no'] ?? '', 30),
                'remarks' => $this->text($in['remarks'] ?? '', 255), 'created_by' => $userId ?: null,
            ]);
            foreach ($moves as $lineId => [$good, $rej]) {
                $this->db->insert('subcontract_challan_lines', ['challan_id' => $cid, 'line_id' => $lineId, 'qty' => $good, 'reject_qty' => $rej]);
                $this->db->query('UPDATE subcontract_order_lines SET good_qty = good_qty + ?, reject_qty = reject_qty + ? WHERE line_id = ?', [$good, $rej, $lineId]);
            }
            $open = (int) $this->db->query('SELECT COUNT(*) FROM subcontract_order_lines WHERE wo_id = ? AND good_qty + reject_qty < qty', [$id])->fetchColumn();
            if ($open === 0) {
                $this->db->update('subcontract_orders', ['status' => 'completed', 'closed_at' => $this->now()], ['wo_id' => $id]);
            }
            $good = array_sum(array_column($moves, 0));
            $rej = array_sum(array_column($moves, 1));
            AuditLog::record('receive_subcontract', 'subcontract_order', $id, "{$w['wo_no']}: {$good} good, {$rej} rejected from {$w['vendor_name']}" . ($open === 0 ? ' (completed)' : ''));
            return $cid;
        });
    }

    /**
     * Records the subcontractor's bill for some receive challans and posts the payable.
     * $in: bill_no, bill_date, due_date (blank: +30 days), rate (non-base currency),
     * challan_ids[], remarks. Returns the bill id.
     */
    public function createBill(int $woId, array $in, int $userId): int
    {
        $w = $this->mustFind($woId);
        $no = mb_substr(trim((string) ($in['bill_no'] ?? '')), 0, 50);
        if ($no === '') {
            throw new SubcontractException("Enter the subcontractor's invoice number.");
        }
        $date = (string) ($in['bill_date'] ?? '');
        if (!$this->validDate($date) || $date > $this->today()) {
            throw new SubcontractException('Enter the bill date (today or earlier).');
        }
        $due = trim((string) ($in['due_date'] ?? '')) ?: date('Y-m-d', strtotime($date . ' +30 days'));
        if (!$this->validDate($due) || $due < $date) {
            throw new SubcontractException('The due date must be on or after the bill date.');
        }
        $open = array_column($this->unbilled($woId), null, 'challan_id');
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($in['challan_ids'] ?? [])))));
        if (!$ids) {
            throw new SubcontractException('Tick the receive challans the bill is for.');
        }
        $amount = 0.0;
        $qty = 0;
        foreach ($ids as $cid) {
            if (!isset($open[$cid])) {
                throw new SubcontractException('A ticked challan is not an unbilled receipt of this work order.');
            }
            $amount += (float) $open[$cid]['value'];
            $qty += (int) $open[$cid]['good_qty'];
        }
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new SubcontractException('The ticked challans have no value: the work order has no rate.');
        }
        if ($w['currency'] === $this->baseCurrency()) {
            $rate = 1.0;
        } else {
            $rate = trim((string) ($in['rate'] ?? '')) === '' ? $this->tableRate((string) $w['currency']) : round((float) $in['rate'], 6);
            if (!$rate || $rate <= 0) {
                throw new SubcontractException("Enter the exchange rate: how much {$this->baseCurrency()} one {$w['currency']} is.");
            }
        }
        $base = round($amount * $rate, 2);
        $debit = (int) $this->db->query("SELECT account_id FROM chart_of_accounts WHERE account_code = '5200' AND status = 'active'")->fetchColumn();
        if (!$debit) {
            throw new SubcontractException('The chart of accounts has no active account 5200 for subcontract charges (run database/migrate_subcontracting.php).');
        }
        $remarks = $this->text($in['remarks'] ?? '', 255);

        return $this->transaction(function () use ($w, $no, $date, $due, $amount, $qty, $rate, $base, $debit, $ids, $remarks, $userId) {
            try {
                $payable = $this->subledger->recordPayable([
                    'vendor_id' => $w['vendor_id'], 'bill_number' => $no, 'amount' => $base, 'bill_date' => $date, 'due_date' => $due,
                    'expense_account_id' => $debit,
                    'notes' => "Subcontract {$w['wo_no']} ({$w['po_number']}): {$qty} pcs " . self::PROCESSES[$w['process']]
                        . ($rate != 1.0 ? ", {$w['currency']} " . number_format($amount, 2) . " at {$rate}" : ''),
                ], $userId);
            } catch (FinanceException $e) {
                throw new SubcontractException($e->getMessage());
            }
            $id = $this->db->insert('subcontract_bills', [
                'wo_id' => $w['wo_id'], 'bill_no' => $no, 'bill_date' => $date, 'due_date' => $due, 'good_qty' => $qty,
                'amount' => $amount, 'rate' => $rate, 'base_amount' => $base, 'debit_account_id' => $debit,
                'payable_id' => $payable, 'status' => 'open', 'remarks' => $remarks, 'created_by' => $userId ?: null,
            ]);
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $this->db->query("UPDATE subcontract_challans SET bill_id = ? WHERE bill_id IS NULL AND direction = 'receive' AND challan_id IN ({$marks})", array_merge([$id], $ids));
            AuditLog::record('subcontract_bill', 'subcontract_order', (int) $w['wo_id'], "{$w['wo_no']}: bill {$no} from {$w['vendor_name']}, {$qty} pcs, {$w['currency']} " . number_format($amount, 2));
            return $id;
        });
    }

    /** Cancels a bill nothing was paid against: a Debit Note reverses it and its challans can be billed again. Returns the work order id. */
    public function cancelBill(int $billId, string $reason, int $userId): int
    {
        $bill = $this->db->query('SELECT sb.*, w.wo_no FROM subcontract_bills sb JOIN subcontract_orders w ON w.wo_id = sb.wo_id WHERE sb.bill_id = ?', [$billId])->fetch(\PDO::FETCH_ASSOC);
        if (!$bill) {
            throw new SubcontractException('Bill not found.');
        }
        if ($bill['status'] === 'cancelled') {
            throw new SubcontractException("Bill {$bill['bill_no']} is already cancelled.");
        }
        $reason = mb_substr(trim($reason), 0, 255);
        if ($reason === '') {
            throw new SubcontractException('Give the reason for cancelling.');
        }
        $this->transaction(function () use ($bill, $reason, $userId) {
            try {
                $this->subledger->cancelPayable((int) $bill['payable_id'], $this->today(), "subcontract {$bill['wo_no']}: {$reason}", $userId);
            } catch (FinanceException $e) {
                throw new SubcontractException($e->getMessage());
            }
            $this->db->update('subcontract_bills', [
                'status' => 'cancelled', 'cancel_reason' => $reason, 'cancelled_at' => $this->now(), 'payable_id' => null,
            ], ['bill_id' => $bill['bill_id']]);
            $this->db->query('UPDATE subcontract_challans SET bill_id = NULL WHERE bill_id = ?', [$bill['bill_id']]);
            AuditLog::record('cancel_subcontract_bill', 'subcontract_order', (int) $bill['wo_id'], "{$bill['wo_no']}: bill {$bill['bill_no']} cancelled: {$reason}");
        });
        return (int) $bill['wo_id'];
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /** @return array{0: array, 1: array} the header row and the lines to write */
    private function validated(array $in, int $exceptWoId): array
    {
        $process = (string) ($in['process'] ?? '');
        if (!isset(self::PROCESSES[$process])) {
            throw new SubcontractException('Choose the process.');
        }
        $vendorId = (int) ($in['vendor_id'] ?? 0);
        if (!$this->db->query("SELECT 1 FROM vendors WHERE vendor_id = ? AND status = 'active'", [$vendorId])->fetchColumn()) {
            throw new SubcontractException('Choose an active subcontractor.');
        }
        $poId = (int) ($in['po_id'] ?? 0);
        $order = $this->orders->find($poId);
        if (!$order) {
            throw new SubcontractException('Choose the production order.');
        }
        if (!OrderInfo::isOpen($order)) {
            throw new SubcontractException("Order {$order['po_number']} is {$order['status']}: no new work can be placed on it.");
        }
        $date = (string) ($in['wo_date'] ?? '');
        if (!$this->validDate($date)) {
            throw new SubcontractException('Enter the work order date.');
        }
        $returnBy = trim((string) ($in['return_by'] ?? ''));
        if ($returnBy !== '' && (!$this->validDate($returnBy) || $returnBy < $date)) {
            throw new SubcontractException('The return date must be on or after the work order date.');
        }
        $currency = strtoupper(trim((string) ($in['currency'] ?? '')));
        if (!in_array($currency, $this->currencies(), true)) {
            throw new SubcontractException('Choose the currency of the rate.');
        }
        $rate = round((float) ($in['rate'] ?? 0), 4);
        if ($rate <= 0) {
            throw new SubcontractException('Enter the rate per piece (above zero).');
        }
        $allowance = round((float) ($in['reject_allowance_pct'] ?? 0), 2);
        if ($allowance < 0 || $allowance > 100) {
            throw new SubcontractException('The reject allowance is a percentage between 0 and 100.');
        }

        $room = [];
        foreach ($this->proposal($poId, $process, $exceptWoId) as $p) {
            $room[OrderInfo::key($p['color'], $p['size'])] = $p;
        }
        $colors = (array) ($in['line_color'] ?? []);
        $sizes = (array) ($in['line_size'] ?? []);
        $lines = [];
        foreach ((array) ($in['line_qty'] ?? []) as $i => $q) {
            $q = $this->wholeQty($q);
            if ($q === 0) {
                continue;
            }
            $color = trim((string) ($colors[$i] ?? '')) ?: null;
            $size = trim((string) ($sizes[$i] ?? '')) ?: null;
            $k = OrderInfo::key($color, $size);
            $p = $room[$k] ?? throw new SubcontractException('Colour ' . ($color ?? 'all') . ' / size ' . ($size ?? 'all') . " is not on order {$order['po_number']}.");
            if (isset($lines[$k])) {
                throw new SubcontractException('Colour ' . ($color ?? 'all') . ' / size ' . ($size ?? 'all') . ' is entered twice.');
            }
            if ($q > $p['balance']) {
                throw new SubcontractException('Colour ' . ($color ?? 'all') . ' / size ' . ($size ?? 'all') . ": only {$p['balance']} pcs are not yet on a " . strtolower(self::PROCESSES[$process]) . ' work order.');
            }
            $lines[$k] = ['color' => $p['color'], 'size' => $p['size'], 'qty' => $q];
        }
        if (!$lines) {
            throw new SubcontractException('Enter the pieces to send on at least one colour / size.');
        }
        $qty = array_sum(array_column($lines, 'qty'));
        return [[
            'process' => $process,
            'process_details' => $this->text($in['process_details'] ?? '', 255),
            'vendor_id' => $vendorId,
            'po_id' => $poId,
            'style_id' => $order['style_id'] ?: null,
            'buyer_id' => $order['buyer_id'] ?: null,
            'wo_date' => $date,
            'return_by' => $returnBy ?: null,
            'currency' => $currency,
            'rate' => $rate,
            'reject_allowance_pct' => $allowance,
            'order_qty' => $qty,
            'amount' => round($qty * $rate, 2),
            'remarks' => mb_substr(trim((string) ($in['remarks'] ?? '')), 0, 2000) ?: null,
        ], array_values($lines)];
    }

    private function writeLines(int $woId, array $lines): void
    {
        foreach ($lines as $l) {
            $this->db->insert('subcontract_order_lines', ['wo_id' => $woId] + $l);
        }
    }

    /** The work order's lines, locked for this transaction, keyed by line id. */
    private function lockedLines(int $woId): array
    {
        $rows = $this->db->query('SELECT * FROM subcontract_order_lines WHERE wo_id = ? FOR UPDATE', [$woId])->fetchAll(\PDO::FETCH_ASSOC);
        return array_column($rows, null, 'line_id');
    }

    private function mustFind(int $id): array
    {
        return $this->find($id) ?? throw new SubcontractException('Work order not found.');
    }

    private function checkedDate(string $date, string $notBefore, string $what): string
    {
        if (!$this->validDate($date)) {
            throw new SubcontractException('Enter the challan date.');
        }
        if ($date < $notBefore) {
            throw new SubcontractException("The challan date cannot be before the {$what} ({$notBefore}).");
        }
        if ($date > $this->today()) {
            throw new SubcontractException('The challan date cannot be in the future.');
        }
        return $date;
    }

    private function wholeQty(mixed $q): int
    {
        $q = trim((string) $q);
        if ($q === '') {
            return 0;
        }
        if (!preg_match('/^\d+$/', $q)) {
            throw new SubcontractException('Quantities are whole pieces (0 or more).');
        }
        return (int) $q;
    }

    private function lineName(array $l): string
    {
        return 'Colour ' . ($l['color'] ?: 'all') . ' / size ' . ($l['size'] ?: 'all');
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
