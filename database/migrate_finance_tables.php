<?php

/**
 * Tables behind the Finance pages that were showing made-up data or saving
 * nothing:
 *
 *   fiscal_years                  fiscal years, open or locked (vouchers cannot
 *                                 be posted into a locked year)
 *   finance_cheques               cheque register (issued and received)
 *   finance_bank_reconciliations  statement vs book balance per bank account
 *   finance_budgets               budget per fiscal year, expense account and
 *                                 cost center (actuals come from the ledger)
 *   finance_fixed_assets          fixed asset register
 *   finance_depreciation_entries  depreciation posted per asset and month
 *   finance_vat_returns           monthly VAT returns (Mushak 9.1) from the
 *                                 ledger's VAT accounts
 *   finance_profit_centers        profit centers; cost centers belong to one
 *
 * and the columns cost_centers.profit_center_id, vouchers.cost_center_id and
 * accounts_payable.voucher_id (the voucher that posted the bill),
 * plus the ledger accounts these need (VAT input/output, accumulated
 * depreciation, office equipment, vehicles) when the chart lacks them.
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_finance_tables.php
 */

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Core\Container;
use Core\Database;

$db = Container::get(Database::class);

$tableExists = static fn (string $t): bool => (int) $db->query(
    'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
    [$t]
)->fetchColumn() > 0;
$columnExists = static fn (string $t, string $c): bool => (int) $db->query(
    'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
    [$t, $c]
)->fetchColumn() > 0;

if (!$tableExists('chart_of_accounts') || !$tableExists('general_ledger')) {
    echo "[finance] chart_of_accounts / general_ledger not present yet. Skipping.\n";
    return;
}

$tables = [
    'fiscal_years' => "CREATE TABLE fiscal_years (
        fiscal_year_id INT NOT NULL AUTO_INCREMENT,
        year_label VARCHAR(30) NOT NULL,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        status ENUM('open','locked') NOT NULL DEFAULT 'open',
        locked_by INT NULL,
        locked_at DATETIME NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (fiscal_year_id),
        UNIQUE KEY uq_fiscal_year_label (year_label)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'finance_cheques' => "CREATE TABLE finance_cheques (
        cheque_id INT NOT NULL AUTO_INCREMENT,
        cheque_no VARCHAR(50) NOT NULL,
        account_id INT NOT NULL COMMENT 'bank account in chart_of_accounts',
        direction ENUM('issued','received') NOT NULL DEFAULT 'issued',
        party VARCHAR(150) NULL COMMENT 'payee (issued) or drawer (received)',
        amount DECIMAL(15,2) NOT NULL,
        issue_date DATE NOT NULL,
        clearance_date DATE NULL,
        status ENUM('pending','cleared','bounced','cancelled') NOT NULL DEFAULT 'pending',
        notes VARCHAR(255) NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (cheque_id),
        UNIQUE KEY uq_cheque (account_id, direction, cheque_no),
        KEY idx_cheque_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'finance_bank_reconciliations' => "CREATE TABLE finance_bank_reconciliations (
        reconciliation_id INT NOT NULL AUTO_INCREMENT,
        account_id INT NOT NULL,
        statement_date DATE NOT NULL,
        statement_balance DECIMAL(15,2) NOT NULL,
        deposits_in_transit DECIMAL(15,2) NOT NULL DEFAULT 0,
        outstanding_cheques DECIMAL(15,2) NOT NULL DEFAULT 0,
        book_balance DECIMAL(15,2) NOT NULL,
        difference DECIMAL(15,2) NOT NULL,
        status ENUM('balanced','difference') NOT NULL,
        notes VARCHAR(255) NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (reconciliation_id),
        KEY idx_recon_account (account_id, statement_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'finance_budgets' => "CREATE TABLE finance_budgets (
        budget_id INT NOT NULL AUTO_INCREMENT,
        fiscal_year_id INT NOT NULL,
        account_id INT NOT NULL COMMENT 'expense account budgeted',
        cost_center_id INT NOT NULL DEFAULT 0 COMMENT '0 = whole company',
        amount DECIMAL(15,2) NOT NULL,
        notes VARCHAR(255) NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (budget_id),
        UNIQUE KEY uq_budget (fiscal_year_id, account_id, cost_center_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'finance_fixed_assets' => "CREATE TABLE finance_fixed_assets (
        asset_id INT NOT NULL AUTO_INCREMENT,
        asset_code VARCHAR(30) NOT NULL,
        asset_name VARCHAR(150) NOT NULL,
        asset_account_id INT NOT NULL,
        expense_account_id INT NOT NULL COMMENT 'depreciation expense',
        accumulated_account_id INT NOT NULL COMMENT 'accumulated depreciation',
        cost_center_id INT NULL,
        purchase_date DATE NOT NULL,
        purchase_cost DECIMAL(15,2) NOT NULL,
        salvage_value DECIMAL(15,2) NOT NULL DEFAULT 0,
        depreciation_method ENUM('straight_line','reducing_balance') NOT NULL DEFAULT 'straight_line',
        annual_rate DECIMAL(5,2) NOT NULL COMMENT 'percent per year',
        status ENUM('active','disposed') NOT NULL DEFAULT 'active',
        notes VARCHAR(255) NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (asset_id),
        UNIQUE KEY uq_asset_code (asset_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'finance_depreciation_entries' => "CREATE TABLE finance_depreciation_entries (
        entry_id INT NOT NULL AUTO_INCREMENT,
        asset_id INT NOT NULL,
        period CHAR(7) NOT NULL COMMENT 'YYYY-MM',
        amount DECIMAL(15,2) NOT NULL,
        voucher_id INT NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (entry_id),
        UNIQUE KEY uq_depreciation (asset_id, period)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'finance_vat_returns' => "CREATE TABLE finance_vat_returns (
        return_id INT NOT NULL AUTO_INCREMENT,
        period CHAR(7) NOT NULL COMMENT 'YYYY-MM',
        output_vat DECIMAL(15,2) NOT NULL,
        input_vat DECIMAL(15,2) NOT NULL,
        net_payable DECIMAL(15,2) NOT NULL,
        status ENUM('filed','paid') NOT NULL DEFAULT 'filed',
        submission_ref VARCHAR(60) NULL,
        filed_date DATE NOT NULL,
        paid_date DATE NULL,
        payment_account_id INT NULL,
        offset_voucher_id INT NULL COMMENT 'Journal: output VAT set off against input VAT',
        payment_voucher_id INT NULL COMMENT 'Payment: net VAT paid to NBR',
        notes VARCHAR(255) NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (return_id),
        UNIQUE KEY uq_vat_period (period)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'finance_profit_centers' => "CREATE TABLE finance_profit_centers (
        profit_center_id INT NOT NULL AUTO_INCREMENT,
        profit_center_code VARCHAR(20) NOT NULL,
        profit_center_name VARCHAR(100) NOT NULL,
        status ENUM('active','inactive') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (profit_center_id),
        UNIQUE KEY uq_profit_center_code (profit_center_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

foreach ($tables as $name => $ddl) {
    if (!$tableExists($name)) {
        $db->query($ddl);
        echo "[finance] Created {$name}.\n";
    }
}

$columns = [
    ['cost_centers', 'profit_center_id', 'ALTER TABLE cost_centers ADD COLUMN profit_center_id INT NULL AFTER cost_center_code'],
    ['vouchers', 'cost_center_id', 'ALTER TABLE vouchers ADD COLUMN cost_center_id INT NULL AFTER credit_account_id'],
    ['accounts_payable', 'voucher_id', 'ALTER TABLE accounts_payable ADD COLUMN voucher_id INT NULL AFTER po_id'],
    // Commercial invoices are raised to customers (not buyers): their receivable names the customer
    ['accounts_receivable', 'customer_id', 'ALTER TABLE accounts_receivable ADD COLUMN customer_id INT NULL AFTER buyer_id'],
];
foreach ($columns as [$table, $column, $ddl]) {
    if ($tableExists($table) && !$columnExists($table, $column)) {
        $db->query($ddl);
        echo "[finance] Added {$table}.{$column}.\n";
    }
}

// Fiscal years run July to June in Bangladesh. With none defined, add the
// current one and the one before, both open.
if ((int) $db->query('SELECT COUNT(*) FROM fiscal_years')->fetchColumn() === 0) {
    $startYear = (int) date('n') >= 7 ? (int) date('Y') : (int) date('Y') - 1;
    foreach ([$startYear - 1, $startYear] as $y) {
        $db->insert('fiscal_years', [
            'year_label' => sprintf('FY %d-%d', $y, $y + 1),
            'start_date' => sprintf('%d-07-01', $y),
            'end_date' => sprintf('%d-06-30', $y + 1),
            'status' => 'open',
        ]);
    }
    echo "[finance] Added fiscal years FY " . ($startYear - 1) . '-' . $startYear . " and FY {$startYear}-" . ($startYear + 1) . ".\n";
}

// Ledger accounts the new pages post to, added only when no account has the code
$accounts = [
    ['1330', 'VAT Current Account - Input VAT', 'Current Asset'],
    ['1430', 'Office Equipment & Furniture', 'Fixed Asset'],
    ['1440', 'Vehicles', 'Fixed Asset'],
    ['1490', 'Accumulated Depreciation', 'Fixed Asset'],
    ['2400', 'VAT Payable - Output VAT', 'Current Liability'],
    ['7080', 'Depreciation - Office Equipment & Vehicles', 'Expense'],
];
$added = 0;
foreach ($accounts as [$code, $name, $type]) {
    if ((int) $db->query('SELECT COUNT(*) FROM chart_of_accounts WHERE account_code = ?', [$code])->fetchColumn() === 0) {
        $db->insert('chart_of_accounts', ['account_code' => $code, 'account_name' => $name, 'account_type' => $type, 'status' => 'active']);
        $added++;
    }
}
if ($added) {
    echo "[finance] Added {$added} ledger account(s).\n";
}

echo "[finance] Finance tables are up to date.\n";
