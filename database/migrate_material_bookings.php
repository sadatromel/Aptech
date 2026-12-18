<?php

/**
 * Fabric & trims booking (Merchandising > Fabric & Trims Booking):
 *
 *   material_bookings          one booking: a supplier, a production order and
 *                              a type (fabric or trims); draft -> confirmed ->
 *                              partially_received -> received, or cancelled
 *   material_booking_lines     what is booked: proposed from the order's bulk
 *                              costing (or the style's BOM), or typed in
 *   material_booking_receipts  what the supplier delivered against a line
 *                              (bill_id: the supplier bill it is on)
 *   material_booking_bills     supplier bills for goods received, each
 *                              posted as a payable (bookings not paid
 *                              through a back-to-back L/C)
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_material_bookings.php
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
    echo "[bookings] production_orders not present yet. Skipping.\n";
    return;
}

$tables = [
    'material_bookings' => "CREATE TABLE material_bookings (
        booking_id INT NOT NULL AUTO_INCREMENT,
        booking_no VARCHAR(30) NOT NULL,
        booking_type ENUM('fabric','trims') NOT NULL,
        po_id INT NOT NULL COMMENT 'production_orders.po_id',
        style_id INT NULL,
        buyer_id INT NULL,
        costing_id INT NULL COMMENT 'costing_sheets the lines were proposed from',
        vendor_id INT NOT NULL,
        booking_date DATE NOT NULL,
        delivery_date DATE NULL,
        currency VARCHAR(10) NOT NULL DEFAULT 'USD',
        total_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        status ENUM('draft','confirmed','partially_received','received','cancelled') NOT NULL DEFAULT 'draft',
        remarks TEXT NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        confirmed_by INT NULL,
        confirmed_at DATETIME NULL,
        cancelled_by INT NULL,
        cancelled_at DATETIME NULL,
        cancel_reason VARCHAR(255) NULL,
        PRIMARY KEY (booking_id),
        UNIQUE KEY uq_booking_no (booking_no),
        KEY idx_booking_order (po_id, booking_type),
        KEY idx_booking_vendor (vendor_id),
        KEY idx_booking_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'material_booking_lines' => "CREATE TABLE material_booking_lines (
        line_id INT NOT NULL AUTO_INCREMENT,
        booking_id INT NOT NULL,
        line_no INT NOT NULL DEFAULT 1,
        source ENUM('costing','bom','manual') NOT NULL DEFAULT 'manual',
        source_id INT NULL COMMENT 'costing_items.id or bom_components.component_id',
        item_id INT NULL COMMENT 'items.item_id: receipts go into stock',
        description VARCHAR(255) NOT NULL,
        item_ref VARCHAR(100) NULL,
        color VARCHAR(50) NULL,
        gmts_qty DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'garments the line is for',
        consumption DECIMAL(12,4) NOT NULL DEFAULT 0 COMMENT 'per garment, in uom',
        wastage_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
        required_qty DECIMAL(14,3) NOT NULL DEFAULT 0 COMMENT 'gmts x consumption x (1 + wastage)',
        booked_qty DECIMAL(14,3) NOT NULL DEFAULT 0,
        uom VARCHAR(20) NULL,
        unit_price DECIMAL(12,4) NOT NULL DEFAULT 0,
        amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        received_qty DECIMAL(14,3) NOT NULL DEFAULT 0,
        remarks VARCHAR(255) NULL,
        PRIMARY KEY (line_id),
        KEY idx_bline_booking (booking_id),
        KEY idx_bline_source (source, source_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'material_booking_receipts' => "CREATE TABLE material_booking_receipts (
        receipt_id INT NOT NULL AUTO_INCREMENT,
        booking_id INT NOT NULL,
        line_id INT NOT NULL,
        receipt_date DATE NOT NULL,
        challan_no VARCHAR(60) NULL,
        quantity DECIMAL(14,3) NOT NULL,
        warehouse_id INT NULL,
        stock_moved TINYINT(1) NOT NULL DEFAULT 0,
        remarks VARCHAR(255) NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (receipt_id),
        KEY idx_breceipt_booking (booking_id),
        KEY idx_breceipt_line (line_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

// Supplier bills for goods received (bookings not paid through a back-to-back L/C)
$tables['material_booking_bills'] = "CREATE TABLE material_booking_bills (
    bill_id INT NOT NULL AUTO_INCREMENT,
    booking_id INT NOT NULL,
    bill_no VARCHAR(50) NOT NULL COMMENT 'the supplier''s invoice number; the payable''s bill number',
    bill_date DATE NOT NULL,
    due_date DATE NOT NULL,
    amount DECIMAL(15,2) NOT NULL COMMENT 'booking currency: received quantity x booked price',
    rate DECIMAL(15,6) NOT NULL DEFAULT 1 COMMENT 'base currency per unit of the booking currency',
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
    KEY idx_bbill_booking (booking_id),
    KEY idx_bbill_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

foreach ($tables as $name => $ddl) {
    if ($tableExists($name)) {
        echo "[bookings] {$name} exists\n";
        continue;
    }
    $db->query($ddl);
    echo "[bookings] created {$name}\n";
}

// A receipt's supplier bill (null = not billed yet)
$hasBillColumn = (int) $db->query(
    "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'material_booking_receipts' AND column_name = 'bill_id'"
)->fetchColumn() > 0;
if (!$hasBillColumn) {
    $db->query('ALTER TABLE material_booking_receipts ADD COLUMN bill_id INT NULL AFTER stock_moved, ADD KEY idx_breceipt_bill (bill_id)');
    echo "[bookings] added material_booking_receipts.bill_id\n";
}
