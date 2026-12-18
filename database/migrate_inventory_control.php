<?php

/**
 * Tables behind the Store & Inventory pages that showed made-up data:
 *
 *   stock_counts / stock_count_lines  physical counts: a snapshot of a store's
 *                                     stock, the counted quantities, and the
 *                                     adjustments their differences became
 *   warehouse_user_access             which warehouses a user may move stock in
 *                                     (none listed = all)
 *   leftover_fabrics                  leftover and scrap fabric register
 *
 * and warehouses.capacity_units (storage capacity in units; empty = not set).
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_inventory_control.php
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

if (!$tableExists('stock') || !$tableExists('warehouses')) {
    echo "[inventory] stock / warehouses not present yet. Skipping.\n";
    return;
}

$tables = [
    'stock_counts' => "CREATE TABLE stock_counts (
        count_id INT NOT NULL AUTO_INCREMENT,
        count_no VARCHAR(20) NOT NULL,
        title VARCHAR(150) NOT NULL,
        location_id INT NOT NULL,
        count_date DATE NOT NULL,
        status ENUM('scheduled','counted','posted','cancelled') NOT NULL DEFAULT 'scheduled',
        notes VARCHAR(255) NULL,
        created_by INT NULL,
        counted_by INT NULL,
        counted_at DATETIME NULL,
        posted_at DATETIME NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (count_id),
        UNIQUE KEY uq_count_no (count_no),
        KEY idx_count_location (location_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'stock_count_lines' => "CREATE TABLE stock_count_lines (
        line_id INT NOT NULL AUTO_INCREMENT,
        count_id INT NOT NULL,
        item_id INT NOT NULL,
        system_qty DECIMAL(12,2) NOT NULL COMMENT 'stock when the count was scheduled',
        counted_qty DECIMAL(12,2) NULL,
        unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
        adjustment_id INT NULL,
        PRIMARY KEY (line_id),
        UNIQUE KEY uq_count_item (count_id, item_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'warehouse_user_access' => "CREATE TABLE warehouse_user_access (
        user_id INT NOT NULL,
        warehouse_id INT NOT NULL,
        granted_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, warehouse_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'leftover_fabrics' => "CREATE TABLE leftover_fabrics (
        leftover_id INT NOT NULL AUTO_INCREMENT,
        record_date DATE NOT NULL,
        po_id INT NULL,
        style_id INT NULL,
        item_id INT NULL COMMENT 'fabric item, if known',
        fabric_description VARCHAR(150) NOT NULL,
        quantity DECIMAL(12,2) NOT NULL,
        unit VARCHAR(20) NOT NULL DEFAULT 'Yds',
        kind ENUM('leftover','scrap') NOT NULL DEFAULT 'leftover',
        store_bin VARCHAR(50) NULL,
        status ENUM('in_store','reused','sold','disposed') NOT NULL DEFAULT 'in_store',
        sale_amount DECIMAL(15,2) NULL,
        voucher_id INT NULL COMMENT 'receipt voucher of a scrap sale',
        remarks VARCHAR(255) NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (leftover_id),
        KEY idx_leftover_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

foreach ($tables as $name => $ddl) {
    if (!$tableExists($name)) {
        $db->query($ddl);
        echo "[inventory] Created {$name}.\n";
    }
}

if (!$columnExists('warehouses', 'capacity_units')) {
    $db->query("ALTER TABLE warehouses ADD COLUMN capacity_units DECIMAL(14,2) NULL COMMENT 'storage capacity in stock units' AFTER location");
    echo "[inventory] Added warehouses.capacity_units.\n";
}

echo "[inventory] Inventory control tables are up to date.\n";
