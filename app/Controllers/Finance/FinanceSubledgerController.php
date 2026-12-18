<?php

declare(strict_types=1);

namespace App\Controllers\Finance;

use App\Controllers\BaseController;
use App\Services\AuditLog;
use App\Services\Finance\FinanceException;
use App\Services\Finance\GeneralLedgerService;
use App\Services\Finance\SubledgerService;
use Core\Container;

/**
 * Receivables and payables (posted to the ledger through SubledgerService),
 * party statements, cost centers and the profit centers they roll up into.
 */
class FinanceSubledgerController extends BaseController
{
    public function index(): void
    {
        $this->requireAuth();

        $receivables = $this->db->query(
            'SELECT ar.*, COALESCE(b.buyer_name, c.customer_name) AS buyer_name, COALESCE(b.buyer_code, c.customer_code) AS buyer_code
             FROM accounts_receivable ar
             LEFT JOIN buyers b ON ar.buyer_id = b.buyer_id
             LEFT JOIN customers c ON ar.customer_id = c.customer_id
             ORDER BY (ar.status = \'paid\'), ar.due_date, ar.receivable_id DESC'
        )->fetchAll(\PDO::FETCH_ASSOC);

        $payables = $this->db->query(
            'SELECT ap.*, v.vendor_name, v.vendor_code
             FROM accounts_payable ap
             LEFT JOIN vendors v ON ap.vendor_id = v.vendor_id
             ORDER BY (ap.status = \'paid\'), ap.due_date, ap.payable_id DESC'
        )->fetchAll(\PDO::FETCH_ASSOC);

        $costCenters = $this->db->query(
            'SELECT cc.*, pc.profit_center_code, pc.profit_center_name
             FROM cost_centers cc
             LEFT JOIN finance_profit_centers pc ON pc.profit_center_id = cc.profit_center_id
             ORDER BY cc.cost_center_code ASC'
        )->fetchAll(\PDO::FETCH_ASSOC);

        // Profit centers with this fiscal year's income and expense, from ledger
        // lines carrying one of their cost centers
        $fy = $this->db->query('SELECT * FROM fiscal_years WHERE CURDATE() BETWEEN start_date AND end_date LIMIT 1')->fetch(\PDO::FETCH_ASSOC);
        $from = $fy['start_date'] ?? date('Y-01-01');
        $to = $fy['end_date'] ?? date('Y-12-31');
        $profitCenters = $this->db->query(
            "SELECT pc.*,
                    (SELECT COUNT(*) FROM cost_centers c WHERE c.profit_center_id = pc.profit_center_id) AS cost_center_count,
                    COALESCE(SUM(CASE WHEN a.account_type IN ('Income', 'Revenue') THEN gl.credit_amount - gl.debit_amount END), 0) AS income,
                    COALESCE(SUM(CASE WHEN a.account_type = 'Expense' THEN gl.debit_amount - gl.credit_amount END), 0) AS expense
             FROM finance_profit_centers pc
             LEFT JOIN cost_centers cc ON cc.profit_center_id = pc.profit_center_id
             LEFT JOIN general_ledger gl ON gl.cost_center_id = cc.cost_center_id AND gl.transaction_date BETWEEN ? AND ?
             LEFT JOIN chart_of_accounts a ON a.account_id = gl.account_id
             GROUP BY pc.profit_center_id
             ORDER BY pc.profit_center_code",
            [$from, $to]
        )->fetchAll(\PDO::FETCH_ASSOC);

        $accounts = $this->db->query("SELECT account_id, account_code, account_name, account_type FROM chart_of_accounts WHERE status = 'active' ORDER BY account_code")->fetchAll(\PDO::FETCH_ASSOC);

        $this->view('finance/subledgers', [
            'pageTitle' => 'Subledgers, Cost & Profit Centers',
            'activeModule' => 'finance',
            'activeSubModule' => 'subledgers',
            'receivables' => $receivables,
            'payables' => $payables,
            // Back-to-back bills in another currency: paid in that currency at a rate (exchange difference to 4400)
            'fxBills' => Container::get(\App\Services\Commercial\LcService::class)->foreignBillsByPayable(),
            'baseCurrency' => Container::get(\App\Services\Commercial\LcService::class)->baseCurrency(),
            'costCenters' => $costCenters,
            'profitCenters' => $profitCenters,
            'profitPeriod' => $fy['year_label'] ?? "{$from} to {$to}",
            'buyers' => $this->db->query("SELECT buyer_id, buyer_name FROM buyers WHERE status = 'active' ORDER BY buyer_name")->fetchAll(\PDO::FETCH_ASSOC),
            'vendors' => $this->db->query("SELECT vendor_id, vendor_name FROM vendors WHERE status = 'active' ORDER BY vendor_name")->fetchAll(\PDO::FETCH_ASSOC),
            'revenueAccounts' => array_values(array_filter($accounts, fn ($a) => in_array($a['account_type'], ['Income', 'Revenue'], true))),
            'billAccounts' => array_values(array_filter($accounts, fn ($a) => in_array($a['account_type'], ['Expense', 'Current Asset', 'Fixed Asset'], true)
                && !preg_match('/cash|bank|receivable|vat/i', $a['account_name']))),
            'cashBankAccounts' => Container::get(GeneralLedgerService::class)->getCashBankAccounts(),
            'today' => date('Y-m-d'),
        ]);
    }

    /** New sales invoice: receivable + Journal Dr receivables, Cr revenue. */
    public function storeReceipt(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $this->subledger()->recordReceivable($_POST, (int) ($_SESSION['user_id'] ?? 0));
            $_SESSION['success_message'] = 'Sales invoice ' . trim((string) $_POST['invoice_number']) . ' registered and posted to the ledger.';
        } catch (FinanceException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
        }
        $this->redirect('finance/subledgers');
    }

    /** New supplier bill: payable + Journal Dr expense/stock, Cr payables. */
    public function storePayment(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $this->subledger()->recordPayable($_POST, (int) ($_SESSION['user_id'] ?? 0));
            $_SESSION['success_message'] = 'Supplier bill ' . trim((string) $_POST['bill_number']) . ' registered and posted to the ledger.';
        } catch (FinanceException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
        }
        $this->redirect('finance/subledgers#payable-pane');
    }

    /** Money received against a sales invoice. */
    public function receive(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $r = $this->subledger()->receive($id, (float) ($_POST['amount'] ?? 0), (string) ($_POST['payment_date'] ?? ''),
                (int) ($_POST['bank_account_id'] ?? 0), trim((string) ($_POST['reference'] ?? '')), (int) ($_SESSION['user_id'] ?? 0));
            $_SESSION['success_message'] = 'Receipt posted (' . $r['voucher'] . '); ' . number_format($r['outstanding'], 2) . ' still outstanding.';
        } catch (FinanceException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
        }
        $this->redirect('finance/subledgers');
    }

    /**
     * Money paid against a supplier bill. A back-to-back L/C bill in another
     * currency is paid in that currency at the bank's rate (fx_amount, rate),
     * through LcService::payBill: the payable is settled at its acceptance
     * rate and the exchange difference posts to 4400. A plain amount is refused
     * for it, so the difference cannot be skipped.
     */
    public function payBill(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $lcs = Container::get(\App\Services\Commercial\LcService::class);
        $fx = $lcs->foreignBillsByPayable($id)[$id] ?? null;
        try {
            if ($fx) {
                if (trim((string) ($_POST['fx_amount'] ?? '')) === '') {
                    throw new FinanceException("Bill {$fx['bill_no']} is in {$fx['currency']} (back-to-back L/C {$fx['lc_number']}): enter the amount in {$fx['currency']} and the bank's rate.");
                }
                $r = $lcs->payBill($fx['bill_id'], [
                    'payment_date' => (string) ($_POST['payment_date'] ?? ''), 'amount' => (string) $_POST['fx_amount'],
                    'rate' => (string) ($_POST['rate'] ?? ''), 'bank_account_id' => (int) ($_POST['bank_account_id'] ?? 0),
                    'reference' => trim((string) ($_POST['reference'] ?? '')),
                ], $userId);
                $_SESSION['success_message'] = "Payment posted ({$r['voucher']})"
                    . (abs($r['fx']) >= 0.01 ? '; exchange ' . ($r['fx'] > 0 ? 'loss ' : 'gain ') . number_format(abs($r['fx']), 2) . ' posted to 4400' : '')
                    . "; {$fx['currency']} " . number_format($r['outstanding'], 2) . ' still outstanding.';
            } else {
                $r = $this->subledger()->pay($id, (float) ($_POST['amount'] ?? 0), (string) ($_POST['payment_date'] ?? ''),
                    (int) ($_POST['bank_account_id'] ?? 0), trim((string) ($_POST['reference'] ?? '')), $userId);
                $_SESSION['success_message'] = 'Payment posted (' . $r['voucher'] . '); ' . number_format($r['outstanding'], 2) . ' still outstanding.';
            }
        } catch (FinanceException | \App\Services\Commercial\LcException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
        }
        $this->redirect('finance/subledgers#payable-pane');
    }

    public function statement(): void
    {
        $this->requireAuth();
        $kind = ($_GET['type'] ?? 'buyer') === 'vendor' ? 'vendor' : 'buyer';
        $asOf = (string) ($_GET['as_of'] ?? date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $asOf)) {
            $asOf = date('Y-m-d');
        }
        try {
            $data = $this->subledger()->statement($kind, (int) ($_GET['id'] ?? 0), $asOf);
        } catch (FinanceException $e) {
            $_SESSION['error_message'] = $e->getMessage();
            $this->redirect('finance/subledgers' . ($kind === 'vendor' ? '#payable-pane' : ''));
            return;
        }
        $this->view('finance/statement', $data + [
            'pageTitle' => ($kind === 'buyer' ? 'Customer' : 'Supplier') . ' Statement - ' . $data['party']['name'],
            'activeModule' => 'finance',
            'activeSubModule' => 'subledgers',
            'kind' => $kind,
            'asOf' => $asOf,
        ]);
    }

    public function storeCostCenter(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $code = trim((string) ($_POST['cost_center_code'] ?? ''));
        $name = trim((string) ($_POST['cost_center_name'] ?? ''));
        $profitCenter = (int) ($_POST['profit_center_id'] ?? 0) ?: null;
        $back = 'finance/subledgers#centers-pane';

        $error = match (true) {
            $code === '' || $name === '' => 'Cost center code and name are required.',
            mb_strlen($code) > 20 || mb_strlen($name) > 100 => 'The cost center code can be at most 20 characters, and the name 100.',
            (bool) $this->db->query('SELECT 1 FROM cost_centers WHERE cost_center_code = ?', [$code])->fetchColumn() => "Cost center code {$code} is already used.",
            $profitCenter !== null && !$this->db->query('SELECT 1 FROM finance_profit_centers WHERE profit_center_id = ?', [$profitCenter])->fetchColumn() => 'Choose an existing profit center.',
            default => null,
        };
        if ($error !== null) {
            $_SESSION['error_message'] = $error . ' Nothing was saved.';
            $this->redirect($back);
            return;
        }
        $id = $this->db->insert('cost_centers', [
            'cost_center_code' => $code, 'cost_center_name' => $name, 'profit_center_id' => $profitCenter, 'status' => 'active',
        ]);
        AuditLog::record('create_cost_center', 'cost_center', $id, "{$code} {$name}");
        $_SESSION['success_message'] = 'Cost center ' . $code . ' created.';
        $this->redirect($back);
    }

    /** Changes a cost center's profit center or status. */
    public function updateCostCenter(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $cc = $this->db->query('SELECT * FROM cost_centers WHERE cost_center_id = ?', [$id])->fetch(\PDO::FETCH_ASSOC);
        $profitCenter = (int) ($_POST['profit_center_id'] ?? 0) ?: null;
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        if (!$cc) {
            $_SESSION['error_message'] = 'Cost center not found.';
        } elseif ($profitCenter !== null && !$this->db->query('SELECT 1 FROM finance_profit_centers WHERE profit_center_id = ?', [$profitCenter])->fetchColumn()) {
            $_SESSION['error_message'] = 'Choose an existing profit center. Nothing was saved.';
        } else {
            $this->db->query('UPDATE cost_centers SET profit_center_id = ?, status = ? WHERE cost_center_id = ?', [$profitCenter, $status, $id]);
            AuditLog::record('update_cost_center', 'cost_center', $id, "{$cc['cost_center_code']}: profit center " . ($profitCenter ?? 'none') . ", {$status}");
            $_SESSION['success_message'] = 'Cost center ' . $cc['cost_center_code'] . ' updated.';
        }
        $this->redirect('finance/subledgers#centers-pane');
    }

    public function storeProfitCenter(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $code = trim((string) ($_POST['profit_center_code'] ?? ''));
        $name = trim((string) ($_POST['profit_center_name'] ?? ''));
        $error = match (true) {
            $code === '' || $name === '' => 'Profit center code and name are required.',
            mb_strlen($code) > 20 || mb_strlen($name) > 100 => 'The profit center code can be at most 20 characters, and the name 100.',
            (bool) $this->db->query('SELECT 1 FROM finance_profit_centers WHERE profit_center_code = ?', [$code])->fetchColumn() => "Profit center code {$code} is already used.",
            default => null,
        };
        if ($error !== null) {
            $_SESSION['error_message'] = $error . ' Nothing was saved.';
        } else {
            $id = $this->db->insert('finance_profit_centers', ['profit_center_code' => $code, 'profit_center_name' => $name, 'status' => 'active']);
            AuditLog::record('create_profit_center', 'profit_center', $id, "{$code} {$name}");
            $_SESSION['success_message'] = "Profit center {$code} created. Assign cost centers to it to see its results.";
        }
        $this->redirect('finance/subledgers#centers-pane');
    }

    private function subledger(): SubledgerService
    {
        return Container::get(SubledgerService::class);
    }
}
