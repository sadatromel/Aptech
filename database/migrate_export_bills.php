<?php

/**
 * Export proceeds realization (Commercial > Export Bills):
 *
 *   export_bills            shipping documents submitted to the bank against
 *                           an export L/C (or sales contract); its receivable
 *                           (accounts_receivable) is posted on submission
 *   export_bill_documents   the export invoices (export_documents) on a bill
 *   export_realizations     what the bank received against a bill and how it
 *                           was distributed (net, ERQ, back-to-back margin,
 *                           loan adjustment, charges, tax at source, short
 *                           realization written off, exchange difference)
 *   chart_of_accounts       + 4400 Exchange Gain / Loss, when no account is
 *                           named like it (needed for non-base-currency bills)
 *
 * Also defines View / Create / Edit Export Bills and, on first definition,
 * grants them to whoever holds View / Create Export Documents.
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_export_bills.php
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

if (!$tableExists('letters_of_credit') || !$tableExists('export_documents')) {
    echo "[export-bills] letters_of_credit / export_documents not present yet. Skipping.\n";
    return;
}

$tables = [
    'export_bills' => "CREATE TABLE export_bills (
        bill_id INT NOT NULL AUTO_INCREMENT,
        bill_no VARCHAR(30) NOT NULL,
        lc_id INT NOT NULL COMMENT 'export L/C or sales contract (letters_of_credit)',
        buyer_id INT NULL,
        currency VARCHAR(10) NOT NULL DEFAULT 'USD',
        bill_amount DECIMAL(15,2) NOT NULL,
        base_rate DECIMAL(15,6) NOT NULL DEFAULT 1 COMMENT 'base currency per unit of the bill currency at submission',
        submission_date DATE NOT NULL,
        bank_ref VARCHAR(60) NULL COMMENT 'the bank''s bill reference (FDBC / FDBP no.)',
        negotiating_bank VARCHAR(150) NULL,
        status ENUM('submitted','accepted','partially_realized','realized','cancelled') NOT NULL DEFAULT 'submitted',
        acceptance_date DATE NULL,
        maturity_date DATE NULL,
        receivable_id INT NULL COMMENT 'accounts_receivable row posted on submission',
        realized_amount DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'bill currency, through this module',
        short_amount DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'bill currency written off on the final realization',
        remarks VARCHAR(255) NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        cancelled_at DATETIME NULL,
        cancel_reason VARCHAR(255) NULL,
        PRIMARY KEY (bill_id),
        UNIQUE KEY uq_export_bill_no (bill_no),
        KEY idx_export_bill_lc (lc_id),
        KEY idx_export_bill_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'export_bill_documents' => "CREATE TABLE export_bill_documents (
        id INT NOT NULL AUTO_INCREMENT,
        bill_id INT NOT NULL,
        document_id INT NOT NULL COMMENT 'export_documents.document_id',
        PRIMARY KEY (id),
        UNIQUE KEY uq_bill_document (bill_id, document_id),
        KEY idx_bill_document (document_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'export_realizations' => "CREATE TABLE export_realizations (
        realization_id INT NOT NULL AUTO_INCREMENT,
        bill_id INT NOT NULL,
        realization_date DATE NOT NULL,
        bank_ref VARCHAR(60) NULL,
        rate DECIMAL(15,6) NOT NULL DEFAULT 1 COMMENT 'base currency per unit on the day',
        realized_amount DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'bill currency received (all parts below)',
        net_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        net_account_id INT NULL,
        erq_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        btb_margin_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        loan_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        charges_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        tax_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        short_amount DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'bill currency written off (final realization)',
        settled_base DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'receivable cleared, base currency',
        fx_amount DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'base: + exchange gain, - loss',
        remarks VARCHAR(255) NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (realization_id),
        KEY idx_realization_bill (bill_id),
        KEY idx_realization_date (realization_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];
foreach ($tables as $name => $ddl) {
    if ($tableExists($name)) {
        echo "[export-bills] {$name} exists\n";
        continue;
    }
    $db->query($ddl);
    echo "[export-bills] created {$name}\n";
}

// The exchange difference account
if ($tableExists('chart_of_accounts')
    && !$db->query("SELECT 1 FROM chart_of_accounts WHERE account_name LIKE 'Exchange Gain%' OR account_code = '4400'")->fetchColumn()) {
    $db->insert('chart_of_accounts', ['account_code' => '4400', 'account_name' => 'Exchange Gain / Loss', 'account_type' => 'Income', 'status' => 'active']);
    echo "[export-bills] added account 4400 Exchange Gain / Loss\n";
}

// Permissions, seeded from the export documents ones on first definition
$defs = [
    ['View Export Bills', 'view_export_bills', 'Can view export bills and realizations', ['View Export Documents', 'view_export_documents']],
    ['Create Export Bills', 'create_export_bills', 'Can submit export bills to the bank', ['Create Export Documents', 'create_export_documents']],
    ['Edit Export Bills', 'edit_export_bills', 'Can record acceptance and realization of export bills, and cancel them', ['Create Export Documents', 'create_export_documents']],
];
foreach ($defs as [$name, $code, $description, $seed]) {
    if (!$tableExists('permissions')
        || $db->query('SELECT 1 FROM permissions WHERE permission_code = ? OR permission_name = ?', [$code, $name])->fetchColumn()) {
        continue;
    }
    $db->query("INSERT INTO permissions (permission_name, permission_code, description, module, category) VALUES (?, ?, ?, 'commercial', 'view')", [$name, $code, $description]);
    $granted = 0;
    foreach (['role_permissions' => 'role_id', 'user_permissions' => 'user_id'] as $table => $owner) {
        $flag = str_starts_with($code, 'view_') ? 'can_view' : 'can_create';
        $holders = $db->query(
            "SELECT {$owner} AS owner, MAX(module) AS module FROM {$table} WHERE page_name IN (?, ?) GROUP BY {$owner} HAVING MAX({$flag}) = 1",
            $seed
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($holders as $h) {
            $db->query(
                "INSERT INTO {$table} ({$owner}, module, page_name, can_view, can_create, can_edit, can_delete, can_approve) VALUES (?, ?, ?, 1, 1, 1, 1, 1)",
                [$h['owner'], $h['module'] ?: 'commercial', $name]
            );
            $granted++;
        }
    }
    echo "[export-bills] defined {$name}; granted to {$granted} holder(s) of {$seed[0]}\n";
}
