<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;

class ProductionOrderService
{
    public function __construct(private Database $db)
    {
    }

    public function getStats(): array
    {
        $total = (int) ($this->db->count('production_orders') ?? 0);
        $draft = (int) ($this->db->count('production_orders', ['status' => 'draft']) ?? 0);
        $approved = (int) ($this->db->count('production_orders', ['status' => ['approved', 'confirmed']]) ?? 0);
        $inProduction = (int) ($this->db->count('production_orders', ['status' => ['in_production', 'in_progress']]) ?? 0);

        return [
            'total' => $total,
            'draft' => $draft,
            'approved' => $approved,
            'in_production' => $inProduction,
        ];
    }

    /**
     * Shared SELECT for production orders with style / buyer / factory / currency names,
     * SKU breakdown totals and the costing sheets that reference the order.
     */
    private function baseOrderSql(): string
    {
        return "SELECT po.po_id, po.po_number, po.order_number, po.allocation_number,
                       po.style_id, po.buyer_id, po.factory_id, po.country_id, po.city_id,
                       po.order_date, po.required_date, po.ex_factory_date,
                       po.quantity_ordered, po.unit_price, po.currency_id, po.conversion_rate,
                       po.priority, po.status, po.size_range_id, po.size_range_name, po.size_details,
                       s.style_code, s.style_name, s.style_description,
                       COALESCE(b.buyer_name, sb.buyer_name) AS buyer_name,
                       f.factory_name,
                       c.country_name, ct.city_name,
                       cur.currency_code, cur.symbol AS currency_symbol,
                       COALESCE(bd.sku_count, 0) AS line_items_count,
                       COALESCE(bd.total_qty, 0) AS breakdown_qty,
                       COALESCE(bd.total_val, 0) AS breakdown_val,
                       cl.costing_ids
                  FROM production_orders po
             LEFT JOIN styles s      ON s.style_id = po.style_id
             LEFT JOIN buyers b      ON b.buyer_id = po.buyer_id
             LEFT JOIN buyers sb     ON sb.buyer_id = s.buyer_id
             LEFT JOIN factories f   ON f.factory_id = po.factory_id
             LEFT JOIN countries c   ON c.country_id = po.country_id
             LEFT JOIN cities ct     ON ct.city_id = po.city_id
             LEFT JOIN currencies cur ON cur.currency_id = po.currency_id
             LEFT JOIN (SELECT order_id, COUNT(*) AS sku_count, SUM(quantity) AS total_qty,
                               SUM(quantity * unit_price) AS total_val
                          FROM order_breakdowns GROUP BY order_id) bd ON bd.order_id = po.po_id
             LEFT JOIN (SELECT po_id, GROUP_CONCAT(DISTINCT costing_id ORDER BY costing_id) AS costing_ids
                          FROM costing_styles WHERE po_id IS NOT NULL GROUP BY po_id) cl ON cl.po_id = po.po_id";
    }

    /**
     * Derive the authoritative quantity / avg price / value of an order:
     * SKU breakdowns win; header values are the fallback.
     */
    private function normalizeOrder(array $row): array
    {
        $bdQty = (float) $row['breakdown_qty'];
        $bdVal = (float) $row['breakdown_val'];

        $qty = $bdQty > 0 ? $bdQty : (float) ($row['quantity_ordered'] ?? 0);
        $avg = $bdQty > 0 ? $bdVal / $bdQty : (float) ($row['unit_price'] ?? 0);
        $total = $bdQty > 0 ? $bdVal : $qty * $avg;

        $row['quantity_ordered'] = (int) round($qty);
        $row['line_items_count'] = (int) $row['line_items_count'];
        $row['avg_unit_price'] = round($avg, 4);
        $row['unit_price'] = round($avg, 4);
        $row['total_amount'] = round($total, 2);
        $row['costing_ids'] = $row['costing_ids']
            ? array_map('intval', explode(',', (string) $row['costing_ids']))
            : [];
        unset($row['breakdown_qty'], $row['breakdown_val']);

        return $row;
    }

    public function getOrdersWithFilters(array $filters): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = 'po.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['priority'])) {
            $where[] = 'po.priority = ?';
            $params[] = $filters['priority'];
        }
        if (!empty($filters['style_id'])) {
            $where[] = 'po.style_id = ?';
            $params[] = (int) $filters['style_id'];
        }
        if (!empty($filters['factory_id'])) {
            $where[] = 'po.factory_id = ?';
            $params[] = (int) $filters['factory_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'po.order_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'po.order_date <= ?';
            $params[] = $filters['date_to'];
        }
        if (!empty($filters['search'])) {
            $like = '%' . trim((string) $filters['search']) . '%';
            $where[] = '(po.po_number LIKE ? OR po.allocation_number LIKE ? OR s.style_code LIKE ? OR s.style_name LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $sql = $this->baseOrderSql()
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY po.order_date DESC, po.po_id DESC';

        $rows = $this->db->query($sql, $params)->fetchAll(\PDO::FETCH_ASSOC);

        return array_map([$this, 'normalizeOrder'], $rows);
    }

    /**
     * Production orders available as the source of a costing sheet.
     */
    public function getOrdersForCosting(): array
    {
        $sql = $this->baseOrderSql()
            . " WHERE po.status <> 'cancelled' ORDER BY po.order_date DESC, po.po_id DESC";
        $rows = $this->db->query($sql)->fetchAll(\PDO::FETCH_ASSOC);

        return array_map(fn(array $row) => $this->toCostingSource($this->normalizeOrder($row)), $rows);
    }

    public function getOrderForCosting(int $poId): ?array
    {
        $row = $this->db->query($this->baseOrderSql() . ' WHERE po.po_id = ?', [$poId])->fetch(\PDO::FETCH_ASSOC);

        return $row ? $this->toCostingSource($this->normalizeOrder($row)) : null;
    }

    private function toCostingSource(array $o): array
    {
        return [
            'po_id' => (int) $o['po_id'],
            'po_number' => $o['po_number'],
            'allocation_number' => $o['allocation_number'],
            'style_id' => $o['style_id'] !== null ? (int) $o['style_id'] : null,
            'style_code' => $o['style_code'],
            'style_name' => $o['style_name'],
            'buyer_id' => $o['buyer_id'] !== null ? (int) $o['buyer_id'] : null,
            'buyer_name' => $o['buyer_name'],
            'factory_id' => $o['factory_id'] !== null ? (int) $o['factory_id'] : null,
            'factory_name' => $o['factory_name'],
            'quantity' => $o['quantity_ordered'],
            'unit_price' => $o['avg_unit_price'],
            'total_amount' => $o['total_amount'],
            'shipment_date' => $o['required_date'],
            'ex_factory_date' => $o['ex_factory_date'],
            'currency_code' => $o['currency_code'] ?: 'USD',
            'currency_symbol' => $o['currency_symbol'] ?: '$',
            'status' => $o['status'],
            'costing_ids' => $o['costing_ids'],
        ];
    }

    public function getDropdownData(): array
    {
        return [
            'buyers' => $this->db->select('buyers', ['buyer_id', 'buyer_name'], ['ORDER' => 'buyer_name']),
            'countries' => $this->db->select('countries', ['country_id', 'country_name'], ['ORDER' => 'country_name']),
            'factories' => $this->db->select('factories', '*', ['ORDER' => 'factory_name']),
            'styles' => $this->db->select('styles', ['style_id', 'style_code', 'style_name', 'buyer_id'], ['ORDER' => 'style_code']),
            'currencies' => $this->db->select('currencies', ['currency_id', 'currency_code', 'currency_name', 'symbol', 'exchange_rate'], ['status' => 'active', 'ORDER' => 'currency_code']),
            'size_ranges' => $this->db->select('size_ranges', ['size_range_id', 'range_name', 'sizes'], ['ORDER' => 'range_name']),
            'priorities' => [
                ['value' => 'low', 'label' => 'Low'],
                ['value' => 'medium', 'label' => 'Medium'],
                ['value' => 'high', 'label' => 'High'],
                ['value' => 'urgent', 'label' => 'Urgent'],
            ],
            'statuses' => [
                ['value' => 'draft', 'label' => 'Draft'],
                ['value' => 'pending', 'label' => 'Pending'],
                ['value' => 'confirmed', 'label' => 'Confirmed'],
                ['value' => 'approved', 'label' => 'Approved'],
                ['value' => 'in_production', 'label' => 'In Production'],
                ['value' => 'completed', 'label' => 'Completed'],
                ['value' => 'cancelled', 'label' => 'Cancelled']
            ],
            'color_types' => $this->db->query(
                "SELECT DISTINCT color_type FROM order_breakdowns WHERE color_type IS NOT NULL AND color_type != '' ORDER BY color_type"
            )->fetchAll(\PDO::FETCH_COLUMN)
        ];
    }

    public function getStyleSizes(int $styleId): array
    {
        $range = $this->db->query(
            "SELECT sr.size_range_id, sr.range_name, sr.sizes
             FROM size_ranges sr
             JOIN size_breakdowns sb ON sr.size_range_id = sb.size_range_id
             WHERE sb.style_id = ?
             LIMIT 1",
            [$styleId]
        )->fetch();

        $buyerId = $this->db->get('styles', 'buyer_id', ['style_id' => $styleId]);
        $buyerId = is_array($buyerId) ? ($buyerId['buyer_id'] ?? null) : $buyerId;

        if (!$range) {
            return [
                'range_id' => null,
                'range_name' => null,
                'sizes' => [],
                'buyer_id' => $buyerId !== null ? (int) $buyerId : null,
            ];
        }

        $decoded = json_decode($range['sizes'] ?? '[]', true);

        return [
            'range_id' => (int) $range['size_range_id'],
            'range_name' => $range['range_name'],
            'sizes' => is_array($decoded) ? $decoded : [],
            'buyer_id' => $buyerId !== null ? (int) $buyerId : null,
        ];
    }

    public function getOrderTotals(array $filters): array
    {
        $orders = $this->getOrdersWithFilters($filters);

        return [
            'total_orders' => count($orders),
            'total_quantity' => array_sum(array_column($orders, 'quantity_ordered')),
            'total_value' => array_sum(array_column($orders, 'total_amount'))
        ];
    }

    /**
     * Normalise the posted line items and derive the order quantity / weighted avg price.
     *
     * @return array{0: array<int, array>, 1: int, 2: float}
     */
    private function prepareLineItems(array $data): array
    {
        $items = [];
        foreach ((array) ($data['line_items'] ?? []) as $item) {
            $qty = (int) round((float) ($item['quantity'] ?? 0));
            $size = trim((string) ($item['size'] ?? ''));
            if ($qty <= 0 || $size === '') {
                continue;
            }
            $items[] = [
                'color' => trim((string) ($item['color'] ?? '')),
                'color_type' => ($item['color_type'] ?? '') !== '' ? trim((string) $item['color_type']) : null,
                'size' => $size,
                'inseam' => trim((string) ($item['inseam'] ?? '')),
                'quantity' => $qty,
                'unit_price' => round((float) ($item['unit_price'] ?? 0), 2),
            ];
        }

        if ($items) {
            $qty = array_sum(array_column($items, 'quantity'));
            $value = array_reduce($items, fn($c, $i) => $c + $i['quantity'] * $i['unit_price'], 0.0);
            $avg = $qty > 0 ? round($value / $qty, 4) : 0.0;
            return [$items, $qty, $avg];
        }

        return [[], (int) ($data['quantity'] ?? 0), round((float) ($data['unit_price'] ?? 0), 4)];
    }

    private function resolveBuyerId(array $data): ?int
    {
        if (!empty($data['buyer_id'])) {
            return (int) $data['buyer_id'];
        }
        if (!empty($data['style_id'])) {
            $style = $this->db->get('styles', ['buyer_id'], ['style_id' => (int) $data['style_id']]);
            if (!empty($style['buyer_id'])) {
                return (int) $style['buyer_id'];
            }
        }
        return null;
    }

    private function headerData(array $data, ?int $rangeId, int $qty, float $avgPrice): array
    {
        return [
            'allocation_number' => !empty($data['allocation_number']) ? trim((string) $data['allocation_number']) : null,
            'factory_id' => (int) $data['factory_id'],
            'style_id' => (int) $data['style_id'],
            'buyer_id' => $this->resolveBuyerId($data),
            'order_date' => $data['order_date'],
            'required_date' => $data['delivery_date'] ?? $data['required_date'],
            'ex_factory_date' => !empty($data['ex_factory_date']) ? $data['ex_factory_date'] : null,
            'quantity' => $qty,
            'quantity_ordered' => $qty,
            'unit_price' => $avgPrice,
            'currency_id' => !empty($data['currency_id']) ? (int) $data['currency_id'] : null,
            'conversion_rate' => !empty($data['conversion_rate']) ? (float) $data['conversion_rate'] : null,
            'country_id' => !empty($data['country_id']) ? (int) $data['country_id'] : null,
            'city_id' => !empty($data['city_id']) ? (int) $data['city_id'] : null,
            'priority' => !empty($data['priority']) ? strtolower(trim((string) $data['priority'])) : 'medium',
            'status' => !empty($data['status']) ? strtolower(trim((string) $data['status'])) : 'draft',
            'size_range_id' => $rangeId,
            'size_range_name' => $data['size_range_name'] ?? null,
            'size_details' => $data['size_details'] ?? null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function insertLineItems(int $poId, array $items, array $data): void
    {
        $rate = !empty($data['conversion_rate']) ? (float) $data['conversion_rate'] : 1.0;
        foreach ($items as $item) {
            $this->db->insert('order_breakdowns', $item + [
                'order_id' => $poId,
                'converted_unit_price' => round($item['unit_price'] * $rate, 4),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    public function createOrder(array $data): int
    {
        [$items, $qty, $avgPrice] = $this->prepareLineItems($data);

        $this->db->beginTransaction();
        try {
            $rangeId = $this->handleSizeRange($data);
            $orderNumber = $this->generateOrderNumber();

            $this->db->insert('production_orders', $this->headerData($data, $rangeId, $qty, $avgPrice) + [
                'po_number' => $orderNumber,
                'order_number' => $orderNumber,
                'created_by' => $data['created_by'] ?? 0,
            ]);
            $poId = (int) $this->db->lastInsertId();

            $this->insertLineItems($poId, $items, $data);
            $this->db->commit();

            return $poId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getOrderWithDetails(int $id): ?array
    {
        $row = $this->db->query($this->baseOrderSql() . ' WHERE po.po_id = ?', [$id])->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        $order = $this->normalizeOrder($row);

        $breakdowns = $this->db->select('order_breakdowns', '*', [
            'order_id' => $id,
            'ORDER' => ['id' => 'ASC']
        ]);

        $costings = [];
        if ($order['costing_ids']) {
            $in = implode(',', $order['costing_ids']);
            $costings = $this->db->query(
                "SELECT costing_id, costing_name, costing_date, status FROM costing_sheets WHERE costing_id IN ($in) ORDER BY costing_id"
            )->fetchAll(\PDO::FETCH_ASSOC);
        }

        // Flattened order fields for the details view, plus nested keys used by the edit form.
        return $order + [
            'order' => $order,
            'line_items' => $breakdowns,
            'breakdowns' => $breakdowns,
            'costings' => $costings,
        ];
    }

    public function updateOrder(int $id, array $data): bool
    {
        [$items, $qty, $avgPrice] = $this->prepareLineItems($data);

        $this->db->beginTransaction();
        try {
            $rangeId = $this->handleSizeRange($data);
            $this->db->update('production_orders', $this->headerData($data, $rangeId, $qty, $avgPrice), ['po_id' => $id]);

            // Sync line items: delete all and re-insert
            $this->db->delete('order_breakdowns', ['order_id' => $id]);
            $this->insertLineItems($id, $items, $data);

            $this->syncLinkedCostings($id);
            $this->db->commit();

            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Push the order's current style / quantity / price / shipment date into every costing
     * line that references it, then recalculate those sheets' order value and profit.
     */
    public function syncLinkedCostings(int $poId): void
    {
        $source = $this->getOrderForCosting($poId);
        if (!$source) {
            return;
        }

        $this->db->query(
            "UPDATE costing_styles
                SET style_id = ?, order_no = ?, quantity = ?, unit_price = ?, shipment_date = ?
              WHERE po_id = ?",
            [$source['style_id'], $source['po_number'], $source['quantity'], $source['unit_price'], $source['shipment_date'], $poId]
        );

        $costingIds = $this->db->query(
            "SELECT DISTINCT costing_id FROM costing_styles WHERE po_id = ?",
            [$poId]
        )->fetchAll(\PDO::FETCH_COLUMN);
        if (!$costingIds) {
            return;
        }
        $in = implode(',', array_map('intval', $costingIds));

        // Fabric / trims quantity follows consumption × order quantity (same rule as BulkCostingService::itemQuantity)
        $this->db->query(
            "UPDATE costing_items ci
               JOIN (SELECT costing_id, SUM(quantity) AS order_qty FROM costing_styles GROUP BY costing_id) t
                 ON t.costing_id = ci.costing_id
                SET ci.quantity = CEIL(ROUND(ci.consumption * t.order_qty, 6))
              WHERE ci.item_type IN ('fabric', 'accessory') AND ci.costing_id IN ($in)"
        );

        // Wash / embellishment are costed per garment: quantity is the order quantity
        $this->db->query(
            "UPDATE costing_items ci
               JOIN (SELECT costing_id, SUM(quantity) AS order_qty FROM costing_styles GROUP BY costing_id) t
                 ON t.costing_id = ci.costing_id
                SET ci.quantity = t.order_qty, ci.consumption = 1
              WHERE ci.item_type IN ('wash', 'embl') AND ci.costing_id IN ($in)"
        );

        $this->db->query(
            "UPDATE costing_sheets s
               JOIN (SELECT costing_id, SUM(quantity * unit_price) AS cost FROM costing_items GROUP BY costing_id) c
                 ON c.costing_id = s.costing_id
                SET s.total_costing_value = ROUND(c.cost, 2)
              WHERE s.costing_id IN ($in)"
        );

        $this->db->query(
            "UPDATE costing_sheets s
               JOIN (SELECT costing_id, SUM(quantity * unit_price) AS gross
                       FROM costing_styles GROUP BY costing_id) t ON t.costing_id = s.costing_id
                SET s.order_value = ROUND(t.gross * (1 - (s.local_commission_pct + s.foreign_commission_pct + s.early_payment_cost_pct) / 100), 2),
                    s.profit_amount = ROUND(t.gross * (1 - (s.local_commission_pct + s.foreign_commission_pct + s.early_payment_cost_pct) / 100), 2) - s.total_costing_value
              WHERE s.costing_id IN ($in)"
        );
    }

    public function updateOrderStatus(int $id, array $data): bool
    {
        $status = strtolower(trim((string) ($data['status'] ?? 'draft')));
        $result = $this->db->update('production_orders', [
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ], ['po_id' => $id]);
        return $result !== null;
    }

    public function deleteOrder(int $id): bool
    {
        $linked = $this->db->query(
            "SELECT GROUP_CONCAT(DISTINCT costing_id ORDER BY costing_id) FROM costing_styles WHERE po_id = ?",
            [$id]
        )->fetchColumn();
        if ($linked) {
            throw new \DomainException(
                "This production order is used by costing sheet #" . str_replace(',', ', #', (string) $linked)
                . ". Remove it from the costing first."
            );
        }

        // The production records that point at the order (no foreign keys enforce it)
        $uses = [
            'production plans' => ['production_plans', 'po_id'],
            'cutting plans' => ['cutting_plans', 'order_id'],
            'wash batches' => ['wash_batches', 'order_id'],
            'sewing bundle inputs' => ['sewing_inputs', 'order_id'],
            'packing plans' => ['packing_plans', 'order_id'],
            'carton bookings' => ['carton_bookings', 'order_id'],
            'cartons' => ['cartons', 'order_id'],
            'commercial invoices' => ['commercial_invoices', 'order_id'],
            'export documents' => ['export_documents', 'order_id'],
        ];
        $found = [];
        foreach ($uses as $label => [$table, $column]) {
            try {
                $n = (int) $this->db->query("SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = ?", [$id])->fetchColumn();
            } catch (\PDOException $e) {
                if ($e->getCode() === '42S02') {
                    continue; // a table this installation does not have
                }
                throw $e;
            }
            if ($n > 0) {
                $found[] = "{$n} {$label}";
            }
        }
        if ($found) {
            throw new \DomainException(
                'This production order is still used by ' . implode(', ', $found)
                . '. Remove or change those first, or set the order to Cancelled.'
            );
        }

        $this->db->delete('order_breakdowns', ['order_id' => $id]);
        $result = $this->db->delete('production_orders', ['po_id' => $id]);
        return $result !== null;
    }

    private function handleSizeRange(array $data): ?int
    {
        $styleId = (int) ($data['style_id'] ?? 0);
        $rangeName = trim($data['size_range_name'] ?? '');
        $rangeId = $data['size_range_id'] ?? null;
        $sizeDetails = $data['size_details'] ?? '';

        if (!$styleId || empty($rangeName)) {
            return null;
        }

        // 1. Resolve Range ID
        if (empty($rangeId)) {
            $existing = $this->db->get('size_ranges', ['size_range_id', 'sizes'], [
                'range_name' => $rangeName
            ]);

            if ($existing) {
                $rangeId = $existing['size_range_id'];
            } else {
                $sizesArray = array_values(array_map('trim', array_filter(explode(',', $sizeDetails))));

                $this->db->insert('size_ranges', [
                    'range_name' => $rangeName,
                    'sizes' => json_encode($sizesArray),
                ]);
                $rangeId = $this->db->lastInsertId();
            }
        }

        // 2. Link to Style (Size Breakdown)
        if ($rangeId) {
            $hasBreakdown = $this->db->count('size_breakdowns', [
                'style_id' => $styleId,
                'size_range_id' => $rangeId
            ]) > 0;

            if (!$hasBreakdown) {
                $this->db->insert('size_breakdowns', [
                    'style_id' => $styleId,
                    'size_range_id' => $rangeId,
                    'breakdown_name' => $rangeName,
                    'size_name' => substr($rangeName, 0, 10), // Truncate to avoid 1406 error
                    'color' => 'General',
                    'size_quantities' => '{}',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        }

        return $rangeId ? (int) $rangeId : null;
    }

    private function generateOrderNumber(): string
    {
        $prefix = 'PO' . date('Ymd');

        // Highest sequence used today (count() would collide after a delete)
        $last = $this->db->query(
            "SELECT MAX(CAST(SUBSTRING(order_number, ?) AS UNSIGNED)) FROM production_orders WHERE order_number LIKE ?",
            [strlen($prefix) + 1, $prefix . '%']
        )->fetchColumn();

        return sprintf('%s%03d', $prefix, ((int) $last) + 1);
    }

    public function getCitiesByCountry(int $countryId): array
    {
        return $this->db->select('cities', ['city_id', 'city_name'], [
            'country_id' => $countryId,
            'ORDER' => 'city_name'
        ]);
    }
}
