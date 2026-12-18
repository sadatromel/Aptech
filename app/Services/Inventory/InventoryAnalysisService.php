<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use Core\Database;

/**
 * Stock valuation, ABC classification and aging, from the stock table and
 * stock movements. Value = quantity on hand x the item's unit price.
 */
final class InventoryAnalysisService
{
    /** Cumulative share of stock value that closes class A and class B */
    public const CLASS_A = 70.0;
    public const CLASS_B = 90.0;

    public function __construct(private Database $db)
    {
    }

    /** Stock value per factory (via the store's factory) and per warehouse. */
    public function valuations(): array
    {
        $byFactory = $this->db->query(
            "SELECT COALESCE(f.factory_name, 'No factory set') AS name,
                    COUNT(DISTINCT s.item_id) AS total_items,
                    SUM(s.quantity_on_hand) AS total_qty,
                    SUM(s.quantity_on_hand * COALESCE(i.unit_price, 0)) AS total_value
             FROM stock s
             JOIN items i ON i.item_id = s.item_id
             LEFT JOIN store_locations sl ON sl.location_id = s.location_id
             LEFT JOIN factories f ON f.factory_id = sl.factory_id
             WHERE s.quantity_on_hand > 0
             GROUP BY f.factory_id, f.factory_name
             ORDER BY total_value DESC"
        )->fetchAll(\PDO::FETCH_ASSOC);

        $byWarehouse = $this->db->query(
            "SELECT COALESCE(w.warehouse_name, 'Standalone stores') AS name,
                    COUNT(DISTINCT s.item_id) AS total_items,
                    SUM(s.quantity_on_hand) AS total_qty,
                    SUM(s.quantity_on_hand * COALESCE(i.unit_price, 0)) AS total_value
             FROM stock s
             JOIN items i ON i.item_id = s.item_id
             LEFT JOIN store_locations sl ON sl.location_id = s.location_id
             LEFT JOIN warehouses w ON w.warehouse_id = sl.warehouse_id
             WHERE s.quantity_on_hand > 0
             GROUP BY w.warehouse_id, w.warehouse_name
             ORDER BY total_value DESC"
        )->fetchAll(\PDO::FETCH_ASSOC);

        return ['byFactory' => $byFactory, 'byWarehouse' => $byWarehouse];
    }

    /**
     * Items ranked by stock value, classed A (the items making up the first
     * 70% of value), B (up to 90%) and C (the rest).
     * Returns ['classes' => [A|B|C => summary], 'items' => ranked list].
     */
    public function abc(): array
    {
        $items = $this->db->query(
            "SELECT i.item_id, i.item_code, i.item_name, i.category,
                    SUM(s.quantity_on_hand) AS qty,
                    SUM(s.quantity_on_hand) * COALESCE(i.unit_price, 0) AS value
             FROM items i
             JOIN stock s ON s.item_id = i.item_id
             GROUP BY i.item_id
             HAVING qty > 0
             ORDER BY value DESC, i.item_code"
        )->fetchAll(\PDO::FETCH_ASSOC);

        $total = array_sum(array_map(fn ($i) => (float) $i['value'], $items));
        $classes = [];
        foreach (['A' => 'High value, tight control', 'B' => 'Medium value', 'C' => 'Low value, simple control'] as $k => $label) {
            $classes[$k] = ['class' => $k, 'label' => $label, 'items_count' => 0, 'value' => 0.0, 'share' => 0.0, 'item_share' => 0.0];
        }
        $running = 0.0;
        foreach ($items as &$item) {
            $before = $total > 0 ? $running / $total * 100 : 100;
            $running += (float) $item['value'];
            // An item belongs to the class in which its value starts
            $item['class'] = $before < self::CLASS_A ? 'A' : ($before < self::CLASS_B ? 'B' : 'C');
            $item['share'] = $total > 0 ? round((float) $item['value'] / $total * 100, 1) : 0;
            $classes[$item['class']]['items_count']++;
            $classes[$item['class']]['value'] += (float) $item['value'];
        }
        unset($item);
        $count = count($items);
        foreach ($classes as &$c) {
            $c['share'] = $total > 0 ? round($c['value'] / $total * 100, 1) : 0;
            $c['item_share'] = $count > 0 ? round($c['items_count'] / $count * 100, 1) : 0;
        }
        unset($c);

        return ['classes' => $classes, 'items' => $items, 'total' => $total];
    }

    /**
     * Items in stock with the days since they were last received and last
     * issued: Dead stock when nothing went out for 180 days, Slow moving
     * after 90, otherwise Normal.
     */
    public function aging(int $limit = 100): array
    {
        $rows = $this->db->query(
            "SELECT i.item_id, i.item_code, i.item_name, i.unit_of_measure,
                    SUM(s.quantity_on_hand) AS qty,
                    SUM(s.quantity_on_hand) * COALESCE(i.unit_price, 0) AS value,
                    (SELECT MAX(m.created_at) FROM stock_movements m WHERE m.item_id = i.item_id
                       AND (m.movement_type IN ('in', 'transfer_in', 'return') OR (m.movement_type = 'adjustment' AND m.quantity > 0))) AS last_in,
                    (SELECT MAX(m.created_at) FROM stock_movements m WHERE m.item_id = i.item_id
                       AND (m.movement_type IN ('out', 'transfer_out') OR (m.movement_type = 'adjustment' AND m.quantity < 0))) AS last_out,
                    MIN(s.created_at) AS first_stocked
             FROM items i
             JOIN stock s ON s.item_id = i.item_id
             GROUP BY i.item_id
             HAVING qty > 0"
        )->fetchAll(\PDO::FETCH_ASSOC);

        $now = time();
        foreach ($rows as &$r) {
            $received = $r['last_in'] ?: $r['first_stocked'];
            $r['days_in_store'] = $received ? (int) floor(($now - strtotime($received)) / 86400) : null;
            $sinceMovement = $r['last_out'] ?: $received;
            $r['days_since_issue'] = $sinceMovement ? (int) floor(($now - strtotime($sinceMovement)) / 86400) : null;
            $r['status'] = match (true) {
                $r['days_since_issue'] === null => 'Normal',
                $r['days_since_issue'] > 180 => 'Dead Stock',
                $r['days_since_issue'] > 90 => 'Slow Moving',
                default => 'Normal',
            };
        }
        unset($r);
        usort($rows, fn ($a, $b) => ($b['days_since_issue'] ?? 0) <=> ($a['days_since_issue'] ?? 0));
        return array_slice($rows, 0, $limit);
    }
}
