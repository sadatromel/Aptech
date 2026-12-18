<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Services\AuditLog;
use Core\Container;
use Core\Database;

/**
 * Which warehouses a user may receive into, issue from, transfer or adjust
 * (warehouse_user_access). A user with no rows may use every warehouse, so
 * nothing changes until an admin limits someone. Admins are never limited.
 * Standalone stores (no warehouse) are open to everyone.
 */
final class WarehouseAccess
{
    public function __construct(private Database $db)
    {
    }

    /** Warehouse ids the user is limited to, or null for all. */
    public function allowedFor(int $userId): ?array
    {
        if ($userId <= 0 || Container::get(\Core\Auth::class)->isAdmin()) {
            return null;
        }
        $ids = $this->db->query('SELECT warehouse_id FROM warehouse_user_access WHERE user_id = ?', [$userId])->fetchAll(\PDO::FETCH_COLUMN);
        return $ids ? array_map('intval', $ids) : null;
    }

    /** Refuses a store location in a warehouse the current user may not use. */
    public function assertLocation(int $locationId): void
    {
        $allowed = $this->allowedFor((int) ($_SESSION['user_id'] ?? 0));
        if ($allowed === null) {
            return;
        }
        $row = $this->db->query(
            'SELECT sl.location_name, sl.warehouse_id, w.warehouse_name FROM store_locations sl LEFT JOIN warehouses w ON w.warehouse_id = sl.warehouse_id WHERE sl.location_id = ?',
            [$locationId]
        )->fetch(\PDO::FETCH_ASSOC);
        if ($row && $row['warehouse_id'] !== null && !in_array((int) $row['warehouse_id'], $allowed, true)) {
            throw new \DomainException("You do not have access to warehouse {$row['warehouse_name']} ({$row['location_name']}). Ask an admin to add it under Warehouses › Users.");
        }
    }

    public function assertWarehouse(int $warehouseId): void
    {
        $allowed = $this->allowedFor((int) ($_SESSION['user_id'] ?? 0));
        if ($allowed !== null && !in_array($warehouseId, $allowed, true)) {
            $name = $this->db->query('SELECT warehouse_name FROM warehouses WHERE warehouse_id = ?', [$warehouseId])->fetchColumn() ?: "#{$warehouseId}";
            throw new \DomainException("You do not have access to warehouse {$name}. Ask an admin to add it under Warehouses › Users.");
        }
    }

    /** user_id => [warehouse ids] for every user with limits. */
    public function assignments(): array
    {
        $map = [];
        foreach ($this->db->query('SELECT user_id, warehouse_id FROM warehouse_user_access')->fetchAll(\PDO::FETCH_ASSOC) as $r) {
            $map[(int) $r['user_id']][] = (int) $r['warehouse_id'];
        }
        return $map;
    }

    /** Replaces a user's warehouses (empty = all warehouses). */
    public function set(int $userId, array $warehouseIds, int $grantedBy): void
    {
        $valid = array_map('intval', $this->db->query('SELECT warehouse_id FROM warehouses')->fetchAll(\PDO::FETCH_COLUMN));
        $ids = array_values(array_intersect(array_unique(array_map('intval', $warehouseIds)), $valid));
        $this->db->query('DELETE FROM warehouse_user_access WHERE user_id = ?', [$userId]);
        foreach ($ids as $id) {
            $this->db->insert('warehouse_user_access', ['user_id' => $userId, 'warehouse_id' => $id, 'granted_by' => $grantedBy ?: null]);
        }
        AuditLog::record('warehouse_access', 'user', $userId, $ids ? 'Limited to warehouses ' . implode(', ', $ids) : 'All warehouses');
    }
}
