<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Services\AuditLog;
use Core\Database;

/**
 * Opening balances: the balance-sheet accounts' balances when the books start
 * in this system.
 *
 * Each account has at most one opening balance, at one cut-over date shared
 * by all of them. Setting it posts a balanced Journal voucher against 3900
 * Opening Balance Equity (Dr the account / Cr 3900 for a debit balance, the
 * reverse for a credit). Changing it posts only the difference, so the ledger
 * keeps its history; setting it to zero clears it.
 *
 * When the opening trial balance entered balances, 3900 nets to zero; what is
 * left on it is the amount still unexplained (summary()).
 *
 * Only balance-sheet accounts take an opening balance: income and expense
 * accounts start each year at zero (last year's result belongs in 3100
 * Retained Earnings).
 */
final class OpeningBalanceService
{
    public const BALANCE_SHEET = ['Asset', 'Current Asset', 'Fixed Asset', 'Liability', 'Current Liability', 'Equity'];

    public function __construct(private Database $db, private PostingService $posting)
    {
    }

    /** Opening balances by account id: [account_id => ['balance', 'as_of_date']]. */
    public function byAccount(): array
    {
        $out = [];
        foreach ($this->db->query('SELECT account_id, balance, as_of_date FROM finance_opening_balances')->fetchAll(\PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['account_id']] = ['balance' => (float) $r['balance'], 'as_of_date' => $r['as_of_date']];
        }
        return $out;
    }

    /** The cut-over date in use, or null when no opening balance is entered. */
    public function asOfDate(): ?string
    {
        return $this->db->query('SELECT MIN(as_of_date) FROM finance_opening_balances')->fetchColumn() ?: null;
    }

    /** The date proposed for the first opening balance: the start of the current fiscal year, else today. */
    public function defaultDate(): string
    {
        $today = (string) $this->db->query('SELECT CURDATE()')->fetchColumn();
        return $this->asOfDate()
            ?? (string) ($this->db->query('SELECT start_date FROM fiscal_years WHERE ? BETWEEN start_date AND end_date LIMIT 1', [$today])->fetchColumn() ?: $today);
    }

    /** Totals of the opening balances and what is left on 3900 (zero when they balance). */
    public function summary(): array
    {
        $rows = $this->db->query('SELECT balance FROM finance_opening_balances')->fetchAll(\PDO::FETCH_COLUMN);
        $debit = round(array_sum(array_filter(array_map('floatval', $rows), fn ($b) => $b > 0)), 2);
        $credit = round(-array_sum(array_filter(array_map('floatval', $rows), fn ($b) => $b < 0)), 2);
        return [
            'accounts' => count($rows),
            'as_of_date' => $this->asOfDate(),
            'debit' => $debit,
            'credit' => $credit,
            // 3900 carries the other side of every opening balance: debit - credit of the accounts, as a credit
            'unexplained' => round(-$this->posting->balance($this->equityAccount()), 2),
            'legacy_lines' => (int) $this->db->query("SELECT COUNT(*) FROM general_ledger WHERE reference_type = 'opening'")->fetchColumn(),
        ];
    }

    /**
     * Sets an account's opening balance. $side 'debit' | 'credit', $amount >= 0
     * (0 clears it), $date the cut-over date. Returns the voucher number posted,
     * or null when the balance did not change.
     */
    public function set(int $accountId, string $side, float $amount, string $date, int $userId): ?string
    {
        $account = $this->posting->account($accountId);
        $equity = $this->equityAccount();
        if ($account === null || $account['status'] !== 'active') {
            throw new FinanceException('Choose an active account.');
        }
        if ($accountId === $equity) {
            throw new FinanceException('3900 Opening Balance Equity takes the other side of every opening balance: it cannot have one of its own.');
        }
        if (!in_array($account['account_type'], self::BALANCE_SHEET, true)) {
            throw new FinanceException("{$account['account_code']} {$account['account_name']} is an income or expense account: those start each year at zero. Put last year's result in 3100 Retained Earnings.");
        }
        if (!in_array($side, ['debit', 'credit'], true)) {
            throw new FinanceException('Choose whether the balance is a debit or a credit.');
        }
        $amount = round($amount, 2);
        if ($amount < 0) {
            throw new FinanceException('Enter the balance as an amount of 0 or more (0 clears it).');
        }
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            throw new FinanceException('Enter the cut-over date.');
        }

        return $this->posting->inTransaction(function () use ($account, $accountId, $equity, $side, $amount, $date, $userId) {
            $this->db->query('SELECT id FROM finance_opening_balances FOR UPDATE');
            $existing = $this->db->query('SELECT * FROM finance_opening_balances WHERE account_id = ?', [$accountId])->fetch(\PDO::FETCH_ASSOC) ?: null;
            $others = $this->db->query('SELECT MIN(as_of_date) AS d, COUNT(*) AS n FROM finance_opening_balances WHERE account_id != ?', [$accountId])->fetch(\PDO::FETCH_ASSOC);
            if ((int) $others['n'] > 0 && $others['d'] !== $date) {
                throw new FinanceException("Opening balances are dated {$others['d']}: every account opens on the same date.");
            }
            if ($existing && $existing['as_of_date'] !== $date && round($amount, 2) != 0.0) {
                throw new FinanceException("{$account['account_code']}'s opening balance is dated {$existing['as_of_date']}: clear it (0) first to move it to another date.");
            }
            $old = $existing ? (float) $existing['balance'] : 0.0;
            $new = $side === 'debit' ? $amount : -$amount;
            $delta = round($new - $old, 2);
            if (abs($delta) < 0.005) {
                return null;
            }
            $label = $amount == 0.0 ? 'cleared' : ($side . ' ' . number_format($amount, 2));
            $voucher = $this->posting->createVoucher([
                'type' => 'Journal', 'date' => $existing['as_of_date'] ?? $date,
                'debit_account_id' => $delta > 0 ? $accountId : $equity, 'credit_account_id' => $delta > 0 ? $equity : $accountId,
                'amount' => abs($delta), 'status' => 'posted',
                'description' => "Opening balance {$account['account_code']} {$account['account_name']}: {$label}" . ($existing ? ' (was ' . ($old >= 0 ? 'debit ' : 'credit ') . number_format(abs($old), 2) . ')' : ''),
            ], $userId);
            if ($new == 0.0) {
                $this->db->delete('finance_opening_balances', ['account_id' => $accountId]);
            } elseif ($existing) {
                $this->db->update('finance_opening_balances', ['balance' => $new, 'last_voucher_id' => $voucher['id'], 'updated_by' => $userId ?: null], ['account_id' => $accountId]);
            } else {
                $this->db->insert('finance_opening_balances', [
                    'account_id' => $accountId, 'as_of_date' => $date, 'balance' => $new, 'last_voucher_id' => $voucher['id'], 'created_by' => $userId ?: null,
                ]);
            }
            AuditLog::record('opening_balance', 'account', $accountId, "{$account['account_code']} {$account['account_name']}: {$label} at {$date} ({$voucher['number']})");
            return $voucher['number'];
        });
    }

    private function equityAccount(): int
    {
        $id = $this->db->query("SELECT account_id FROM chart_of_accounts WHERE account_code = '3900' AND status = 'active'")->fetchColumn();
        if (!$id) {
            throw new FinanceException('The chart of accounts has no active 3900 Opening Balance Equity account (run database/migrate_opening_balances.php).');
        }
        return (int) $id;
    }
}
