<?php

/**
 * Links Bulk Costing to Production Orders.
 *
 * - costing_styles.po_id  -> production_orders.po_id (FK, ON DELETE RESTRICT)
 *   Backfilled from the free-text order_no (matched on po_number / order_number).
 * - production_orders.unit_price widened to DECIMAL(12,4) so the weighted average
 *   price is not truncated to 2 decimals (costing uses 4).
 * - production_orders.quantity / quantity_ordered re-synced from order_breakdowns.
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_costing_production_order_link.php
 */

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Core\Container;
use Core\Database;

$db = Container::get(Database::class);

$hasTable = static fn(string $table): bool =>
    (int) $db->query(
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?",
        [$table]
    )->fetchColumn() > 0;

if (!$hasTable('costing_styles') || !$hasTable('production_orders')) {
    echo "[costing-po-link] Tables not present yet. Skipping.\n";
    return;
}

// 1. costing_styles.po_id column + index
$columns = $db->query("SHOW COLUMNS FROM costing_styles")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('po_id', $columns, true)) {
    $db->query("ALTER TABLE costing_styles ADD COLUMN po_id INT NULL AFTER costing_id, ADD KEY idx_costing_styles_po (po_id)");
    echo "[costing-po-link] Added costing_styles.po_id\n";
}

// 2. Backfill po_id from order_no
$backfilled = $db->query(
    "UPDATE costing_styles cs
       JOIN production_orders po
         ON (po.po_number COLLATE utf8mb4_unicode_ci = cs.order_no COLLATE utf8mb4_unicode_ci
             OR po.order_number COLLATE utf8mb4_unicode_ci = cs.order_no COLLATE utf8mb4_unicode_ci)
        SET cs.po_id = po.po_id
      WHERE cs.po_id IS NULL AND cs.order_no IS NOT NULL AND cs.order_no <> ''"
)->rowCount();
if ($backfilled) {
    echo "[costing-po-link] Backfilled po_id on {$backfilled} costing line(s)\n";
}

// Clear dangling references before adding the FK
$db->query(
    "UPDATE costing_styles cs
       LEFT JOIN production_orders po ON po.po_id = cs.po_id
        SET cs.po_id = NULL
      WHERE cs.po_id IS NOT NULL AND po.po_id IS NULL"
);

// 3. Foreign key
$fkExists = (int) $db->query(
    "SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
      WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'fk_costing_styles_po'"
)->fetchColumn() > 0;
if (!$fkExists) {
    $db->query(
        "ALTER TABLE costing_styles
           ADD CONSTRAINT fk_costing_styles_po FOREIGN KEY (po_id)
           REFERENCES production_orders (po_id) ON DELETE RESTRICT ON UPDATE CASCADE"
    );
    echo "[costing-po-link] Added FK costing_styles.po_id -> production_orders.po_id\n";
}

// 4. Widen production_orders.unit_price
$priceType = (string) $db->query(
    "SELECT COLUMN_TYPE FROM information_schema.columns
      WHERE table_schema = DATABASE() AND table_name = 'production_orders' AND column_name = 'unit_price'"
)->fetchColumn();
if ($priceType !== '' && $priceType !== 'decimal(12,4)') {
    $db->query("ALTER TABLE production_orders MODIFY unit_price DECIMAL(12,4) NULL");
    echo "[costing-po-link] production_orders.unit_price -> DECIMAL(12,4)\n";
}

// 5. Re-sync order quantity / avg price from SKU breakdowns
$synced = $db->query(
    "UPDATE production_orders po
       JOIN (SELECT order_id,
                    SUM(quantity) AS qty,
                    SUM(quantity * unit_price) / NULLIF(SUM(quantity), 0) AS avg_price
               FROM order_breakdowns GROUP BY order_id) b ON b.order_id = po.po_id
        SET po.quantity = b.qty,
            po.quantity_ordered = b.qty,
            po.unit_price = COALESCE(ROUND(b.avg_price, 4), po.unit_price)
      WHERE po.quantity <> b.qty OR COALESCE(po.quantity_ordered, -1) <> b.qty
         OR COALESCE(po.unit_price, -1) <> COALESCE(ROUND(b.avg_price, 4), po.unit_price)"
)->rowCount();
$db->query(
    "UPDATE production_orders SET quantity = COALESCE(quantity_ordered, 0)
      WHERE quantity <> COALESCE(quantity_ordered, 0)
        AND po_id NOT IN (SELECT DISTINCT order_id FROM order_breakdowns)"
);
if ($synced) {
    echo "[costing-po-link] Re-synced quantity/price on {$synced} production order(s)\n";
}

echo "[costing-po-link] Done.\n";
