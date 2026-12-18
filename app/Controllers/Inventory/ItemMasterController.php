<?php

declare(strict_types=1);

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;
use App\Models\Item;
use App\Services\Inventory\StockLedger;
use Core\Container;

class ItemMasterController extends BaseController
{
    public function index()
    {
        $this->requireAuth();
        
        // Fetch all items with category and vendor details
        $items = $this->db->query("
            SELECT i.*, v.vendor_name 
            FROM items i 
            LEFT JOIN vendors v ON i.supplier_id = v.vendor_id 
            ORDER BY i.item_id DESC
        ")->fetchAll(\PDO::FETCH_ASSOC);
        
        // Fetch categories
        $categories = $this->db->query("SELECT * FROM item_categories ORDER BY category_name ASC")->fetchAll(\PDO::FETCH_ASSOC);
        
        // Fetch UOMs (Unit of Measure) from dynamic uoms table
        $uoms = $this->db->query("SELECT uom_code FROM uoms WHERE status = 'active' ORDER BY uom_code ASC")->fetchAll(\PDO::FETCH_COLUMN);
        if (empty($uoms)) {
            $uoms = ['PCS', 'Yds', 'Kgs', 'Mtr', 'Ltr', 'Box', 'Dzn', 'Roll', 'Cone'];
        }
        
        // Fetch Brands (from buyer_brands or vendors)
        $brands = $this->db->query("SELECT * FROM buyer_brands ORDER BY brand_name ASC")->fetchAll(\PDO::FETCH_ASSOC);
        
        // Fetch Suppliers
        $suppliers = $this->db->query("SELECT vendor_id, vendor_name FROM vendors ORDER BY vendor_name ASC")->fetchAll(\PDO::FETCH_ASSOC);

        $this->view('inventory/item_master', [
            'pageTitle' => 'Item Master Management',
            'activeModule' => 'store_inventory',
            'activeSubModule' => 'item_master',
            'items' => $items,
            'categories' => $categories,
            'uoms' => $uoms,
            'brands' => $brands,
            'suppliers' => $suppliers,
            'warehouses' => $this->db->query("SELECT warehouse_id, warehouse_name, warehouse_code FROM warehouses WHERE status = 'active' ORDER BY warehouse_id")->fetchAll(\PDO::FETCH_ASSOC),
        ]);
    }

    public function store()
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $data = $this->request->all();
        $openingBalance = (float) ($data['opening_balance'] ?? 0);

        if (trim((string) ($data['item_name'] ?? '')) === '') {
            $_SESSION['error_message'] = 'Item name is required.';
            $this->redirect('inventory/items');
            return;
        }
        if (!empty($data['item_code']) && $this->db->has('items', ['item_code' => $data['item_code']])) {
            $_SESSION['error_message'] = "Item code {$data['item_code']} is already used by another item.";
            $this->redirect('inventory/items');
            return;
        }

        try {
            // The item and its opening stock are saved together or not at all
            $this->db->beginTransaction();

            // Generate auto code if empty
            if (empty($data['item_code'])) {
                $next = (int) $this->db->query("SELECT COALESCE(MAX(item_id), 0) + 1 FROM items")->fetchColumn();
                do {
                    $data['item_code'] = 'ITEM-' . str_pad((string) $next++, 5, '0', STR_PAD_LEFT);
                } while ($this->db->has('items', ['item_code' => $data['item_code']]));
            }

            $itemId = $this->db->insert('items', [
                'item_code' => $data['item_code'],
                'item_name' => $data['item_name'],
                'item_type' => $data['item_type'] ?? 'Raw Material',
                'category' => $data['category'] ?? '',
                'unit_of_measure' => $data['unit_of_measure'] ?? 'PCS',
                'min_stock_level' => (int)($data['min_stock_level'] ?? 0),
                'max_stock_level' => (int)($data['max_stock_level'] ?? 0),
                'unit_price' => (float)($data['unit_price'] ?? 0),
                'supplier_id' => !empty($data['supplier_id']) ? (int)$data['supplier_id'] : null,
                'status' => $data['status'] ?? 'active',
                'current_stock' => 0,
            ]);

            // Opening balance: stock at the default location, logged as a movement
            if ($openingBalance > 0) {
                $ledger = Container::get(StockLedger::class);
                // Into the warehouse chosen next to the opening balance, else the first one
                $warehouseId = (int) ($data['opening_warehouse_id'] ?? 0) ?: $ledger->defaultWarehouseId();
                $locationId = $ledger->locationForWarehouse($warehouseId);
                $ledger->move($itemId, $locationId, $openingBalance, 'in', [
                    'reference_no' => 'OP-BAL', 'unit_cost' => (float) ($data['unit_price'] ?? 0),
                    'remarks' => 'Opening Balance Entry',
                ]);
                $this->db->update('stock', [
                    'reorder_level' => (int)($data['min_stock_level'] ?? 0),
                    'max_level' => (int)($data['max_stock_level'] ?? 0),
                ], ['item_id' => $itemId, 'location_id' => $locationId]);
            }

            $this->db->commit();
            $_SESSION['success_message'] = 'Item added successfully';
        } catch (\Exception $e) {
            $this->db->rollBack();
            $_SESSION['error_message'] = 'Error adding item: ' . $e->getMessage();
        }

        $this->redirect('inventory/items');
    }

    public function storeCategory()
    {
        $this->verifyCsrf();
        $this->requireAuth();
        
        $name = $_POST['category_name'] ?? '';
        $code = $_POST['category_code'] ?? '';
        
        if (empty($name)) {
            $_SESSION['error_message'] = 'Category Name is required';
            $this->redirect('inventory/items');
            return;
        }
        
        try {
            if (empty($code)) {
                // The name's first letters and the next free number: FAB001, FAB002 ...
                $letters = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name), 0, 3)) ?: 'CAT';
                $code = \Core\Container::get(\App\Services\DocumentNumber::class)->next('item_categories', 'category_code', $letters);
            }
            
            $this->db->insert('item_categories', [
                'category_name' => $name,
                'category_code' => $code,
                'status' => 'active'
            ]);
            
            $_SESSION['success_message'] = 'Category added successfully';
        } catch (\Exception $e) {
            $_SESSION['error_message'] = 'Error adding category: ' . $e->getMessage();
        }
        
        $this->redirect('inventory/items');
    }

    public function updateOpeningBalance()
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $itemId = (int)($_POST['item_id'] ?? 0);
        $qty = (float)($_POST['quantity'] ?? 0);
        $warehouseId = (int)($_POST['warehouse_id'] ?? 0);

        if ($itemId <= 0 || $qty < 0 || $warehouseId <= 0) {
            $_SESSION['error_message'] = 'Invalid item, warehouse, or quantity';
            $this->redirect('inventory/items');
            return;
        }

        try {
            $this->db->beginTransaction();
            $ledger = Container::get(StockLedger::class);
            $locationId = $ledger->locationForWarehouse($warehouseId);

            // Set the item's stock in the warehouse's store to $qty, logging the difference
            $current = (float) $this->db->query(
                'SELECT COALESCE(SUM(quantity_on_hand), 0) FROM stock WHERE item_id = ? AND location_id = ?',
                [$itemId, $locationId]
            )->fetchColumn();
            $diff = $qty - $current;
            if ($diff != 0) {
                $ledger->move($itemId, $locationId, $diff, $diff > 0 ? 'in' : 'out', [
                    'reference_type' => 'adjustment', 'reference_no' => 'OP-BAL-UPD',
                    'unit_cost' => $ledger->unitPrice($itemId),
                    'remarks' => 'Opening Balance set from ' . $current . ' to ' . $qty,
                ]);
            }

            $this->db->commit();
            $_SESSION['success_message'] = $diff != 0 ? 'Opening balance updated successfully' : 'Opening balance was already ' . $qty . '; nothing changed';
        } catch (\Exception $e) {
            $this->db->rollBack();
            $_SESSION['error_message'] = 'Error updating opening balance: ' . $e->getMessage();
        }

        $this->redirect('inventory/items');
    }
}
