<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;

/**
 * Builds the user-wise permission matrix and saves user overrides.
 *
 * Two kinds of permission definitions live in the `permissions` table:
 *  - page permissions ("styles", "admin/roles") are checked with several actions,
 *    so every action column (view/add/edit/delete/approve) is meaningful;
 *  - action permissions ("View Countries" / view_countries, "create_voucher") each
 *    stand for one action on one entity. They are shown grouped by entity, one
 *    cell per action, and saved as a plain grant (all flags equal).
 *
 * Role and user rows may reference a permission by its name or by its code;
 * both are resolved here and in checkUserPermission().
 */
class UserPermissionService
{
    public const ACTIONS = [
        'view'    => 'can_view',
        'create'  => 'can_create',
        'edit'    => 'can_edit',
        'delete'  => 'can_delete',
        'approve' => 'can_approve',
    ];

    /** Matrix columns: label and Font Awesome icon per action. */
    public const COLUMNS = [
        'view'    => ['label' => 'View', 'icon' => 'eye'],
        'create'  => ['label' => 'Add', 'icon' => 'plus'],
        'edit'    => ['label' => 'Edit', 'icon' => 'pen'],
        'delete'  => ['label' => 'Delete', 'icon' => 'trash-alt'],
        'approve' => ['label' => 'Approve', 'icon' => 'stamp'],
    ];

    /** Roles that bypass every permission check (see Auth::isAdmin()). */
    public const BYPASS_ROLES = ['admin', 'super admin', 'supper admin', 'super_admin', 'system administrator', 'system_administrator'];

    private const ACTION_PREFIX = [
        'view' => 'view', 'create' => 'create', 'add' => 'create', 'edit' => 'edit',
        'update' => 'edit', 'delete' => 'delete', 'destroy' => 'delete', 'approve' => 'approve',
    ];

    /** Display order, labels and icons follow the sidebar. */
    private const MODULES = [
        'master_library'  => ['Master Library', 'book'],
        'commercial'      => ['Commercial', 'chart-bar'],
        'finance'         => ['Finance & Accounts', 'coins'],
        'merchandising'   => ['Merchandising', 'tshirt'],
        'production'      => ['Production', 'cogs'],
        'cutting'         => ['Cutting', 'cut'],
        'sewing'          => ['Sewing', 'layer-group'],
        'washing'         => ['Washing', 'soap'],
        'packing'         => ['Packing & Shipment', 'boxes'],
        'procurement'     => ['Procurement', 'shopping-cart'],
        'store inventory' => ['Store & Inventory', 'warehouse'],
        'transport'       => ['Transport', 'truck'],
        'hr'              => ['Human Resources', 'users'],
        'visitor'         => ['Visitor Management', 'id-badge'],
        'admin'           => ['Administration', 'cog'],
    ];

    private ?array $definitions = null;

    public function __construct(private Database $db)
    {
    }

    /** All permission definitions keyed by permission_id. */
    public function definitions(): array
    {
        if ($this->definitions === null) {
            $rows = $this->db->query(
                'SELECT permission_id, permission_name, permission_code, description, module
                 FROM permissions ORDER BY permission_id'
            )->fetchAll(\PDO::FETCH_ASSOC);

            $this->definitions = [];
            foreach ($rows as $row) {
                $row['permission_id'] = (int) $row['permission_id'];
                $row['module_key'] = strtolower(trim((string) $row['module'])) ?: 'general';
                [$row['action'], $row['entity']] = $this->splitAction($row);
                $this->definitions[$row['permission_id']] = $row;
            }
        }

        return $this->definitions;
    }

    /**
     * Modules with their rows. Each row has five cells (one per action); a cell is
     * null when that action does not exist for the row.
     */
    public function catalog(): array
    {
        $modules = [];
        $groupIndex = [];

        foreach ($this->definitions() as $id => $def) {
            $key = $def['module_key'];
            if (!isset($modules[$key])) {
                [$title, $icon] = self::MODULES[$key] ?? [ucwords(str_replace('_', ' ', $key)), 'cube'];
                $modules[$key] = ['key' => $key, 'title' => $title, 'icon' => $icon, 'rows' => []];
            }

            if ($def['action'] === null) {
                $modules[$key]['rows'][] = [
                    'type'  => 'page',
                    'label' => $this->pageLabel($def),
                    'hint'  => $this->pageHint($def),
                    'keys'  => [$def['permission_name']],
                    'cells' => array_map(fn () => ['id' => $id], self::ACTIONS),
                ];
                continue;
            }

            $groupKey = $key . '|' . $def['entity'];
            if (!isset($groupIndex[$groupKey])) {
                $modules[$key]['rows'][] = [
                    'type'  => 'group',
                    'label' => '',
                    'hint'  => '',
                    'keys'  => [],
                    'cells' => array_fill_keys(array_keys(self::ACTIONS), null),
                ];
                $groupIndex[$groupKey] = array_key_last($modules[$key]['rows']);
            }
            $row = &$modules[$key]['rows'][$groupIndex[$groupKey]];
            if ($row['cells'][$def['action']] === null) {
                $row['cells'][$def['action']] = ['id' => $id];
            }
            $row['keys'][] = $def['permission_name'];
            if ($row['label'] === '' || $def['action'] === 'view') {
                $row['label'] = $this->groupLabel($def);
            }
            unset($row);
        }

        $order = array_flip(array_keys(self::MODULES));
        uksort($modules, function ($a, $b) use ($order) {
            return [$order[$a] ?? PHP_INT_MAX, $a] <=> [$order[$b] ?? PHP_INT_MAX, $b];
        });

        return array_values($modules);
    }

    /**
     * Flags per permission_id for a role (role defaults) and for the user
     * (overrides), resolving rows stored by permission name or code.
     */
    public function roleFlags(?int $roleId): array
    {
        if (!$roleId) {
            return [];
        }
        return $this->flagsFrom('role_permissions', 'role_id', $roleId);
    }

    public function userFlags(int $userId): array
    {
        return $this->flagsFrom('user_permissions', 'user_id', $userId);
    }

    public function hasOverrides(int $userId): bool
    {
        return $this->db->count('user_permissions', ['user_id' => $userId]) > 0;
    }

    /**
     * Cell values (0/1) for a set of flags: page cells read their own action
     * column; grant cells read the column of the action they stand for.
     *
     * @return array<int, array<string, int>> permission_id => action => 0|1
     */
    public function cellValues(array $flags): array
    {
        $values = [];
        foreach ($this->definitions() as $id => $def) {
            $f = $flags[$id] ?? [];
            if ($def['action'] === null) {
                foreach (self::ACTIONS as $action => $col) {
                    $values[$id][$action] = (int) !empty($f[$col]);
                }
            } else {
                $values[$id][$def['action']] = (int) !empty($f[self::ACTIONS[$def['action']]]);
            }
        }
        return $values;
    }

    /**
     * Save the submitted matrix as the user's overrides. When it is identical to
     * the role defaults the overrides are removed, so the user keeps following
     * the role.
     *
     * @param array $submitted permission_id => [action => 1] for checked cells
     * @return array{mode: string, changed_from_role: int}
     */
    public function save(int $userId, ?int $roleId, array $submitted): array
    {
        $cells = $this->normalizeCells($submitted);

        $roleCells = $this->cellValues($this->roleFlags($roleId));
        $differences = 0;
        foreach ($cells as $id => $actions) {
            foreach ($actions as $action => $value) {
                if ($value !== ($roleCells[$id][$action] ?? 0)) {
                    $differences++;
                }
            }
        }

        $this->db->beginTransaction();
        try {
            $this->db->delete('user_permissions', ['user_id' => $userId]);

            if ($differences > 0) {
                // Every permission is stored, denials included: a user with
                // overrides is never checked against the role again.
                $this->insertRows('user_permissions', 'user_id', $userId, $cells);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return [
            'mode' => $differences > 0 ? 'custom' : 'role',
            'changed_from_role' => $differences,
        ];
    }

    public function reset(int $userId): void
    {
        $this->db->delete('user_permissions', ['user_id' => $userId]);
    }

    /**
     * Replace a role's permissions with the submitted matrix. Only granted
     * permissions are stored; anything missing is denied.
     *
     * @return int number of permissions granted
     */
    public function saveRole(int $roleId, array $submitted): int
    {
        $cells = array_filter($this->normalizeCells($submitted), fn ($actions) => array_sum($actions) > 0);

        $this->db->beginTransaction();
        try {
            $this->db->delete('role_permissions', ['role_id' => $roleId]);
            if ($cells) {
                $this->insertRows('role_permissions', 'role_id', $roleId, $cells);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return count($cells);
    }

    /** Users holding a role, with whether each has custom permissions. */
    public function roleUsers(int $roleId): array
    {
        return $this->db->query(
            "SELECT u.user_id, u.username, u.first_name, u.last_name, u.status,
                    EXISTS (SELECT 1 FROM user_permissions up WHERE up.user_id = u.user_id) AS has_overrides
             FROM users u WHERE u.role_id = ? ORDER BY u.first_name, u.last_name",
            [$roleId]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Fill the catalog with cell values for display.
     *
     * @param array $cells    permission_id => action => 0|1 shown as ticked
     * @param array $baseline permission_id => action => 0|1 to compare with (role defaults)
     * @return array{0: array, 1: array{total_rows: int, rows_with_access: int, differences: int}}
     */
    public function matrix(array $cells, array $baseline): array
    {
        $modules = $this->catalog();
        $stats = ['total_rows' => 0, 'rows_with_access' => 0, 'differences' => 0];

        foreach ($modules as &$module) {
            $module['granted'] = 0;
            foreach ($module['rows'] as &$row) {
                $any = false;
                foreach ($row['cells'] as $action => &$cell) {
                    if ($cell === null) {
                        continue;
                    }
                    $cell['on'] = $cells[$cell['id']][$action] ?? 0;
                    $cell['role'] = $baseline[$cell['id']][$action] ?? 0;
                    $any = $any || $cell['on'];
                    if ($cell['on'] !== $cell['role']) {
                        $stats['differences']++;
                    }
                }
                unset($cell);
                $stats['total_rows']++;
                if ($any) {
                    $stats['rows_with_access']++;
                    $module['granted']++;
                }
            }
            unset($row);
        }
        unset($module);

        return [$modules, $stats];
    }

    // ── helpers ────────────────────────────────────────────────────────────

    /** Submitted checkboxes as permission_id => action => 0|1 for every permission. */
    private function normalizeCells(array $submitted): array
    {
        $cells = [];
        foreach ($this->definitions() as $id => $def) {
            $posted = is_array($submitted[$id] ?? null) ? $submitted[$id] : [];
            if ($def['action'] === null) {
                foreach (self::ACTIONS as $action => $col) {
                    $cells[$id][$action] = (int) !empty($posted[$action]);
                }
                // Any action implies the page can be opened.
                if (array_sum($cells[$id]) > 0) {
                    $cells[$id]['view'] = 1;
                }
            } else {
                $cells[$id][$def['action']] = (int) !empty($posted[$def['action']]);
            }
        }
        return $cells;
    }

    /** Insert one row per permission, stored under its canonical name. */
    private function insertRows(string $table, string $ownerColumn, int $ownerId, array $cells): void
    {
        $defs = $this->definitions();
        $rows = [];
        foreach ($cells as $id => $actions) {
            $def = $defs[$id];
            // Action permissions are a plain grant: every flag equal, so any
            // check against them gives the same answer.
            $flags = $def['action'] === null ? array_values($actions) : array_fill(0, 5, $actions[$def['action']]);
            $rows[] = [$ownerId, $def['module'], $def['permission_name'], ...$flags];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            $this->db->query(
                "INSERT INTO {$table}
                    ({$ownerColumn}, module, page_name, can_view, can_create, can_edit, can_delete, can_approve)
                 VALUES " . implode(', ', array_fill(0, count($chunk), '(?, ?, ?, ?, ?, ?, ?, ?)')),
                array_merge(...$chunk)
            );
        }
    }

    private function flagsFrom(string $table, string $column, int $id): array
    {
        $lookup = [];
        foreach ($this->definitions() as $pid => $def) {
            $lookup[strtolower($def['permission_name'])] = $pid;
            $lookup[strtolower($def['permission_code'])] ??= $pid;
        }

        $rows = $this->db->query(
            "SELECT page_name, can_view, can_create, can_edit, can_delete, can_approve
             FROM {$table} WHERE {$column} = ?",
            [$id]
        )->fetchAll(\PDO::FETCH_ASSOC);

        $flags = [];
        foreach ($rows as $row) {
            $pid = $lookup[strtolower((string) $row['page_name'])] ?? null;
            if ($pid === null) {
                continue;
            }
            foreach (self::ACTIONS as $col) {
                // A row stored by name and another by code may both exist: a grant in either counts.
                $flags[$pid][$col] = (int) (!empty($flags[$pid][$col]) || !empty($row[$col]));
            }
        }
        return $flags;
    }

    /** [action, entity] for action permissions, [null, null] for page permissions. */
    private function splitAction(array $def): array
    {
        foreach ([$def['permission_name'], $def['permission_code']] as $candidate) {
            $slug = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower((string) $candidate)), '_');
            if (preg_match('/^(view|create|add|edit|update|delete|destroy|approve)_(.+)$/', $slug, $m)) {
                // Singular/plural forms of one entity share a row (voucher / vouchers).
                return [self::ACTION_PREFIX[$m[1]], rtrim($m[2], 's')];
            }
        }
        return [null, null];
    }

    private function groupLabel(array $def): string
    {
        $name = trim((string) $def['permission_name']);
        $name = (string) preg_replace('/^(view|create|add|edit|update|delete|destroy|approve)[\s_]+/i', '', $name);
        return $this->humanize($name);
    }

    private function pageLabel(array $def): string
    {
        $name = trim((string) $def['permission_name']);
        if (str_contains($name, ' ')) {
            return $name;
        }
        $desc = trim((string) $def['description']);
        if (stripos($desc, 'Access to ') === 0) {
            return substr($desc, 10);
        }
        return $this->humanize($name);
    }

    private function pageHint(array $def): string
    {
        $desc = trim((string) $def['description']);
        if ($desc === '' || stripos($desc, 'Access to ') === 0) {
            return '';
        }
        return $desc;
    }

    private function humanize(string $value): string
    {
        if (str_contains($value, ' ')) {
            return $value;
        }
        return ucwords(trim((string) preg_replace('/[_\/-]+/', ' ', $value)));
    }
}
