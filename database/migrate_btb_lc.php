<?php

/**
 * Back-to-back L/Cs (Commercial > Letters of Credit):
 *
 *   letters_of_credit   + master_lc_id (a back-to-back L/C's export L/C),
 *                       vendor_id (its supplier), btb_limit_pct (an export
 *                       L/C's back-to-back entitlement), pi_number,
 *                       payment_terms (sight / deferred / upas),
 *                       cancel_reason, cancelled_at, updated_by; status
 *                       gains 'closed' (fully drawn, accepted and paid)
 *   lc_amendments       changes of amount, expiry and last shipment date
 *   btb_lc_bookings     the fabric / trims bookings a back-to-back L/C pays for
 *   btb_lc_bills        the supplier's bills (shipping documents) against a
 *                       back-to-back L/C: received -> accepted (payable
 *                       posted, maturity set) -> paid, or refused
 *   accounts_payable    + control_account_id: the liability account a
 *                       payable is posted to and settled from (null = the
 *                       default supplier payables account)
 *
 * Also defines "Edit Letters of Credit" (amend, bills, cancel) and, when it
 * is defined here for the first time, grants it to whoever holds "Create
 * Letters of Credit".
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_btb_lc.php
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

if (!$tableExists('letters_of_credit')) {
    echo "[btb-lc] letters_of_credit not present yet. Skipping.\n";
    return;
}

$columns = [
    ['letters_of_credit', 'master_lc_id', "ALTER TABLE letters_of_credit ADD COLUMN master_lc_id INT NULL AFTER lc_type, ADD KEY idx_lc_master (master_lc_id)"],
    ['letters_of_credit', 'vendor_id', "ALTER TABLE letters_of_credit ADD COLUMN vendor_id INT NULL AFTER customer_id"],
    ['letters_of_credit', 'btb_limit_pct', "ALTER TABLE letters_of_credit ADD COLUMN btb_limit_pct DECIMAL(5,2) NULL COMMENT 'export L/C: back-to-back entitlement, % of its amount' AFTER utilized_amount"],
    ['letters_of_credit', 'pi_number', "ALTER TABLE letters_of_credit ADD COLUMN pi_number VARCHAR(100) NULL AFTER vendor_id"],
    ['letters_of_credit', 'payment_terms', "ALTER TABLE letters_of_credit ADD COLUMN payment_terms VARCHAR(20) NULL COMMENT 'sight, deferred or upas' AFTER tenure_days"],
    ['letters_of_credit', 'cancel_reason', "ALTER TABLE letters_of_credit ADD COLUMN cancel_reason VARCHAR(255) NULL AFTER notes"],
    ['letters_of_credit', 'cancelled_at', "ALTER TABLE letters_of_credit ADD COLUMN cancelled_at DATETIME NULL AFTER cancel_reason"],
    ['letters_of_credit', 'updated_by', "ALTER TABLE letters_of_credit ADD COLUMN updated_by INT NULL AFTER created_by"],
    ['accounts_payable', 'control_account_id', "ALTER TABLE accounts_payable ADD COLUMN control_account_id INT NULL COMMENT 'liability account; null = supplier payables' AFTER voucher_id"],
];
foreach ($columns as [$table, $column, $ddl]) {
    if ($tableExists($table) && !$columnExists($table, $column)) {
        $db->query($ddl);
        echo "[btb-lc] added {$table}.{$column}\n";
    }
}

$statusType = (string) $db->query(
    "SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'letters_of_credit' AND column_name = 'status'"
)->fetchColumn();
if (!str_contains($statusType, "'closed'")) {
    $db->query("ALTER TABLE letters_of_credit MODIFY status ENUM('active','amendment','fully_negotiated','expired','cancelled','closed') DEFAULT 'active'");
    echo "[btb-lc] letters_of_credit.status gains 'closed'\n";
}

$tables = [
    'lc_amendments' => "CREATE TABLE lc_amendments (
        amendment_id INT NOT NULL AUTO_INCREMENT,
        lc_id INT NOT NULL,
        amendment_no INT NOT NULL,
        amendment_date DATE NOT NULL,
        old_amount DECIMAL(15,2) NULL,
        new_amount DECIMAL(15,2) NULL,
        old_expiry_date DATE NULL,
        new_expiry_date DATE NULL,
        old_shipment_date DATE NULL,
        new_shipment_date DATE NULL,
        reason VARCHAR(255) NOT NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (amendment_id),
        KEY idx_amend_lc (lc_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'btb_lc_bookings' => "CREATE TABLE btb_lc_bookings (
        id INT NOT NULL AUTO_INCREMENT,
        lc_id INT NOT NULL,
        booking_id INT NOT NULL COMMENT 'material_bookings.booking_id',
        PRIMARY KEY (id),
        UNIQUE KEY uq_btb_booking (lc_id, booking_id),
        KEY idx_btb_booking (booking_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'btb_lc_bills' => "CREATE TABLE btb_lc_bills (
        bill_id INT NOT NULL AUTO_INCREMENT,
        lc_id INT NOT NULL,
        bill_no VARCHAR(50) NOT NULL COMMENT 'supplier invoice / bank bill reference; the payable''s bill number',
        bill_amount DECIMAL(15,2) NOT NULL,
        docs_received_date DATE NOT NULL,
        status ENUM('received','accepted','refused') NOT NULL DEFAULT 'received',
        acceptance_date DATE NULL,
        maturity_date DATE NULL,
        debit_account_id INT NULL COMMENT 'inventory or expense account the bill is booked to',
        payable_id INT NULL COMMENT 'accounts_payable row posted on acceptance',
        refuse_reason VARCHAR(255) NULL,
        remarks VARCHAR(255) NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        accepted_by INT NULL,
        PRIMARY KEY (bill_id),
        UNIQUE KEY uq_btb_bill_no (bill_no),
        KEY idx_btb_bill_lc (lc_id),
        KEY idx_btb_bill_maturity (status, maturity_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];
foreach ($tables as $name => $ddl) {
    if ($tableExists($name)) {
        echo "[btb-lc] {$name} exists\n";
        continue;
    }
    $db->query($ddl);
    echo "[btb-lc] created {$name}\n";
}

// Bills in a currency other than the base: converted at acceptance, exchange
// difference on payment (bills accepted before this keep rate 1, as posted)
foreach ([
    ['rate', "ADD COLUMN rate DECIMAL(15,6) NOT NULL DEFAULT 1 COMMENT 'base currency per unit of the L/C currency, at acceptance' AFTER bill_amount"],
    ['base_amount', "ADD COLUMN base_amount DECIMAL(15,2) NULL COMMENT 'bill_amount x rate: the payable' AFTER rate"],
    ['fx_difference', "ADD COLUMN fx_difference DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'exchange loss (+) / gain (-) on its payments' AFTER base_amount"],
] as [$column, $ddl]) {
    if ($tableExists('btb_lc_bills') && !$columnExists('btb_lc_bills', $column)) {
        $db->query("ALTER TABLE btb_lc_bills {$ddl}");
        echo "[btb-lc] added btb_lc_bills.{$column}\n";
    }
}

// "Edit Letters of Credit": defined here; on first definition, whoever may
// create L/Cs may also amend them and handle their bills
if ($tableExists('permissions')
    && !(int) $db->query("SELECT COUNT(*) FROM permissions WHERE permission_code = 'edit_letters_of_credit' OR permission_name = 'Edit Letters of Credit'")->fetchColumn()) {
    $db->query(
        "INSERT INTO permissions (permission_name, permission_code, description, module, category)
         VALUES ('Edit Letters of Credit', 'edit_letters_of_credit', 'Can amend letters of credit, record and accept their bills, pay them and cancel', 'commercial', 'view')"
    );
    $granted = 0;
    foreach (['role_permissions' => 'role_id', 'user_permissions' => 'user_id'] as $table => $owner) {
        if (!$tableExists($table)) {
            continue;
        }
        $holders = $db->query(
            "SELECT {$owner} AS owner, module, MAX(can_create) AS c FROM {$table}
              WHERE page_name IN ('Create Letters of Credit', 'create_letters_of_credit') GROUP BY {$owner}, module HAVING MAX(can_create) = 1"
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($holders as $h) {
            $db->query(
                "INSERT INTO {$table} ({$owner}, module, page_name, can_view, can_create, can_edit, can_delete, can_approve)
                 VALUES (?, ?, 'Edit Letters of Credit', 1, 1, 1, 1, 1)",
                [$h['owner'], $h['module'] ?: 'commercial']
            );
            $granted++;
        }
    }
    echo "[btb-lc] defined Edit Letters of Credit; granted to {$granted} holder(s) of Create Letters of Credit\n";
}
