<?php

/**
 * Opening balances (Finance > Chart of Accounts > Opening Bal):
 *
 *   finance_opening_balances  one row per account: its opening balance (debit
 *                             positive, credit negative) at the cut-over date.
 *                             Each change is posted as a balanced Journal
 *                             voucher against 3900 Opening Balance Equity.
 *
 * Account 3900 Opening Balance Equity is added when missing.
 *
 * Opening balances were posted before as a single ledger line with no other
 * side (reference_type 'opening'); any such lines are reported here so they
 * can be re-entered (none are changed).
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_opening_balances.php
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

if (!$tableExists('chart_of_accounts') || !$tableExists('general_ledger')) {
    echo "[opening-balances] ledger tables not present yet. Skipping.\n";
    return;
}

if (!$tableExists('finance_opening_balances')) {
    $db->query("CREATE TABLE finance_opening_balances (
        id INT NOT NULL AUTO_INCREMENT,
        account_id INT NOT NULL,
        as_of_date DATE NOT NULL COMMENT 'the cut-over date: the same for every account',
        balance DECIMAL(15,2) NOT NULL COMMENT 'debit positive, credit negative',
        last_voucher_id INT NULL COMMENT 'the voucher that last changed it',
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        updated_by INT NULL,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_opening_account (account_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "[opening-balances] created finance_opening_balances\n";
}

if (!$db->query("SELECT 1 FROM chart_of_accounts WHERE account_code = '3900'")->fetchColumn()) {
    $db->insert('chart_of_accounts', ['account_code' => '3900', 'account_name' => 'Opening Balance Equity', 'account_type' => 'Equity', 'status' => 'active']);
    echo "[opening-balances] added account 3900 Opening Balance Equity\n";
}

$old = (int) $db->query("SELECT COUNT(*) FROM general_ledger WHERE reference_type = 'opening'")->fetchColumn();
if ($old > 0) {
    echo "[opening-balances] NOTE: {$old} one-sided opening balance line(s) from before (reference_type 'opening') are in general_ledger. "
        . "They are left as they are; review them and re-enter those balances so they post against 3900.\n";
}
