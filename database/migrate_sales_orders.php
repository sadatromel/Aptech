<?php
/**
 * Commercial › Sales Orders: the line table and the workflow columns.
 *
 * The sales order form saved its lines to sales_order_lines, which did not
 * exist, so no sales order with lines could be created. This adds:
 *   - sales_order_lines: one line per style (style no., description, colour,
 *     quantity, unit price, discount %, line total, delivery date, remarks);
 *   - on sales_orders: who confirmed / cancelled it and when, the cancel
 *     reason, and who last changed it;
 *   - the permission "Edit Sales Orders" (edit a pending order, confirm,
 *     move to production, complete, cancel). When it is defined here for
 *     the first time it is granted to whoever holds "Create Sales Orders".
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_sales_orders.php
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

if (!$tableExists('sales_orders')) {
    echo "[sales-orders] sales_orders not present yet. Skipping.\n";
    return;
}

if (!$tableExists('sales_order_lines')) {
    $db->query(
        "CREATE TABLE sales_order_lines (
            line_id INT NOT NULL AUTO_INCREMENT,
            so_id INT NOT NULL,
            line_number INT NOT NULL,
            style_no VARCHAR(50) NOT NULL,
            description VARCHAR(255) NULL,
            color VARCHAR(100) NULL,
            quantity DECIMAL(12,2) NOT NULL,
            unit_price DECIMAL(12,4) NOT NULL DEFAULT 0,
            discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
            line_total DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'quantity x price less the discount',
            delivery_date DATE NULL,
            remarks TEXT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (line_id),
            KEY idx_sol_so (so_id),
            CONSTRAINT fk_sales_order_lines_so FOREIGN KEY (so_id) REFERENCES sales_orders (so_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    echo "[sales-orders] created sales_order_lines\n";
}

$columns = [
    ['confirmed_at', "ALTER TABLE sales_orders ADD COLUMN confirmed_at DATETIME NULL AFTER status"],
    ['confirmed_by', "ALTER TABLE sales_orders ADD COLUMN confirmed_by INT NULL AFTER confirmed_at"],
    ['cancelled_at', "ALTER TABLE sales_orders ADD COLUMN cancelled_at DATETIME NULL AFTER confirmed_by"],
    ['cancelled_by', "ALTER TABLE sales_orders ADD COLUMN cancelled_by INT NULL AFTER cancelled_at"],
    ['cancel_reason', "ALTER TABLE sales_orders ADD COLUMN cancel_reason VARCHAR(255) NULL AFTER cancelled_by"],
    ['updated_by', "ALTER TABLE sales_orders ADD COLUMN updated_by INT NULL AFTER created_by"],
];
foreach ($columns as [$col, $sql]) {
    if (!$columnExists('sales_orders', $col)) {
        $db->query($sql);
        echo "[sales-orders] added sales_orders.{$col}\n";
    }
}

// "Edit Sales Orders": on first definition, whoever may create sales orders may also edit them
if ($tableExists('permissions')
    && !(int) $db->query("SELECT COUNT(*) FROM permissions WHERE permission_code = 'edit_sales_orders' OR permission_name = 'Edit Sales Orders'")->fetchColumn()) {
    $db->query(
        "INSERT INTO permissions (permission_name, permission_code, description, module, category)
         VALUES ('Edit Sales Orders', 'edit_sales_orders', 'Can edit pending sales orders, confirm them, move them to production, complete and cancel them', 'commercial', 'view')"
    );
    $granted = 0;
    foreach (['role_permissions' => 'role_id', 'user_permissions' => 'user_id'] as $table => $owner) {
        if (!$tableExists($table)) {
            continue;
        }
        $holders = $db->query(
            "SELECT {$owner} AS owner, module FROM {$table}
              WHERE page_name IN ('Create Sales Orders', 'create_sales_orders')
              GROUP BY {$owner}, module
             HAVING MAX(can_create) = 1"
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($holders as $h) {
            $db->query(
                "INSERT INTO {$table} ({$owner}, module, page_name, can_view, can_create, can_edit, can_delete, can_approve)
                 VALUES (?, ?, 'Edit Sales Orders', 1, 1, 1, 1, 1)",
                [$h['owner'], $h['module'] ?: 'commercial']
            );
            $granted++;
        }
    }
    echo "[sales-orders] defined Edit Sales Orders; granted to {$granted} holder(s) of Create Sales Orders\n";
}

echo "[sales-orders] done\n";
