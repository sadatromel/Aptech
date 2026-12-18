<?php

declare(strict_types=1);

namespace App\Controllers\Finance;

use App\Controllers\BaseController;
use App\Services\AuditLog;
use App\Services\Finance\FinanceException;
use App\Services\Finance\OpeningBalanceService;

class ChartOfAccountsController extends BaseController
{
    /** Audit log entity types shown on this page's audit trail */
    public const AUDITED = ['voucher', 'account', 'fiscal_year', 'cheque', 'bank_reconciliation', 'budget', 'fixed_asset', 'depreciation', 'vat_return', 'cost_center', 'profit_center'];

    public function index(): void
    {
        $this->requireAuth();

        // 1. Fetch Chart of Accounts
        $accounts = $this->db->query("
            SELECT * FROM chart_of_accounts 
            ORDER BY account_code ASC
        ")->fetchAll(\PDO::FETCH_ASSOC);

        // 2. Fetch Daybook / Daily Transactions from General Ledger
        $daybook = $this->db->query("
            SELECT gl.*, a.account_name, a.account_code, a.account_type, cc.cost_center_name, v.voucher_number
            FROM general_ledger gl
            LEFT JOIN chart_of_accounts a ON gl.account_id = a.account_id
            LEFT JOIN cost_centers cc ON gl.cost_center_id = cc.cost_center_id
            LEFT JOIN vouchers v ON v.id = gl.reference_id AND v.voucher_type = gl.reference_type
            ORDER BY gl.transaction_date DESC, gl.ledger_id DESC
            LIMIT 50
        ")->fetchAll(\PDO::FETCH_ASSOC);

        // 3. Audit trail of finance records (vouchers, accounts, fiscal years, ...)
        $auditLogs = AuditLog::latest(25, self::AUDITED);

        // 4. Fiscal years, newest first
        $today = date('Y-m-d');
        $fiscalYears = $this->db->query(
            'SELECT fy.*, u.username AS locked_by_name FROM fiscal_years fy LEFT JOIN users u ON u.user_id = fy.locked_by ORDER BY fy.start_date DESC'
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($fiscalYears as &$fy) {
            $fy['is_current'] = $today >= $fy['start_date'] && $today <= $fy['end_date'];
        }
        unset($fy);
        $nextFiscalStart = $fiscalYears
            ? date('Y-m-d', strtotime($fiscalYears[0]['end_date'] . ' +1 day'))
            : ((int) date('n') >= 7 ? date('Y') : (string) ((int) date('Y') - 1)) . '-07-01';

        $this->view('finance/accounts', [
            'pageTitle' => 'Chart of Accounts & Daybook',
            'activeModule' => 'finance',
            'activeSubModule' => 'accounts',
            'accounts' => $accounts,
            'daybook' => $daybook,
            'auditLogs' => $auditLogs,
            'fiscalYears' => $fiscalYears,
            'nextFiscalStart' => $nextFiscalStart,
            'openings' => \Core\Container::get(OpeningBalanceService::class)->byAccount(),
            'openingSummary' => \Core\Container::get(OpeningBalanceService::class)->summary(),
            'openingDate' => \Core\Container::get(OpeningBalanceService::class)->defaultDate(),
            'balanceSheetTypes' => OpeningBalanceService::BALANCE_SHEET,
        ]);
    }

    public function storeAccount(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $code = trim((string) ($_POST['account_code'] ?? ''));
        $name = trim((string) ($_POST['account_name'] ?? ''));
        $type = (string) ($_POST['account_type'] ?? 'Asset');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $types = ['Asset', 'Liability', 'Equity', 'Income', 'Expense', 'Current Asset', 'Fixed Asset', 'Current Liability', 'Revenue'];

        if ($code === '' || $name === '') {
            $_SESSION['error_message'] = 'Account code and name are required. Nothing was saved.';
        } elseif (!in_array($type, $types, true)) {
            $_SESSION['error_message'] = 'Choose an account type. Nothing was saved.';
        } elseif ($this->db->query('SELECT 1 FROM chart_of_accounts WHERE account_code = ?', [$code])->fetchColumn()) {
            $_SESSION['error_message'] = "Account code {$code} is already used. Nothing was saved.";
        } else {
            $id = $this->db->insert('chart_of_accounts', [
                'account_code' => $code,
                'account_name' => $name,
                'account_type' => $type,
                'status' => $status,
                'created_by' => $_SESSION['user_id'] ?? null,
            ]);
            AuditLog::record('create_account', 'account', $id, "{$code} {$name} ({$type})");
            $_SESSION['success_message'] = 'Account ' . $code . ' created.';
        }

        $this->redirect('finance/accounts');
    }

    /**
     * Sets an account's opening balance at the cut-over date: a balanced Journal
     * voucher against 3900 Opening Balance Equity (OpeningBalanceService).
     * Setting it again posts the difference; 0 clears it.
     */
    public function storeOpeningBalance(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $raw = trim((string) ($_POST['amount'] ?? ''));
        try {
            if ($raw === '' || !is_numeric($raw)) {
                throw new FinanceException('Enter the opening balance (0 clears it).');
            }
            $voucher = \Core\Container::get(OpeningBalanceService::class)->set(
                (int) ($_POST['account_id'] ?? 0),
                ($_POST['balance_type'] ?? 'debit') === 'credit' ? 'credit' : 'debit',
                (float) $raw,
                (string) ($_POST['as_of_date'] ?? ''),
                (int) ($_SESSION['user_id'] ?? 0)
            );
            $_SESSION['success_message'] = $voucher === null
                ? 'That is already the opening balance: nothing was posted.'
                : "Opening balance posted ({$voucher}) against 3900 Opening Balance Equity.";
        } catch (FinanceException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
        }

        $this->redirect('finance/accounts');
    }

    /**
     * Fiscal Period Lock: lock or reopen a fiscal year (action lock / unlock),
     * or add the next one (action add_year, start_date; runs 12 months).
     */
    public function storeFiscalYear(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $action = (string) ($_POST['action'] ?? '');
        $back = 'finance/accounts#audit-pane';

        if ($action === 'add_year') {
            $start = (string) ($_POST['start_date'] ?? '');
            $d = \DateTime::createFromFormat('Y-m-d', $start);
            if (!$d || $d->format('Y-m-d') !== $start) {
                $_SESSION['error_message'] = 'Enter the date the fiscal year starts. Nothing was saved.';
                $this->redirect($back);
                return;
            }
            $end = (clone $d)->modify('+1 year -1 day')->format('Y-m-d');
            $label = 'FY ' . $d->format('Y') . ($d->format('m-d') === '01-01' ? '' : '-' . ((int) $d->format('Y') + 1));
            $overlap = $this->db->query(
                'SELECT year_label FROM fiscal_years WHERE start_date <= ? AND end_date >= ? LIMIT 1',
                [$end, $start]
            )->fetchColumn();
            if ($overlap) {
                $_SESSION['error_message'] = "A fiscal year from {$start} to {$end} would overlap {$overlap}. Nothing was saved.";
            } else {
                $id = $this->db->insert('fiscal_years', ['year_label' => $label, 'start_date' => $start, 'end_date' => $end, 'status' => 'open']);
                AuditLog::record('add_fiscal_year', 'fiscal_year', $id, "{$label}: {$start} to {$end}");
                $_SESSION['success_message'] = "{$label} added ({$start} to {$end}), open for posting.";
            }
            $this->redirect($back);
            return;
        }

        $id = (int) ($_POST['fiscal_year_id'] ?? 0);
        $fy = $this->db->query('SELECT * FROM fiscal_years WHERE fiscal_year_id = ?', [$id])->fetch(\PDO::FETCH_ASSOC);
        if (!$fy || !in_array($action, ['lock', 'unlock'], true)) {
            $_SESSION['error_message'] = 'Choose a fiscal year, then Lock or Reopen. Nothing was saved.';
            $this->redirect($back);
            return;
        }

        if ($action === 'lock') {
            $pending = (int) $this->db->query(
                "SELECT COUNT(*) FROM vouchers WHERE status IN ('pending_approval', 'pending_release') AND transaction_date BETWEEN ? AND ?",
                [$fy['start_date'], $fy['end_date']]
            )->fetchColumn();
            if ($fy['status'] === 'locked') {
                $_SESSION['error_message'] = $fy['year_label'] . ' is already locked.';
            } elseif ($pending > 0) {
                $_SESSION['error_message'] = $fy['year_label'] . " still has {$pending} voucher(s) waiting for approval or release. Approve or reject them before locking it.";
            } else {
                $this->db->query("UPDATE fiscal_years SET status = 'locked', locked_by = ?, locked_at = NOW() WHERE fiscal_year_id = ?", [$_SESSION['user_id'] ?? null, $id]);
                AuditLog::record('lock_fiscal_year', 'fiscal_year', $id, $fy['year_label'] . ' locked');
                $_SESSION['success_message'] = $fy['year_label'] . ' locked: nothing can be posted into it until it is reopened.';
            }
        } else {
            if ($fy['status'] !== 'locked') {
                $_SESSION['error_message'] = $fy['year_label'] . ' is already open.';
            } else {
                $this->db->query("UPDATE fiscal_years SET status = 'open', locked_by = NULL, locked_at = NULL WHERE fiscal_year_id = ?", [$id]);
                AuditLog::record('reopen_fiscal_year', 'fiscal_year', $id, $fy['year_label'] . ' reopened');
                $_SESSION['success_message'] = $fy['year_label'] . ' reopened for posting.';
            }
        }

        $this->redirect($back);
    }
}