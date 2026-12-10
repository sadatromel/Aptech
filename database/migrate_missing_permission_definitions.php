<?php

/**
 * Registers permissions that the code checks but that had no definition, so
 * they could never be granted to a role or user (only admins, who bypass
 * permission checks, could open these pages):
 *
 *   view_size_ranges       sidebar: Master Library > Size Ranges
 *   view_terms_conditions  sidebar: Master Library > Terms & Conditions
 *   view_vendors           sidebar: Master Library > Vendors
 *   view_inventory         sidebar: Store > Transfers; gate pass actions
 *
 * Nothing is granted here; grant them from Admin > Roles or Admin > Permissions.
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_missing_permission_definitions.php
 */

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Core\Container;
use Core\Database;

$db = Container::get(Database::class);

$exists = (int) $db->query(
    "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'permissions'"
)->fetchColumn() > 0;

if (!$exists) {
    echo "[permission-definitions] permissions table not present yet. Skipping.\n";
    return;
}

$definitions = [
    ['View Size Ranges', 'view_size_ranges', 'Can view Size Ranges list and details', 'master_library'],
    ['View Terms & Conditions', 'view_terms_conditions', 'Can view Terms & Conditions list and details', 'master_library'],
    ['View Vendors', 'view_vendors', 'Can view Vendors list and details', 'master_library'],
    ['View Inventory Transfers', 'view_inventory', 'Can view inventory transfers and act on gate passes', 'Store Inventory'],
];

$added = 0;
foreach ($definitions as [$name, $code, $description, $module]) {
    $found = (int) $db->query(
        'SELECT COUNT(*) FROM permissions WHERE permission_code = ? OR permission_name = ?',
        [$code, $name]
    )->fetchColumn();

    if ($found === 0) {
        $db->query(
            "INSERT INTO permissions (permission_name, permission_code, description, module, category)
             VALUES (?, ?, ?, ?, 'view')",
            [$name, $code, $description, $module]
        );
        $added++;
    }
}

echo "[permission-definitions] Added {$added} permission definition(s).\n";
