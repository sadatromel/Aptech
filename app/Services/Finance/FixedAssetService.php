<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Services\AuditLog;
use Core\Database;

/**
 * Fixed asset register and monthly depreciation.
 *
 * Monthly depreciation of an asset:
 *   straight line     (cost - salvage) x annual rate / 12
 *   reducing balance  (cost - depreciation so far) x annual rate / 12
 * never more than what is left above the salvage value. An asset is
 * depreciated from the month it was bought, once per month.
 */
final class FixedAssetService
{
    public function __construct(private Database $db, private PostingService $posting)
    {
    }

    /** The register with each asset's depreciation so far and net book value. */
    public function register(): array
    {
        return $this->db->query(
            "SELECT fa.*, a.account_code, a.account_name AS asset_account_name, cc.cost_center_name,
                    COALESCE(d.total, 0) AS accumulated, fa.purchase_cost - COALESCE(d.total, 0) AS book_value,
                    d.last_period
             FROM finance_fixed_assets fa
             LEFT JOIN chart_of_accounts a ON a.account_id = fa.asset_account_id
             LEFT JOIN cost_centers cc ON cc.cost_center_id = fa.cost_center_id
             LEFT JOIN (SELECT asset_id, SUM(amount) AS total, MAX(period) AS last_period
                        FROM finance_depreciation_entries GROUP BY asset_id) d ON d.asset_id = fa.asset_id
             ORDER BY fa.asset_code"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function create(array $in, int $userId): int
    {
        $code = trim((string) ($in['asset_code'] ?? ''));
        $name = trim((string) ($in['asset_name'] ?? ''));
        $cost = round((float) ($in['purchase_cost'] ?? 0), 2);
        $salvage = round((float) ($in['salvage_value'] ?? 0), 2);
        $rate = round((float) ($in['annual_rate'] ?? 0), 2);
        $method = ($in['depreciation_method'] ?? '') === 'reducing_balance' ? 'reducing_balance' : 'straight_line';
        $date = (string) ($in['purchase_date'] ?? '');
        $ids = [
            'asset_account_id' => (int) ($in['asset_account_id'] ?? 0),
            'expense_account_id' => (int) ($in['expense_account_id'] ?? 0),
            'accumulated_account_id' => (int) ($in['accumulated_account_id'] ?? 0),
        ];
        $costCenter = (int) ($in['cost_center_id'] ?? 0) ?: null;

        $d = \DateTime::createFromFormat('Y-m-d', $date);
        match (true) {
            $code === '' || $name === '' => throw new FinanceException('Enter the asset code and name.'),
            mb_strlen($code) > 30 || mb_strlen($name) > 150 => throw new FinanceException('The asset code can be at most 30 characters and the name 150.'),
            !$d || $d->format('Y-m-d') !== $date || $date > date('Y-m-d') => throw new FinanceException('Enter the purchase date (not in the future).'),
            $cost <= 0 => throw new FinanceException('Enter the purchase cost.'),
            $salvage < 0 || $salvage >= $cost => throw new FinanceException('The salvage value must be at least zero and below the cost.'),
            $rate <= 0 || $rate > 100 => throw new FinanceException('Enter a yearly depreciation rate between 0 and 100 percent.'),
            (bool) $this->db->query('SELECT 1 FROM finance_fixed_assets WHERE asset_code = ?', [$code])->fetchColumn()
                => throw new FinanceException("Asset code {$code} is already used."),
            default => null,
        };
        $expected = ['asset_account_id' => 'Fixed Asset', 'expense_account_id' => 'Expense', 'accumulated_account_id' => 'Fixed Asset'];
        $labels = ['asset_account_id' => 'asset account', 'expense_account_id' => 'depreciation expense account', 'accumulated_account_id' => 'accumulated depreciation account'];
        foreach ($ids as $key => $id) {
            $acc = $this->posting->account($id);
            if ($acc === null || $acc['status'] !== 'active' || $acc['account_type'] !== $expected[$key]) {
                throw new FinanceException("Choose the {$labels[$key]} (an active {$expected[$key]} account).");
            }
        }
        if ($ids['asset_account_id'] === $ids['accumulated_account_id']) {
            throw new FinanceException('The asset account and the accumulated depreciation account must be different.');
        }

        $id = $this->db->insert('finance_fixed_assets', $ids + [
            'asset_code' => $code,
            'asset_name' => $name,
            'cost_center_id' => $costCenter,
            'purchase_date' => $date,
            'purchase_cost' => $cost,
            'salvage_value' => $salvage,
            'depreciation_method' => $method,
            'annual_rate' => $rate,
            'status' => 'active',
            'notes' => mb_substr(trim((string) ($in['notes'] ?? '')), 0, 255) ?: null,
            'created_by' => $userId ?: null,
        ]);
        AuditLog::record('register_asset', 'fixed_asset', $id, "{$code} {$name}: cost " . number_format($cost, 2) . ", {$rate}% {$method}");
        return $id;
    }

    /**
     * Depreciation for one month ('YYYY-MM'): one Journal voucher per expense /
     * accumulated account / cost center, dated the month's last day.
     * Returns ['assets' => n, 'total' => amount, 'vouchers' => [numbers]].
     */
    public function depreciate(string $period, int $userId): array
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            throw new FinanceException('Choose the month to depreciate.');
        }
        if ($period > date('Y-m')) {
            throw new FinanceException("{$period} has not started yet: depreciation is posted for the current or a past month.");
        }
        $monthEnd = date('Y-m-t', strtotime($period . '-01'));
        $this->posting->assertOpen($monthEnd);

        return $this->posting->inTransaction(function () use ($period, $monthEnd, $userId) {
            $assets = $this->db->query(
                "SELECT fa.*, COALESCE((SELECT SUM(amount) FROM finance_depreciation_entries e WHERE e.asset_id = fa.asset_id), 0) AS accumulated
                 FROM finance_fixed_assets fa
                 WHERE fa.status = 'active' AND fa.purchase_date <= ?
                   AND NOT EXISTS (SELECT 1 FROM finance_depreciation_entries e WHERE e.asset_id = fa.asset_id AND e.period = ?)
                 FOR UPDATE",
                [$monthEnd, $period]
            )->fetchAll(\PDO::FETCH_ASSOC);

            $groups = [];
            foreach ($assets as $a) {
                $cost = (float) $a['purchase_cost'];
                $left = round($cost - (float) $a['salvage_value'] - (float) $a['accumulated'], 2);
                if ($left <= 0) {
                    continue;
                }
                $base = $a['depreciation_method'] === 'reducing_balance' ? $cost - (float) $a['accumulated'] : $cost - (float) $a['salvage_value'];
                $amount = min($left, round($base * (float) $a['annual_rate'] / 100 / 12, 2));
                if ($amount <= 0) {
                    continue;
                }
                $key = $a['expense_account_id'] . '|' . $a['accumulated_account_id'] . '|' . ($a['cost_center_id'] ?? 0);
                $groups[$key]['assets'][] = [$a, $amount];
                $groups[$key]['total'] = round(($groups[$key]['total'] ?? 0) + $amount, 2);
            }
            if (!$groups) {
                throw new FinanceException("No asset has depreciation left to post for {$period} (every active asset is already posted for that month, fully depreciated, or bought later).");
            }

            $result = ['assets' => 0, 'total' => 0.0, 'vouchers' => []];
            foreach ($groups as $key => $group) {
                [$expense, $accumulated, $cc] = array_map('intval', explode('|', $key));
                $voucher = $this->posting->createVoucher([
                    'type' => 'Journal',
                    'date' => $monthEnd,
                    'debit_account_id' => $expense,
                    'credit_account_id' => $accumulated,
                    'cost_center_id' => $cc ?: null,
                    'amount' => $group['total'],
                    'description' => "Depreciation {$period}: " . implode(', ', array_map(fn ($x) => $x[0]['asset_code'], $group['assets'])),
                    'status' => 'posted',
                ], $userId);
                foreach ($group['assets'] as [$a, $amount]) {
                    $this->db->insert('finance_depreciation_entries', [
                        'asset_id' => $a['asset_id'],
                        'period' => $period,
                        'amount' => $amount,
                        'voucher_id' => $voucher['id'],
                        'created_by' => $userId ?: null,
                    ]);
                    $result['assets']++;
                }
                $result['total'] = round($result['total'] + $group['total'], 2);
                $result['vouchers'][] = $voucher['number'];
            }
            AuditLog::record('post_depreciation', 'depreciation', null, "{$period}: {$result['assets']} asset(s), " . number_format($result['total'], 2) . ' (' . implode(', ', $result['vouchers']) . ')');
            return $result;
        });
    }
}
