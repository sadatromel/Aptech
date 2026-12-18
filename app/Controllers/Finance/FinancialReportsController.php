<?php

declare(strict_types=1);

namespace App\Controllers\Finance;

use App\Controllers\BaseController;
use App\Services\AuditLog;
use App\Services\Finance\FinanceException;
use App\Services\Finance\FixedAssetService;
use App\Services\Finance\GeneralLedgerService;
use App\Services\Finance\PostingService;
use App\Services\Finance\VatReturnService;
use Core\Container;

class FinancialReportsController extends BaseController
{
    public function index(): void
    {
        $this->requireAuth();

        $filters = [
            'company' => $this->request->get('company', 'Big Boss Corporation'),
            'ac_year' => $this->request->get('ac_year', '2025-2026'),
            'main_group' => $this->request->get('main_group', ''),
            'sub_group' => $this->request->get('sub_group', ''),
            'sub_sub_group' => $this->request->get('sub_sub_group', ''),
            'account_code' => $this->request->get('account_code', ''),
            'with_sub_code' => $this->request->get('with_sub_code', ''),
            'balance_type' => $this->request->get('balance_type', 'without_zero'),
            'date_from' => $this->request->get('date_from', ''),
            'date_to' => $this->request->get('date_to', date('Y-m-d'))
        ];

        $service = \Core\Container::get(\App\Services\Finance\GeneralLedgerService::class);
        $trialBalanceRaw = $service->getTrialBalance($filters);

        $trialBalance = [];
        $totalOpening = 0.00;
        $totalTBDebit = 0.00;
        $totalTBCredit = 0.00;
        foreach ($trialBalanceRaw as $tb) {
            $op = (float)$tb['opening_balance'];
            $dr = (float)$tb['total_debits'];
            $cr = (float)$tb['total_credits'];
            $totalOpening += $op;
            $totalTBDebit += $dr;
            $totalTBCredit += $cr;
            $trialBalance[] = [
                'account_code' => $tb['account_code'],
                'account_name' => $tb['account_name'],
                'account_type' => $tb['account_type'],
                'opening_balance' => $op,
                'total_debit' => $dr,
                'total_credit' => $cr
            ];
        }

        // Calculate Profit & Loss (Income Statement)
        $incomeStatement = [];
        $totalIncome = 0.00;
        $totalExpense = 0.00;
        foreach ($trialBalance as $tb) {
            $isIncome = in_array($tb['account_type'], ['Income', 'Revenue']);
            $isExpense = ($tb['account_type'] === 'Expense');
            
            if ($isIncome) {
                // Credit balance is normal for Income
                $bal = (float)$tb['total_credit'] - (float)$tb['total_debit'];
                if ($bal !== 0.0) {
                    $incomeStatement['income'][] = [
                        'account_code' => $tb['account_code'],
                        'account_name' => $tb['account_name'],
                        'balance' => $bal
                    ];
                    $totalIncome += $bal;
                }
            } elseif ($isExpense) {
                // Debit balance is normal for Expense
                $bal = (float)$tb['total_debit'] - (float)$tb['total_credit'];
                if ($bal !== 0.0) {
                    $incomeStatement['expense'][] = [
                        'account_code' => $tb['account_code'],
                        'account_name' => $tb['account_name'],
                        'balance' => $bal
                    ];
                    $totalExpense += $bal;
                }
            }
        }

        $netProfit = $totalIncome - $totalExpense;

        // Calculate Balance Sheet
        $balanceSheet = ['assets' => [], 'liabilities' => [], 'equity' => []];
        $totalAssets = 0.00;
        $totalLiabilities = 0.00;
        $totalEquity = 0.00;
        foreach ($trialBalance as $tb) {
            $isAsset = in_array($tb['account_type'], ['Asset', 'Current Asset', 'Fixed Asset']);
            $isLiability = in_array($tb['account_type'], ['Liability', 'Current Liability']);
            $isEquity = ($tb['account_type'] === 'Equity');

            if ($isAsset) {
                $bal = (float)$tb['total_debit'] - (float)$tb['total_credit'];
                if ($bal !== 0.0) {
                    $balanceSheet['assets'][] = ['code' => $tb['account_code'], 'name' => $tb['account_name'], 'balance' => $bal];
                    $totalAssets += $bal;
                }
            } elseif ($isLiability) {
                $bal = (float)$tb['total_credit'] - (float)$tb['total_debit'];
                if ($bal !== 0.0) {
                    $balanceSheet['liabilities'][] = ['code' => $tb['account_code'], 'name' => $tb['account_name'], 'balance' => $bal];
                    $totalLiabilities += $bal;
                }
            } elseif ($isEquity) {
                $bal = (float)$tb['total_credit'] - (float)$tb['total_debit'];
                if ($bal !== 0.0) {
                    $balanceSheet['equity'][] = ['code' => $tb['account_code'], 'name' => $tb['account_name'], 'balance' => $bal];
                    $totalEquity += $bal;
                }
            }
        }

        // Standard Financial Accounting: Include Current Period Retained Earnings (Net Profit) in Equity
        if ($netProfit !== 0.0) {
            $balanceSheet['equity'][] = [
                'code' => '3999',
                'name' => 'Retained Earnings / Current Period Net Profit',
                'balance' => $netProfit
            ];
            $totalEquity += $netProfit;
        }

        // 2. Budgets against what the ledger shows was spent in their fiscal year
        $budgets = $this->budgetsWithActuals();

        // 3. Fixed asset register
        $assetService = Container::get(FixedAssetService::class);
        $assets = $assetService->register();

        // 4. VAT returns: the last 12 months from the ledger's VAT accounts
        $vatService = Container::get(VatReturnService::class);
        $vatAccounts = $vatService->accounts();
        $vatRecords = $vatService->overview(12);

        // Choices for the forms
        $accountsByType = [];
        foreach ($this->db->query("SELECT account_id, account_code, account_name, account_type FROM chart_of_accounts WHERE status = 'active' ORDER BY account_code")->fetchAll(\PDO::FETCH_ASSOC) as $acc) {
            $accountsByType[$acc['account_type']][] = $acc;
        }
        $fixedAssetAccounts = $accountsByType['Fixed Asset'] ?? [];
        $fiscalYears = $this->db->query('SELECT * FROM fiscal_years ORDER BY start_date DESC')->fetchAll(\PDO::FETCH_ASSOC);
        $today = date('Y-m-d');
        $currentFiscalYearId = null;
        foreach ($fiscalYears as $fy) {
            if ($today >= $fy['start_date'] && $today <= $fy['end_date']) {
                $currentFiscalYearId = $fy['fiscal_year_id'];
            }
        }
        $this->view('finance/reports', [
            'pageTitle' => 'Financial Reports, Assets & Budgets',
            'activeModule' => 'finance',
            'activeSubModule' => 'reports',
            'filters' => $filters,
            'trialBalance' => $trialBalance,
            'totalOpening' => $totalOpening,
            'totalTBDebit' => $totalTBDebit,
            'totalTBCredit' => $totalTBCredit,
            'incomeStatement' => $incomeStatement,
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netProfit' => $netProfit,
            'balanceSheet' => $balanceSheet,
            'totalAssets' => $totalAssets,
            'totalLiabilities' => $totalLiabilities,
            'totalEquity' => $totalEquity,
            'budgets' => $budgets,
            'assets' => $assets,
            'vatRecords' => $vatRecords,
            'vatAccounts' => $vatAccounts,
            'fixedAssetAccounts' => $fixedAssetAccounts,
            'expenseAccounts' => $accountsByType['Expense'] ?? [],
            'cashBankAccounts' => Container::get(GeneralLedgerService::class)->getCashBankAccounts(),
            'costCenters' => $this->db->query("SELECT cost_center_id, cost_center_code, cost_center_name FROM cost_centers WHERE status = 'active' ORDER BY cost_center_code")->fetchAll(\PDO::FETCH_ASSOC),
            'fiscalYears' => $fiscalYears,
            'currentFiscalYearId' => $currentFiscalYearId,
            'today' => $today,
        ]);
    }

    public function trialBalance(): void
    {
        $this->requireAuth();

        $filters = [
            'company' => $this->request->get('company', 'Big Boss Corporation'),
            'ac_year' => $this->request->get('ac_year', '2025-2026'),
            'main_group' => $this->request->get('main_group', ''),
            'sub_group' => $this->request->get('sub_group', ''),
            'sub_sub_group' => $this->request->get('sub_sub_group', ''),
            'account_code' => $this->request->get('account_code', ''),
            'with_sub_code' => $this->request->get('with_sub_code', ''),
            'balance_type' => $this->request->get('balance_type', 'without_zero'),
            'date_from' => $this->request->get('date_from', ''),
            'date_to' => $this->request->get('date_to', date('Y-m-d')),
            'as_of_date' => $this->request->get('as_of_date', date('Y-m-d'))
        ];

        $service = \Core\Container::get(\App\Services\Finance\GeneralLedgerService::class);
        $trialBalance = $service->getTrialBalance($filters);

        $totalOpening = array_sum(array_column($trialBalance, 'opening_balance'));
        $totalDebits = array_sum(array_column($trialBalance, 'total_debits'));
        $totalCredits = array_sum(array_column($trialBalance, 'total_credits'));

        $this->view('finance/general_ledger/trial_balance', [
            'trial_balance' => $trialBalance,
            'total_opening' => $totalOpening,
            'total_debits' => $totalDebits,
            'total_credits' => $totalCredits,
            'filters' => $filters,
            'as_of_date' => !empty($filters['date_to']) ? $filters['date_to'] : $filters['as_of_date'],
            'is_balanced' => abs($totalDebits - $totalCredits) < 0.01,
        ]);
    }

    public function profitAndLoss(): void
    {
        $this->requireAuth();

        $dateFrom = $this->request->get('date_from', date('Y-01-01'));
        $dateTo = $this->request->get('date_to', date('Y-m-d'));

        $service = \Core\Container::get(\App\Services\Finance\GeneralLedgerService::class);

        $this->view('finance/reports/profit_and_loss', [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'data' => $service->getProfitAndLoss($dateFrom, $dateTo)
        ]);
    }

    public function balanceSheet(): void
    {
        $this->requireAuth();

        $asOfDate = $this->request->get('as_of_date', date('Y-m-d'));

        $service = \Core\Container::get(\App\Services\Finance\GeneralLedgerService::class);

        $this->view('finance/reports/balance_sheet', [
            'as_of_date' => $asOfDate,
            'data' => $service->getBalanceSheet($asOfDate)
        ]);
    }

    public function cashBook(): void
    {
        $this->requireAuth();

        $dateFrom = $this->request->get('date_from', date('Y-01-01'));
        $dateTo = $this->request->get('date_to', date('Y-m-d'));
        $accountId = $this->request->get('account_id', '');

        $service = \Core\Container::get(\App\Services\Finance\GeneralLedgerService::class);

        $this->view('finance/reports/cash_book', [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'account_id' => $accountId,
            'data' => $service->getCashBook($dateFrom, $dateTo, (int)$accountId),
            'cash_bank_accounts' => $service->getCashBankAccounts()
        ]);
    }

    /** Registers a fixed asset (the purchase itself is posted as a voucher). */
    public function storeAsset(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        try {
            Container::get(FixedAssetService::class)->create($_POST, (int) ($_SESSION['user_id'] ?? 0));
            $_SESSION['success_message'] = 'Asset ' . trim((string) $_POST['asset_code']) . ' added to the register.';
        } catch (FinanceException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
        }
        $this->redirect('finance/reports#assets-pane');
    }

    /** Posts a month's depreciation of every active asset. */
    public function postDepreciation(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $period = (string) ($_POST['period'] ?? '');
        try {
            $r = Container::get(FixedAssetService::class)->depreciate($period, (int) ($_SESSION['user_id'] ?? 0));
            $_SESSION['success_message'] = "Depreciation for {$period} posted: {$r['assets']} asset(s), " . number_format($r['total'], 2)
                . ' (voucher ' . implode(', ', $r['vouchers']) . ').';
        } catch (FinanceException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was posted.';
        }
        $this->redirect('finance/reports#assets-pane');
    }

    /**
     * Sets the budget of an expense account for a fiscal year, for the whole
     * company or one cost center; setting it again replaces the amount.
     */
    public function storeBudget(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $fyId = (int) ($_POST['fiscal_year_id'] ?? 0);
        $accountId = (int) ($_POST['account_id'] ?? 0);
        $costCenter = (int) ($_POST['cost_center_id'] ?? 0);
        $amount = round((float) ($_POST['amount'] ?? 0), 2);
        $back = 'finance/reports#budget-pane';

        $fy = $this->db->query('SELECT * FROM fiscal_years WHERE fiscal_year_id = ?', [$fyId])->fetch(\PDO::FETCH_ASSOC);
        $account = Container::get(PostingService::class)->account($accountId);
        $error = match (true) {
            !$fy => 'Choose the fiscal year.',
            $account === null || $account['account_type'] !== 'Expense' => 'Choose the expense account to budget.',
            $costCenter > 0 && !$this->db->query('SELECT 1 FROM cost_centers WHERE cost_center_id = ?', [$costCenter])->fetchColumn() => 'Choose an existing cost center.',
            $amount <= 0 => 'Enter a budget above zero.',
            default => null,
        };
        if ($error !== null) {
            $_SESSION['error_message'] = $error . ' Nothing was saved.';
            $this->redirect($back);
            return;
        }

        $existing = $this->db->query(
            'SELECT budget_id, amount FROM finance_budgets WHERE fiscal_year_id = ? AND account_id = ? AND cost_center_id = ?',
            [$fyId, $accountId, $costCenter]
        )->fetch(\PDO::FETCH_ASSOC);
        $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 255) ?: null;
        $what = "{$fy['year_label']} {$account['account_code']} {$account['account_name']}";
        if ($existing) {
            $this->db->update('finance_budgets', ['amount' => $amount, 'notes' => $notes], ['budget_id' => $existing['budget_id']]);
            AuditLog::record('update_budget', 'budget', (int) $existing['budget_id'], "{$what}: " . number_format((float) $existing['amount'], 2) . ' -> ' . number_format($amount, 2));
            $_SESSION['success_message'] = "Budget for {$what} changed to " . number_format($amount, 2) . '.';
        } else {
            $id = $this->db->insert('finance_budgets', [
                'fiscal_year_id' => $fyId, 'account_id' => $accountId, 'cost_center_id' => $costCenter,
                'amount' => $amount, 'notes' => $notes, 'created_by' => $_SESSION['user_id'] ?? null,
            ]);
            AuditLog::record('set_budget', 'budget', $id, "{$what}: " . number_format($amount, 2));
            $_SESSION['success_message'] = "Budget for {$what} set to " . number_format($amount, 2) . '.';
        }
        $this->redirect($back);
    }

    /** Files (or amends) the VAT return of a month from the ledger's figures. */
    public function storeVAT(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $period = (string) ($_POST['period'] ?? '');
        try {
            $r = Container::get(VatReturnService::class)->file(
                $period,
                (string) ($_POST['filed_date'] ?? date('Y-m-d')),
                (string) ($_POST['submission_ref'] ?? ''),
                (string) ($_POST['notes'] ?? ''),
                (int) ($_SESSION['user_id'] ?? 0)
            );
            $_SESSION['success_message'] = sprintf(
                'VAT return %s %s: output %s, input %s, %s %s.',
                $period, $r['amended'] ? 'amended' : 'recorded as filed',
                number_format($r['output_vat'], 2), number_format($r['input_vat'], 2),
                $r['net_payable'] >= 0 ? 'payable' : 'credit carried forward',
                number_format(abs($r['net_payable']), 2)
            );
        } catch (FinanceException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
        }
        $this->redirect('finance/reports#tax-pane');
    }

    /** Pays a filed VAT return from a cash or bank account. */
    public function payVAT(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        try {
            $r = Container::get(VatReturnService::class)->pay(
                $id,
                (int) ($_POST['payment_account_id'] ?? 0),
                (string) ($_POST['paid_date'] ?? date('Y-m-d')),
                (int) ($_SESSION['user_id'] ?? 0)
            );
            $_SESSION['success_message'] = "VAT for {$r['period']} paid: " . number_format($r['amount'], 2) . ' (voucher ' . implode(', ', $r['vouchers']) . ').';
        } catch (FinanceException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was posted.';
        }
        $this->redirect('finance/reports#tax-pane');
    }

    /** Budgets with the year's actual (ledger debits less credits) and what is left. */
    private function budgetsWithActuals(): array
    {
        $rows = $this->db->query(
            'SELECT b.*, fy.year_label, fy.start_date, fy.end_date, a.account_code, a.account_name, cc.cost_center_code, cc.cost_center_name
             FROM finance_budgets b
             JOIN fiscal_years fy ON fy.fiscal_year_id = b.fiscal_year_id
             JOIN chart_of_accounts a ON a.account_id = b.account_id
             LEFT JOIN cost_centers cc ON cc.cost_center_id = b.cost_center_id
             ORDER BY fy.start_date DESC, a.account_code, cc.cost_center_code'
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($rows as &$b) {
            $sql = 'SELECT COALESCE(SUM(debit_amount - credit_amount), 0) FROM general_ledger WHERE account_id = ? AND transaction_date BETWEEN ? AND ?';
            $params = [$b['account_id'], $b['start_date'], $b['end_date']];
            if ((int) $b['cost_center_id'] > 0) {
                $sql .= ' AND cost_center_id = ?';
                $params[] = $b['cost_center_id'];
            }
            $b['actual'] = round((float) $this->db->query($sql, $params)->fetchColumn(), 2);
            $b['variance'] = round((float) $b['amount'] - $b['actual'], 2);
            $b['used_pct'] = (float) $b['amount'] > 0 ? round($b['actual'] / (float) $b['amount'] * 100, 1) : 0;
        }
        return $rows;
    }
}