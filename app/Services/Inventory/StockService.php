<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use Core\Database;

class StockService
{
    public function __construct(private Database $db, private StockLedger $ledger)
    {
    }

    public function getStats(): array
    {
        $totalItems = (int) ($this->db->count('stock') ?? 0);
        
        $lowStockSql = "SELECT COUNT(*) as count FROM stock WHERE quantity_on_hand <= reorder_level";
        $result = $this->db->query($lowStockSql);
        $lowStock = (int) ($result->fetch(\PDO::FETCH_ASSOC)['count'] ?? 0);
        
        $outOfStockSql = "SELECT COUNT(*) as count FROM stock WHERE quantity_on_hand = 0";
        $result = $this->db->query($outOfStockSql);
        $outOfStock = (int) ($result->fetch(\PDO::FETCH_ASSOC)['count'] ?? 0);
        
        $totalValueSql = "SELECT SUM(s.quantity_on_hand * i.unit_price) as total 
                          FROM stock s 
                          LEFT JOIN items i ON s.item_id = i.item_id";
        $result = $this->db->query($totalValueSql);
        $totalValue = (float) ($result->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0);

        return [
            'total_items' => $totalItems,
            'low_stock' => $lowStock,
            'out_of_stock' => $outOfStock,
            'total_value' => $totalValue,
        ];
    }

    public function listStock(array $filters = []): array
    {
        $where = ['ORDER' => ['i.item_name' => 'ASC']];

        if (!empty($filters['warehouse_id'])) {
            $where['s.warehouse_id'] = (int) $filters['warehouse_id'];
        }

        if (!empty($filters['category'])) {
            $where['i.category'] = $filters['category'];
        }

        if (!empty($filters['low_stock']) && $filters['low_stock'] === '1') {
            $where['s.quantity_on_hand[<=]'] = 's.reorder_level';
        }

        if (!empty($filters['search'])) {
            $term = '%' . $filters['search'] . '%';
            $where['AND']['OR'] = [
                'i.item_name[~]' => $term,
                'i.item_code[~]' => $term,
            ];
        }

        return $this->db->select('stock s', [
            '[>]items i' => ['s.item_id' => 'item_id'],
            '[>]warehouses w' => ['s.warehouse_id' => 'warehouse_id'],
        ], [
            's.stock_id',
            's.warehouse_id',
            's.item_id',
            's.quantity_on_hand',
            's.quantity_reserved',
            's.quantity_available',
            's.reorder_level',
            's.max_level',
            's.last_stock_date',
            's.updated_at',
            'i.item_name',
            'i.item_code',
            'i.category',
            'i.unit_price',
            'i.unit_of_measure',
            'w.warehouse_name',
            'w.warehouse_code',
        ], $where) ?? [];
    }

    public function getStock(int $stockId): ?array
    {
        return $this->db->get('stock s', [
            '[>]items i' => ['s.item_id' => 'item_id'],
            '[>]warehouses w' => ['s.warehouse_id' => 'warehouse_id'],
        ], [
            's.*',
            'i.item_name',
            'i.item_code',
            'i.category',
            'i.unit_price',
            'i.unit_of_measure',
            'w.warehouse_name',
            'w.warehouse_code',
        ], [
            's.stock_id' => $stockId,
        ]);
    }

    public function adjustStock(int $stockId, array $data, int $userId): bool
    {
        $this->db->beginTransaction();

        try {
            $currentStock = $this->db->get('stock', '*', ['stock_id' => $stockId]);
            if (!$currentStock) {
                throw new \RuntimeException('Stock record not found.');
            }

            // Records made before stock was kept per location have none: use their warehouse's store
            $locationId = (int) ($currentStock['location_id'] ?? 0);
            if ($locationId <= 0) {
                $locationId = $this->ledger->locationForWarehouse((int) $currentStock['warehouse_id']);
                $existing = $this->db->get('stock', ['stock_id', 'quantity_on_hand'], [
                    'item_id' => (int) $currentStock['item_id'],
                    'location_id' => $locationId,
                ]);
                if ($existing) {
                    // The item already has a row at that store (one row per item and
                    // store): the old row's stock is the same stock, so it joins that
                    // row, and the adjustment below applies there
                    $this->db->update('stock', [
                        'quantity_on_hand' => (float) $existing['quantity_on_hand'] + (float) $currentStock['quantity_on_hand'],
                    ], ['stock_id' => $existing['stock_id']]);
                    $this->db->delete('stock', ['stock_id' => $stockId]);
                    $stockId = (int) $existing['stock_id'];
                } else {
                    $this->db->update('stock', ['location_id' => $locationId], ['stock_id' => $stockId]);
                }
            }

            $quantityDiff = (float) $data['quantity_on_hand'] - (float) $currentStock['quantity_on_hand'];
            if ($quantityDiff != 0) {
                $this->ledger->move((int) $currentStock['item_id'], $locationId, $quantityDiff, 'adjustment', [
                    'reference_type' => 'adjustment',
                    'reference_id' => $stockId,
                    'reference_no' => 'ADJ-' . date('Ymd-His'),
                    'unit_cost' => $this->ledger->unitPrice((int) $currentStock['item_id']),
                    'remarks' => ($data['notes'] ?? '') !== '' ? $data['notes'] : 'Stock adjustment',
                ]);
            }

            $this->db->update('stock', [
                'reorder_level' => (float) ($data['reorder_level'] ?? $currentStock['reorder_level']),
                'max_level' => (float) ($data['max_level'] ?? $currentStock['max_level']),
            ], ['stock_id' => $stockId]);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function createStock(array $data): int
    {
        $itemId = (int) $data['item_id'];
        $quantityOnHand = (float) ($data['quantity_on_hand'] ?? 0);

        $this->db->beginTransaction();
        try {
            $locationId = $this->ledger->locationForWarehouse((int) $data['warehouse_id']);
            if ($this->db->has('stock', ['item_id' => $itemId, 'location_id' => $locationId])) {
                throw new \RuntimeException('This item already has a stock record. Use Adjust on it instead.');
            }

            if ($quantityOnHand > 0) {
                // The opening quantity is logged as a movement
                $this->ledger->move($itemId, $locationId, $quantityOnHand, 'in', [
                    'reference_no' => 'STOCK-NEW',
                    'unit_cost' => $this->ledger->unitPrice($itemId),
                    'remarks' => 'Stock record created',
                ]);
            } else {
                $this->db->insert('stock', ['item_id' => $itemId, 'location_id' => $locationId, 'warehouse_id' => (int) $data['warehouse_id']]);
            }

            $this->db->update('stock', [
                'quantity_reserved' => (float) ($data['quantity_reserved'] ?? 0),
                'reorder_level' => (float) ($data['reorder_level'] ?? 0),
                'max_level' => (float) ($data['max_level'] ?? 0),
                'last_stock_date' => date('Y-m-d H:i:s'),
            ], ['item_id' => $itemId, 'location_id' => $locationId]);

            $stockId = (int) $this->db->get('stock', 'stock_id', ['item_id' => $itemId, 'location_id' => $locationId]);
            $this->db->commit();
            return $stockId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function deleteStock(int $stockId): bool
    {
        $itemId = (int) $this->db->get('stock', 'item_id', ['stock_id' => $stockId]);
        $deleted = (bool) $this->db->delete('stock', ['stock_id' => $stockId]);
        if ($itemId) {
            $this->ledger->refreshItemTotal($itemId);
        }
        return $deleted;
    }

    public function getDropdownData(): array
    {
        $warehouses = $this->db->select('warehouses', [
            'warehouse_id',
            'warehouse_name',
            'warehouse_code',
        ], [
            'status' => 'active',
            'ORDER' => ['warehouse_name' => 'ASC'],
        ]) ?? [];

        $items = $this->db->select('items', [
            'item_id',
            'item_name',
            'item_code',
            'category',
            'unit_of_measure',
        ], [
            'status' => 'active',
            'ORDER' => ['item_name' => 'ASC'],
        ]) ?? [];

        $categories = $this->db->select('items', [
            'category',
        ], [
            'GROUP' => 'category',
            'ORDER' => ['category' => 'ASC'],
        ]) ?? [];

        return [
            'warehouses' => $warehouses,
            'items' => $items,
            'categories' => array_column($categories, 'category'),
        ];
    }
}
