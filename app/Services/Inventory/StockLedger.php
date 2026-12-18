<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use Core\Database;

/**
 * Every change to stock on hand goes through move(): it updates the item's
 * row in `stock`, writes the stock_movements line and refreshes
 * items.current_stock, so the three never disagree.
 *
 * Stock is kept per item and store location (the table's unique key is
 * item_id + location_id). A store location belongs to a warehouse
 * (store_locations.warehouse_id); a store with none is a standalone store.
 * Forms that choose a warehouse rather than a store (GRN, material issue,
 * opening balance, the Stock page) use that warehouse's store
 * (locationForWarehouse). Each stock row carries its store's warehouse.
 *
 * Callers run move() inside their own transaction.
 */
class StockLedger
{
    /** stock_movements.movement_type values */
    private const TYPES = ['in', 'out', 'transfer_in', 'transfer_out', 'adjustment', 'return'];

    public function __construct(private Database $db)
    {
    }

    /** The store a form that names only a warehouse uses: the warehouse's first active store */
    public function locationForWarehouse(int $warehouseId): int
    {
        $id = $this->db->query(
            "SELECT location_id FROM store_locations WHERE warehouse_id = ?
              ORDER BY status = 'active' DESC, location_id ASC LIMIT 1",
            [$warehouseId]
        )->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        $name = $this->db->query('SELECT warehouse_name FROM warehouses WHERE warehouse_id = ?', [$warehouseId])->fetchColumn();
        if ($name === false) {
            throw new \RuntimeException('Choose a warehouse.');
        }
        throw new \RuntimeException("Warehouse {$name} has no store. Add one under Master Library › Stores and set its warehouse to {$name}.");
    }

    /** The warehouse used when a form gives none (new items' opening stock): the first active one */
    public function defaultWarehouseId(): int
    {
        $id = $this->db->query("SELECT warehouse_id FROM warehouses ORDER BY status = 'active' DESC, warehouse_id ASC LIMIT 1")->fetchColumn();
        if (!$id) {
            throw new \RuntimeException('No warehouse is set up yet. Add one under Inventory › Warehouses first.');
        }
        return (int) $id;
    }

    /**
     * Change the quantity of $itemId at $locationId by $delta (negative takes
     * stock out) and log it. Returns [quantity before, quantity after].
     *
     * $ref: reference_type (purchase, sales, transfer, requisition, adjustment,
     * production, other), reference_id, reference_no, unit_cost, remarks.
     */
    public function move(int $itemId, int $locationId, float $delta, string $movementType, array $ref = []): array
    {
        if (!in_array($movementType, self::TYPES, true)) {
            throw new \InvalidArgumentException("Unknown stock movement type {$movementType}.");
        }
        if ($delta == 0.0) {
            throw new \RuntimeException('Quantity must not be zero.');
        }

        $row = $this->db->query(
            'SELECT stock_id, quantity_on_hand FROM stock WHERE item_id = ? AND location_id = ? FOR UPDATE',
            [$itemId, $locationId]
        )->fetch(\PDO::FETCH_ASSOC);

        $before = $row ? (float) $row['quantity_on_hand'] : 0.0;
        $after = $before + $delta;
        if ($after < 0) {
            throw new \RuntimeException(sprintf(
                'Not enough %s at %s: %s on hand, %s needed.',
                $this->itemName($itemId), $this->locationName($locationId),
                $this->num($before), $this->num(-$delta)
            ));
        }

        $stockData = [
            'quantity_on_hand' => $after,
            'last_stock_date' => date('Y-m-d H:i:s'),
            // The row's warehouse is its store's (null for a standalone store)
            'warehouse_id' => $this->db->query('SELECT warehouse_id FROM store_locations WHERE location_id = ?', [$locationId])->fetchColumn() ?: null,
        ];
        if ($row) {
            $this->db->update('stock', $stockData, ['stock_id' => $row['stock_id']]);
        } else {
            $this->db->insert('stock', $stockData + ['item_id' => $itemId, 'location_id' => $locationId]);
        }

        // quantity is signed only for adjustments; other types carry the direction
        // (total_cost is generated from abs(quantity) * unit_cost)
        $this->db->insert('stock_movements', [
            'location_id' => $locationId,
            'item_id' => $itemId,
            'movement_type' => $movementType,
            'quantity' => round($movementType === 'adjustment' ? $delta : abs($delta), 2),
            'reference_type' => $ref['reference_type'] ?? 'other',
            'reference_id' => $ref['reference_id'] ?? null,
            'reference_no' => $ref['reference_no'] ?? null,
            'unit_cost' => (float) ($ref['unit_cost'] ?? 0),
            'balance_before' => round($before, 2),
            'balance_after' => round($after, 2),
            'remarks' => $ref['remarks'] ?? null,
            'created_by' => $_SESSION['user_id'] ?? null,
        ]);

        $this->refreshItemTotal($itemId);

        return [$before, $after];
    }

    /** items.current_stock = the item's stock over all locations */
    public function refreshItemTotal(int $itemId): void
    {
        $this->db->query(
            'UPDATE items SET current_stock = (SELECT COALESCE(SUM(quantity_on_hand), 0) FROM stock WHERE item_id = ?) WHERE item_id = ?',
            [$itemId, $itemId]
        );
    }

    public function unitPrice(int $itemId): float
    {
        return (float) $this->db->query('SELECT unit_price FROM items WHERE item_id = ?', [$itemId])->fetchColumn();
    }

    private function itemName(int $itemId): string
    {
        return (string) ($this->db->query('SELECT item_name FROM items WHERE item_id = ?', [$itemId])->fetchColumn() ?: "item #{$itemId}");
    }

    private function locationName(int $locationId): string
    {
        return (string) ($this->db->query('SELECT location_name FROM store_locations WHERE location_id = ?', [$locationId])->fetchColumn() ?: "location #{$locationId}");
    }

    private function num(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    }
}
