<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Services\AuditLog;
use App\Services\Finance\FinanceException;
use App\Services\Finance\PostingService;
use App\Services\Finance\SubledgerService;
use Core\Database;

/**
 * Goods receipts (GRNs) and the supplier bills matched to them.
 *
 * Receiving
 *   A GRN receives a supplier's goods into a warehouse, optionally against a
 *   procurement purchase order. Against a PO the supplier must be the PO's,
 *   every item must be on it, no more than is still open on it may be
 *   received, and at the PO's price (blank = the PO price). The PO lines'
 *   received quantities follow, and the PO becomes "received" once every
 *   line is.
 *
 *   Without QC the goods go into stock at once; with QC the GRN waits as
 *   "pending QC" until inspected: accepted pieces go into stock, rejected
 *   ones go back to the supplier (and are open on the PO again).
 *
 * Ledger
 *   Goods accepted into stock are posted at once, before any invoice:
 *     Journal  Dr inventory (by item type)   Cr 2050 Goods Received Not Invoiced
 *   Item type -> account: fabric 1200; trims, accessories and other raw
 *   material 1210; chemicals 6050 and spare parts / general store 6030
 *   (consumables, expensed on receipt).
 *
 * Supplier bills (Finance > Supplier Bills from GRNs)
 *   The supplier's invoice is matched to one or more of their GRNs not billed
 *   before. It becomes a payable that clears the accrual:
 *     Journal  Dr 2050 GRNI  Cr 2000 supplier payables   (the invoice amount)
 *   A difference between the invoice and the GRNs' value goes to 5300
 *   Purchase Price Variance, so GRNI is cleared at exactly what was posted;
 *   a difference over the tolerance (setting grn_bill_variance_pct, 2%) is
 *   refused. A bill nothing was paid against can be cancelled (Debit Note,
 *   variance reversed) and its GRNs billed again.
 *
 * Purchase returns (App\Services\Procurement\PurchaseReturnService) take
 * goods off an accepted GRN: its billable value is what was posted less the
 * value returned (grn.returned_value).
 *
 * Amounts are in the base currency.
 */
final class GrnService
{
    private const EPS = 0.005;

    public function __construct(
        private Database $db,
        private StockLedger $ledger,
        private PostingService $posting,
        private SubledgerService $subledger,
    ) {
    }

    // ------------------------------------------------------------------
    // Receiving
    // ------------------------------------------------------------------

    /**
     * Records a goods receipt. $in: po_id, vendor_id, warehouse_id, received_date,
     * remarks, qc_required ('yes' | 'no'), items[n][item_id|quantity|unit_price].
     * Returns the GRN id.
     */
    public function create(array $in, int $userId): int
    {
        $warehouseId = (int) ($in['warehouse_id'] ?? 0);
        if ($warehouseId <= 0 || !$this->db->query('SELECT 1 FROM warehouses WHERE warehouse_id = ?', [$warehouseId])->fetchColumn()) {
            throw new GrnException('Choose the warehouse the goods go into.');
        }
        $date = (string) ($in['received_date'] ?? '');
        if (!$this->validDate($date) || $date > $this->today()) {
            throw new GrnException('Enter the date received (today or earlier).');
        }
        $qc = ($in['qc_required'] ?? 'no') === 'yes';

        $lines = [];
        foreach ((array) ($in['items'] ?? []) as $row) {
            $itemId = (int) ($row['item_id'] ?? 0);
            $qtyRaw = trim((string) ($row['quantity'] ?? ''));
            if ($itemId <= 0 && $qtyRaw === '') {
                continue; // the blank template row
            }
            if (!is_numeric($qtyRaw) || round((float) $qtyRaw, 2) <= 0) {
                throw new GrnException('Enter a quantity above zero for every item.');
            }
            $item = $this->db->query("SELECT item_id, item_code, item_name, item_type, category FROM items WHERE item_id = ? AND status = 'active'", [$itemId])->fetch(\PDO::FETCH_ASSOC);
            if (!$item) {
                throw new GrnException('Choose an active item from the item master for every line.');
            }
            $priceRaw = trim((string) ($row['unit_price'] ?? ''));
            if ($priceRaw !== '' && (!is_numeric($priceRaw) || (float) $priceRaw < 0)) {
                throw new GrnException("The unit cost of {$item['item_code']} must be a number, 0 or more.");
            }
            $lines[] = ['item' => $item, 'quantity' => round((float) $qtyRaw, 2), 'unit_price' => $priceRaw === '' ? null : round((float) $priceRaw, 2)];
        }
        if (!$lines) {
            throw new GrnException('Add at least one item with a quantity.');
        }

        return $this->transaction(function () use ($in, $userId, $warehouseId, $date, $qc, $lines) {
            $poId = (int) ($in['po_id'] ?? 0);
            $vendorId = (int) ($in['vendor_id'] ?? 0);
            $poLines = [];
            if ($poId) {
                $po = $this->db->query('SELECT * FROM purchase_orders WHERE po_id = ? FOR UPDATE', [$poId])->fetch(\PDO::FETCH_ASSOC)
                    ?: throw new GrnException('The purchase order chosen does not exist.');
                if (!in_array($po['status'], ['sent', 'confirmed'], true)) {
                    throw new GrnException("Purchase order {$po['po_number']} is " . ($po['status'] === 'sent' ? 'submitted' : $po['status'])
                        . ': goods are received against a submitted or confirmed purchase order.');
                }
                if ($vendorId && $vendorId !== (int) $po['vendor_id']) {
                    throw new GrnException("Purchase order {$po['po_number']} is with another supplier.");
                }
                $vendorId = (int) $po['vendor_id'];
                $poLines = $this->db->query('SELECT * FROM po_lines WHERE po_id = ? AND status != \'cancelled\' ORDER BY po_line_id FOR UPDATE', [$poId])->fetchAll(\PDO::FETCH_ASSOC);
            }
            if (!$this->db->query("SELECT 1 FROM vendors WHERE vendor_id = ? AND status = 'active'", [$vendorId])->fetchColumn()) {
                throw new GrnException('Choose an active supplier.');
            }

            // Against a PO with lines: items on it, within what is open, at its price
            if ($poLines) {
                $open = [];
                foreach ($poLines as $pl) {
                    $i = (int) $pl['item_id'];
                    $open[$i]['qty'] = ($open[$i]['qty'] ?? 0) + (float) $pl['quantity_ordered'] - (float) $pl['received_quantity'];
                    $open[$i]['price'] ??= round((float) $pl['unit_price'], 2);
                }
                $want = [];
                foreach ($lines as &$l) {
                    $i = (int) $l['item']['item_id'];
                    if (!isset($open[$i])) {
                        throw new GrnException("{$l['item']['item_code']} is not on purchase order {$po['po_number']}.");
                    }
                    $l['unit_price'] ??= $open[$i]['price'];
                    if (abs($l['unit_price'] - $open[$i]['price']) > self::EPS) {
                        throw new GrnException("{$l['item']['item_code']} is on {$po['po_number']} at " . number_format($open[$i]['price'], 2)
                            . ', not ' . number_format($l['unit_price'], 2) . '. Receive at the PO price, or amend the purchase order first.');
                    }
                    $want[$i] = ($want[$i] ?? 0) + $l['quantity'];
                }
                unset($l);
                foreach ($want as $i => $q) {
                    if ($q > $open[$i]['qty'] + self::EPS) {
                        $code = (string) $this->db->query('SELECT item_code FROM items WHERE item_id = ?', [$i])->fetchColumn();
                        throw new GrnException("Only " . $this->num(max(0, $open[$i]['qty'])) . " of {$code} is still open on {$po['po_number']}.");
                    }
                }
            }
            foreach ($lines as &$l) {
                $l['unit_price'] ??= 0.0;
            }
            unset($l);

            $prefix = 'GRN-' . str_replace('-', '', $date) . '-';
            $last = (int) $this->db->query(
                'SELECT MAX(CAST(SUBSTRING(grn_number, ?) AS UNSIGNED)) FROM grn WHERE grn_number LIKE ? FOR UPDATE',
                [strlen($prefix) + 1, $prefix . '%']
            )->fetchColumn();
            $no = $prefix . sprintf('%04d', $last + 1);
            $grnId = $this->db->insert('grn', [
                'grn_number' => $no, 'po_id' => $poId ?: null, 'vendor_id' => $vendorId, 'warehouse_id' => $warehouseId,
                'received_date' => $date, 'received_by' => $userId ?: null,
                'total_amount' => round(array_sum(array_map(fn ($l) => $l['quantity'] * $l['unit_price'], $lines)), 2),
                'status' => $qc ? 'pending_qc' : 'approved',
                'remarks' => mb_substr(trim((string) ($in['remarks'] ?? '')), 0, 1000),
            ]);
            $accepted = [];
            foreach ($lines as $l) {
                $lineId = $this->db->insert('grn_lines', [
                    'grn_id' => $grnId, 'item_id' => $l['item']['item_id'],
                    'quantity_received' => $l['quantity'], 'quantity_accepted' => $qc ? 0 : $l['quantity'], 'quantity_rejected' => 0,
                    'unit_price' => $l['unit_price'], 'total_price' => round($l['quantity'] * $l['unit_price'], 2),
                    'status' => $qc ? 'pending' : 'inspected',
                ]);
                if (!$qc) {
                    $accepted[$lineId] = $l['quantity'];
                }
            }
            if ($poId) {
                $this->adjustPoReceipt($poId, array_map(fn ($l) => [(int) $l['item']['item_id'], $l['quantity']], $lines));
            }
            if ($accepted) {
                $this->accept($grnId, $accepted, $userId);
            }
            AuditLog::record('create_grn', 'grn', $grnId, "{$no}: " . count($lines) . ' line(s)' . ($qc ? ', waiting for QC' : ', into stock'));
            return $grnId;
        });
    }

    /**
     * Records the QC result of a GRN waiting for inspection. $in: accepted[line_id],
     * rejected[line_id] (together the quantity received), inspection_notes.
     */
    public function inspect(int $grnId, array $in, int $userId): void
    {
        $g = $this->find($grnId) ?? throw new GrnException('GRN not found.');
        if ($g['status'] !== 'pending_qc') {
            throw new GrnException("{$g['grn_number']} is not waiting for inspection.");
        }
        $notes = mb_substr(trim((string) ($in['inspection_notes'] ?? '')), 0, 1000) ?: null;
        $this->transaction(function () use ($g, $grnId, $in, $notes, $userId) {
            $accepted = [];
            $rejectedByItem = [];
            foreach ($g['lines'] as $l) {
                $id = (int) $l['grn_line_id'];
                $acc = $this->qty($in['accepted'][$id] ?? '', 'Accepted');
                $rej = $this->qty($in['rejected'][$id] ?? '', 'Rejected');
                if (abs($acc + $rej - (float) $l['quantity_received']) > self::EPS) {
                    throw new GrnException("{$l['item_code']}: accepted and rejected must add up to the " . $this->num((float) $l['quantity_received']) . ' received.');
                }
                $this->db->update('grn_lines', [
                    'quantity_accepted' => $acc, 'quantity_rejected' => $rej,
                    'status' => $acc > 0 ? 'inspected' : 'rejected', 'inspection_notes' => $notes,
                ], ['grn_line_id' => $id]);
                if ($acc > 0) {
                    $accepted[$id] = $acc;
                }
                if ($rej > 0) {
                    $rejectedByItem[] = [(int) $l['item_id'], -$rej];
                }
            }
            $this->db->update('grn', [
                'status' => $accepted ? 'approved' : 'rejected', 'comments' => $notes,
                'total_amount' => round(array_sum(array_map(fn ($l) => (float) $l['unit_price'] * ($accepted[(int) $l['grn_line_id']] ?? 0), $g['lines'])), 2),
            ], ['grn_id' => $grnId]);
            if ($g['po_id'] && $rejectedByItem) {
                // Rejected goods go back: open on the purchase order again
                $this->adjustPoReceipt((int) $g['po_id'], $rejectedByItem);
            }
            if ($accepted) {
                $this->accept($grnId, $accepted, $userId);
            }
            AuditLog::record('inspect_grn', 'grn', $grnId, "{$g['grn_number']} inspected: " . ($accepted ? count($accepted) . ' line(s) accepted' : 'all rejected'));
        });
    }

    /** Puts accepted quantities into stock and posts their value: Dr inventory, Cr GRNI. */
    private function accept(int $grnId, array $acceptedByLine, int $userId): void
    {
        $g = $this->find($grnId);
        $location = $this->ledger->locationForWarehouse((int) $g['warehouse_id']);
        $byAccount = [];
        foreach ($g['lines'] as $l) {
            $q = $acceptedByLine[(int) $l['grn_line_id']] ?? 0;
            if ($q <= 0) {
                continue;
            }
            $this->ledger->move((int) $l['item_id'], $location, $q, 'in', [
                'reference_type' => 'purchase', 'reference_id' => $grnId, 'reference_no' => $g['grn_number'],
                'unit_cost' => (float) $l['unit_price'], 'remarks' => 'GRN receipt' . ($g['po_number'] ? ' against ' . $g['po_number'] : ''),
            ]);
            $account = $this->inventoryAccount($l);
            $this->db->update('grn_lines', ['inventory_account_id' => $account], ['grn_line_id' => $l['grn_line_id']]);
            $byAccount[$account] = ($byAccount[$account] ?? 0) + round($q * (float) $l['unit_price'], 2);
        }
        $grni = $this->account('2050');
        $total = 0.0;
        foreach ($byAccount as $account => $value) {
            if ($value <= 0) {
                continue; // free goods: nothing owed
            }
            try {
                $this->posting->createVoucher([
                    'type' => 'Journal', 'date' => $g['received_date'], 'debit_account_id' => $account, 'credit_account_id' => $grni,
                    'amount' => $value, 'description' => "GRN {$g['grn_number']} - {$g['vendor_name']}: received, not invoiced", 'status' => 'posted',
                ], $userId);
            } catch (FinanceException $e) {
                throw new GrnException($e->getMessage());
            }
            $total += $value;
        }
        $this->db->update('grn', ['posted_value' => round($total, 2), 'posted_at' => $this->db->query('SELECT NOW()')->fetchColumn()], ['grn_id' => $grnId]);
    }

    /**
     * Adds received quantities to a PO's lines ($moves: [[item_id, qty], ...];
     * a negative qty takes it back), keeps line and PO statuses in step.
     */
    public function adjustPoReceipt(int $poId, array $moves): void
    {
        $lines = $this->db->query("SELECT * FROM po_lines WHERE po_id = ? AND status != 'cancelled' ORDER BY po_line_id FOR UPDATE", [$poId])->fetchAll(\PDO::FETCH_ASSOC);
        if (!$lines) {
            return;
        }
        foreach ($moves as [$itemId, $qty]) {
            foreach ($lines as &$pl) {
                if ((int) $pl['item_id'] !== $itemId || abs($qty) < self::EPS) {
                    continue;
                }
                $have = (float) $pl['received_quantity'];
                // Receipts fill lines in order; returns empty them from the last filled
                $take = $qty > 0 ? min($qty, max(0, (float) $pl['quantity_ordered'] - $have)) : max($qty, -$have);
                if (abs($take) < self::EPS) {
                    continue;
                }
                $pl['received_quantity'] = $have + $take;
                $qty -= $take;
            }
            unset($pl);
            if ($qty > self::EPS) {
                // More than every line holds (create() refuses that): kept on the item's last line so nothing is lost
                $last = array_key_last(array_filter($lines, fn ($pl) => (int) $pl['item_id'] === $itemId));
                if ($last !== null) {
                    $lines[$last]['received_quantity'] = (float) $lines[$last]['received_quantity'] + $qty;
                }
            }
        }
        $all = true;
        foreach ($lines as $pl) {
            $r = round((float) $pl['received_quantity'], 2);
            $status = $r + self::EPS >= (float) $pl['quantity_ordered'] ? 'received' : ($r > 0 ? 'partial' : 'pending');
            $all = $all && $status === 'received';
            $this->db->update('po_lines', ['received_quantity' => $r, 'quantity_received' => $r, 'status' => $status], ['po_line_id' => $pl['po_line_id']]);
        }
        $po = (string) $this->db->query('SELECT status FROM purchase_orders WHERE po_id = ?', [$poId])->fetchColumn();
        if ($all && $po !== 'received') {
            $this->db->update('purchase_orders', ['status' => 'received'], ['po_id' => $poId]);
        } elseif (!$all && $po === 'received') {
            $this->db->update('purchase_orders', ['status' => 'confirmed'], ['po_id' => $poId]);
        }
    }

    /** The account a line's value is posted to, by its item's type (see the class comment). */
    public function inventoryAccount(array $line): int
    {
        $type = strtolower(trim((string) ($line['item_type'] ?? '')));
        $category = strtolower(trim((string) ($line['category'] ?? '')));
        $code = match (true) {
            $type === 'fabric' || str_contains($category, 'fabric') => '1200',
            $type === 'chemical' || str_contains($category, 'chemical') => '6050',
            in_array($type, ['spare parts', 'general store'], true) || str_contains($category, 'spare') => '6030',
            default => '1210',
        };
        return $this->account($code);
    }

    // ------------------------------------------------------------------
    // Reading
    // ------------------------------------------------------------------

    public function find(int $grnId): ?array
    {
        $g = $this->db->query(
            "SELECT g.*, v.vendor_name, w.warehouse_name, po.po_number, b.bill_no,
                    CONCAT_WS(' ', u.first_name, u.last_name) AS received_by_name
               FROM grn g
               LEFT JOIN vendors v ON v.vendor_id = g.vendor_id
               LEFT JOIN warehouses w ON w.warehouse_id = g.warehouse_id
               LEFT JOIN purchase_orders po ON po.po_id = g.po_id
               LEFT JOIN grn_bills b ON b.bill_id = g.bill_id
               LEFT JOIN users u ON u.user_id = g.received_by
              WHERE g.grn_id = ?",
            [$grnId]
        )->fetch(\PDO::FETCH_ASSOC);
        if (!$g) {
            return null;
        }
        $g['lines'] = $this->db->query(
            'SELECT gl.*, i.item_code, i.item_name, i.item_type, i.category, i.unit_of_measure, a.account_code, a.account_name
               FROM grn_lines gl JOIN items i ON i.item_id = gl.item_id
               LEFT JOIN chart_of_accounts a ON a.account_id = gl.inventory_account_id
              WHERE gl.grn_id = ? ORDER BY gl.grn_line_id',
            [$grnId]
        )->fetchAll(\PDO::FETCH_ASSOC);
        return $g;
    }

    /** GRNs posted and not on a live bill, per supplier: [vendor_id, vendor_name, grns, value]. */
    public function unbilledByVendor(): array
    {
        return $this->db->query(
            "SELECT g.vendor_id, v.vendor_name, COUNT(*) AS grns, SUM(g.posted_value - g.returned_value) AS value, MIN(g.received_date) AS oldest
               FROM grn g JOIN vendors v ON v.vendor_id = g.vendor_id
              WHERE g.status = 'approved' AND g.bill_id IS NULL AND g.posted_value - g.returned_value > 0
              GROUP BY g.vendor_id, v.vendor_name ORDER BY v.vendor_name"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** One supplier's GRNs that can go on a bill. */
    public function unbilled(int $vendorId): array
    {
        return $this->db->query(
            "SELECT g.grn_id, g.grn_number, g.received_date, g.posted_value - g.returned_value AS posted_value, g.returned_value, g.remarks, po.po_number
               FROM grn g LEFT JOIN purchase_orders po ON po.po_id = g.po_id
              WHERE g.vendor_id = ? AND g.status = 'approved' AND g.bill_id IS NULL AND g.posted_value - g.returned_value > 0
              ORDER BY g.received_date, g.grn_id",
            [$vendorId]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function bills(int $vendorId = 0): array
    {
        $rows = $this->db->query(
            "SELECT b.*, v.vendor_name, ap.paid_amount,
                    (SELECT GROUP_CONCAT(g.grn_number ORDER BY g.grn_id SEPARATOR ', ') FROM grn g WHERE g.bill_id = b.bill_id) AS grn_numbers
               FROM grn_bills b JOIN vendors v ON v.vendor_id = b.vendor_id
               LEFT JOIN accounts_payable ap ON ap.payable_id = b.payable_id
              WHERE (? = 0 OR b.vendor_id = ?)
              ORDER BY b.bill_id DESC LIMIT 200",
            [$vendorId, $vendorId]
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $paid = (float) ($r['paid_amount'] ?? 0);
            $r['paid_amount'] = $paid;
            $r['state'] = $r['status'] === 'cancelled' ? 'cancelled' : ($paid + self::EPS >= (float) $r['amount'] ? 'paid' : ($paid > 0 ? 'part paid' : 'unpaid'));
        }
        return $rows;
    }

    /** GRNI in the ledger against the GRNs not yet billed: the two should agree. */
    public function grniCheck(): array
    {
        $ledger = -$this->posting->balance($this->account('2050'));
        $unbilled = (float) $this->db->query("SELECT COALESCE(SUM(posted_value - returned_value), 0) FROM grn WHERE status = 'approved' AND bill_id IS NULL")->fetchColumn();
        return ['ledger' => round($ledger, 2), 'unbilled' => round($unbilled, 2), 'difference' => round($ledger - $unbilled, 2)];
    }

    public function variancePct(): float
    {
        $v = $this->db->query("SELECT value FROM settings WHERE setting_key = 'grn_bill_variance_pct'")->fetchColumn();
        return $v === false || !is_numeric($v) ? 2.0 : max(0.0, (float) $v);
    }

    // ------------------------------------------------------------------
    // Supplier bills
    // ------------------------------------------------------------------

    /**
     * Records a supplier's invoice against some of their GRNs and posts the payable.
     * $in: vendor_id, grn_ids[], bill_no, bill_date, due_date (blank: +30 days),
     * amount (the invoice total; blank = the GRNs' value), remarks. Returns the bill id.
     */
    public function createBill(array $in, int $userId): int
    {
        $vendorId = (int) ($in['vendor_id'] ?? 0);
        $vendor = $this->db->query('SELECT vendor_name FROM vendors WHERE vendor_id = ?', [$vendorId])->fetchColumn();
        if ($vendor === false) {
            throw new GrnException('Choose the supplier.');
        }
        $no = mb_substr(trim((string) ($in['bill_no'] ?? '')), 0, 50);
        if ($no === '') {
            throw new GrnException("Enter the supplier's invoice number.");
        }
        $date = (string) ($in['bill_date'] ?? '');
        if (!$this->validDate($date) || $date > $this->today()) {
            throw new GrnException('Enter the invoice date (today or earlier).');
        }
        $due = trim((string) ($in['due_date'] ?? '')) ?: date('Y-m-d', strtotime($date . ' +30 days'));
        if (!$this->validDate($due) || $due < $date) {
            throw new GrnException('The due date must be on or after the invoice date.');
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($in['grn_ids'] ?? [])))));
        if (!$ids) {
            throw new GrnException('Tick the GRNs the invoice is for.');
        }

        return $this->transaction(function () use ($in, $userId, $vendorId, $vendor, $no, $date, $due, $ids) {
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $grns = $this->db->query(
                "SELECT grn_id, grn_number, po_id, received_date, posted_value - returned_value AS posted_value FROM grn
                  WHERE grn_id IN ({$marks}) AND vendor_id = ? AND status = 'approved' AND bill_id IS NULL AND posted_value - returned_value > 0 FOR UPDATE",
                array_merge($ids, [$vendorId])
            )->fetchAll(\PDO::FETCH_ASSOC);
            if (count($grns) !== count($ids)) {
                throw new GrnException("A ticked GRN is not an unbilled, accepted receipt from {$vendor}.");
            }
            $value = round(array_sum(array_column($grns, 'posted_value')), 2);
            $amountRaw = trim((string) ($in['amount'] ?? ''));
            if ($amountRaw !== '' && (!is_numeric($amountRaw) || (float) $amountRaw <= 0)) {
                throw new GrnException('Enter the invoice total (above zero), or leave it blank to bill the GRNs at their value.');
            }
            $amount = $amountRaw === '' ? $value : round((float) $amountRaw, 2);
            $variance = round($amount - $value, 2);
            $pct = $this->variancePct();
            if (abs($variance) > round($value * $pct / 100, 2) + self::EPS) {
                throw new GrnException('The invoice (' . number_format($amount, 2) . ') differs from the GRNs ticked (' . number_format($value, 2)
                    . ") by more than {$pct}%. Check the quantities and prices with {$vendor}, or settle the difference with a debit / credit note.");
            }
            $earliest = min(array_column($grns, 'received_date'));
            if ($date < $earliest) {
                throw new GrnException("The invoice cannot be dated before the goods were received ({$earliest}).");
            }
            $poIds = array_values(array_unique(array_filter(array_map(fn ($g) => (int) $g['po_id'], $grns))));
            $grni = $this->account('2050');
            try {
                $payable = $this->subledger->recordPayable([
                    'vendor_id' => $vendorId, 'bill_number' => $no, 'amount' => $amount, 'bill_date' => $date, 'due_date' => $due,
                    'expense_account_id' => $grni, 'clearing' => true, 'po_id' => count($poIds) === 1 ? $poIds[0] : null,
                    'notes' => 'GRN ' . implode(', ', array_column($grns, 'grn_number')) . ($variance != 0.0 ? '; price variance ' . number_format($variance, 2) : ''),
                ], $userId);
                $varianceVoucher = null;
                if (abs($variance) >= 0.01) {
                    $ppv = $this->account('5300');
                    $varianceVoucher = $this->posting->createVoucher([
                        'type' => 'Journal', 'date' => $date,
                        'debit_account_id' => $variance > 0 ? $ppv : $grni, 'credit_account_id' => $variance > 0 ? $grni : $ppv,
                        'amount' => abs($variance), 'description' => "Price variance on supplier bill {$no} - {$vendor}", 'status' => 'posted',
                    ], $userId)['id'];
                }
            } catch (FinanceException $e) {
                throw new GrnException($e->getMessage());
            }
            $id = $this->db->insert('grn_bills', [
                'vendor_id' => $vendorId, 'bill_no' => $no, 'bill_date' => $date, 'due_date' => $due,
                'grn_value' => $value, 'amount' => $amount, 'variance' => $variance,
                'payable_id' => $payable, 'variance_voucher_id' => $varianceVoucher, 'status' => 'open',
                'remarks' => mb_substr(trim((string) ($in['remarks'] ?? '')), 0, 255) ?: null, 'created_by' => $userId ?: null,
            ]);
            $this->db->query("UPDATE grn SET bill_id = ? WHERE grn_id IN ({$marks})", array_merge([$id], $ids));
            AuditLog::record('grn_bill', 'grn_bill', $id, "Bill {$no} from {$vendor}: " . number_format($amount, 2) . ' for ' . count($grns) . ' GRN(s)'
                . ($variance != 0.0 ? ', variance ' . number_format($variance, 2) : ''));
            return $id;
        });
    }

    /** Cancels a bill nothing was paid against: a Debit Note reverses the payable, the variance is reversed, its GRNs can be billed again. */
    public function cancelBill(int $billId, string $reason, int $userId): void
    {
        $b = $this->db->query('SELECT b.*, v.vendor_name FROM grn_bills b JOIN vendors v ON v.vendor_id = b.vendor_id WHERE b.bill_id = ?', [$billId])->fetch(\PDO::FETCH_ASSOC);
        if (!$b) {
            throw new GrnException('Bill not found.');
        }
        if ($b['status'] === 'cancelled') {
            throw new GrnException("Bill {$b['bill_no']} is already cancelled.");
        }
        $reason = mb_substr(trim($reason), 0, 255);
        if ($reason === '') {
            throw new GrnException('Give the reason for cancelling.');
        }
        $this->transaction(function () use ($b, $reason, $userId) {
            $today = $this->today();
            try {
                $this->subledger->cancelPayable((int) $b['payable_id'], $today, "supplier bill {$b['bill_no']}: {$reason}", $userId);
                $variance = (float) $b['variance'];
                if (abs($variance) >= 0.01) {
                    $grni = $this->account('2050');
                    $ppv = $this->account('5300');
                    $this->posting->createVoucher([
                        'type' => 'Journal', 'date' => $today,
                        'debit_account_id' => $variance > 0 ? $grni : $ppv, 'credit_account_id' => $variance > 0 ? $ppv : $grni,
                        'amount' => abs($variance), 'description' => "Reversal of price variance on cancelled bill {$b['bill_no']}", 'status' => 'posted',
                    ], $userId);
                }
            } catch (FinanceException $e) {
                throw new GrnException($e->getMessage());
            }
            $this->db->update('grn_bills', [
                'status' => 'cancelled', 'cancel_reason' => $reason, 'cancelled_at' => $this->db->query('SELECT NOW()')->fetchColumn(), 'payable_id' => null,
            ], ['bill_id' => $b['bill_id']]);
            $this->db->query('UPDATE grn SET bill_id = NULL WHERE bill_id = ?', [$b['bill_id']]);
            AuditLog::record('cancel_grn_bill', 'grn_bill', (int) $b['bill_id'], "Bill {$b['bill_no']} from {$b['vendor_name']} cancelled: {$reason}");
        });
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function account(string $code): int
    {
        $id = $this->db->query("SELECT account_id FROM chart_of_accounts WHERE account_code = ? AND status = 'active'", [$code])->fetchColumn();
        if (!$id) {
            throw new GrnException("The chart of accounts has no active account {$code} (run database/migrate_grn_bills.php).");
        }
        return (int) $id;
    }

    private function qty(mixed $v, string $what): float
    {
        $v = trim((string) $v);
        if ($v === '') {
            return 0.0;
        }
        if (!is_numeric($v) || (float) $v < 0) {
            throw new GrnException("{$what} quantities are numbers, 0 or more.");
        }
        return round((float) $v, 2);
    }

    private function num(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ','), '0'), '.');
    }

    private function today(): string
    {
        return (string) $this->db->query('SELECT CURDATE()')->fetchColumn();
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
