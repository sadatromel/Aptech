<?php

/**
 * Purchase returns (Procurement > Purchase Orders > Debit Notes & Returns):
 * goods sent back to a supplier against an accepted GRN, with a debit note.
 *
 *   procurement_returns        one return: the GRN, supplier, warehouse,
 *                              reason, whether the supplier replaces the
 *                              goods; draft -> approved. On approval: how it
 *                              was settled (accrual = GRNI reversed, bill =
 *                              debit note on the GRN's bill), how much was
 *                              taken off the bill and how much is a refund
 *                              due from the supplier (1310)
 *   procurement_return_lines   what is returned, per GRN line, at its price
 *   grn_lines.quantity_returned, grn.returned_value
 *                              approved returns against a GRN
 *
 * The table existed with only a header and a typed debit value (created by
 * PurchaseOrderController); its columns are widened and the rest added.
 * Account 1310 Advance to Suppliers is added when missing.
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_purchase_returns.php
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
$column = static fn (string $t, string $c): ?array => $db->query(
    'SELECT column_type AS column_type, is_nullable AS is_nullable FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
    [$t, $c]
)->fetch(\PDO::FETCH_ASSOC) ?: null;

if (!$tableExists('grn') || !$tableExists('grn_lines')) {
    echo "[purchase-returns] grn tables not present yet. Skipping.\n";
    return;
}

if (!$tableExists('procurement_returns')) {
    $db->query("CREATE TABLE procurement_returns (
        id INT NOT NULL AUTO_INCREMENT,
        return_no VARCHAR(50) NOT NULL,
        po_id INT NULL,
        return_date DATE NULL,
        qty_returned DECIMAL(12,2) NOT NULL DEFAULT 0,
        debit_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        reason TEXT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'draft',
        created_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY return_no (return_no)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "[purchase-returns] created procurement_returns\n";
}

// Widen the old columns: returns need not have a PO, quantities are decimal
$po = $column('procurement_returns', 'po_id');
if ($po && $po['is_nullable'] === 'NO') {
    $db->query('ALTER TABLE procurement_returns MODIFY po_id INT NULL');
    echo "[purchase-returns] procurement_returns.po_id may be empty\n";
}
$qty = $column('procurement_returns', 'qty_returned');
if ($qty && !str_starts_with($qty['column_type'], 'decimal')) {
    $db->query('ALTER TABLE procurement_returns MODIFY qty_returned DECIMAL(12,2) NOT NULL DEFAULT 0');
    echo "[purchase-returns] procurement_returns.qty_returned is decimal\n";
}
$amt = $column('procurement_returns', 'debit_amount');
if ($amt && $amt['column_type'] !== 'decimal(15,2)') {
    $db->query('ALTER TABLE procurement_returns MODIFY debit_amount DECIMAL(15,2) NOT NULL DEFAULT 0');
    echo "[purchase-returns] procurement_returns.debit_amount widened\n";
}

foreach ([
    ['procurement_returns', 'grn_id', 'ADD COLUMN grn_id INT NULL AFTER po_id, ADD KEY idx_pret_grn (grn_id)'],
    ['procurement_returns', 'vendor_id', 'ADD COLUMN vendor_id INT NULL AFTER grn_id'],
    ['procurement_returns', 'warehouse_id', 'ADD COLUMN warehouse_id INT NULL AFTER vendor_id'],
    ['procurement_returns', 'replace_goods', "ADD COLUMN replace_goods TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'supplier replaces: open on the PO again' AFTER reason"],
    ['procurement_returns', 'settled_against', "ADD COLUMN settled_against VARCHAR(20) NULL COMMENT 'accrual (GRNI reversed) or bill (debit note on the GRN bill)' AFTER status"],
    ['procurement_returns', 'bill_id', 'ADD COLUMN bill_id INT NULL COMMENT \'grn_bills the debit note went against\' AFTER settled_against'],
    ['procurement_returns', 'applied_to_bill', 'ADD COLUMN applied_to_bill DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER bill_id'],
    ['procurement_returns', 'advance_amount', "ADD COLUMN advance_amount DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'refund due from the supplier (1310)' AFTER applied_to_bill"],
    ['procurement_returns', 'created_by', 'ADD COLUMN created_by INT NULL AFTER advance_amount'],
    ['procurement_returns', 'approved_by', 'ADD COLUMN approved_by INT NULL AFTER created_by'],
    ['procurement_returns', 'approved_at', 'ADD COLUMN approved_at DATETIME NULL AFTER approved_by'],
    ['grn_lines', 'quantity_returned', "ADD COLUMN quantity_returned DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'sent back on approved purchase returns' AFTER quantity_rejected"],
    ['grn', 'returned_value', "ADD COLUMN returned_value DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'value of approved purchase returns' AFTER posted_value"],
] as [$table, $col, $ddl]) {
    if ($column($table, $col) === null) {
        $db->query("ALTER TABLE {$table} {$ddl}");
        echo "[purchase-returns] added {$table}.{$col}\n";
    }
}

if (!$tableExists('procurement_return_lines')) {
    $db->query("CREATE TABLE procurement_return_lines (
        id INT NOT NULL AUTO_INCREMENT,
        return_id INT NOT NULL,
        grn_line_id INT NOT NULL,
        item_id INT NOT NULL,
        quantity DECIMAL(12,2) NOT NULL,
        unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
        amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        inventory_account_id INT NULL COMMENT 'the account credited (the GRN line''s)',
        PRIMARY KEY (id),
        KEY idx_pretl_return (return_id),
        KEY idx_pretl_grnline (grn_line_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "[purchase-returns] created procurement_return_lines\n";
}

if ($tableExists('chart_of_accounts') && !$db->query("SELECT 1 FROM chart_of_accounts WHERE account_code = '1310'")->fetchColumn()) {
    $db->insert('chart_of_accounts', ['account_code' => '1310', 'account_name' => 'Advance to Suppliers', 'account_type' => 'Current Asset', 'status' => 'active']);
    echo "[purchase-returns] added account 1310 Advance to Suppliers\n";
}
