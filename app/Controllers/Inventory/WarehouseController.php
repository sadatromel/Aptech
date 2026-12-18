<?php

declare(strict_types=1);

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;
use App\Services\AuditLog;
use App\Services\Inventory\WarehouseAccess;
use Core\Container;

class WarehouseController extends BaseController
{
    public function index()
    {
        $this->requireAuth();

        // 1. Fetch Warehouses
        $warehouses = $this->db->query("
            SELECT w.*,
                   (SELECT GROUP_CONCAT(sl.location_name ORDER BY sl.location_id SEPARATOR ', ')
                      FROM store_locations sl WHERE sl.warehouse_id = w.warehouse_id) AS store_names
            FROM warehouses w 
            ORDER BY w.warehouse_id DESC
        ")->fetchAll(\PDO::FETCH_ASSOC);

        // 2. Fetch Store Locations (Sub-warehouses/physical stores)
        $storeLocations = $this->db->query("
            SELECT sl.*, f.factory_name 
            FROM store_locations sl 
            LEFT JOIN factories f ON sl.factory_id = f.factory_id
            ORDER BY sl.location_id DESC
        ")->fetchAll(\PDO::FETCH_ASSOC);

        // 3. Fetch Rooms
        $rooms = $this->db->query("
            SELECT sr.*, pf.floor_name, pf.floor_code 
            FROM store_rooms sr 
            LEFT JOIN production_floors pf ON sr.floor_id = pf.floor_id
            ORDER BY sr.room_id DESC
        ")->fetchAll(\PDO::FETCH_ASSOC);

        // 4. Fetch Racks
        $racks = $this->db->query("
            SELECT r.*, rm.room_name, rm.room_code 
            FROM store_racks r 
            LEFT JOIN store_rooms rm ON r.room_id = rm.room_id
            ORDER BY r.rack_id DESC
        ")->fetchAll(\PDO::FETCH_ASSOC);

        // Fetch Factories (Companies) for select options
        $factories = $this->db->query("SELECT factory_id, factory_name FROM factories WHERE status = 'active'")->fetchAll(\PDO::FETCH_ASSOC);
        
        // Fetch Floors for room mapping
        $floors = $this->db->query("SELECT floor_id, floor_name, floor_code FROM production_floors WHERE status = 'active'")->fetchAll(\PDO::FETCH_ASSOC);

        // Fetch store locations / sub-warehouses
        $subWarehouses = $this->db->query("SELECT location_id, location_name FROM store_locations WHERE status = 'active'")->fetchAll(\PDO::FETCH_ASSOC);

        // Fetch users for warehouse users assignment
        $users = $this->db->query("
            SELECT u.user_id as id, COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))), ''), u.username) as name,
                   u.email, COALESCE(r.role_name, '-') as role
            FROM users u
            LEFT JOIN roles r ON r.role_id = u.role_id
            ORDER BY name ASC
        ")->fetchAll(\PDO::FETCH_ASSOC);

        // Stock held in each warehouse's stores against its capacity (when set)
        $warehouseCapacities = [];
        foreach ($warehouses as $wh) {
            $used = (float) $this->db->query(
                'SELECT COALESCE(SUM(s.quantity_on_hand), 0) FROM stock s JOIN store_locations sl ON sl.location_id = s.location_id WHERE sl.warehouse_id = ?',
                [$wh['warehouse_id']]
            )->fetchColumn();
            $cap = $wh['capacity_units'] !== null ? (float) $wh['capacity_units'] : null;
            $warehouseCapacities[] = [
                'warehouse_id' => $wh['warehouse_id'],
                'warehouse_name' => $wh['warehouse_name'],
                'warehouse_code' => $wh['warehouse_code'],
                'used_volume' => $used,
                'max_capacity' => $cap,
                'percentage' => $cap ? round($used / $cap * 100, 1) : null,
            ];
        }
        $access = Container::get(WarehouseAccess::class)->assignments();
        foreach ($users as &$u) {
            $u['warehouse_ids'] = $access[(int) $u['id']] ?? [];
        }
        unset($u);
        $this->view('inventory/warehouse', [
            'pageTitle' => 'Warehouse Master & Mapping',
            'activeModule' => 'store_inventory',
            'activeSubModule' => 'warehouse',
            'warehouses' => $warehouses,
            'storeLocations' => $storeLocations,
            'rooms' => $rooms,
            'racks' => $racks,
            'factories' => $factories,
            'floors' => $floors,
            'subWarehouses' => $subWarehouses,
            'users' => $users,
            'warehouseCapacities' => $warehouseCapacities
        ]);
    }

    public function storeWarehouse()
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $name = $_POST['warehouse_name'] ?? '';
        $code = $_POST['warehouse_code'] ?? '';
        $location = $_POST['location'] ?? '';

        if (empty($name) || empty($code)) {
            $_SESSION['error_message'] = 'Name and code are required';
            $this->redirect('inventory/warehouses');
            return;
        }

        try {
            $this->db->beginTransaction();
            $capacity = trim((string) ($_POST['capacity_units'] ?? ''));
            $warehouseId = $this->db->insert('warehouses', [
                'warehouse_name' => $name,
                'warehouse_code' => $code,
                'location' => $location,
                'capacity_units' => is_numeric($capacity) && (float) $capacity > 0 ? round((float) $capacity, 2) : null,
                'status' => 'active'
            ]);

            // Stock is kept per store, so the warehouse gets its own store to
            // receive into (more can be added under Master Library › Stores)
            $storeCode = $code;
            for ($n = 2; $this->db->has('store_locations', ['location_code' => $storeCode]); $n++) {
                $storeCode = $code . '-' . $n;
            }
            $this->db->insert('store_locations', [
                'location_code' => $storeCode,
                'location_name' => $name,
                'warehouse_id' => $warehouseId,
                'factory_id' => !empty($_POST['factory_id']) ? (int) $_POST['factory_id'] : null,
                'location_type' => 'General',
                'status' => 'active',
            ]);
            $this->db->commit();
            $_SESSION['success_message'] = "Warehouse created successfully, with store {$storeCode}";
        } catch (\Exception $e) {
            $this->db->rollBack();
            $_SESSION['error_message'] = 'Error creating warehouse: ' . $e->getMessage();
        }

        $this->redirect('inventory/warehouses');
    }

    public function storeRoom()
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $name = $_POST['room_name'] ?? '';
        $code = $_POST['room_code'] ?? '';
        $floorId = (int)($_POST['floor_id'] ?? 0);
        $desc = $_POST['description'] ?? '';

        if (empty($name) || empty($code) || $floorId <= 0) {
            $_SESSION['error_message'] = 'Room name, code, and floor mapping are required';
            $this->redirect('inventory/warehouses');
            return;
        }

        try {
            $this->db->insert('store_rooms', [
                'room_name' => $name,
                'room_code' => $code,
                'floor_id' => $floorId,
                'description' => $desc,
                'status' => 'active'
            ]);
            $_SESSION['success_message'] = 'Store Room created successfully';
        } catch (\Exception $e) {
            $_SESSION['error_message'] = 'Error creating store room: ' . $e->getMessage();
        }

        $this->redirect('inventory/warehouses');
    }

    public function storeRack()
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $name = $_POST['rack_name'] ?? '';
        $code = $_POST['rack_code'] ?? '';
        $roomId = (int)($_POST['room_id'] ?? 0);
        $desc = $_POST['description'] ?? '';

        if (empty($name) || empty($code) || $roomId <= 0) {
            $_SESSION['error_message'] = 'Rack name, code, and room mapping are required';
            $this->redirect('inventory/warehouses');
            return;
        }

        try {
            $this->db->insert('store_racks', [
                'rack_name' => $name,
                'rack_code' => $code,
                'room_id' => $roomId,
                'description' => $desc,
                'status' => 'active'
            ]);
            $_SESSION['success_message'] = 'Store Rack created successfully';
        } catch (\Exception $e) {
            $_SESSION['error_message'] = 'Error creating store rack: ' . $e->getMessage();
        }

        $this->redirect('inventory/warehouses');
    }

    /** Sets (or clears, when empty) a warehouse's storage capacity in units. */
    public function updateCapacity(int $id)
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $raw = trim((string) ($_POST['capacity_units'] ?? ''));
        $wh = $this->db->query('SELECT warehouse_name FROM warehouses WHERE warehouse_id = ?', [$id])->fetchColumn();
        if ($wh === false) {
            $_SESSION['error_message'] = 'Warehouse not found.';
        } elseif ($raw !== '' && (!is_numeric($raw) || (float) $raw <= 0)) {
            $_SESSION['error_message'] = 'Enter the capacity as a number above zero, or leave it empty. Nothing was saved.';
        } else {
            $cap = $raw === '' ? null : round((float) $raw, 2);
            $this->db->query('UPDATE warehouses SET capacity_units = ? WHERE warehouse_id = ?', [$cap, $id]);
            AuditLog::record('warehouse_capacity', 'warehouse', $id, "{$wh}: capacity " . ($cap === null ? 'not set' : number_format($cap, 2)));
            $_SESSION['success_message'] = $cap === null ? "Capacity of {$wh} cleared." : "Capacity of {$wh} set to " . number_format($cap) . ' units.';
        }
        $this->redirect('inventory/warehouses#capacityContent');
    }

    /** Limits a user to some warehouses (none ticked = all warehouses). */
    public function updateUserAccess(int $userId)
    {
        $this->verifyCsrf();
        $this->requireAuth();
        // Only admins decide who may work in which warehouse
        $this->requireRole('admin');

        $name = $this->db->query('SELECT username FROM users WHERE user_id = ?', [$userId])->fetchColumn();
        if ($name === false) {
            $_SESSION['error_message'] = 'User not found.';
        } else {
            $ids = array_map('intval', (array) ($_POST['warehouse_ids'] ?? []));
            Container::get(WarehouseAccess::class)->set($userId, $ids, (int) ($_SESSION['user_id'] ?? 0));
            $_SESSION['success_message'] = $ids ? "{$name} may now work in " . count($ids) . ' warehouse(s).' : "{$name} may work in all warehouses.";
        }
        $this->redirect('inventory/warehouses#usersContent');
    }
}
