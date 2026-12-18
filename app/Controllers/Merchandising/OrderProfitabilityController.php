<?php

declare(strict_types=1);

namespace App\Controllers\Merchandising;

use App\Controllers\BaseController;
use App\Services\Merchandising\OrderProfitabilityService;
use App\Services\Production\SubcontractService;
use Core\Container;

/** Merchandising > Order Profitability (page "order_profitability", view only). */
class OrderProfitabilityController extends BaseController
{
    private function service(): OrderProfitabilityService
    {
        return Container::get(OrderProfitabilityService::class);
    }

    public function index(): void
    {
        $this->requireAuth();
        $filters = [];
        foreach (['buyer_id', 'q', 'margin'] as $k) {
            $filters[$k] = trim((string) $this->request->get($k, ''));
        }
        $svc = $this->service();
        $rows = $svc->summary($filters);
        // Totals over orders with a costing: without a budget an order's costs are not all known
        $costed = array_values(array_filter($rows, fn ($r) => $r['costing'] !== null));
        $sum = static fn (string $k) => array_sum(array_column($costed, $k));
        $this->view('merchandising/profitability/index', [
            'rows' => $rows,
            'totals' => [
                'budget_revenue' => $sum('budget_revenue'), 'budget_cost' => $sum('budget_cost'), 'budget_profit' => $sum('budget_profit'),
                'current_revenue' => $sum('current_revenue'), 'expected_cost' => $sum('expected_cost'), 'current_profit' => $sum('current_profit'),
                'earned' => $sum('earned'), 'over_budget' => count(array_filter($costed, fn ($r) => $r['cost_variance'] > 0.005)),
                'uncosted' => count($rows) - count($costed),
            ],
            'filters' => $filters,
            'buyers' => $this->db->query('SELECT buyer_id, buyer_name FROM buyers ORDER BY buyer_name')->fetchAll(\PDO::FETCH_ASSOC),
            'base' => $svc->baseCurrency(),
        ]);
    }

    public function show(int $poId): void
    {
        $this->requireAuth();
        $svc = $this->service();
        $o = $svc->order($poId);
        if (!$o) {
            $this->redirect('/merchandising/profitability');
            return;
        }
        $this->view('merchandising/profitability/show', [
            'o' => $o,
            'groups' => OrderProfitabilityService::GROUPS,
            'processes' => SubcontractService::PROCESSES,
            'base' => $svc->baseCurrency(),
        ]);
    }
}
