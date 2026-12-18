<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Services\AuditLog;
use Core\Database;

/**
 * Monthly VAT returns (Mushak 9.1) from the ledger:
 *   output VAT  credits less debits on the output VAT account in the month
 *   input VAT   debits less credits on the input VAT account in the month
 *   net payable output - input (a negative figure is carried forward)
 * leaving out the vouchers that settled earlier returns. Paying a return
 * sets input against output (Journal) and pays the rest (Payment).
 */
final class VatReturnService
{
    public function __construct(private Database $db, private PostingService $posting)
    {
    }

    /** ['input' => account row, 'output' => account row]; either may be null. */
    public function accounts(): array
    {
        $find = function (string $code, string $like) {
            $row = $this->db->query(
                "SELECT * FROM chart_of_accounts WHERE status = 'active' AND (account_code = ? OR account_name LIKE ?)
                 ORDER BY account_code = ? DESC LIMIT 1",
                [$code, $like, $code]
            )->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        };
        return ['input' => $find('1330', '%Input VAT%'), 'output' => $find('2400', '%Output VAT%')];
    }

    /** Output, input and net VAT of a month ('YYYY-MM') from the ledger. */
    public function compute(string $period): array
    {
        $acc = $this->accounts();
        if ($acc['input'] === null || $acc['output'] === null) {
            throw new FinanceException('The chart of accounts needs an input VAT account (1330) and an output VAT account (2400).');
        }
        $from = $period . '-01';
        $to = date('Y-m-t', strtotime($from));
        $settlements = $this->db->query(
            'SELECT offset_voucher_id AS id FROM finance_vat_returns WHERE offset_voucher_id IS NOT NULL
             UNION SELECT payment_voucher_id FROM finance_vat_returns WHERE payment_voucher_id IS NOT NULL'
        )->fetchAll(\PDO::FETCH_COLUMN);
        $exclude = $settlements ? ' AND NOT (reference_type IN (\'Journal\', \'Payment\') AND reference_id IN (' . implode(',', array_map('intval', $settlements)) . '))' : '';
        $sum = fn (int $accountId, string $expr): float => round((float) $this->db->query(
            "SELECT COALESCE(SUM({$expr}), 0) FROM general_ledger WHERE account_id = ? AND transaction_date BETWEEN ? AND ?{$exclude}",
            [$accountId, $from, $to]
        )->fetchColumn(), 2);

        $output = $sum((int) $acc['output']['account_id'], 'credit_amount - debit_amount');
        $input = $sum((int) $acc['input']['account_id'], 'debit_amount - credit_amount');
        return ['period' => $period, 'output_vat' => $output, 'input_vat' => $input, 'net_payable' => round($output - $input, 2)];
    }

    /** The last $months months, newest first, each with its filed return if any. */
    public function overview(int $months = 12): array
    {
        $filed = [];
        foreach ($this->db->query(
            'SELECT r.*, a.account_name AS payment_account_name, ov.voucher_number AS offset_voucher, pv.voucher_number AS payment_voucher
             FROM finance_vat_returns r
             LEFT JOIN chart_of_accounts a ON a.account_id = r.payment_account_id
             LEFT JOIN vouchers ov ON ov.id = r.offset_voucher_id
             LEFT JOIN vouchers pv ON pv.id = r.payment_voucher_id'
        )->fetchAll(\PDO::FETCH_ASSOC) as $r) {
            $filed[$r['period']] = $r;
        }
        $rows = [];
        $canCompute = $this->accounts()['input'] !== null && $this->accounts()['output'] !== null;
        for ($i = 0; $i < $months; $i++) {
            $period = date('Y-m', strtotime(date('Y-m-01') . " -{$i} month"));
            $row = $filed[$period] ?? null;
            $live = $canCompute ? $this->compute($period) : ['output_vat' => 0, 'input_vat' => 0, 'net_payable' => 0];
            $rows[] = [
                'period' => $period,
                'label' => date('F Y', strtotime($period . '-01')),
                'return' => $row,
                // A filed return keeps the figures it was filed with
                'output_vat' => $row ? (float) $row['output_vat'] : $live['output_vat'],
                'input_vat' => $row ? (float) $row['input_vat'] : $live['input_vat'],
                'net_payable' => $row ? (float) $row['net_payable'] : $live['net_payable'],
                'changed_since_filing' => $row && $row['status'] === 'filed' && abs((float) $row['net_payable'] - $live['net_payable']) >= 0.01,
            ];
        }
        return $rows;
    }

    /** Files (or, while unpaid, amends) the return for a month. */
    public function file(string $period, string $filedDate, string $reference, string $notes, int $userId): array
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) || $period > date('Y-m')) {
            throw new FinanceException('Choose the month the return is for (not a future month).');
        }
        $d = \DateTime::createFromFormat('Y-m-d', $filedDate);
        if (!$d || $d->format('Y-m-d') !== $filedDate) {
            throw new FinanceException('Enter the filing date.');
        }
        $figures = $this->compute($period);
        $existing = $this->db->query('SELECT * FROM finance_vat_returns WHERE period = ?', [$period])->fetch(\PDO::FETCH_ASSOC);
        if ($existing && $existing['status'] === 'paid') {
            throw new FinanceException("The {$period} return is already paid; it cannot be filed again.");
        }
        $data = [
            'output_vat' => $figures['output_vat'],
            'input_vat' => $figures['input_vat'],
            'net_payable' => $figures['net_payable'],
            'filed_date' => $filedDate,
            'submission_ref' => mb_substr(trim($reference), 0, 60) ?: null,
            'notes' => mb_substr(trim($notes), 0, 255) ?: null,
        ];
        if ($existing) {
            $this->db->update('finance_vat_returns', $data, ['return_id' => $existing['return_id']]);
            $id = (int) $existing['return_id'];
            AuditLog::record('amend_vat_return', 'vat_return', $id, "{$period} amended: net " . number_format($figures['net_payable'], 2));
        } else {
            $id = $this->db->insert('finance_vat_returns', $data + ['period' => $period, 'status' => 'filed', 'created_by' => $userId ?: null]);
            AuditLog::record('file_vat_return', 'vat_return', $id, "{$period} filed: output " . number_format($figures['output_vat'], 2) . ', input ' . number_format($figures['input_vat'], 2));
        }
        return $figures + ['id' => $id, 'amended' => (bool) $existing];
    }

    /** Settles a filed return from a cash or bank account. */
    public function pay(int $returnId, int $paymentAccountId, string $paidDate, int $userId): array
    {
        $r = $this->db->query('SELECT * FROM finance_vat_returns WHERE return_id = ?', [$returnId])->fetch(\PDO::FETCH_ASSOC);
        if (!$r) {
            throw new FinanceException('VAT return not found.');
        }
        if ($r['status'] === 'paid') {
            throw new FinanceException("The {$r['period']} return is already paid.");
        }
        if ((float) $r['net_payable'] <= 0) {
            throw new FinanceException("The {$r['period']} return has nothing to pay (input VAT covers the output VAT).");
        }
        $acc = $this->accounts();
        $payFrom = $this->posting->account($paymentAccountId);
        if ($payFrom === null || !preg_match('/cash|bank/i', $payFrom['account_name'])) {
            throw new FinanceException('Choose the cash or bank account the VAT is paid from.');
        }

        return $this->posting->inTransaction(function () use ($r, $acc, $paymentAccountId, $paidDate, $userId) {
            $offset = null;
            if ((float) $r['input_vat'] > 0) {
                $offset = $this->posting->createVoucher([
                    'type' => 'Journal', 'date' => $paidDate,
                    'debit_account_id' => $acc['output']['account_id'], 'credit_account_id' => $acc['input']['account_id'],
                    'amount' => $r['input_vat'], 'description' => "VAT {$r['period']}: input VAT set off against output VAT",
                    'status' => 'posted',
                ], $userId);
            }
            $payment = $this->posting->createVoucher([
                'type' => 'Payment', 'date' => $paidDate,
                'debit_account_id' => $acc['output']['account_id'], 'credit_account_id' => $paymentAccountId,
                'amount' => $r['net_payable'], 'description' => "VAT {$r['period']} paid to NBR" . ($r['submission_ref'] ? " (return {$r['submission_ref']})" : ''),
                'status' => 'posted',
            ], $userId);
            $this->db->update('finance_vat_returns', [
                'status' => 'paid', 'paid_date' => $paidDate, 'payment_account_id' => $paymentAccountId,
                'offset_voucher_id' => $offset['id'] ?? null, 'payment_voucher_id' => $payment['id'],
            ], ['return_id' => $r['return_id']]);
            AuditLog::record('pay_vat_return', 'vat_return', (int) $r['return_id'], "{$r['period']} paid " . number_format((float) $r['net_payable'], 2) . " ({$payment['number']})");
            return ['period' => $r['period'], 'amount' => (float) $r['net_payable'], 'vouchers' => array_filter([$offset['number'] ?? null, $payment['number']])];
        });
    }
}
