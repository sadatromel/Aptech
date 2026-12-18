<?php

declare(strict_types=1);

namespace App\Services\Merchandising;

use Core\Database;

/**
 * Order profitability: an order's bulk costing (the budget) against what has
 * been committed and spent on it, and what it has earned.
 *
 *   budget     the newest costing naming the order (costing_styles) that is
 *              not rejected (an order has one such costing). A
 *              costing's lines are for all its orders, so the order gets its
 *              share by quantity. Revenue = order qty x costing price, net of
 *              the costing's commissions and early-payment cost.
 *   committed  fabric / trims bookings placed with suppliers (confirmed or
 *              received) and subcontract work orders approved (completed
 *              ones at what came back good)
 *   actual     goods received against bookings at the booked price;
 *              subcontract pieces returned good x rate
 *   earned     ex-factory shipments at the order price, net of the same
 *              commissions
 *
 * Cost groups: fabric (bookings "fabric", costing "fabric"), trims (bookings
 * "trims", costing "accessory"), wash, embellishment & subcontract (work
 * orders, costing "wash" / "embl"), and other costs (costing "other": CM,
 * overheads, lump sums), which are not tracked per order and count at budget.
 *
 * Everything is shown in the base currency, converted at the currencies
 * table's rates (units per base currency).
 */
final class OrderProfitabilityService
{
    public const GROUPS = [
        'fabric' => 'Fabric',
        'trims' => 'Trims & accessories',
        'services' => 'Wash, embellishment & subcontract',
        'other' => 'CM, overheads & other',
    ];

    private ?array $rates = null;

    public function __construct(private Database $db)
    {
    }

    public function baseCurrency(): string
    {
        return (string) ($this->db->query('SELECT currency_code FROM currencies WHERE is_base_currency = 1 LIMIT 1')->fetchColumn() ?: 'USD');
    }

    /** $amount in $currency, in the base currency (unknown currency: as is). */
    public function toBase(float $amount, ?string $currency): float
    {
        if ($this->rates === null) {
            $this->rates = $this->db->query("SELECT currency_code, exchange_rate FROM currencies WHERE exchange_rate > 0")->fetchAll(\PDO::FETCH_KEY_PAIR);
        }
        $r = (float) ($this->rates[strtoupper((string) $currency)] ?? 1);
        return $r > 0 ? $amount / $r : $amount;
    }

    /**
     * Every order (not cancelled) with a costing or any committed cost or
     * shipment: its budget, committed, actual and earned figures and margins.
     */
    public function summary(array $f = []): array
    {
        $where = ["LOWER(COALESCE(po.status, '')) != 'cancelled'"];
        $args = [];
        if ((int) ($f['buyer_id'] ?? 0) > 0) {
            $where[] = 'po.buyer_id = ?';
            $args[] = (int) $f['buyer_id'];
        }
        if (($f['q'] ?? '') !== '') {
            $where[] = '(po.po_number LIKE ? OR s.style_code LIKE ?)';
            array_push($args, '%' . $f['q'] . '%', '%' . $f['q'] . '%');
        }
        $orders = $this->db->query(
            "SELECT po.po_id, po.po_number, po.status, po.unit_price, COALESCE(NULLIF(po.quantity_ordered, 0), po.quantity, 0) AS order_qty,
                    COALESCE(c.currency_code, 'USD') AS currency, s.style_code, b.buyer_name,
                    COALESCE(po.ex_factory_date, po.required_date, po.due_date) AS planned_date
               FROM production_orders po
               LEFT JOIN styles s ON s.style_id = po.style_id
               LEFT JOIN buyers b ON b.buyer_id = po.buyer_id
               LEFT JOIN currencies c ON c.currency_id = po.currency_id
              WHERE " . implode(' AND ', $where) . '
              ORDER BY po.po_id DESC',
            $args
        )->fetchAll(\PDO::FETCH_ASSOC);
        if (!$orders) {
            return [];
        }
        $ids = array_map(fn ($o) => (int) $o['po_id'], $orders);
        $figures = $this->figures($ids);
        $rows = [];
        foreach ($orders as $o) {
            $x = $figures[(int) $o['po_id']];
            if (!$x['costing'] && !$x['has_activity']) {
                continue;
            }
            $rows[] = $o + $this->derive($x, (string) $o['status']);
        }
        if (($f['margin'] ?? '') === 'loss') {
            $rows = array_values(array_filter($rows, fn ($r) => $r['current_profit'] < 0 || $r['budget_profit'] < 0));
        } elseif (($f['margin'] ?? '') === 'over') {
            $rows = array_values(array_filter($rows, fn ($r) => $r['cost_variance'] > 0.005));
        }
        return $rows;
    }

    /** One order's figures, with the bookings, work orders and shipments behind them. */
    public function order(int $poId): ?array
    {
        $o = $this->db->query(
            "SELECT po.po_id, po.po_number, po.status, po.unit_price, COALESCE(NULLIF(po.quantity_ordered, 0), po.quantity, 0) AS order_qty,
                    COALESCE(c.currency_code, 'USD') AS currency, s.style_code, s.style_name, b.buyer_name,
                    COALESCE(po.ex_factory_date, po.required_date, po.due_date) AS planned_date
               FROM production_orders po
               LEFT JOIN styles s ON s.style_id = po.style_id
               LEFT JOIN buyers b ON b.buyer_id = po.buyer_id
               LEFT JOIN currencies c ON c.currency_id = po.currency_id
              WHERE po.po_id = ?",
            [$poId]
        )->fetch(\PDO::FETCH_ASSOC);
        if (!$o) {
            return null;
        }
        $o += $this->derive($this->figures([$poId])[$poId], (string) $o['status']);
        $o['bookings'] = $this->db->query(
            "SELECT mb.booking_id, mb.booking_no, mb.booking_type, mb.status, mb.currency, mb.total_amount, v.vendor_name,
                    COALESCE((SELECT SUM(r.quantity * l.unit_price) FROM material_booking_receipts r JOIN material_booking_lines l ON l.line_id = r.line_id
                               WHERE r.booking_id = mb.booking_id), 0) AS received_value
               FROM material_bookings mb LEFT JOIN vendors v ON v.vendor_id = mb.vendor_id
              WHERE mb.po_id = ? AND mb.status != 'cancelled' ORDER BY mb.booking_id",
            [$poId]
        )->fetchAll(\PDO::FETCH_ASSOC);
        $o['work_orders'] = $this->db->query(
            "SELECT w.wo_id, w.wo_no, w.process, w.status, w.currency, w.rate, w.order_qty, w.amount, v.vendor_name,
                    COALESCE((SELECT SUM(good_qty) FROM subcontract_order_lines l WHERE l.wo_id = w.wo_id), 0) AS good_qty
               FROM subcontract_orders w LEFT JOIN vendors v ON v.vendor_id = w.vendor_id
              WHERE w.po_id = ? AND w.status != 'cancelled' ORDER BY w.wo_id",
            [$poId]
        )->fetchAll(\PDO::FETCH_ASSOC);
        $o['shipments'] = $this->db->query(
            "SELECT shipment_id, shipment_no, ship_date, total_qty, currency, value FROM ex_factory_shipments
              WHERE po_id = ? AND status = 'shipped' ORDER BY ship_date, shipment_id",
            [$poId]
        )->fetchAll(\PDO::FETCH_ASSOC);
        return $o;
    }

    /**
     * Budget, committed, actual and earned figures per order, in the base currency.
     * @param int[] $ids
     * @return array<int, array>
     */
    private function figures(array $ids): array
    {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $zero = array_fill_keys(array_keys(self::GROUPS), 0.0);
        $out = [];
        foreach ($ids as $id) {
            $out[$id] = ['costing' => null, 'budget' => $zero, 'committed' => $zero, 'actual' => $zero,
                'budget_revenue' => 0.0, 'earned' => 0.0, 'shipped_qty' => 0, 'deduct_pct' => 0.0, 'has_activity' => false];
        }

        // Budget: the order's costing (the newest naming it that is not rejected), the order's share of its lines
        $lines = $this->db->query(
            "SELECT cst.po_id, cst.costing_id, cst.quantity, cst.unit_price, cs.costing_number, cs.status, cs.currency,
                    cs.local_commission_pct + cs.foreign_commission_pct + cs.early_payment_cost_pct AS deduct_pct,
                    (SELECT SUM(x.quantity) FROM costing_styles x WHERE x.costing_id = cst.costing_id) AS costing_qty
               FROM costing_styles cst JOIN costing_sheets cs ON cs.costing_id = cst.costing_id
              WHERE cst.po_id IN ({$in}) AND cs.status <> 'rejected'
              ORDER BY cst.costing_id DESC",
            $ids
        )->fetchAll(\PDO::FETCH_ASSOC);
        $costingOf = [];
        foreach ($lines as $l) {
            $po = (int) $l['po_id'];
            if (isset($costingOf[$po])) {
                continue; // an older costing
            }
            $costingOf[$po] = $l;
        }
        if ($costingOf) {
            $cids = array_values(array_unique(array_map(fn ($l) => (int) $l['costing_id'], $costingOf)));
            $cin = implode(',', array_fill(0, count($cids), '?'));
            $items = [];
            foreach ($this->db->query(
                "SELECT costing_id, item_type, SUM(quantity * unit_price) AS value FROM costing_items WHERE costing_id IN ({$cin}) GROUP BY costing_id, item_type",
                $cids
            )->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                $items[(int) $r['costing_id']][$r['item_type']] = (float) $r['value'];
            }
            $map = ['fabric' => 'fabric', 'accessory' => 'trims', 'wash' => 'services', 'embl' => 'services', 'other' => 'other'];
            foreach ($costingOf as $po => $l) {
                $share = (float) $l['costing_qty'] > 0 ? (float) $l['quantity'] / (float) $l['costing_qty'] : 1.0;
                foreach ($items[(int) $l['costing_id']] ?? [] as $type => $value) {
                    $out[$po]['budget'][$map[$type] ?? 'other'] += $this->toBase($value * $share, $l['currency']);
                }
                $deduct = max(0.0, min(100.0, (float) $l['deduct_pct']));
                $out[$po]['deduct_pct'] = $deduct;
                $out[$po]['budget_revenue'] = $this->toBase((float) $l['quantity'] * (float) $l['unit_price'] * (1 - $deduct / 100), $l['currency']);
                $out[$po]['costing'] = ['costing_id' => (int) $l['costing_id'], 'costing_number' => $l['costing_number'], 'status' => $l['status'],
                    'currency' => $l['currency'], 'quantity' => (int) $l['quantity'], 'unit_price' => (float) $l['unit_price'], 'share' => $share];
            }
        }

        // Bookings: committed (placed) and actual (received at the booked price)
        foreach ($this->db->query(
            "SELECT mb.po_id, mb.booking_type, mb.currency, mb.status, mb.total_amount,
                    COALESCE((SELECT SUM(r.quantity * l.unit_price) FROM material_booking_receipts r JOIN material_booking_lines l ON l.line_id = r.line_id
                               WHERE r.booking_id = mb.booking_id), 0) AS received
               FROM material_bookings mb WHERE mb.po_id IN ({$in}) AND mb.status IN ('confirmed','partially_received','received')",
            $ids
        )->fetchAll(\PDO::FETCH_ASSOC) as $b) {
            $g = $b['booking_type'] === 'fabric' ? 'fabric' : 'trims';
            $po = (int) $b['po_id'];
            $out[$po]['committed'][$g] += $this->toBase((float) $b['total_amount'], $b['currency']);
            $out[$po]['actual'][$g] += $this->toBase((float) $b['received'], $b['currency']);
            $out[$po]['has_activity'] = true;
        }

        // Subcontract work orders
        foreach ($this->db->query(
            "SELECT w.po_id, w.status, w.currency, w.rate, w.amount, COALESCE(SUM(l.good_qty), 0) AS good
               FROM subcontract_orders w LEFT JOIN subcontract_order_lines l ON l.wo_id = w.wo_id
              WHERE w.po_id IN ({$in}) AND w.status IN ('approved','in_process','completed')
              GROUP BY w.wo_id, w.po_id, w.status, w.currency, w.rate, w.amount",
            $ids
        )->fetchAll(\PDO::FETCH_ASSOC) as $w) {
            $po = (int) $w['po_id'];
            $done = (float) $w['good'] * (float) $w['rate'];
            $out[$po]['committed']['services'] += $this->toBase($w['status'] === 'completed' ? $done : (float) $w['amount'], $w['currency']);
            $out[$po]['actual']['services'] += $this->toBase($done, $w['currency']);
            $out[$po]['has_activity'] = true;
        }

        // Shipments
        foreach ($this->db->query(
            "SELECT po_id, currency, SUM(total_qty) AS qty, SUM(value) AS value FROM ex_factory_shipments
              WHERE po_id IN ({$in}) AND status = 'shipped' GROUP BY po_id, currency",
            $ids
        )->fetchAll(\PDO::FETCH_ASSOC) as $s) {
            $po = (int) $s['po_id'];
            $out[$po]['shipped_qty'] += (int) $s['qty'];
            $out[$po]['earned'] += $this->toBase((float) $s['value'], $s['currency']) * (1 - $out[$po]['deduct_pct'] / 100);
            $out[$po]['has_activity'] = true;
        }

        foreach ($out as &$x) {
            // Other costs are not tracked per order: they count at budget
            $x['committed']['other'] = $x['budget']['other'];
            $x['actual']['other'] = $x['budget']['other'];
            $x['budget_cost'] = array_sum($x['budget']);
            $x['actual_cost'] = array_sum($x['actual']);
            $x['budget_profit'] = $x['budget_revenue'] - $x['budget_cost'];
            $x['budget_margin'] = $x['budget_revenue'] > 0 ? round($x['budget_profit'] / $x['budget_revenue'] * 100, 1) : null;
        }
        return $out;
    }

    /**
     * Forecast cost, revenue and profit as far as is known.
     *
     * Cost per group: the larger of committed and spent; while the order is
     * open, never below its budget (more may still be booked), so savings show
     * once the order is closed and overspending as soon as it is committed.
     *
     * Revenue: a closed order (or one shipped up to its budget, or without a
     * costing) earns what it shipped; an open one is still expected to earn
     * its budget.
     */
    private function derive(array $x, string $status): array
    {
        $closed = strtolower($status) === 'closed';
        $x['expected'] = [];
        foreach (array_keys(self::GROUPS) as $g) {
            $known = max($x['committed'][$g], $x['actual'][$g]);
            $x['expected'][$g] = $closed ? $known : max($known, $x['budget'][$g]);
        }
        $x['expected_cost'] = array_sum($x['expected']);
        $x['cost_variance'] = $x['expected_cost'] - $x['budget_cost'];
        $x['revenue_basis'] = $closed || !$x['costing'] || $x['earned'] >= $x['budget_revenue'] - 0.005 ? 'shipped' : 'budget';
        $x['current_revenue'] = $x['revenue_basis'] === 'shipped' ? $x['earned'] : $x['budget_revenue'];
        $x['current_profit'] = $x['current_revenue'] - $x['expected_cost'];
        $x['current_margin'] = $x['current_revenue'] > 0 ? round($x['current_profit'] / $x['current_revenue'] * 100, 1) : null;
        return $x;
    }
}
