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
 * and the create / edit / delete (and missing view) permissions the Master
 * Library pages check for buyers, size ranges, terms & conditions, store
 * rooms and store racks, and the Commercial pages' permissions.
 *
 * It also defines a permission for every page of config/page_permissions.php
 * (checked in index.php before the page runs). Those pages had no check, so
 * when one is first defined, whoever holds its 'seed' permission (a sibling
 * page of the same area) gets the same access to it; see the map. Otherwise
 * nothing is granted here; grant from Admin > Roles or Admin > Permissions.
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
    ['View Buyers', 'view_buyers', 'Can view Buyers', 'master_library'],
    ['Create Buyers', 'create_buyers', 'Can create Buyers', 'master_library'],
    ['Edit Buyers', 'edit_buyers', 'Can edit Buyers', 'master_library'],
    ['Delete Buyers', 'delete_buyers', 'Can delete Buyers', 'master_library'],
    ['Create Size Ranges', 'create_size_ranges', 'Can create Size Ranges', 'master_library'],
    ['Edit Size Ranges', 'edit_size_ranges', 'Can edit Size Ranges', 'master_library'],
    ['Delete Size Ranges', 'delete_size_ranges', 'Can delete Size Ranges', 'master_library'],
    ['Create Terms & Conditions', 'create_terms_conditions', 'Can create Terms & Conditions', 'master_library'],
    ['Edit Terms & Conditions', 'edit_terms_conditions', 'Can edit Terms & Conditions', 'master_library'],
    ['Delete Terms & Conditions', 'delete_terms_conditions', 'Can delete Terms & Conditions', 'master_library'],
    ['View Store Rooms', 'view_store_rooms', 'Can view Store Rooms', 'master_library'],
    ['Create Store Rooms', 'create_store_rooms', 'Can create Store Rooms', 'master_library'],
    ['Edit Store Rooms', 'edit_store_rooms', 'Can edit Store Rooms', 'master_library'],
    ['Delete Store Rooms', 'delete_store_rooms', 'Can delete Store Rooms', 'master_library'],
    ['View Store Racks', 'view_store_racks', 'Can view Store Racks', 'master_library'],
    ['Create Store Racks', 'create_store_racks', 'Can create Store Racks', 'master_library'],
    ['Edit Store Racks', 'edit_store_racks', 'Can edit Store Racks', 'master_library'],
    ['Delete Store Racks', 'delete_store_racks', 'Can delete Store Racks', 'master_library'],
    ['View Commercial Dashboard', 'view_commercial_dashboard', 'Can view commercial dashboard', 'commercial'],
    ['View Quotations', 'view_quotations', 'Can view quotations', 'commercial'],
    ['Create Quotations', 'create_quotations', 'Can create quotations', 'commercial'],
    ['Edit Quotations', 'edit_quotations', 'Can edit quotations', 'commercial'],
    ['Delete Quotations', 'delete_quotations', 'Can delete quotations', 'commercial'],
    ['View Sales Orders', 'view_sales_orders', 'Can view sales orders', 'commercial'],
    ['Create Sales Orders', 'create_sales_orders', 'Can create sales orders', 'commercial'],
    ['View Sales Contracts', 'view_sales_contracts', 'Can view sales contracts', 'commercial'],
    ['Create Sales Contracts', 'create_sales_contracts', 'Can create sales contracts', 'commercial'],
    ['View Invoices', 'view_invoices', 'Can view invoices', 'commercial'],
    ['Create Invoices', 'create_invoices', 'Can create invoices', 'commercial'],
    ['Edit Invoices', 'edit_invoices', 'Can record payments against invoices', 'commercial'],
    ['View Letters of Credit', 'view_letters_of_credit', 'Can view letters of credit', 'commercial'],
    ['Create Letters of Credit', 'create_letters_of_credit', 'Can create letters of credit', 'commercial'],
    ['View Export Documents', 'view_export_documents', 'Can view export documents', 'commercial'],
    ['Create Export Documents', 'create_export_documents', 'Can create export documents', 'commercial'],
    ['View Commercial Reports', 'view_commercial_reports', 'Can view commercial reports', 'commercial'],
];

// The one Commercial permission defined before used the code sales_contracts_view;
// the pages check view_sales_contracts. Grants stored by its name stay valid.
$renamed = (int) $db->query(
    "SELECT COUNT(*) FROM permissions WHERE permission_code = 'view_sales_contracts'"
)->fetchColumn() === 0
    ? $db->query("UPDATE permissions SET permission_code = 'view_sales_contracts' WHERE permission_code = 'sales_contracts_view'")->rowCount()
    : 0;
if ($renamed) {
    echo "[permission-definitions] Renamed sales_contracts_view to view_sales_contracts.\n";
}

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

// Every page of config/page_permissions.php (checked in index.php): one
// definition per page (View/Add/Edit/Delete/Approve on one row), or
// "View <label>", "Create <label>", ... for a page limited to some actions.
// A definition that already exists for the code is kept, so its grants stay;
// one named by its code alone is shown under the page's label.
$pages = (require __DIR__ . '/../config/page_permissions.php')['pages'];

/**
 * A page defined just now, with a 'seed': whoever holds the seed permission
 * (by role or by user) gets the same flags on the new definition, so pages
 * that had no check keep working for the people who already work in that
 * area. Only on first definition: later changes made in Admin are kept.
 * $action: the one action of a per-action definition ("Create Vendors"),
 * whose five flags are stored equal.
 */
$seedGrants = static function (string $seedCode, string $newName, string $module, ?string $action) use ($db): int {
    $seed = $db->query('SELECT permission_name FROM permissions WHERE permission_code = ?', [$seedCode])->fetchColumn();
    if ($seed === false) {
        echo "[permission-definitions] Seed permission {$seedCode} not defined; {$newName} granted to no one.\n";
        return 0;
    }
    $seeded = 0;
    foreach (['role_permissions' => 'role_id', 'user_permissions' => 'user_id'] as $table => $owner) {
        $grants = $db->query(
            "SELECT {$owner} AS owner, MAX(can_view) AS v, MAX(can_create) AS c, MAX(can_edit) AS e, MAX(can_delete) AS d, MAX(can_approve) AS a
             FROM {$table} WHERE page_name IN (?, ?) GROUP BY {$owner}",
            [$seed, $seedCode]
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($grants as $g) {
            $flags = array_map('intval', [$g['v'], $g['c'], $g['e'], $g['d'], $g['a']]);
            if ($action !== null) {
                $flags = array_fill(0, 5, $flags[array_search($action, ['view', 'create', 'edit', 'delete', 'approve'], true)]);
            }
            if (array_sum($flags) === 0) {
                continue;
            }
            $has = (int) $db->query("SELECT COUNT(*) FROM {$table} WHERE {$owner} = ? AND page_name = ?", [$g['owner'], $newName])->fetchColumn();
            if ($has > 0) {
                continue;
            }
            $db->query(
                "INSERT INTO {$table} ({$owner}, module, page_name, can_view, can_create, can_edit, can_delete, can_approve)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [$g['owner'], $module, $newName, ...$flags]
            );
            $seeded++;
        }
    }
    return $seeded;
};

$pageAdded = 0;
$pageSeeded = 0;
foreach ($pages as $code => $page) {
    [$module, $label] = $page;
    $wanted = isset($page['actions'])
        ? array_map(fn (string $a) => [ucfirst($a) . ' ' . $label, $a . '_' . $code, 'Can ' . $a . ' ' . strtolower($label), $a], $page['actions'])
        : [[$label, $page['code'] ?? $code, 'Access to ' . $label, null]];
    foreach ($wanted as [$name, $permCode, $description, $action]) {
        $row = $db->query('SELECT permission_id, permission_name, description FROM permissions WHERE permission_code = ?', [$permCode])
            ->fetch(\PDO::FETCH_ASSOC);
        if ($row) {
            if (!str_contains((string) $row['permission_name'], ' ') && str_starts_with((string) $row['description'], 'Access to ')
                && $row['description'] !== $description) {
                $db->query('UPDATE permissions SET description = ? WHERE permission_id = ?', [$description, $row['permission_id']]);
            }
            continue;
        }
        if ((int) $db->query('SELECT COUNT(*) FROM permissions WHERE permission_name = ?', [$name])->fetchColumn() > 0) {
            $name .= ' (' . ucwords(str_replace('_', ' ', $module)) . ')';
        }
        $db->query(
            "INSERT INTO permissions (permission_name, permission_code, description, module, category)
             VALUES (?, ?, ?, ?, 'view')",
            [$name, $permCode, $description, $module]
        );
        $pageAdded++;
        if (isset($page['seed'])) {
            $pageSeeded += $seedGrants($page['seed'], $name, $module, $action);
        }
    }
}
echo "[permission-definitions] Added {$pageAdded} page permission definition(s); {$pageSeeded} grant(s) copied from their seed permissions.\n";

/**
 * Replaces an old permission no page checks by a page's: whoever had the old
 * one (any action) gets $flags on the new one, then the old one goes.
 */
$replacePermission = static function (string $oldCode, string $newCode, array $flags) use ($db): int {
    $old = $db->query('SELECT permission_id, permission_name FROM permissions WHERE permission_code = ?', [$oldCode])
        ->fetch(\PDO::FETCH_ASSOC);
    $new = $db->query('SELECT permission_name, module FROM permissions WHERE permission_code = ?', [$newCode])
        ->fetch(\PDO::FETCH_ASSOC);
    if (!$old || !$new) {
        return 0;
    }
    $moved = 0;
    foreach (['role_permissions' => 'role_id', 'user_permissions' => 'user_id'] as $table => $owner) {
        $grants = $db->query(
            "SELECT DISTINCT {$owner} AS owner FROM {$table}
             WHERE page_name IN (?, ?) AND (can_view = 1 OR can_create = 1 OR can_edit = 1 OR can_delete = 1 OR can_approve = 1)",
            [$old['permission_name'], $oldCode]
        )->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($grants as $ownerId) {
            $set = implode(', ', array_map(fn (string $f) => "can_{$f} = 1", $flags));
            $updated = $db->query(
                "UPDATE {$table} SET {$set} WHERE {$owner} = ? AND page_name = ?",
                [$ownerId, $new['permission_name']]
            )->rowCount();
            $exists = (int) $db->query(
                "SELECT COUNT(*) FROM {$table} WHERE {$owner} = ? AND page_name = ?",
                [$ownerId, $new['permission_name']]
            )->fetchColumn() > 0;
            if (!$exists) {
                $values = array_map(fn (string $f) => (int) in_array($f, $flags, true), ['view', 'create', 'edit', 'delete', 'approve']);
                $db->query(
                    "INSERT INTO {$table} ({$owner}, module, page_name, can_view, can_create, can_edit, can_delete, can_approve)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                    [$ownerId, $new['module'], $new['permission_name'], ...$values]
                );
            }
            $moved += ($updated || !$exists) ? 1 : 0;
        }
        $db->query("DELETE FROM {$table} WHERE page_name IN (?, ?)", [$old['permission_name'], $oldCode]);
    }
    $db->query('DELETE FROM permissions WHERE permission_id = ?', [$old['permission_id']]);
    echo "[permission-definitions] Replaced {$oldCode} by {$newCode} (" . implode('/', $flags) . ") for {$moved} grant(s).\n";
    return $moved;
};

// Finance permissions defined before its pages checked anything; no code
// checks them. Their grants become grants on the pages they describe.
foreach ([
    'finance_view'            => ['finance_dashboard', ['view']],
    'finance_accounts_view'   => ['chart_of_accounts', ['view']],
    'finance_accounts_manage' => ['chart_of_accounts', ['view', 'create', 'edit']],
    'finance_voucher_view'    => ['finance_vouchers', ['view']],
    'finance_voucher_create'  => ['finance_vouchers', ['view', 'create']],
    'finance_voucher_approve' => ['finance_vouchers', ['view', 'approve']],
    'finance_reports_view'    => ['financial_reports', ['view']],
] as $oldCode => [$newCode, $flags]) {
    $replacePermission($oldCode, $newCode, $flags);
}

// An older "export_documents" permission, filed under Packing, stands for the
// Commercial Export Documents page (no Packing page checks it). Its grants
// become the Commercial View/Create Export Documents grants, then it goes,
// so the page has one row, under Commercial, and nobody gains or loses access.
$old = $db->query(
    "SELECT permission_id, permission_name FROM permissions WHERE permission_code = 'export_documents' AND LOWER(module) <> 'commercial'"
)->fetch(\PDO::FETCH_ASSOC);
if ($old) {
    $moved = 0;
    foreach (['role_permissions' => 'role_id', 'user_permissions' => 'user_id'] as $table => $owner) {
        $grants = $db->query(
            "SELECT {$owner} AS owner, can_view, can_create FROM {$table} WHERE page_name IN (?, 'export_documents')",
            [$old['permission_name']]
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($grants as $g) {
            foreach (['View Export Documents' => (int) $g['can_view'], 'Create Export Documents' => (int) $g['can_create']] as $name => $flag) {
                if (!$flag) {
                    continue;
                }
                $exists = (int) $db->query(
                    "SELECT COUNT(*) FROM {$table} WHERE {$owner} = ? AND page_name = ?",
                    [$g['owner'], $name]
                )->fetchColumn();
                if ($exists === 0) {
                    // Action grants carry every flag equal (see UserPermissionService::insertRows)
                    $db->query(
                        "INSERT INTO {$table} ({$owner}, module, page_name, can_view, can_create, can_edit, can_delete, can_approve)
                         VALUES (?, 'commercial', ?, 1, 1, 1, 1, 1)",
                        [$g['owner'], $name]
                    );
                    $moved++;
                }
            }
        }
        $db->query("DELETE FROM {$table} WHERE page_name IN (?, 'export_documents')", [$old['permission_name']]);
    }
    $db->query('DELETE FROM permissions WHERE permission_id = ?', [$old['permission_id']]);
    echo "[permission-definitions] Moved the Packing export_documents permission to Commercial ({$moved} grant(s)).\n";
}
