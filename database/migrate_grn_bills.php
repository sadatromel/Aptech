<?php

/**
 * Goods receipts in the ledger, and supplier bills matched to them:
 *
 *   grn.posted_value / posted_at  value put into stock and owed to the
 *                                 supplier as "received, not invoiced"
 *                                 (null = nothing posted yet: pending QC)
 *   grn.bill_id                   the supplier bill the GRN is on
 *   grn_lines.inventory_account_id the account its value was posted to
 *   grn_bills                     a supplier's invoice matched to one or more
 *                                 of their GRNs, posted as a payable
 *
 * Accounts added when missing: 2050 Goods Received Not Invoiced (GRNI),
 * 5300 Purchase Price Variance. Setting grn_bill_variance_pct (2): how far an
 * invoice may differ from the value of the GRNs it is matched to.
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_grn_bills.php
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

if (!$tableExists('grn') || !$tableExists('grn_lines')) {
    echo "[grn-bills] grn tables not present yet. Skipping.\n";
    return;
}

if (!$tableExists('grn_bills')) {
    $db->query("CREATE TABLE grn_bills (
        bill_id INT NOT NULL AUTO_INCREMENT,
        vendor_id INT NOT NULL,
        bill_no VARCHAR(50) NOT NULL COMMENT 'the supplier''s invoice number; the payable''s bill number',
        bill_date DATE NOT NULL,
        due_date DATE NOT NULL,
        grn_value DECIMAL(15,2) NOT NULL COMMENT 'value of the GRNs matched (posted to GRNI)',
        amount DECIMAL(15,2) NOT NULL COMMENT 'the invoice amount, the payable',
        variance DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'amount - grn_value, to purchase price variance',
        payable_id INT NULL COMMENT 'accounts_payable row',
        variance_voucher_id INT NULL,
        status ENUM('open','cancelled') NOT NULL DEFAULT 'open',
        remarks VARCHAR(255) NULL,
        cancel_reason VARCHAR(255) NULL,
        cancelled_at DATETIME NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (bill_id),
        KEY idx_grnbill_vendor (vendor_id),
        KEY idx_grnbill_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "[grn-bills] created grn_bills\n";
}

foreach ([
    ['grn', 'posted_value', "ADD COLUMN posted_value DECIMAL(15,2) NULL COMMENT 'value posted Dr inventory Cr GRNI' AFTER total_amount"],
    ['grn', 'posted_at', 'ADD COLUMN posted_at DATETIME NULL AFTER posted_value'],
    ['grn', 'bill_id', 'ADD COLUMN bill_id INT NULL AFTER posted_at, ADD KEY idx_grn_bill (bill_id)'],
    ['grn_lines', 'inventory_account_id', 'ADD COLUMN inventory_account_id INT NULL AFTER total_price'],
] as [$table, $column, $ddl]) {
    if (!$columnExists($table, $column)) {
        $db->query("ALTER TABLE {$table} {$ddl}");
        echo "[grn-bills] added {$table}.{$column}\n";
    }
}

foreach ([
    ['2050', 'Goods Received Not Invoiced (GRNI)', 'Current Liability'],
    ['5300', 'Purchase Price Variance', 'Expense'],
] as [$code, $name, $type]) {
    if ($tableExists('chart_of_accounts') && !$db->query('SELECT 1 FROM chart_of_accounts WHERE account_code = ?', [$code])->fetchColumn()) {
        $db->insert('chart_of_accounts', ['account_code' => $code, 'account_name' => $name, 'account_type' => $type, 'status' => 'active']);
        echo "[grn-bills] added account {$code} {$name}\n";
    }
}

if ($tableExists('settings') && !$db->query("SELECT 1 FROM settings WHERE setting_key = 'grn_bill_variance_pct'")->fetchColumn()) {
    $db->insert('settings', ['setting_key' => 'grn_bill_variance_pct', 'value' => '2']);
    echo "[grn-bills] added setting grn_bill_variance_pct = 2\n";
}
