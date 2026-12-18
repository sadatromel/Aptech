<?php

/**
 * Ex-factory shipments and order closing (Packing & Shipment > Ex-Factory &
 * Order Closing):
 *
 *   ex_factory_shipments  goods leaving the factory against a production
 *                         order: date, mode, truck / container, cartons,
 *                         pieces, value at the order price; shipped or
 *                         cancelled
 *   ex_factory_lines      pieces per colour / size on a shipment
 *   order_closings        an order closed after shipping: what was ordered
 *                         and shipped, short / complete / excess, on time or
 *                         not; reopened ones keep their row (status reopened)
 *
 * Also defines the setting shipment_excess_tolerance_pct (5): how far over
 * the order quantity an order may ship in total.
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_ex_factory.php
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
    echo "[ex-factory] production_orders not present yet. Skipping.\n";
    return;
}

$tables = [
    'ex_factory_shipments' => "CREATE TABLE ex_factory_shipments (
        shipment_id INT NOT NULL AUTO_INCREMENT,
        shipment_no VARCHAR(30) NOT NULL,
        po_id INT NOT NULL COMMENT 'production_orders.po_id',
        style_id INT NULL,
        buyer_id INT NULL,
        ship_date DATE NOT NULL,
        ship_mode ENUM('sea','air','road','courier') NOT NULL DEFAULT 'sea',
        destination VARCHAR(150) NULL,
        export_document_id INT NULL COMMENT 'export_documents: the commercial invoice it ships under',
        invoice_no VARCHAR(50) NULL,
        vehicle_no VARCHAR(30) NULL,
        driver_name VARCHAR(100) NULL,
        driver_phone VARCHAR(20) NULL,
        container_no VARCHAR(30) NULL,
        seal_no VARCHAR(30) NULL,
        cartons INT NOT NULL DEFAULT 0,
        total_qty INT NOT NULL DEFAULT 0,
        gross_weight DECIMAL(10,2) NULL,
        cbm DECIMAL(10,3) NULL,
        currency VARCHAR(10) NOT NULL DEFAULT 'USD',
        unit_price DECIMAL(12,4) NOT NULL DEFAULT 0 COMMENT 'the order price when shipped',
        value DECIMAL(15,2) NOT NULL DEFAULT 0,
        remarks TEXT NULL,
        status ENUM('shipped','cancelled') NOT NULL DEFAULT 'shipped',
        cancel_reason VARCHAR(255) NULL,
        cancelled_by INT NULL,
        cancelled_at DATETIME NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (shipment_id),
        UNIQUE KEY uq_exf_no (shipment_no),
        KEY idx_exf_order (po_id, status),
        KEY idx_exf_date (ship_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'ex_factory_lines' => "CREATE TABLE ex_factory_lines (
        id INT NOT NULL AUTO_INCREMENT,
        shipment_id INT NOT NULL,
        color VARCHAR(50) NULL,
        size VARCHAR(20) NULL,
        qty INT NOT NULL DEFAULT 0,
        PRIMARY KEY (id),
        KEY idx_exfl_shipment (shipment_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'order_closings' => "CREATE TABLE order_closings (
        closing_id INT NOT NULL AUTO_INCREMENT,
        po_id INT NOT NULL,
        closed_on DATE NOT NULL,
        close_type ENUM('complete','short','excess') NOT NULL,
        order_qty INT NOT NULL DEFAULT 0,
        shipped_qty INT NOT NULL DEFAULT 0,
        balance_qty INT NOT NULL DEFAULT 0 COMMENT 'ordered - shipped: below zero = excess',
        currency VARCHAR(10) NOT NULL DEFAULT 'USD',
        shipped_value DECIMAL(15,2) NOT NULL DEFAULT 0,
        short_value DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'pieces short x order price',
        first_ship_date DATE NULL,
        last_ship_date DATE NULL,
        planned_date DATE NULL COMMENT 'ex-factory (else required / due) date of the order',
        on_time TINYINT(1) NULL COMMENT 'last shipment on or before the planned date; null = no planned date',
        prev_status VARCHAR(50) NULL COMMENT 'order status before closing, restored on reopen',
        reason VARCHAR(255) NULL,
        status ENUM('closed','reopened') NOT NULL DEFAULT 'closed',
        closed_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        reopened_by INT NULL,
        reopened_at DATETIME NULL,
        reopen_reason VARCHAR(255) NULL,
        PRIMARY KEY (closing_id),
        KEY idx_close_order (po_id, status),
        KEY idx_close_date (closed_on)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

foreach ($tables as $name => $ddl) {
    if ($tableExists($name)) {
        echo "[ex-factory] {$name} exists\n";
        continue;
    }
    $db->query($ddl);
    echo "[ex-factory] created {$name}\n";
}

if ($tableExists('settings')
    && !$db->query("SELECT 1 FROM settings WHERE setting_key = 'shipment_excess_tolerance_pct'")->fetchColumn()) {
    $db->insert('settings', ['setting_key' => 'shipment_excess_tolerance_pct', 'value' => '5']);
    echo "[ex-factory] added setting shipment_excess_tolerance_pct = 5\n";
}
