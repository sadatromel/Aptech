<?php

declare(strict_types=1);

namespace App\Services\Procurement;

use App\Services\AuditLog;
use App\Services\Finance\FinanceException;
use App\Services\Finance\PostingService;
use App\Services\Finance\SubledgerService;
use App\Services\Inventory\GrnService;
use App\Services\Inventory\StockLedger;
use Core\Database;

/**
 * Purchase returns: goods sent back to the supplier against an accepted GRN,
 * with a debit note (Procurement > Purchase Orders > Debit Notes & Returns).
 *
 * A return names the GRN and, per line, how much goes back: at most what was
 * accepted less what other returns (draft or approved) already take. Its value
 * is the quantity at the GRN's price. Drafts can be deleted.
 *
 * Approving a return (Approve):
 *   - takes the goods out of the GRN's warehouse (stock movement "return");
 *   - when the supplier replaces them, makes the quantity open on the PO again;
 *   - posts the debit note, at the return date:
 *       GRN not billed yet: the accrual is reversed, Journal Dr 2050 GRNI,
 *         Cr the account the goods were booked to; the GRN's billable value
 *         drops by the same amount, so the invoice matches what was kept.
 *       GRN billed: Debit Note Dr 2000 (the bill's liability), Cr that
 *         account, taken off the bill's outstanding amount; anything beyond
 *         what is still owed (the bill is paid) is a refund due from the
 *         supplier, Journal Dr 1310 Advance to Suppliers, Cr that account.
 * An approved return is final.
 */
final class PurchaseReturnService
{
    private const EPS = 0.005;

    public function __construct(
        private Database $db,
        private StockLedger $ledger,
        private PostingService $posting,
        private SubledgerService $subledger,
        private GrnService $grns,
    ) {
    }

    // ------------------------------------------------------------------
    // Reading
    // ------------------------------------------------------------------

    public function search(): array
    {
        return $this->db->query(
            "SELECT r.*, g.grn_number, po.po_number, v.vendor_name, b.bill_no,
                    CONCAT_WS(' ', u.first_name, u.last_name) AS approved_by_name
               FROM procurement_returns r
               LEFT JOIN grn g ON g.grn_id = r.grn_id
               LEFT JOIN purchase_orders po ON po.po_id = r.po_id
               LEFT JOIN vendors v ON v.vendor_id = r.vendor_id
               LEFT JOIN grn_bills b ON b.bill_id = r.bill_id
               LEFT JOIN users u ON u.user_id = r.approved_by
              ORDER BY r.id DESC LIMIT 300"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** Accepted GRNs with something left to return. */
    public function returnableGrns(): array
    {
        return $this->db->query(
            "SELECT g.grn_id, g.grn_number, g.received_date, v.vendor_name, po.po_number
               FROM grn g
               LEFT JOIN vendors v ON v.vendor_id = g.vendor_id
               LEFT JOIN purchase_orders po ON po.po_id = g.po_id
              WHERE g.status = 'approved'
                AND EXISTS (SELECT 1 FROM grn_lines gl WHERE gl.grn_id = g.grn_id
                             AND gl.quantity_accepted - COALESCE((SELECT SUM(rl.quantity) FROM procurement_return_lines rl
                                  JOIN procurement_returns r ON r.id = rl.return_id
                                 WHERE rl.grn_line_id = gl.grn_line_id AND r.status IN ('draft','approved')), 0) > 0.005)
              ORDER BY g.grn_id DESC LIMIT 200"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** A GRN's lines with what can still be returned: accepted less draft and approved returns. */
    public function returnable(int $grnId, int $exceptReturnId = 0): array
    {
        return array_map(function ($l) {
            $l['taken'] = (float) $l['taken'];
            $l['open'] = round(max(0, (float) $l['quantity_accepted'] - $l['taken']), 2);
            return $l;
        }, $this->db->query(
            "SELECT gl.grn_line_id, gl.item_id, gl.quantity_accepted, gl.quantity_returned, gl.unit_price, gl.inventory_account_id,
                    i.item_code, i.item_name, i.unit_of_measure,
                    COALESCE((SELECT SUM(rl.quantity) FROM procurement_return_lines rl JOIN procurement_returns r ON r.id = rl.return_id
                               WHERE rl.grn_line_id = gl.grn_line_id AND r.status IN ('draft','approved') AND r.id != ?), 0) AS taken
               FROM grn_lines gl JOIN items i ON i.item_id = gl.item_id
              WHERE gl.grn_id = ? AND gl.quantity_accepted > 0
              ORDER BY gl.grn_line_id",
            [$exceptReturnId, $grnId]
        )->fetchAll(\PDO::FETCH_ASSOC));
    }

    public function find(int $id): ?array
    {
        $r = $this->db->query(
            'SELECT r.*, g.grn_number, g.bill_id AS grn_bill_id, g.warehouse_id AS grn_warehouse_id, g.received_date, v.vendor_name
               FROM procurement_returns r LEFT JOIN grn g ON g.grn_id = r.grn_id LEFT JOIN vendors v ON v.vendor_id = r.vendor_id
              WHERE r.id = ?',
            [$id]
        )->fetch(\PDO::FETCH_ASSOC);
        if (!$r) {
            return null;
        }
        $r['lines'] = $this->db->query(
            'SELECT rl.*, i.item_code, i.item_name FROM procurement_return_lines rl JOIN items i ON i.item_id = rl.item_id WHERE rl.return_id = ? ORDER BY rl.id',
            [$id]
        )->fetchAll(\PDO::FETCH_ASSOC);
        return $r;
    }

    // ------------------------------------------------------------------
    // Writing
    // ------------------------------------------------------------------

    /**
     * Drafts a return. $in: grn_id, return_date, reason, replace_goods (1 = the
     * supplier replaces), qty[grn_line_id]. Returns the return id.
     */
    public function create(array $in, int $userId): int
    {
        $grnId = (int) ($in['grn_id'] ?? 0);
        $g = $this->db->query("SELECT * FROM grn WHERE grn_id = ?", [$grnId])->fetch(\PDO::FETCH_ASSOC);
        if (!$g) {
            throw new PurchaseReturnException('Choose the GRN the goods were received on.');
        }
        if ($g['status'] !== 'approved') {
            throw new PurchaseReturnException("{$g['grn_number']} has no accepted goods to return" . ($g['status'] === 'pending_qc' ? ': inspect it first (rejected goods go back at inspection).' : '.'));
        }
        $date = (string) ($in['return_date'] ?? '');
        if (!$this->validDate($date) || $date > $this->today() || $date < $g['received_date']) {
            throw new PurchaseReturnException("Enter the return date: today or earlier, not before the goods were received ({$g['received_date']}).");
        }
        $reason = mb_substr(trim((string) ($in['reason'] ?? '')), 0, 2000);
        if ($reason === '') {
            throw new PurchaseReturnException('Say why the goods go back.');
        }

        return $this->transaction(function () use ($g, $grnId, $in, $date, $reason, $userId) {
            $this->db->query('SELECT grn_id FROM grn WHERE grn_id = ? FOR UPDATE', [$grnId]);
            $open = array_column($this->returnable($grnId), null, 'grn_line_id');
            $lines = [];
            foreach ((array) ($in['qty'] ?? []) as $lineId => $q) {
                $q = trim((string) $q);
                if ($q === '' || (is_numeric($q) && (float) $q == 0.0)) {
                    continue;
                }
                if (!is_numeric($q) || (float) $q < 0) {
                    throw new PurchaseReturnException('Quantities are numbers, 0 or more.');
                }
                $l = $open[(int) $lineId] ?? throw new PurchaseReturnException("A quantity was entered for a line that is not on {$g['grn_number']}.");
                $q = round((float) $q, 2);
                if ($q > $l['open'] + self::EPS) {
                    throw new PurchaseReturnException("{$l['item_code']}: only " . $this->num($l['open']) . ' can still be returned (accepted less other returns).');
                }
                $lines[] = ['grn_line_id' => (int) $lineId, 'item_id' => (int) $l['item_id'], 'quantity' => $q,
                    'unit_price' => (float) $l['unit_price'], 'amount' => round($q * (float) $l['unit_price'], 2),
                    'inventory_account_id' => $l['inventory_account_id'] ?: null];
            }
            if (!$lines) {
                throw new PurchaseReturnException('Enter the quantity going back on at least one line.');
            }
            $prefix = 'RET-' . substr($date, 0, 4) . '-';
            $last = (int) $this->db->query(
                'SELECT MAX(CAST(SUBSTRING(return_no, ?) AS UNSIGNED)) FROM procurement_returns WHERE return_no LIKE ? FOR UPDATE',
                [strlen($prefix) + 1, $prefix . '%']
            )->fetchColumn();
            $no = $prefix . sprintf('%04d', $last + 1);
            $id = $this->db->insert('procurement_returns', [
                'return_no' => $no, 'po_id' => $g['po_id'] ?: null, 'grn_id' => $grnId, 'vendor_id' => $g['vendor_id'], 'warehouse_id' => $g['warehouse_id'],
                'return_date' => $date, 'qty_returned' => round(array_sum(array_column($lines, 'quantity')), 2),
                'debit_amount' => round(array_sum(array_column($lines, 'amount')), 2), 'reason' => $reason,
                'replace_goods' => !empty($in['replace_goods']) ? 1 : 0, 'status' => 'draft', 'created_by' => $userId ?: null,
            ]);
            foreach ($lines as $l) {
                $this->db->insert('procurement_return_lines', ['return_id' => $id] + $l);
            }
            AuditLog::record('create_purchase_return', 'purchase_return', $id, "{$no} on {$g['grn_number']}: " . count($lines) . ' line(s), ' . number_format(array_sum(array_column($lines, 'amount')), 2));
            return $id;
        });
    }

    /** Approves a draft: goods out of stock, PO reopened when replaced, debit note posted. */
    public function approve(int $id, int $userId): void
    {
        $r = $this->find($id) ?? throw new PurchaseReturnException('Return not found.');
        if ($r['status'] !== 'draft') {
            throw new PurchaseReturnException("{$r['return_no']} is {$r['status']}: only a draft can be approved.");
        }
        $this->transaction(function () use ($r, $id, $userId) {
            $g = $this->db->query('SELECT * FROM grn WHERE grn_id = ? FOR UPDATE', [$r['grn_id']])->fetch(\PDO::FETCH_ASSOC);
            $location = $this->ledger->locationForWarehouse((int) $g['warehouse_id']);
            $byAccount = [];
            $poMoves = [];
            foreach ($r['lines'] as $l) {
                $gl = $this->db->query('SELECT * FROM grn_lines WHERE grn_line_id = ? FOR UPDATE', [$l['grn_line_id']])->fetch(\PDO::FETCH_ASSOC);
                $q = (float) $l['quantity'];
                if ($q > (float) $gl['quantity_accepted'] - (float) $gl['quantity_returned'] + self::EPS) {
                    throw new PurchaseReturnException("{$l['item_code']}: more than is left of what {$g['grn_number']} accepted.");
                }
                try {
                    $this->ledger->move((int) $l['item_id'], $location, -$q, 'return', [
                        'reference_type' => 'purchase', 'reference_id' => $id, 'reference_no' => $r['return_no'],
                        'unit_cost' => (float) $l['unit_price'], 'remarks' => "Returned to supplier ({$g['grn_number']})",
                    ]);
                } catch (\RuntimeException $e) {
                    throw new PurchaseReturnException($e->getMessage() . ' The goods must still be in stock to go back.');
                }
                $this->db->query('UPDATE grn_lines SET quantity_returned = quantity_returned + ? WHERE grn_line_id = ?', [$q, $l['grn_line_id']]);
                $account = (int) ($l['inventory_account_id'] ?: $gl['inventory_account_id'] ?: $this->grns->inventoryAccount($this->db->query('SELECT item_type, category FROM items WHERE item_id = ?', [$l['item_id']])->fetch(\PDO::FETCH_ASSOC) ?: []));
                $byAccount[$account] = ($byAccount[$account] ?? 0) + (float) $l['amount'];
                $poMoves[] = [(int) $l['item_id'], -$q];
            }
            if ($r['replace_goods'] && $g['po_id']) {
                $this->grns->adjustPoReceipt((int) $g['po_id'], $poMoves);
            }

            $date = (string) $r['return_date'];
            $ref = "return {$r['return_no']}";
            $set = ['status' => 'approved', 'approved_by' => $userId ?: null, 'approved_at' => $this->db->query('SELECT NOW()')->fetchColumn()];
            try {
                if (!$g['bill_id']) {
                    // Not billed: reverse the accrual; the GRN's billable value drops
                    $grni = $this->account('2050');
                    foreach ($byAccount as $account => $value) {
                        if (round($value, 2) <= 0) {
                            continue;
                        }
                        $this->posting->createVoucher([
                            'type' => 'Journal', 'date' => $date, 'debit_account_id' => $grni, 'credit_account_id' => $account,
                            'amount' => round($value, 2), 'description' => "Goods returned to {$r['vendor_name']} before invoicing ({$ref}, {$g['grn_number']})", 'status' => 'posted',
                        ], $userId);
                    }
                    $set['settled_against'] = 'accrual';
                } else {
                    // Billed: take it off the bill; beyond what is owed, the supplier owes a refund
                    $bill = $this->db->query('SELECT * FROM grn_bills WHERE bill_id = ?', [$g['bill_id']])->fetch(\PDO::FETCH_ASSOC);
                    $ap = $bill && $bill['payable_id'] ? $this->db->query('SELECT total_amount, paid_amount FROM accounts_payable WHERE payable_id = ?', [$bill['payable_id']])->fetch(\PDO::FETCH_ASSOC) : null;
                    $owed = $ap ? round((float) $ap['total_amount'] - (float) $ap['paid_amount'], 2) : 0.0;
                    $applied = 0.0;
                    $advance = 0.0;
                    foreach ($byAccount as $account => $value) {
                        $value = round($value, 2);
                        if ($value <= 0) {
                            continue;
                        }
                        $onBill = round(min($value, max(0, $owed - $applied)), 2);
                        if ($onBill > 0) {
                            $this->subledger->applyDebitNote((int) $bill['payable_id'], $onBill, $date, $account, $ref, $userId);
                            $applied += $onBill;
                        }
                        $rest = round($value - $onBill, 2);
                        if ($rest > 0) {
                            $this->posting->createVoucher([
                                'type' => 'Journal', 'date' => $date, 'debit_account_id' => $this->account('1310'), 'credit_account_id' => $account,
                                'amount' => $rest, 'description' => "Refund due from {$r['vendor_name']}: goods returned after bill {$bill['bill_no']} was paid ({$ref})", 'status' => 'posted',
                            ], $userId);
                            $advance += $rest;
                        }
                    }
                    $set += ['settled_against' => 'bill', 'bill_id' => $g['bill_id'], 'applied_to_bill' => round($applied, 2), 'advance_amount' => round($advance, 2)];
                }
            } catch (FinanceException $e) {
                throw new PurchaseReturnException($e->getMessage());
            }
            $this->db->query('UPDATE grn SET returned_value = returned_value + ? WHERE grn_id = ?', [round(array_sum($byAccount), 2), $g['grn_id']]);
            $this->db->update('procurement_returns', $set, ['id' => $id]);
            AuditLog::record('approve_purchase_return', 'purchase_return', $id, "{$r['return_no']} approved: " . number_format((float) $r['debit_amount'], 2)
                . ($set['settled_against'] === 'accrual' ? ' off the unbilled GRN' : ' as a debit note on bill (' . number_format($set['applied_to_bill'], 2) . ' off the bill, ' . number_format($set['advance_amount'], 2) . ' refund due)'));
        });
    }

    public function delete(int $id): string
    {
        $r = $this->find($id) ?? throw new PurchaseReturnException('Return not found.');
        if ($r['status'] !== 'draft') {
            throw new PurchaseReturnException("{$r['return_no']} is {$r['status']}: only a draft can be deleted.");
        }
        $this->transaction(function () use ($r, $id) {
            $this->db->delete('procurement_return_lines', ['return_id' => $id]);
            $this->db->delete('procurement_returns', ['id' => $id]);
            AuditLog::record('delete_purchase_return', 'purchase_return', $id, "{$r['return_no']} (draft) deleted");
        });
        return (string) $r['return_no'];
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function account(string $code): int
    {
        $id = $this->db->query("SELECT account_id FROM chart_of_accounts WHERE account_code = ? AND status = 'active'", [$code])->fetchColumn();
        if (!$id) {
            throw new PurchaseReturnException("The chart of accounts has no active account {$code} (run database/migrate_purchase_returns.php and migrate_grn_bills.php).");
        }
        return (int) $id;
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
