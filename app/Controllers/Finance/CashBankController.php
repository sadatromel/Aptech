<?php

declare(strict_types=1);

namespace App\Controllers\Finance;

use App\Controllers\BaseController;
use App\Services\AuditLog;
use App\Services\Finance\FinanceException;
use App\Services\Finance\GeneralLedgerService;
use App\Services\Finance\PostingService;
use Core\Container;

/**
 * Cash, Bank & Exchange: balances of the cash and bank ledger accounts,
 * transfers between them (posted as Contra vouchers), the cheque register
 * and bank reconciliations.
 */
class CashBankController extends BaseController
{
    public function index(): void
    {
        $this->requireAuth();

        $posting = $this->posting();
        $today = date('Y-m-d');

        $bankAccounts = $this->db->query('SELECT * FROM bank_information ORDER BY bank_name ASC')->fetchAll(\PDO::FETCH_ASSOC);
        $exchangeRates = $this->db->query('SELECT * FROM currencies ORDER BY is_base_currency DESC, currency_code ASC')->fetchAll(\PDO::FETCH_ASSOC);

        // Cash and bank ledger accounts with their balances from the ledger
        $cashBankAccounts = Container::get(GeneralLedgerService::class)->getCashBankAccounts();
        foreach ($cashBankAccounts as &$acc) {
            $row = $this->db->query(
                'SELECT account_code, account_type FROM chart_of_accounts WHERE account_id = ?',
                [$acc['account_id']]
            )->fetch(\PDO::FETCH_ASSOC);
            $acc['account_code'] = $row['account_code'] ?? '';
            $acc['is_bank'] = stripos($acc['account_name'], 'bank') !== false;
            $acc['balance'] = $posting->balance((int) $acc['account_id'], $today);
            $acc['last_movement'] = $this->db->query(
                'SELECT MAX(transaction_date) FROM general_ledger WHERE account_id = ?',
                [$acc['account_id']]
            )->fetchColumn() ?: null;
        }
        unset($acc);
        usort($cashBankAccounts, fn ($a, $b) => strcmp($a['account_code'], $b['account_code']));
        $bankLedgerAccounts = array_values(array_filter($cashBankAccounts, fn ($a) => $a['is_bank']));

        $cheques = $this->db->query(
            'SELECT c.*, a.account_code, a.account_name
             FROM finance_cheques c
             LEFT JOIN chart_of_accounts a ON a.account_id = c.account_id
             ORDER BY (c.status = \'pending\') DESC, c.issue_date DESC, c.cheque_id DESC
             LIMIT 100'
        )->fetchAll(\PDO::FETCH_ASSOC);

        $reconciliations = $this->db->query(
            'SELECT r.*, a.account_code, a.account_name, u.username
             FROM finance_bank_reconciliations r
             LEFT JOIN chart_of_accounts a ON a.account_id = r.account_id
             LEFT JOIN users u ON u.user_id = r.created_by
             ORDER BY r.reconciliation_id DESC
             LIMIT 10'
        )->fetchAll(\PDO::FETCH_ASSOC);

        $transfers = $this->db->query(
            "SELECT v.voucher_number, v.transaction_date, v.amount, v.description,
                    da.account_name AS to_name, ca.account_name AS from_name
             FROM vouchers v
             LEFT JOIN chart_of_accounts da ON da.account_id = v.debit_account_id
             LEFT JOIN chart_of_accounts ca ON ca.account_id = v.credit_account_id
             WHERE v.voucher_type = 'Contra' AND v.status = 'posted'
             ORDER BY v.transaction_date DESC, v.id DESC
             LIMIT 10"
        )->fetchAll(\PDO::FETCH_ASSOC);

        $this->view('finance/cash_bank', [
            'pageTitle' => 'Cash, Bank & Exchange Rates',
            'activeModule' => 'finance',
            'activeSubModule' => 'cash-bank',
            'bankAccounts' => $bankAccounts,
            'exchangeRates' => $exchangeRates,
            'cashBankAccounts' => $cashBankAccounts,
            'bankLedgerAccounts' => $bankLedgerAccounts,
            'cheques' => $cheques,
            'reconciliations' => $reconciliations,
            'transfers' => $transfers,
            'today' => $today,
        ]);
    }

    /** Moves money between two cash/bank accounts: a posted Contra voucher. */
    public function storeTransfer(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $from = (int) ($_POST['from_account_id'] ?? 0);
        $to = (int) ($_POST['to_account_id'] ?? 0);
        $amount = round((float) ($_POST['amount'] ?? 0), 2);
        $date = (string) ($_POST['transfer_date'] ?? date('Y-m-d'));
        $note = trim((string) ($_POST['description'] ?? ''));
        $back = 'finance/cash-bank#cash-pane';

        $allowed = array_column(Container::get(GeneralLedgerService::class)->getCashBankAccounts(), 'account_name', 'account_id');
        if (!isset($allowed[$from], $allowed[$to])) {
            $_SESSION['error_message'] = 'Choose the cash or bank account to move money from and to. Nothing was saved.';
            $this->redirect($back);
            return;
        }

        try {
            // Cash cannot go below zero; a bank account can (overdraft)
            if (stripos($allowed[$from], 'bank') === false) {
                $available = $this->posting()->balance($from, $date);
                if ($amount > $available) {
                    throw new FinanceException($allowed[$from] . ' holds ' . number_format($available, 2) . ' on ' . $date . ': it cannot pay out ' . number_format($amount, 2) . '.');
                }
            }
            $voucher = $this->posting()->createVoucher([
                'type' => 'Contra',
                'date' => $date,
                'debit_account_id' => $to,
                'credit_account_id' => $from,
                'amount' => $amount,
                'description' => $note !== '' ? $note : "Transfer from {$allowed[$from]} to {$allowed[$to]}",
                'status' => 'posted',
            ], (int) ($_SESSION['user_id'] ?? 0));
            $_SESSION['success_message'] = number_format($amount, 2) . " moved from {$allowed[$from]} to {$allowed[$to]} (Contra voucher {$voucher['number']}).";
        } catch (FinanceException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
        }

        $this->redirect($back);
    }

    /** Registers an issued or received cheque on a bank account. */
    public function storeCheque(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $chqNo = trim((string) ($_POST['cheque_no'] ?? ''));
        $accountId = (int) ($_POST['account_id'] ?? 0);
        $direction = ($_POST['direction'] ?? 'issued') === 'received' ? 'received' : 'issued';
        $party = trim((string) ($_POST['party'] ?? ''));
        $amount = round((float) ($_POST['amount'] ?? 0), 2);
        $issueDate = (string) ($_POST['issue_date'] ?? date('Y-m-d'));
        $back = 'finance/cash-bank';

        $account = $this->posting()->account($accountId);
        $error = match (true) {
            $chqNo === '' => 'Enter the cheque number.',
            $account === null || stripos($account['account_name'], 'bank') === false => 'Choose the bank account the cheque is drawn on or deposited to.',
            $amount <= 0 => 'Enter an amount above zero.',
            !$this->validDate($issueDate) => 'Enter the cheque date.',
            (bool) $this->db->query(
                'SELECT 1 FROM finance_cheques WHERE account_id = ? AND direction = ? AND cheque_no = ?',
                [$accountId, $direction, $chqNo]
            )->fetchColumn() => "Cheque {$chqNo} is already registered on this account.",
            default => null,
        };
        if ($error !== null) {
            $_SESSION['error_message'] = $error . ' Nothing was saved.';
            $this->redirect($back);
            return;
        }

        $id = $this->db->insert('finance_cheques', [
            'cheque_no' => $chqNo,
            'account_id' => $accountId,
            'direction' => $direction,
            'party' => $party !== '' ? mb_substr($party, 0, 150) : null,
            'amount' => $amount,
            'issue_date' => $issueDate,
            'status' => 'pending',
            'notes' => mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 255) ?: null,
            'created_by' => $_SESSION['user_id'] ?? null,
        ]);
        AuditLog::record('register_cheque', 'cheque', $id, ucfirst($direction) . " cheque {$chqNo} on {$account['account_name']}: " . number_format($amount, 2));
        $_SESSION['success_message'] = ucfirst($direction) . " cheque {$chqNo} registered as pending clearance.";
        $this->redirect($back);
    }

    /** Clears, bounces or cancels a pending cheque. */
    public function updateCheque(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $status = (string) ($_POST['status'] ?? '');
        $cheque = $this->db->query('SELECT * FROM finance_cheques WHERE cheque_id = ?', [$id])->fetch(\PDO::FETCH_ASSOC);
        $date = (string) ($_POST['clearance_date'] ?? date('Y-m-d'));

        if (!$cheque || !in_array($status, ['cleared', 'bounced', 'cancelled'], true)) {
            $_SESSION['error_message'] = 'Cheque not found, or no new status chosen.';
        } elseif ($cheque['status'] !== 'pending') {
            $_SESSION['error_message'] = "Cheque {$cheque['cheque_no']} is already {$cheque['status']}.";
        } elseif ($status === 'cleared' && (!$this->validDate($date) || $date < $cheque['issue_date'])) {
            $_SESSION['error_message'] = 'Enter a clearance date on or after the cheque date (' . $cheque['issue_date'] . ').';
        } else {
            $this->db->query(
                'UPDATE finance_cheques SET status = ?, clearance_date = ? WHERE cheque_id = ?',
                [$status, $status === 'cleared' ? $date : null, $id]
            );
            AuditLog::record('cheque_' . $status, 'cheque', $id, "Cheque {$cheque['cheque_no']} {$status}" . ($status === 'cleared' ? " on {$date}" : ''));
            $_SESSION['success_message'] = "Cheque {$cheque['cheque_no']} marked {$status}.";
        }

        $this->redirect('finance/cash-bank');
    }

    /**
     * Reconciles a bank account at a statement date:
     * statement balance + deposits in transit - outstanding cheques = ledger balance.
     * Cheques count as uncleared when still pending, or cleared after that date.
     */
    public function storeReconciliation(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $accountId = (int) ($_POST['account_id'] ?? 0);
        $date = (string) ($_POST['statement_date'] ?? '');
        $raw = $_POST['statement_balance'] ?? '';
        $account = $this->posting()->account($accountId);

        if ($account === null || stripos($account['account_name'], 'bank') === false || !$this->validDate($date) || !is_numeric($raw)) {
            $_SESSION['error_message'] = 'Choose the bank account and enter the statement date and closing balance. Nothing was saved.';
            $this->redirect('finance/cash-bank');
            return;
        }
        $statement = round((float) $raw, 2);

        $uncleared = fn (string $direction): float => round((float) $this->db->query(
            "SELECT COALESCE(SUM(amount), 0) FROM finance_cheques
             WHERE account_id = ? AND direction = ? AND issue_date <= ?
               AND (status = 'pending' OR (status = 'cleared' AND clearance_date > ?))",
            [$accountId, $direction, $date, $date]
        )->fetchColumn(), 2);
        $inTransit = $uncleared('received');
        $outstanding = $uncleared('issued');
        $book = $this->posting()->balance($accountId, $date);
        $difference = round($statement + $inTransit - $outstanding - $book, 2);
        $status = abs($difference) < 0.01 ? 'balanced' : 'difference';

        $id = $this->db->insert('finance_bank_reconciliations', [
            'account_id' => $accountId,
            'statement_date' => $date,
            'statement_balance' => $statement,
            'deposits_in_transit' => $inTransit,
            'outstanding_cheques' => $outstanding,
            'book_balance' => $book,
            'difference' => $difference,
            'status' => $status,
            'notes' => mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 255) ?: null,
            'created_by' => $_SESSION['user_id'] ?? null,
        ]);
        AuditLog::record('reconcile_bank', 'bank_reconciliation', $id, "{$account['account_name']} at {$date}: statement " . number_format($statement, 2) . ', difference ' . number_format($difference, 2));

        $summary = sprintf(
            'statement %s + deposits in transit %s - outstanding cheques %s = %s; ledger %s.',
            number_format($statement, 2), number_format($inTransit, 2), number_format($outstanding, 2),
            number_format($statement + $inTransit - $outstanding, 2), number_format($book, 2)
        );
        if ($status === 'balanced') {
            $_SESSION['success_message'] = "{$account['account_name']} reconciled at {$date}: {$summary}";
        } else {
            $_SESSION['error_message'] = "{$account['account_name']} does not reconcile at {$date}: {$summary} Difference "
                . number_format($difference, 2) . '. The reconciliation is saved; post the missing bank charges or receipts and reconcile again.';
        }
        $this->redirect('finance/cash-bank');
    }

    private function posting(): PostingService
    {
        return Container::get(PostingService::class);
    }

    private function validDate(string $date): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }
}
