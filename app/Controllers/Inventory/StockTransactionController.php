<?php

declare(strict_types=1);

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;
use App\Services\Inventory\StockLedger;
use Core\Container;

class StockTransactionController extends BaseController
{
    public function index()
    {
        $this->requireAuth();

        // 1. Fetch GRNs
        $grns = $this->db->query("
            SELECT g.*, v.vendor_name, w.warehouse_name, po.po_number, b.bill_no
            FROM grn g
            LEFT JOIN vendors v ON g.vendor_id = v.vendor_id
            LEFT JOIN warehouses w ON g.warehouse_id = w.warehouse_id
            LEFT JOIN purchase_orders po ON po.po_id = g.po_id
            LEFT JOIN grn_bills b ON b.bill_id = g.bill_id
            ORDER BY g.grn_id DESC 
            LIMIT 15
        ")->fetchAll(\PDO::FETCH_ASSOC);

        // 2. Fetch Store Requisitions
        $requisitions = $this->db->query("
            SELECT r.*, d.department_name, u.username as requested_by_name 
            FROM store_requisitions r 
            LEFT JOIN departments d ON r.department_id = d.department_id 
            LEFT JOIN users u ON r.requested_by = u.user_id
            ORDER BY r.requisition_id DESC 
            LIMIT 15
        ")->fetchAll(\PDO::FETCH_ASSOC);

        // 3. Fetch Stock Transfers
        $transfers = $this->db->query("
            SELECT t.*, fl.location_name as from_loc_name, tl.location_name as to_loc_name 
            FROM stock_transfer_requests t 
            LEFT JOIN store_locations fl ON t.from_location_id = fl.location_id 
            LEFT JOIN store_locations tl ON t.to_location_id = tl.location_id 
            ORDER BY t.transfer_id DESC 
            LIMIT 15
        ")->fetchAll(\PDO::FETCH_ASSOC);

        // 4. Fetch Gate Passes
        $gatePasses = $this->db->query("
            SELECT gp.*, d.department_name, u.username as prepared_by_name 
            FROM gate_passes gp 
            LEFT JOIN departments d ON gp.department_id = d.department_id 
            LEFT JOIN users u ON gp.prepared_by = u.user_id
            ORDER BY gp.id DESC 
            LIMIT 15
        ")->fetchAll(\PDO::FETCH_ASSOC);

        // 5. Fetch Stock Adjustments
        $adjustments = $this->db->query("
            SELECT sa.*, sl.location_name 
            FROM stock_adjustments sa 
            LEFT JOIN store_locations sl ON sa.location_id = sl.location_id 
            ORDER BY sa.adjustment_id DESC 
            LIMIT 15
        ")->fetchAll(\PDO::FETCH_ASSOC);

        // 6. Fetch Material Issues (from stock_movements where type is 'out' and reference_type is 'requisition' or 'other')
        $materialIssues = $this->db->query("
            SELECT sm.*, i.item_name, i.item_code, sl.location_name 
            FROM stock_movements sm 
            JOIN items i ON sm.item_id = i.item_id 
            LEFT JOIN store_locations sl ON sm.location_id = sl.location_id
            WHERE sm.movement_type = 'out' AND sm.reference_type IN ('requisition', 'other', 'production')
            ORDER BY sm.movement_id DESC 
            LIMIT 15
        ")->fetchAll(\PDO::FETCH_ASSOC);

        // Dropdowns data
        $items = $this->db->query("SELECT item_id, item_code, item_name, unit_price FROM items WHERE status = 'active'")->fetchAll(\PDO::FETCH_ASSOC);
        $warehouses = $this->db->query("SELECT warehouse_id, warehouse_name FROM warehouses WHERE status = 'active'")->fetchAll(\PDO::FETCH_ASSOC);
        // Store names with their warehouse, when it is named differently
        $locations = $this->db->query("
            SELECT sl.location_id, sl.warehouse_id,
                   IF(w.warehouse_name IS NULL OR w.warehouse_name = sl.location_name, sl.location_name,
                      CONCAT(sl.location_name, ' (', w.warehouse_name, ')')) AS location_name
            FROM store_locations sl
            LEFT JOIN warehouses w ON sl.warehouse_id = w.warehouse_id
            WHERE sl.status = 'active'
            ORDER BY w.warehouse_name IS NULL, w.warehouse_name, sl.location_name
        ")->fetchAll(\PDO::FETCH_ASSOC);
        // A user limited to some warehouses is offered only those (and standalone stores)
        $allowed = \Core\Container::get(\App\Services\Inventory\WarehouseAccess::class)->allowedFor((int) ($_SESSION['user_id'] ?? 0));
        if ($allowed !== null) {
            $warehouses = array_values(array_filter($warehouses, fn ($w) => in_array((int) $w['warehouse_id'], $allowed, true)));
            $locations = array_values(array_filter($locations, fn ($l) => $l['warehouse_id'] === null || in_array((int) $l['warehouse_id'], $allowed, true)));
        }
        $departments = $this->db->query("SELECT department_id, department_name FROM departments")->fetchAll(\PDO::FETCH_ASSOC);
        $vendors = $this->db->query("SELECT vendor_id, vendor_name FROM vendors WHERE status = 'active' ORDER BY vendor_name")->fetchAll(\PDO::FETCH_ASSOC);
        // Purchase orders goods can still be received against
        $purchaseOrders = $this->db->query("SELECT po.po_id as id, po.po_number, v.vendor_name FROM purchase_orders po LEFT JOIN vendors v ON v.vendor_id = po.vendor_id WHERE po.status IN ('sent', 'confirmed') ORDER BY po.po_id DESC")->fetchAll(\PDO::FETCH_ASSOC);

        $this->view('inventory/transactions', [
            'pageTitle' => 'Receiving & Goods Transactions',
            'activeModule' => 'store_inventory',
            'activeSubModule' => 'transactions',
            'grns' => $grns,
            'requisitions' => $requisitions,
            'transfers' => $transfers,
            'gatePasses' => $gatePasses,
            'adjustments' => $adjustments,
            'materialIssues' => $materialIssues,
            'items' => $items,
            'warehouses' => $warehouses,
            'locations' => $locations,
            'departments' => $departments,
            'vendors' => $vendors,
            'purchaseOrders' => $purchaseOrders
        ]);
    }

    /**
     * Receives goods (App\Services\Inventory\GrnService): into stock unless QC is
     * required, posted Dr inventory / Cr 2050 GRNI, and checked against the
     * purchase order when one is chosen. Supplier bills are matched to GRNs in
     * Finance > Supplier Bills from GRNs.
     */
    public function storeGRN()
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $data = $this->request->all();
        $warehouseId = (int) ($data['warehouse_id'] ?? 0);
        // Only warehouses this user may work in (Warehouses › Users)
        if ($warehouseId > 0 && $this->refused(fn (\App\Services\Inventory\WarehouseAccess $a) => [$a->assertWarehouse($warehouseId)])) {
            return;
        }

        try {
            $id = Container::get(\App\Services\Inventory\GrnService::class)->create($data, (int) ($_SESSION['user_id'] ?? 0));
            $grn = $this->db->query('SELECT grn_number, status FROM grn WHERE grn_id = ?', [$id])->fetch(\PDO::FETCH_ASSOC);
            $_SESSION['success_message'] = "GRN {$grn['grn_number']} saved: "
                . ($grn['status'] === 'pending_qc' ? 'waiting for QC inspection before it goes into stock.' : 'goods in stock and posted as received, not invoiced.');
            $this->redirect('inventory/grn/' . $id);
            return;
        } catch (\App\Services\Inventory\GrnException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
        } catch (\Throwable $e) {
            $_SESSION['error_message'] = 'Nothing was saved: ' . $e->getMessage();
        }

        $this->redirect('inventory/transactions');
    }

    public function storeRequisition()
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $data = $this->request->all();
        
        // Only warehouses this user may work in (Warehouses › Users)
        if ($this->refused(fn (\App\Services\Inventory\WarehouseAccess $a) => [$a->assertLocation((int) ($data['location_id'] ?? 0))])) {
            return;
        }

        try {
            $this->db->beginTransaction();

            $count = $this->db->query("SELECT COUNT(*) FROM store_requisitions")->fetchColumn();
            $reqNo = 'SRQ-' . date('Y') . '-' . str_pad((string)($count + 1), 5, '0', STR_PAD_LEFT);

            $reqId = $this->db->insert('store_requisitions', [
                'requisition_no' => $reqNo,
                'location_id' => (int)$data['location_id'],
                'department_id' => (int)$data['department_id'],
                'requisition_date' => $data['requisition_date'] ?? date('Y-m-d'),
                'required_date' => $data['required_date'] ?? date('Y-m-d'),
                'purpose' => $data['purpose'] ?? '',
                'status' => 'pending',
                'requested_by' => $_SESSION['user_id'] ?? 1
            ]);

            if (!empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    $this->db->insert('store_requisition_lines', [
                        'requisition_id' => $reqId,
                        'item_id' => (int)$item['item_id'],
                        'quantity_requested' => (int)$item['quantity']
                    ]);
                }
            }

            $this->db->commit();
            $_SESSION['success_message'] = 'Requisition ' . $reqNo . ' created successfully';
        } catch (\Exception $e) {
            $this->db->rollBack();
            $_SESSION['error_message'] = 'Error: ' . $e->getMessage();
        }

        $this->redirect('inventory/transactions');
    }

    public function storeIssue()
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $data = $this->request->all();
        $itemId = (int) ($data['item_id'] ?? 0);
        $qty = (float) ($data['quantity'] ?? 0);
        $warehouseId = (int) ($data['warehouse_id'] ?? 0);
        $deptId = (int) ($data['department_id'] ?? 0);

        if ($itemId <= 0 || $qty <= 0 || $warehouseId <= 0) {
            $_SESSION['error_message'] = 'Choose an item, the warehouse to issue from and a quantity.';
            $this->redirect('inventory/transactions');
            return;
        }

        // Only warehouses this user may work in (Warehouses › Users)
        if ($this->refused(fn (\App\Services\Inventory\WarehouseAccess $a) => [$a->assertWarehouse($warehouseId)])) {
            return;
        }

        try {
            $this->db->beginTransaction();
            $ledger = $this->ledger();

            // move() refuses to take out more than is on hand
            $refNo = \Core\Container::get(\App\Services\DocumentNumber::class)->next('stock_movements', 'reference_no', 'ISS-' . date('ymd') . '-', 4);
            $ledger->move($itemId, $ledger->locationForWarehouse($warehouseId), -$qty, 'out', [
                'reference_type' => 'requisition', 'reference_id' => $deptId ?: null, 'reference_no' => $refNo,
                'unit_cost' => $ledger->unitPrice($itemId),
                'remarks' => 'Material Issue to ' . ($this->departmentName($deptId) ?? 'Dept ' . $deptId),
            ]);

            $this->db->commit();
            $_SESSION['success_message'] = 'Material issued successfully under Reference: ' . $refNo;
        } catch (\Exception $e) {
            $this->db->rollBack();
            $_SESSION['error_message'] = 'Error issuing material: ' . $e->getMessage();
        }

        $this->redirect('inventory/transactions');
    }

    public function storeTransfer()
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $data = $this->request->all();
        $from = (int) ($data['from_location_id'] ?? 0);
        $to = (int) ($data['to_location_id'] ?? 0);
        $lines = $this->lines($data);

        if ($from <= 0 || $to <= 0 || $from === $to) {
            $_SESSION['error_message'] = 'Choose two different locations to transfer between.';
            $this->redirect('inventory/transactions');
            return;
        }
        if (!$lines) {
            $_SESSION['error_message'] = 'Add at least one item with a quantity.';
            $this->redirect('inventory/transactions');
            return;
        }

        // Only warehouses this user may work in (Warehouses › Users)
        if ($this->refused(fn (\App\Services\Inventory\WarehouseAccess $a) => [$a->assertLocation($from), $a->assertLocation($to)])) {
            return;
        }

        try {
            $this->db->beginTransaction();
            $ledger = $this->ledger();

            $count = $this->db->query("SELECT COUNT(*) FROM stock_transfer_requests")->fetchColumn();
            $transNo = 'TRF-' . date('Y') . '-' . str_pad((string)($count + 1), 5, '0', STR_PAD_LEFT);

            $transId = $this->db->insert('stock_transfer_requests', [
                'transfer_no' => $transNo,
                'from_location_id' => $from,
                'to_location_id' => $to,
                'request_date' => date('Y-m-d'),
                'status' => 'completed', // Direct completed transfer
                'remarks' => $data['remarks'] ?? '',
                'requested_by' => $_SESSION['user_id'] ?? null
            ]);

            foreach ($lines as $line) {
                $price = $ledger->unitPrice($line['item_id']);
                $this->db->insert('stock_transfer_lines', [
                    'transfer_id' => $transId,
                    'item_id' => $line['item_id'],
                    'quantity_requested' => round($line['quantity'], 2),
                    'quantity_approved' => round($line['quantity'], 2),
                    'quantity_transferred' => round($line['quantity'], 2),
                    'unit_cost' => $price,
                ]);

                $ref = ['reference_type' => 'transfer', 'reference_id' => $transId, 'reference_no' => $transNo, 'unit_cost' => $price];
                $ledger->move($line['item_id'], $from, -$line['quantity'], 'transfer_out', $ref + ['remarks' => 'Transfer out to ' . $this->locationName($to)]);
                $ledger->move($line['item_id'], $to, $line['quantity'], 'transfer_in', $ref + ['remarks' => 'Transfer in from ' . $this->locationName($from)]);
            }

            $this->db->commit();
            $_SESSION['success_message'] = 'Stock Transfer ' . $transNo . ' completed successfully';
        } catch (\Exception $e) {
            $this->db->rollBack();
            $_SESSION['error_message'] = 'Error: ' . $e->getMessage();
        }

        $this->redirect('inventory/transactions');
    }

    public function storeAdjustment()
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $data = $this->request->all();
        $locationId = (int) ($data['location_id'] ?? 0);
        $type = ($data['adjustment_type'] ?? 'positive') === 'negative' ? 'negative' : 'positive';
        $reason = $data['reason'] ?? 'count_difference';
        $lines = $this->lines($data);

        if ($locationId <= 0 || !$lines) {
            $_SESSION['error_message'] = 'Choose a location and add at least one item with a quantity.';
            $this->redirect('inventory/transactions');
            return;
        }
        if (!in_array($reason, ['damage', 'expired', 'lost', 'found', 'count_difference', 'revaluation', 'other'], true)) {
            $_SESSION['error_message'] = 'Choose a reason for the adjustment.';
            $this->redirect('inventory/transactions');
            return;
        }

        // Only warehouses this user may work in (Warehouses › Users)
        if ($this->refused(fn (\App\Services\Inventory\WarehouseAccess $a) => [$a->assertLocation($locationId)])) {
            return;
        }

        try {
            $this->db->beginTransaction();
            $ledger = $this->ledger();

            // Next number in this year's series (counting rows would repeat a
            // number once any adjustment was deleted or numbered elsewhere)
            $prefix = 'ADJ-' . date('Y') . '-';
            $last = (int) $this->db->query(
                'SELECT MAX(CAST(SUBSTRING(adjustment_no, ?) AS UNSIGNED)) FROM stock_adjustments WHERE adjustment_no LIKE ?',
                [strlen($prefix) + 1, $prefix . '%']
            )->fetchColumn();
            $adjNo = $prefix . str_pad((string) ($last + 1), 5, '0', STR_PAD_LEFT);

            // Applied at once, so it is saved as approved
            $adjId = $this->db->insert('stock_adjustments', [
                'adjustment_no' => $adjNo,
                'location_id' => $locationId,
                'adjustment_date' => date('Y-m-d'),
                'adjustment_type' => $type,
                'reason' => $reason,
                'status' => 'approved',
                'total_adjustment_value' => 0.00,
                'remarks' => $data['remarks'] ?? '',
                'created_by' => $_SESSION['user_id'] ?? null,
                'approved_by' => $_SESSION['user_id'] ?? null,
                'approved_date' => date('Y-m-d H:i:s'),
            ]);

            $totalVal = 0.00;
            foreach ($lines as $line) {
                $price = $ledger->unitPrice($line['item_id']);
                $delta = $type === 'positive' ? $line['quantity'] : -$line['quantity'];
                [$before, $after] = $ledger->move($line['item_id'], $locationId, $delta, 'adjustment', [
                    'reference_type' => 'adjustment', 'reference_id' => $adjId, 'reference_no' => $adjNo,
                    'unit_cost' => $price, 'remarks' => 'Stock Adjustment: ' . str_replace('_', ' ', $reason),
                ]);

                $this->db->insert('stock_adjustment_lines', [
                    'adjustment_id' => $adjId,
                    'item_id' => $line['item_id'],
                    'quantity_before' => round($before, 2),
                    'quantity_after' => round($after, 2),
                    // quantity_adjusted is generated (after - before)
                    'unit_cost_before' => $price,
                    'unit_cost_after' => $price,
                    'adjustment_value' => $delta * $price,
                ]);
                $totalVal += $delta * $price;
            }

            $this->db->update('stock_adjustments', ['total_adjustment_value' => $totalVal], ['adjustment_id' => $adjId]);

            $this->db->commit();
            $_SESSION['success_message'] = 'Adjustment ' . $adjNo . ' processed successfully';
        } catch (\Exception $e) {
            $this->db->rollBack();
            $_SESSION['error_message'] = 'Error adjusting stock: ' . $e->getMessage();
        }

        $this->redirect('inventory/transactions');
    }

    private function ledger(): StockLedger
    {
        return Container::get(StockLedger::class);
    }

    /**
     * The form's items[n][item_id|quantity|unit_price] rows that name an item
     * and a positive quantity (the blank template row is skipped).
     *
     * @return list<array{item_id:int, quantity:float, unit_price:float}>
     */
    private function lines(array $data): array
    {
        $lines = [];
        foreach ((array) ($data['items'] ?? []) as $item) {
            $itemId = (int) ($item['item_id'] ?? 0);
            $qty = (float) ($item['quantity'] ?? 0);
            if ($itemId > 0 && $qty > 0) {
                $lines[] = ['item_id' => $itemId, 'quantity' => $qty, 'unit_price' => (float) ($item['unit_price'] ?? 0)];
            }
        }
        return $lines;
    }

    private function locationName(int $locationId): string
    {
        return (string) ($this->db->query('SELECT location_name FROM store_locations WHERE location_id = ?', [$locationId])->fetchColumn() ?: "location #{$locationId}");
    }

    private function departmentName(int $deptId): ?string
    {
        if ($deptId <= 0) {
            return null;
        }
        return $this->db->query('SELECT department_name FROM departments WHERE department_id = ?', [$deptId])->fetchColumn() ?: null;
    }

    /** Runs an access check; on refusal sets the message, redirects and returns true. */
    private function refused(callable $check): bool
    {
        try {
            $check(\Core\Container::get(\App\Services\Inventory\WarehouseAccess::class));
            return false;
        } catch (\DomainException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
            $this->redirect('inventory/transactions');
            return true;
        }
    }
}
