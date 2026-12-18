<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Services\AuditLog;
use Core\Database;

/**
 * The one way Finance writes to the general ledger.
 *
 * Every posting is a voucher (vouchers table: one debit and one credit
 * account) whose two ledger lines point back at it, so whatever a page posts
 * (a transfer, depreciation, a VAT payment) shows in Vouchers & Approvals and
 * the daybook like any other voucher. Nothing is posted into a fiscal year
 * that is locked, and every posting is written to the audit log.
 */
final class PostingService
{
    public const PREFIXES = [
        'Payment' => 'PV', 'Receipt' => 'RV', 'Contra' => 'CV',
        'Debit Note' => 'DN', 'Credit Note' => 'CN', 'Journal' => 'JV',
    ];

    public function __construct(private Database $db)
    {
    }

    /** The fiscal year a date falls in, or null if none covers it. */
    public function fiscalYearFor(string $date): ?array
    {
        $row = $this->db->query(
            'SELECT * FROM fiscal_years WHERE ? BETWEEN start_date AND end_date ORDER BY start_date DESC LIMIT 1',
            [$date]
        )->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Refuses a date inside a locked fiscal year. */
    public function assertOpen(string $date): void
    {
        $fy = $this->fiscalYearFor($date);
        if ($fy !== null && $fy['status'] === 'locked') {
            throw new FinanceException(sprintf(
                '%s is locked (%s to %s): nothing can be posted on %s. Reopen the year under Chart of Accounts > Fiscal Period Lock first.',
                $fy['year_label'], $fy['start_date'], $fy['end_date'], $date
            ));
        }
    }

    public function account(int $accountId): ?array
    {
        $row = $this->db->query('SELECT * FROM chart_of_accounts WHERE account_id = ?', [$accountId])->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Balance of an account (debits minus credits) up to and including a date,
     * optionally for one cost center.
     */
    public function balance(int $accountId, ?string $asOf = null, ?int $costCenterId = null): float
    {
        $sql = 'SELECT COALESCE(SUM(debit_amount - credit_amount), 0) FROM general_ledger WHERE account_id = ?';
        $params = [$accountId];
        if ($asOf !== null) {
            $sql .= ' AND transaction_date <= ?';
            $params[] = $asOf;
        }
        if ($costCenterId) {
            $sql .= ' AND cost_center_id = ?';
            $params[] = $costCenterId;
        }
        return round((float) $this->db->query($sql, $params)->fetchColumn(), 2);
    }

    /**
     * Creates a voucher; when its status is "posted" its ledger lines are
     * written too. Returns ['id' => ..., 'number' => ...].
     *
     * $v: type, date, debit_account_id, credit_account_id, amount, description,
     *     status (posted | pending_approval | pending_release), cost_center_id (optional)
     */
    public function createVoucher(array $v, int $userId): array
    {
        $type = (string) ($v['type'] ?? 'Journal');
        $date = (string) ($v['date'] ?? date('Y-m-d'));
        $debit = (int) ($v['debit_account_id'] ?? 0);
        $credit = (int) ($v['credit_account_id'] ?? 0);
        $amount = round((float) ($v['amount'] ?? 0), 2);
        $status = (string) ($v['status'] ?? 'posted');
        $costCenter = !empty($v['cost_center_id']) ? (int) $v['cost_center_id'] : null;
        $description = trim((string) ($v['description'] ?? '')) ?: $type . ' voucher';

        if (!isset(self::PREFIXES[$type])) {
            throw new FinanceException("Unknown voucher type {$type}.");
        }
        if (!in_array($status, ['posted', 'pending_approval', 'pending_release'], true)) {
            throw new FinanceException("Unknown voucher status {$status}.");
        }
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            throw new FinanceException('Enter a valid date.');
        }
        if ($amount <= 0) {
            throw new FinanceException('The amount must be above zero.');
        }
        if ($debit === $credit) {
            throw new FinanceException('The debit and credit accounts must be different.');
        }
        foreach (['debit' => $debit, 'credit' => $credit] as $side => $id) {
            $acc = $this->account($id);
            if ($acc === null) {
                throw new FinanceException("Choose the {$side} account.");
            }
            if ($acc['status'] !== 'active') {
                throw new FinanceException("Account {$acc['account_code']} {$acc['account_name']} is inactive.");
            }
        }
        if ($costCenter !== null && !$this->db->query('SELECT 1 FROM cost_centers WHERE cost_center_id = ?', [$costCenter])->fetchColumn()) {
            throw new FinanceException('Choose an existing cost center.');
        }
        // Even a voucher waiting for approval cannot be dated in a locked year
        $this->assertOpen($date);

        return $this->inTransaction(function () use ($type, $date, $debit, $credit, $amount, $status, $costCenter, $description, $userId) {
            $series = self::PREFIXES[$type] . '-' . substr($date, 0, 4) . '-';
            $last = (int) $this->db->query(
                'SELECT MAX(CAST(SUBSTRING(voucher_number, ?) AS UNSIGNED)) FROM vouchers WHERE voucher_number LIKE ? FOR UPDATE',
                [strlen($series) + 1, $series . '%']
            )->fetchColumn();
            $number = $series . sprintf('%04d', $last + 1);

            $id = $this->db->insert('vouchers', [
                'voucher_number' => $number,
                'voucher_type' => $type,
                'transaction_date' => $date,
                'debit_account_id' => $debit,
                'credit_account_id' => $credit,
                'cost_center_id' => $costCenter,
                'amount' => $amount,
                'description' => $description,
                'status' => $status,
                'posted_to_gl' => 0,
                'created_by' => $userId,
            ]);
            AuditLog::record('create_voucher', 'voucher', $id, "{$number} ({$type}) " . number_format($amount, 2) . ': ' . $description);
            if ($status === 'posted') {
                $this->postVoucher($id, $userId);
            }
            return ['id' => $id, 'number' => $number];
        });
    }

    /** Writes a voucher's two ledger lines and marks it posted (once). */
    public function postVoucher(int $voucherId, int $userId): void
    {
        $this->inTransaction(function () use ($voucherId, $userId) {
            $v = $this->db->query('SELECT * FROM vouchers WHERE id = ? FOR UPDATE', [$voucherId])->fetch(\PDO::FETCH_ASSOC);
            if (!$v) {
                throw new FinanceException('Voucher not found.');
            }
            if ((int) $v['posted_to_gl'] === 1) {
                return;
            }
            $this->assertOpen($v['transaction_date']);
            $line = [
                'transaction_date' => $v['transaction_date'],
                'cost_center_id' => $v['cost_center_id'] ?? null,
                'description' => $v['description'],
                'reference_type' => $v['voucher_type'],
                'reference_id' => $voucherId,
                'created_by' => $userId,
            ];
            $this->db->insert('general_ledger', $line + ['account_id' => $v['debit_account_id'], 'debit_amount' => $v['amount'], 'credit_amount' => 0]);
            $this->db->insert('general_ledger', $line + ['account_id' => $v['credit_account_id'], 'debit_amount' => 0, 'credit_amount' => $v['amount']]);
            $this->db->query("UPDATE vouchers SET status = 'posted', posted_to_gl = 1 WHERE id = ?", [$voucherId]);
            AuditLog::record('post_voucher', 'voucher', $voucherId, "{$v['voucher_number']} posted to the general ledger");
        });
    }

    /**
     * Runs $work in a transaction, or inside the caller's if one is open (the
     * caller then commits or rolls back everything together).
     */
    public function inTransaction(callable $work): mixed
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
}
