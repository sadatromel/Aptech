<?php

declare(strict_types=1);

namespace App\Services\Production;

use Core\Database;

/**
 * Figures for the Production Control Center, from what the floors record:
 * hourly line reports (line_performance), line capacities, production plans,
 * BOMs, stock and the WIP per style (WipService).
 *
 * Working days leave out the factory's weekend days (factory_weekends,
 * Friday when none is set) and its holidays (factory_holidays).
 */
final class ProductionInsightService
{
    public function __construct(private Database $db, private WipService $wip)
    {
    }

    /** Today's output against target, active lines, WIP, and the chart data. */
    public function dashboard(string $date): array
    {
        $byLine = $this->db->query(
            "SELECT pl.production_line_id AS line_id, pl.line_name,
                    COALESCE(SUM(lp.planned_output), 0) AS target,
                    COALESCE(SUM(lp.actual_output), 0) AS actual,
                    COALESCE(SUM(lp.rejection_quantity), 0) AS rejected
             FROM production_lines pl
             LEFT JOIN line_performance lp ON lp.line_id = pl.production_line_id AND lp.date = ?
             WHERE pl.status = 'active'
             GROUP BY pl.production_line_id, pl.line_name
             ORDER BY pl.production_line_id",
            [$date]
        )->fetchAll(\PDO::FETCH_ASSOC);

        $target = array_sum(array_column($byLine, 'target'));
        $actual = array_sum(array_column($byLine, 'actual'));
        $working = count(array_filter($byLine, fn ($l) => $l['actual'] > 0 || $l['target'] > 0));
        $wipRows = $this->wip->byStyle(500);
        $wip = [
            'Waiting at cutting' => array_sum(array_column($wipRows, 'wip_cutting')),
            'On sewing lines' => array_sum(array_column($wipRows, 'wip_sewing')),
            'In finishing' => array_sum(array_column($wipRows, 'wip_finishing')),
        ];

        return [
            'date' => $date,
            'target' => $target,
            'actual' => $actual,
            'achievement' => $target > 0 ? round($actual / $target * 100, 1) : null,
            'rejected' => array_sum(array_column($byLine, 'rejected')),
            'lines_total' => count($byLine),
            'lines_reporting' => $working,
            'wip_total' => array_sum($wip),
            'wip' => $wip,
            'by_line' => $byLine,
            'open_orders' => (int) $this->db->query("SELECT COUNT(*) FROM production_orders WHERE status NOT IN ('completed', 'cancelled', 'Completed', 'Cancelled')")->fetchColumn(),
        ];
    }

    /** Working days between two dates (inclusive). */
    public function workingDays(string $from, string $to): int
    {
        $days = 0;
        for ($d = strtotime($from); $d <= strtotime($to); $d += 86400) {
            $days++;
        }
        return max(0, $days - count($this->nonWorkingDays($from, $to)));
    }

    /**
     * The factory's weekend days and holidays between two dates (inclusive),
     * as [Y-m-d => 'weekend' | holiday name].
     */
    public function nonWorkingDays(string $from, string $to): array
    {
        $weekend = $this->db->query("SELECT DISTINCT weekend_day FROM factory_weekends WHERE status = 'active'")->fetchAll(\PDO::FETCH_COLUMN) ?: ['Friday'];
        $off = [];
        for ($d = strtotime($from); $d <= strtotime($to); $d += 86400) {
            if (in_array(date('l', $d), $weekend, true)) {
                $off[date('Y-m-d', $d)] = 'weekend';
            }
        }
        foreach ($this->db->query(
            "SELECT * FROM factory_holidays WHERE status = 'active' AND start_date <= ? AND end_date >= ?",
            [$to, $from]
        )->fetchAll(\PDO::FETCH_ASSOC) as $h) {
            $name = trim((string) ($h['holiday_title'] ?? ''));
            for ($d = max(strtotime($h['start_date']), strtotime($from)); $d <= min(strtotime($h['end_date']), strtotime($to)); $d += 86400) {
                $off[date('Y-m-d', $d)] = $name !== '' ? $name : 'Holiday';
            }
        }
        ksort($off);
        return $off;
    }

    /**
     * Capacity of each active line in a month (pieces per day x working days)
     * against the pieces its plans book in that month (a plan's quantity is
     * spread evenly over its working days).
     */
    public function capacity(string $month): array
    {
        $from = $month . '-01';
        $to = date('Y-m-t', strtotime($from));
        $workDays = $this->workingDays($from, $to);
        $lines = $this->db->query("SELECT production_line_id AS line_id, line_name, line_code, COALESCE(capacity_per_day, 0) AS per_day FROM production_lines WHERE status = 'active' ORDER BY production_line_id")->fetchAll(\PDO::FETCH_ASSOC);
        $plans = $this->db->query(
            "SELECT line_id, quantity, COALESCE(start_date, planned_date) AS s, COALESCE(end_date, start_date, planned_date) AS e
             FROM production_plans
             WHERE status NOT IN ('cancelled') AND line_id IS NOT NULL
               AND COALESCE(start_date, planned_date) <= ? AND COALESCE(end_date, start_date, planned_date) >= ?",
            [$to, $from]
        )->fetchAll(\PDO::FETCH_ASSOC);

        $booked = [];
        foreach ($plans as $p) {
            if (!$p['s']) {
                continue;
            }
            $span = max(1, $this->workingDays($p['s'], $p['e'] ?: $p['s']));
            $inMonth = $this->workingDays(max($p['s'], $from), min($p['e'] ?: $p['s'], $to));
            $booked[(int) $p['line_id']] = ($booked[(int) $p['line_id']] ?? 0) + (float) $p['quantity'] * $inMonth / $span;
        }
        foreach ($lines as &$l) {
            $l['available'] = (float) $l['per_day'] * $workDays;
            $l['booked'] = round($booked[(int) $l['line_id']] ?? 0);
            $l['load_pct'] = $l['available'] > 0 ? round($l['booked'] / $l['available'] * 100, 1) : null;
        }
        unset($l);

        return [
            'month' => $month,
            'working_days' => $workDays,
            'available' => array_sum(array_column($lines, 'available')),
            'booked' => array_sum(array_column($lines, 'booked')),
            'lines' => $lines,
        ];
    }

    /**
     * Material requirement of a style: its latest approved BOM's (else latest
     * draft's) components x the
     * quantity of its open production orders, against stock (matched by
     * item code).
     */
    public function mrp(int $styleId): ?array
    {
        $bom = $this->db->query(
            "SELECT * FROM boms WHERE style_id = ? AND status <> 'obsolete' ORDER BY (status = 'approved') DESC, bom_id DESC LIMIT 1",
            [$styleId]
        )->fetch(\PDO::FETCH_ASSOC);
        $orderQty = (float) $this->db->query(
            "SELECT COALESCE(SUM(COALESCE(quantity, quantity_ordered, 0)), 0) FROM production_orders
             WHERE style_id = ? AND status NOT IN ('completed', 'cancelled', 'Completed', 'Cancelled')",
            [$styleId]
        )->fetchColumn();
        if (!$bom) {
            return ['bom' => null, 'order_qty' => $orderQty, 'lines' => []];
        }
        $lines = $this->db->query(
            "SELECT c.*, COALESCE(c.material_name, c.item_name) AS name, COALESCE(c.material_code, c.item_code) AS code,
                    i.item_id, i.current_stock AS available
             FROM bom_components c
             LEFT JOIN items i ON i.item_code = COALESCE(c.material_code, c.item_code)
             WHERE c.bom_id = ?
             ORDER BY c.component_id",
            [$bom['bom_id']]
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($lines as &$l) {
            $l['required'] = round((float) $l['quantity'] * $orderQty, 2);
            $l['available'] = $l['item_id'] ? (float) $l['available'] : null;
            $l['shortage'] = $l['available'] === null ? null : max(0, round($l['required'] - $l['available'], 2));
        }
        unset($l);
        return ['bom' => $bom, 'order_qty' => $orderQty, 'lines' => $lines];
    }

    /** Hourly line reports of a day: line => hour => output, with totals. */
    public function hourly(string $date): array
    {
        $rows = $this->db->query(
            "SELECT lp.line_id, pl.line_name, TIME_FORMAT(lp.recorded_hour, '%H:00') AS hour,
                    SUM(lp.actual_output) AS actual, SUM(lp.planned_output) AS target
             FROM line_performance lp
             JOIN production_lines pl ON pl.production_line_id = lp.line_id
             WHERE lp.date = ?
             GROUP BY lp.line_id, pl.line_name, hour
             ORDER BY pl.line_name, hour",
            [$date]
        )->fetchAll(\PDO::FETCH_ASSOC);
        $hours = [];
        $lines = [];
        foreach ($rows as $r) {
            $h = $r['hour'] ?? 'n/a';
            $hours[$h] = true;
            $lines[$r['line_id']]['line_name'] = $r['line_name'];
            $lines[$r['line_id']]['hours'][$h] = ['actual' => (int) $r['actual'], 'target' => (int) $r['target']];
            $lines[$r['line_id']]['actual'] = ($lines[$r['line_id']]['actual'] ?? 0) + (int) $r['actual'];
            $lines[$r['line_id']]['target'] = ($lines[$r['line_id']]['target'] ?? 0) + (int) $r['target'];
        }
        ksort($hours);
        return ['date' => $date, 'hours' => array_keys($hours), 'lines' => array_values($lines)];
    }

    /** A report: daily (per day and line), efficiency (per line), wip, shortage. */
    public function report(string $type, string $from, string $to): array
    {
        return match ($type) {
            'daily' => $this->db->query(
                "SELECT lp.date, pl.line_name, SUM(lp.planned_output) AS target, SUM(lp.actual_output) AS actual,
                        SUM(lp.rejection_quantity) AS rejected, SUM(lp.downtime_minutes) AS downtime
                 FROM line_performance lp JOIN production_lines pl ON pl.production_line_id = lp.line_id
                 WHERE lp.date BETWEEN ? AND ?
                 GROUP BY lp.date, pl.line_name ORDER BY lp.date DESC, pl.line_name",
                [$from, $to]
            )->fetchAll(\PDO::FETCH_ASSOC),
            'efficiency' => $this->db->query(
                "SELECT pl.line_name, COUNT(DISTINCT lp.date) AS days, SUM(lp.planned_output) AS target, SUM(lp.actual_output) AS actual,
                        SUM(lp.rejection_quantity) AS rejected, SUM(lp.downtime_minutes) AS downtime, AVG(NULLIF(lp.efficiency, 0)) AS avg_efficiency
                 FROM line_performance lp JOIN production_lines pl ON pl.production_line_id = lp.line_id
                 WHERE lp.date BETWEEN ? AND ?
                 GROUP BY pl.line_name ORDER BY pl.line_name",
                [$from, $to]
            )->fetchAll(\PDO::FETCH_ASSOC),
            'wip' => $this->wip->byStyle(500),
            'shortage' => $this->shortages(),
            default => [],
        };
    }

    /** Every open order's BOM shortages, style by style. */
    private function shortages(): array
    {
        $out = [];
        $styles = $this->db->query(
            "SELECT DISTINCT po.style_id, s.style_code, s.style_name FROM production_orders po JOIN styles s ON s.style_id = po.style_id
             WHERE po.status NOT IN ('completed', 'cancelled', 'Completed', 'Cancelled')"
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($styles as $s) {
            $m = $this->mrp((int) $s['style_id']);
            foreach ($m['lines'] ?? [] as $l) {
                if ($l['shortage'] === null || $l['shortage'] > 0) {
                    $out[] = ['style_code' => $s['style_code'], 'style_name' => $s['style_name'], 'material' => $l['name'], 'code' => $l['code'],
                        'unit' => $l['unit'], 'required' => $l['required'], 'available' => $l['available'], 'shortage' => $l['shortage']];
                }
            }
        }
        return $out;
    }
}
