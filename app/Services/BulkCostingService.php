<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;

/**
 * Merchandising › Bulk Costing: a costing sheet for one or more production
 * orders (their quantities and prices) with the fabric, trims, wash,
 * embellishment and other costs they need.
 *
 * Rules:
 *   - a sheet is numbered BC<year>-<sequence> when it is saved;
 *   - draft -> approved or rejected (with a reason); an approved or rejected
 *     sheet is reopened as a draft to change it; only a draft is edited or
 *     deleted; the status posted with a sheet is ignored;
 *   - a production order is on at most one sheet that is not rejected, so
 *     material bookings and order profitability read one costing per order;
 *   - prices, consumptions and quantities are not negative.
 */
class BulkCostingService
{
    public const STATUSES = ['draft' => 'Draft', 'approved' => 'Approved', 'rejected' => 'Rejected'];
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
                'cs.costing_number[~]' => $filters['search'],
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
        $this->db->beginTransaction();
        try {
            [$sheet, $lines, $items] = $this->prepare($data, 0);
            $costingId = $this->db->insert('costing_sheets', $sheet + [
                'costing_number' => $this->nextNumber((string) $sheet['costing_date']),
                'status' => 'draft',
                'created_by' => $userId,
            ]);
            if (!$costingId) {
                $costingId = (int) $this->db->lastInsertId();
            }

            $this->insertDetails($costingId, $lines, $items);
            $this->audit('bulk_costing_created', $costingId, 'Costing ' . $this->numberOf($costingId) . ' created');
            $this->db->commit();

            return $costingId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateCosting(int $costingId, array $data, int $userId): bool
    {
        $this->db->beginTransaction();
        try {
            $current = $this->lock($costingId);
            if ($current['status'] !== 'draft') {
                throw new \DomainException("Costing {$current['costing_number']} is {$current['status']}: reopen it as a draft to change it.");
            }
            [$sheet, $lines, $items] = $this->prepare($data, $costingId);
            $sheet['updated_by'] = $userId;

            $this->db->update('costing_sheets', $sheet, ['costing_id' => $costingId]);

            $this->db->delete('costing_styles', ['costing_id' => $costingId]);
            $this->db->delete('costing_items', ['costing_id' => $costingId]);
            $this->insertDetails($costingId, $lines, $items);
            $this->audit('bulk_costing_changed', $costingId, "Costing {$current['costing_number']} edited");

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
    private function prepare(array $data, int $costingId): array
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
            $other = $this->db->query(
                "SELECT cs.costing_number, cs.status FROM costing_styles cst JOIN costing_sheets cs ON cs.costing_id = cst.costing_id
                  WHERE cst.po_id = ? AND cs.costing_id <> ? AND cs.status <> 'rejected' LIMIT 1",
                [$poId, $costingId]
            )->fetch(\PDO::FETCH_ASSOC);
            if ($other) {
                throw new \DomainException("Production order {$po['po_number']} is already on costing {$other['costing_number']} ({$other['status']}). An order has one costing: edit that one, or reject it first.");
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
                foreach (['unit_price' => 'price', 'consumption' => 'consumption', 'quantity' => 'quantity'] as $k => $label) {
                    if (isset($item[$k]) && trim((string) $item[$k]) !== '' && (!is_numeric($item[$k]) || (float) $item[$k] < 0)) {
                        throw new \DomainException(ucfirst($type === 'embl' ? 'embellishment' : $type) . ' line "' . trim((string) $name) . "\": the {$label} must be a number, 0 or more.");
                    }
                }
                $blankName = $name === null || trim((string) $name) === '';
                if ($blankName && $price == 0.0 && ($perGarment || $qty == 0.0)) {
                    continue; // empty row
                }
                $totalCost += $qty * $price;
                $items[] = $this->clip([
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
                ]);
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
            'costing_name' => ($data['costing_name'] ?? '') !== '' ? mb_substr((string) $data['costing_name'], 0, 255) : null,
            'allocation_no' => mb_substr(trim((string) ($data['allocation_no'] ?? '')) !== '' ? trim((string) $data['allocation_no']) : implode(', ', $allocations), 0, 100),
            'sc_no' => mb_substr(trim((string) ($data['sc_no'] ?? '')), 0, 100),
            'job_no' => mb_substr(trim((string) ($data['job_no'] ?? '')), 0, 100),
            'costing_date' => $this->costingDate($data['costing_date'] ?? null),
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
        $c = $this->db->query('SELECT costing_number, status FROM costing_sheets WHERE costing_id = ?', [$costingId])->fetch(\PDO::FETCH_ASSOC);
        if (!$c) {
            throw new \DomainException('That costing sheet no longer exists.');
        }
        if ($c['status'] === 'approved') {
            throw new \DomainException("Costing {$c['costing_number']} is approved: reopen it as a draft before deleting it.");
        }
        $deleted = (bool) $this->db->delete('costing_sheets', ['costing_id' => $costingId]);
        if ($deleted) {
            $this->audit('bulk_costing_deleted', $costingId, "Costing {$c['costing_number']} ({$c['status']}) deleted");
        }
        return $deleted;
    }

    /** approve, reject (with a reason) or reopen a sheet. Returns the message to show. */
    public function changeStatus(int $costingId, string $action, string $reason, int $userId): string
    {
        $moves = ['approve' => [['draft'], 'approved'], 'reject' => [['draft', 'approved'], 'rejected'], 'reopen' => [['approved', 'rejected'], 'draft']];
        if (!isset($moves[$action])) {
            throw new \DomainException('Unknown action.');
        }
        $this->db->beginTransaction();
        try {
            $c = $this->lock($costingId);
            [$from, $to] = $moves[$action];
            if (!in_array($c['status'], $from, true)) {
                throw new \DomainException("Costing {$c['costing_number']} is {$c['status']}: it cannot be " . ['approve' => 'approved', 'reject' => 'rejected', 'reopen' => 'reopened'][$action] . '.');
            }
            $now = (string) $this->db->query('SELECT NOW()')->fetchColumn();
            $set = ['status' => $to, 'updated_by' => $userId ?: null];
            if ($action === 'approve') {
                if (!(int) $this->db->query('SELECT COUNT(*) FROM costing_items WHERE costing_id = ?', [$costingId])->fetchColumn()) {
                    throw new \DomainException("Costing {$c['costing_number']} has no cost lines: add them before approving.");
                }
                $set += ['approved_by' => $userId ?: null, 'approved_at' => $now, 'rejected_by' => null, 'rejected_at' => null, 'rejection_reason' => null];
            } elseif ($action === 'reject') {
                $reason = trim($reason);
                if ($reason === '') {
                    throw new \DomainException('Give the reason for rejecting.');
                }
                $set += ['rejected_by' => $userId ?: null, 'rejected_at' => $now, 'rejection_reason' => mb_substr($reason, 0, 255), 'approved_by' => null, 'approved_at' => null];
            } else {
                // A rejected sheet comes back only if its orders are not on another live sheet
                $taken = $this->db->query(
                    "SELECT po.po_number, cs.costing_number FROM costing_styles mine
                       JOIN costing_styles other ON other.po_id = mine.po_id AND other.costing_id <> mine.costing_id
                       JOIN costing_sheets cs ON cs.costing_id = other.costing_id AND cs.status <> 'rejected'
                       LEFT JOIN production_orders po ON po.po_id = mine.po_id
                      WHERE mine.costing_id = ? LIMIT 1",
                    [$costingId]
                )->fetch(\PDO::FETCH_ASSOC);
                if ($taken) {
                    throw new \DomainException("Order {$taken['po_number']} is now on costing {$taken['costing_number']}: this sheet cannot be reopened.");
                }
                $set += ['approved_by' => null, 'approved_at' => null];
            }
            $this->db->update('costing_sheets', $set, ['costing_id' => $costingId]);
            $this->audit('bulk_costing_' . $to, $costingId, "Costing {$c['costing_number']}: {$c['status']} -> {$to}" . ($action === 'reject' ? ": {$set['rejection_reason']}" : ''));
            $this->db->commit();
            return "Costing {$c['costing_number']} is now {$to}.";
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** BC<year>-<sequence>, one past the year's highest (call inside the saving transaction). */
    public function nextNumber(string $date): string
    {
        $prefix = 'BC' . substr($date, 0, 4) . '-';
        $last = (int) $this->db->query(
            'SELECT MAX(CAST(SUBSTRING(costing_number, ?) AS UNSIGNED)) FROM costing_sheets WHERE costing_number LIKE ? FOR UPDATE',
            [strlen($prefix) + 1, $prefix . '%']
        )->fetchColumn();
        return $prefix . sprintf('%04d', $last + 1);
    }

    private function lock(int $costingId): array
    {
        $c = $this->db->query('SELECT costing_id, costing_number, status FROM costing_sheets WHERE costing_id = ? FOR UPDATE', [$costingId])->fetch(\PDO::FETCH_ASSOC);
        if (!$c) {
            throw new \DomainException('That costing sheet no longer exists.');
        }
        $c['costing_number'] = $c['costing_number'] ?: '#' . $costingId;
        return $c;
    }

    private function numberOf(int $costingId): string
    {
        return (string) ($this->db->query('SELECT costing_number FROM costing_sheets WHERE costing_id = ?', [$costingId])->fetchColumn() ?: '#' . $costingId);
    }

    private function costingDate(mixed $v): string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return (string) $this->db->query('SELECT CURDATE()')->fetchColumn();
        }
        $d = \DateTime::createFromFormat('!Y-m-d', $v);
        if (!$d || $d->format('Y-m-d') !== $v) {
            throw new \DomainException('The costing date is not a date.');
        }
        return $v;
    }

    /** Cuts free-text fields to their column sizes (costing_items). */
    private function clip(array $item): array
    {
        $sizes = ['item_name' => 255, 'fabric_ref' => 100, 'full_width' => 50, 'cutable_width' => 50, 'uom' => 20,
            'material_source' => 50, 'supplier_name' => 255, 'wash_type' => 100, 'color' => 100, 'embl_name' => 100, 'embl_type' => 100];
        foreach ($sizes as $k => $n) {
            if (isset($item[$k])) {
                $t = mb_substr(trim((string) $item[$k]), 0, $n);
                $item[$k] = $t === '' ? null : $t;
            }
        }
        return $item;
    }

    private function audit(string $action, int $costingId, string $text): void
    {
        \App\Services\AuditLog::record($action, 'costing_sheet', $costingId, $text);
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
