<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;

class BulkCostingService
{
    /** Cost item types whose quantity is derived from consumption × order quantity */
    private const CONSUMPTION_TYPES = ['fabric', 'accessory'];

    /** Cost item types costed once per garment: quantity is the order quantity */
    private const ORDER_QTY_TYPES = ['wash', 'embl'];

    /**
     * Required purchase quantity: consumption per garment × garments ordered, rounded up to
     * whole units. Rounding to 6 places first keeps float noise from adding a unit.
     */
    public static function itemQuantity(float $consumption, int $orderQty): float
    {
        if ($consumption <= 0 || $orderQty <= 0) {
            return 0.0;
        }
        return (float) ceil(round($consumption * $orderQty, 6));
    }

    public function __construct(
        private Database $db,
        private ProductionOrderService $orders
    ) {
    }

    public function getStats(): array
    {
        return [
            'total' => (int) ($this->db->count('costing_sheets') ?? 0),
            'active' => (int) ($this->db->count('costing_sheets', ['status' => 'approved']) ?? 0),
            'draft' => (int) ($this->db->count('costing_sheets', ['status' => 'draft']) ?? 0),
        ];
    }

    public function listCostings(array $filters = []): array
    {
        $where = [];

        if (!empty($filters['status'])) {
            $where['cs.status'] = $filters['status'];
        }

        if (!empty($filters['style_id'])) {
            $where['cs.style_id'] = $filters['style_id'];
        }

        if (!empty($filters['search'])) {
            $where['OR'] = [
                'cs.costing_name[~]' => $filters['search'],
                'cs.allocation_no[~]' => $filters['search'],
                's.style_code[~]' => $filters['search'],
                'b.buyer_name[~]' => $filters['search'],
                'f.factory_name[~]' => $filters['search'],
            ];
        }

        $where['ORDER'] = ['cs.costing_id' => 'DESC'];

        $costings = $this->db->select('costing_sheets cs', [
            '[>]styles s' => ['cs.style_id' => 'style_id'],
            '[>]buyers b' => ['cs.buyer_id' => 'buyer_id'],
            '[>]factories f' => ['cs.factory_id' => 'factory_id'],
        ], [
            'cs.*',
            's.style_code',
            's.style_name',
            'b.buyer_name',
            'f.factory_name',
        ], $where) ?? [];

        if ($costings) {
            $ids = implode(',', array_map('intval', array_column($costings, 'costing_id')));
            $orders = $this->db->query(
                "SELECT cl.costing_id, cl.po_id, COALESCE(po.po_number, cl.order_no) AS po_number
                   FROM costing_styles cl
              LEFT JOIN production_orders po ON po.po_id = cl.po_id
                  WHERE cl.costing_id IN ($ids)
               ORDER BY cl.id"
            )->fetchAll(\PDO::FETCH_ASSOC);

            $byCosting = [];
            foreach ($orders as $o) {
                $byCosting[(int) $o['costing_id']][] = ['po_id' => $o['po_id'], 'po_number' => $o['po_number']];
            }
            foreach ($costings as &$c) {
                $c['orders'] = $byCosting[(int) $c['costing_id']] ?? [];
            }
            unset($c);
        }

        return $costings;
    }

    public function getDropdownData(): array
    {
        $styles = $this->db->select('styles', [
            'style_id',
            'style_code',
            'style_name',
            'buyer_id'
        ], [
            'status[!]' => 'cancelled',
            'ORDER' => ['style_code' => 'ASC'],
        ]) ?? [];

        $seasons = $this->db->select('styles', 'season', [
            'season[!]' => '',
            'GROUP' => 'season',
            'ORDER' => ['season' => 'DESC'],
        ]) ?? [];

        $productionOrders = $this->orders->getOrdersForCosting();

        // Styles that have at least one production order (for the header Style filter)
        $costingStyles = [];
        foreach ($productionOrders as $po) {
            if (!$po['style_id']) {
                continue;
            }
            $costingStyles[$po['style_id']] ??= [
                'style_id' => $po['style_id'],
                'style_code' => $po['style_code'],
                'style_name' => $po['style_name'],
                'po_count' => 0,
            ];
            $costingStyles[$po['style_id']]['po_count']++;
        }
        usort($costingStyles, fn($a, $b) => strcmp((string) $a['style_code'], (string) $b['style_code']));

        return [
            'styles' => $styles,
            'seasons' => array_filter($seasons),
            'production_orders' => $productionOrders,
            'costing_styles' => $costingStyles,
            'suppliers' => $this->supplierSuggestions(),
            'buyers' => $this->db->select('buyers', ['buyer_id', 'buyer_name'], ['ORDER' => 'buyer_name']),
            'factories' => $this->db->select('factories', ['factory_id', 'factory_name'], ['status' => 'active', 'ORDER' => 'factory_name'])
        ];
    }

    /**
     * Supplier names to suggest on cost lines: active vendors plus names already used on
     * costing sheets. Supplier stays free text, so a new name can still be typed.
     */
    private function supplierSuggestions(): array
    {
        $names = $this->db->query(
            "SELECT COALESCE(NULLIF(company_name, ''), vendor_name) COLLATE utf8mb4_unicode_ci AS name
               FROM vendors WHERE status = 'active'
              UNION
             SELECT supplier_name COLLATE utf8mb4_unicode_ci
               FROM costing_items WHERE supplier_name IS NOT NULL AND supplier_name <> ''"
        )->fetchAll(\PDO::FETCH_COLUMN);

        $names = array_values(array_unique(array_filter(array_map('trim', $names))));
        sort($names, SORT_NATURAL | SORT_FLAG_CASE);

        return $names;
    }

    public function createCosting(array $data, int $userId): int
    {
        [$sheet, $lines, $items] = $this->prepare($data);

        $this->db->beginTransaction();
        try {
            $costingId = $this->db->insert('costing_sheets', $sheet + [
                'status' => 'draft',
                'created_by' => $userId,
            ]);
            if (!$costingId) {
                $costingId = (int) $this->db->lastInsertId();
            }

            $this->insertDetails($costingId, $lines, $items);
            $this->db->commit();

            return $costingId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateCosting(int $costingId, array $data, int $userId): bool
    {
        [$sheet, $lines, $items] = $this->prepare($data);

        $this->db->beginTransaction();
        try {
            $sheet['updated_by'] = $userId;
            if (!empty($data['status']) && in_array($data['status'], ['draft', 'approved', 'rejected'], true)) {
                $sheet['status'] = $data['status'];
            }

            $this->db->update('costing_sheets', $sheet, ['costing_id' => $costingId]);

            $this->db->delete('costing_styles', ['costing_id' => $costingId]);
            $this->db->delete('costing_items', ['costing_id' => $costingId]);
            $this->insertDetails($costingId, $lines, $items);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Build the sheet header, order lines and cost items from the request.
     * Order lines take their style / quantity / price / shipment date from the linked
     * production order; the header fills its blanks from the first order. Totals are
     * recalculated here rather than trusted from the browser.
     *
     * @return array{0: array, 1: array, 2: array}
     */
    private function prepare(array $data): array
    {
        // ── Order lines from production orders ──
        $lines = [];
        $sources = [];
        foreach ((array) ($data['styles'] ?? []) as $row) {
            $poId = (int) ($row['po_id'] ?? 0);
            if ($poId <= 0) {
                if (trim((string) ($row['order_no'] ?? '')) === '') {
                    continue; // blank row
                }
                throw new \DomainException('Order line "' . $row['order_no'] . '" is not linked to a production order. Remove it and add it again from the Production Order list.');
            }
            if (isset($sources[$poId])) {
                continue; // same order added twice
            }

            $po = $this->orders->getOrderForCosting($poId);
            if (!$po) {
                throw new \DomainException("Production order #{$poId} no longer exists.");
            }
            $sources[$poId] = $po;
            $lines[] = [
                'po_id' => $poId,
                'style_id' => $po['style_id'],
                'order_no' => $po['po_number'],
                'quantity' => (int) $po['quantity'],
                'unit_price' => (float) $po['unit_price'],
                'shipment_date' => $po['shipment_date'] ?: null,
            ];
        }

        if (!$lines) {
            throw new \DomainException('Add at least one production order to the costing.');
        }

        $first = reset($sources);
        $currencies = array_unique(array_column($sources, 'currency_code'));
        if (count($currencies) > 1) {
            throw new \DomainException('All production orders in one costing must use the same currency (found: ' . implode(', ', $currencies) . ').');
        }

        // ── Cost items ──
        $itemMap = [
            'fabric' => $data['fabrics'] ?? $data['fabric'] ?? [],
            'accessory' => $data['accessories'] ?? $data['accessorys'] ?? $data['accessory'] ?? [],
            'wash' => $data['wash_costs'] ?? $data['washs'] ?? $data['washes'] ?? $data['wash'] ?? [],
            'embl' => $data['embl_costs'] ?? $data['embls'] ?? $data['embl'] ?? [],
            'other' => $data['other_costs'] ?? $data['others'] ?? $data['other'] ?? [],
        ];

        $orderQty = (int) array_sum(array_column($lines, 'quantity'));

        $items = [];
        $totalCost = 0.0;
        foreach ($itemMap as $type => $itemList) {
            foreach ((array) $itemList as $item) {
                $name = $item['item_name'] ?? ($item['embl_name'] ?? ($item['wash_type'] ?? ($item['description'] ?? null)));
                // Fabric and trims: consumption × order quantity. Wash and embellishment: one per garment.
                $perGarment = in_array($type, self::ORDER_QTY_TYPES, true);
                if (in_array($type, self::CONSUMPTION_TYPES, true)) {
                    $qty = self::itemQuantity((float) ($item['consumption'] ?? 0), $orderQty);
                } elseif ($perGarment) {
                    $qty = (float) $orderQty;
                    $item['consumption'] = 1;
                } else {
                    $qty = (float) ($item['quantity'] ?? 0);
                }
                $price = (float) ($item['unit_price'] ?? 0);
                $blankName = $name === null || trim((string) $name) === '';
                if ($blankName && $price == 0.0 && ($perGarment || $qty == 0.0)) {
                    continue; // empty row
                }
                $totalCost += $qty * $price;
                $items[] = [
                    'item_type' => $type,
                    'item_name' => $item['item_name'] ?? ($item['embl_name'] ?? ($item['wash_type'] ?? null)),
                    'description' => $item['description'] ?? null,
                    'fabric_ref' => $item['fabric_ref'] ?? null,
                    'full_width' => $item['full_width'] ?? null,
                    'cutable_width' => $item['cutable_width'] ?? null,
                    'uom' => $item['uom'] ?? null,
                    'material_source' => $item['material_source'] ?? null,
                    'consumption' => (float) ($item['consumption'] ?? 0),
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'supplier_name' => $item['supplier_name'] ?? null,
                    'remarks' => $item['remarks'] ?? null,
                    'wash_type' => $item['wash_type'] ?? null,
                    'color' => $item['color'] ?? null,
                    'embl_name' => $item['embl_name'] ?? null,
                    'embl_type' => $item['embl_type'] ?? null,
                ];
            }
        }

        // ── Totals ──
        $pct = static fn(string $k): float => max(0.0, min(100.0, (float) ($data[$k] ?? 0)));
        $local = $pct('local_commission_pct');
        $foreign = $pct('foreign_commission_pct');
        $early = $pct('early_payment_cost_pct');

        $gross = array_reduce($lines, fn($c, $l) => $c + $l['quantity'] * $l['unit_price'], 0.0);
        $net = $gross * (1 - ($local + $foreign + $early) / 100);

        $allocations = array_values(array_unique(array_filter(array_column($sources, 'allocation_number'))));

        $sheet = [
            'factory_id' => !empty($data['factory_id']) ? (int) $data['factory_id'] : $first['factory_id'],
            'buyer_id' => !empty($data['buyer_id']) ? (int) $data['buyer_id'] : $first['buyer_id'],
            'style_id' => $first['style_id'],
            'costing_name' => ($data['costing_name'] ?? '') !== '' ? $data['costing_name'] : null,
            'allocation_no' => trim((string) ($data['allocation_no'] ?? '')) !== '' ? trim((string) $data['allocation_no']) : implode(', ', $allocations),
            'sc_no' => $data['sc_no'] ?? '',
            'job_no' => $data['job_no'] ?? '',
            'costing_date' => !empty($data['costing_date']) ? $data['costing_date'] : date('Y-m-d'),
            'currency' => $first['currency_code'],
            'local_commission_pct' => $local,
            'foreign_commission_pct' => $foreign,
            'early_payment_cost_pct' => $early,
            'order_value' => round($net, 2),
            'total_costing_value' => round($totalCost, 2),
            'profit_amount' => round($net - $totalCost, 2),
        ];

        return [$sheet, $lines, $items];
    }

    private function insertDetails(int $costingId, array $lines, array $items): void
    {
        foreach ($lines as $line) {
            $this->db->insert('costing_styles', ['costing_id' => $costingId] + $line);
        }
        foreach ($items as $item) {
            $this->db->insert('costing_items', ['costing_id' => $costingId] + $item);
        }
    }

    public function deleteCosting(int $costingId): bool
    {
        return (bool) $this->db->delete('costing_sheets', ['costing_id' => $costingId]);
    }

    public function getCosting(int $costingId): ?array
    {
        $costing = $this->db->get('costing_sheets cs', [
            '[>]styles s' => ['cs.style_id' => 'style_id'],
            '[>]buyers b' => ['cs.buyer_id' => 'buyer_id'],
            '[>]factories f' => ['cs.factory_id' => 'factory_id'],
        ], [
            'cs.*',
            's.style_code',
            's.style_name',
            'b.buyer_name',
            'f.factory_name'
        ], ['cs.costing_id' => $costingId]);

        if (!$costing) {
            return null;
        }

        $costing['styles'] = $this->db->query(
            "SELECT cl.*, s.style_code, s.style_name,
                    po.po_number, po.allocation_number, po.status AS po_status, po.ex_factory_date,
                    cur.currency_code, cur.symbol AS currency_symbol
               FROM costing_styles cl
          LEFT JOIN styles s ON s.style_id = cl.style_id
          LEFT JOIN production_orders po ON po.po_id = cl.po_id
          LEFT JOIN currencies cur ON cur.currency_id = po.currency_id
              WHERE cl.costing_id = ?
           ORDER BY cl.id",
            [$costingId]
        )->fetchAll(\PDO::FETCH_ASSOC);

        $items = $this->db->select('costing_items', '*', ['costing_id' => $costingId]) ?? [];
        $costing['fabrics'] = array_values(array_filter($items, fn($i) => $i['item_type'] === 'fabric'));
        $costing['accessories'] = array_values(array_filter($items, fn($i) => $i['item_type'] === 'accessory'));
        $costing['wash_costs'] = array_values(array_filter($items, fn($i) => $i['item_type'] === 'wash'));
        $costing['embl_costs'] = array_values(array_filter($items, fn($i) => $i['item_type'] === 'embl'));
        $costing['other_costs'] = array_values(array_filter($items, fn($i) => $i['item_type'] === 'other'));

        return $costing;
    }

    public function getCostingDetails(int $costingId): array
    {
        return $this->getCosting($costingId) ?? [];
    }
}
