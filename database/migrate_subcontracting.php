<?php

/**
 * Subcontract & embellishment work orders (Production > Subcontracting):
 * cut panels or garments sent to an outside party for printing, embroidery,
 * washing, dyeing, sewing or finishing, received back, and billed.
 *
 *   subcontract_orders         one work order: a subcontractor, a production
 *                              order, a process and a rate per piece;
 *                              draft -> approved -> in_process -> completed,
 *                              or cancelled
 *   subcontract_order_lines    pieces per colour / size, with what has been
 *                              issued, returned good and returned rejected
 *   subcontract_challans       a delivery challan out (issue) or the
 *                              subcontractor's challan back (receive);
 *                              bill_id: the bill a receive challan is on
 *   subcontract_challan_lines  pieces per line on a challan
 *   subcontract_bills          the subcontractor's bill for good pieces
 *                              returned, posted as a payable (Dr 5200, Cr 2000)
 *
 * Also adds account 5200 "Subcontract & Embellishment Charges" when the chart
 * of accounts has no 5200.
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_subcontracting.php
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

if (!$tableExists('production_orders')) {
    echo "[subcontract] production_orders not present yet. Skipping.\n";
    return;
}

$tables = [
    'subcontract_orders' => "CREATE TABLE subcontract_orders (
        wo_id INT NOT NULL AUTO_INCREMENT,
        wo_no VARCHAR(30) NOT NULL,
        process ENUM('printing','embroidery','washing','dyeing','sewing','finishing','other') NOT NULL,
        process_details VARCHAR(255) NULL COMMENT 'e.g. front chest print, 4 colours',
        vendor_id INT NOT NULL,
        po_id INT NOT NULL COMMENT 'production_orders.po_id',
        style_id INT NULL,
        buyer_id INT NULL,
        wo_date DATE NOT NULL,
        return_by DATE NULL,
        currency VARCHAR(10) NOT NULL DEFAULT 'USD',
        rate DECIMAL(12,4) NOT NULL DEFAULT 0 COMMENT 'per piece returned good',
        reject_allowance_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
        order_qty INT NOT NULL DEFAULT 0,
        amount DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'order_qty x rate',
        status ENUM('draft','approved','in_process','completed','cancelled') NOT NULL DEFAULT 'draft',
        remarks TEXT NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        approved_by INT NULL,
        approved_at DATETIME NULL,
        closed_by INT NULL,
        closed_at DATETIME NULL,
        close_note VARCHAR(255) NULL,
        cancelled_by INT NULL,
        cancelled_at DATETIME NULL,
        cancel_reason VARCHAR(255) NULL,
        PRIMARY KEY (wo_id),
        UNIQUE KEY uq_sco_no (wo_no),
        KEY idx_sco_order (po_id, process),
        KEY idx_sco_vendor (vendor_id),
        KEY idx_sco_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'subcontract_order_lines' => "CREATE TABLE subcontract_order_lines (
        line_id INT NOT NULL AUTO_INCREMENT,
        wo_id INT NOT NULL,
        color VARCHAR(50) NULL,
        size VARCHAR(20) NULL,
        qty INT NOT NULL DEFAULT 0,
        issued_qty INT NOT NULL DEFAULT 0,
        good_qty INT NOT NULL DEFAULT 0,
        reject_qty INT NOT NULL DEFAULT 0,
        PRIMARY KEY (line_id),
        KEY idx_scol_wo (wo_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'subcontract_challans' => "CREATE TABLE subcontract_challans (
        challan_id INT NOT NULL AUTO_INCREMENT,
        wo_id INT NOT NULL,
        direction ENUM('issue','receive') NOT NULL,
        challan_no VARCHAR(60) NULL COMMENT 'issue: our number; receive: the subcontractor''s',
        challan_date DATE NOT NULL,
        vehicle_no VARCHAR(30) NULL,
        carrier VARCHAR(100) NULL,
        remarks VARCHAR(255) NULL,
        bill_id INT NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (challan_id),
        KEY idx_scc_wo (wo_id, direction),
        KEY idx_scc_bill (bill_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'subcontract_challan_lines' => "CREATE TABLE subcontract_challan_lines (
        id INT NOT NULL AUTO_INCREMENT,
        challan_id INT NOT NULL,
        line_id INT NOT NULL,
        qty INT NOT NULL DEFAULT 0 COMMENT 'issued, or returned good',
        reject_qty INT NOT NULL DEFAULT 0 COMMENT 'returned rejected',
        PRIMARY KEY (id),
        KEY idx_sccl_challan (challan_id),
        KEY idx_sccl_line (line_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'subcontract_bills' => "CREATE TABLE subcontract_bills (
        bill_id INT NOT NULL AUTO_INCREMENT,
        wo_id INT NOT NULL,
        bill_no VARCHAR(50) NOT NULL COMMENT 'the subcontractor''s invoice number; the payable''s bill number',
        bill_date DATE NOT NULL,
        due_date DATE NOT NULL,
        good_qty INT NOT NULL DEFAULT 0,
        amount DECIMAL(15,2) NOT NULL COMMENT 'work order currency: good pieces x rate',
        rate DECIMAL(15,6) NOT NULL DEFAULT 1 COMMENT 'base currency per unit of the work order currency',
        base_amount DECIMAL(15,2) NOT NULL,
        debit_account_id INT NULL,
        payable_id INT NULL COMMENT 'accounts_payable row',
        status ENUM('open','cancelled') NOT NULL DEFAULT 'open',
        remarks VARCHAR(255) NULL,
        cancel_reason VARCHAR(255) NULL,
        cancelled_at DATETIME NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (bill_id),
        KEY idx_scb_wo (wo_id),
        KEY idx_scb_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

foreach ($tables as $name => $ddl) {
    if ($tableExists($name)) {
        echo "[subcontract] {$name} exists\n";
        continue;
    }
    $db->query($ddl);
    echo "[subcontract] created {$name}\n";
}

if ($tableExists('chart_of_accounts')
    && !$db->query("SELECT 1 FROM chart_of_accounts WHERE account_code = '5200'")->fetchColumn()) {
    $db->insert('chart_of_accounts', [
        'account_code' => '5200', 'account_name' => 'Subcontract & Embellishment Charges',
        'account_type' => 'Expense', 'status' => 'active',
    ]);
    echo "[subcontract] added account 5200 Subcontract & Embellishment Charges\n";
}
