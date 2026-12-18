<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Services\AuditLog;
use Core\Database;

/**
 * The sewing line plan (Production > Line Planning): which production order
 * runs on which line, from which day to which day, for how many pieces
 * (production_plans).
 *
 * Rules:
 *   - a plan has real start and end dates; the board shows one month and a
 *     plan running into the month before or after keeps its dates outside
 *     the month unless it is moved;
 *   - a new plan is for an open production order (not completed, cancelled
 *     or closed) and takes the order's style; the plans of one order may
 *     not book more pieces in total than the order quantity plus the
 *     shipment allowance (setting shipment_excess_tolerance_pct, 5%);
 *   - a plan goes on an active line; its quantity is a whole number of
 *     pieces, not below what it has already completed;
 *   - completed and cancelled plans cannot be changed; a plan that has
 *     started (in progress, or with pieces completed) cannot be removed;
 *   - saving never changes a plan's status;
 *   - a save is all or nothing: one broken rule saves none of the changes.
 */
final class LinePlanService
{
    private const CLOSED_ORDER = ['completed', 'cancelled', 'closed'];
    private const MAX_DAYS = 366;

    /** The id of the plan create() inserted last (for createOne). */
    private ?int $lastCreatedId = null;

    public function __construct(private Database $db, private ProductionInsightService $insight)
    {
    }

    // ------------------------------------------------------------------
    // Reading
    // ------------------------------------------------------------------

    /** Everything the board shows for one month. */
    public function board(int $year, int $month): array
    {
        $from = sprintf('%04d-%02d-01', $year, $month);
        $to = date('Y-m-t', strtotime($from));
        $days = (int) date('t', strtotime($from));

        $capacity = $this->insight->capacity(substr($from, 0, 7));
        $lines = [];
        foreach ($capacity['lines'] as $l) {
            $lines[(int) $l['line_id']] = $l;
        }

        $plans = [];
        $hidden = 0;
        foreach ($this->db->query(
            "SELECT pp.id, pp.plan_number, pp.po_id, pp.line_id, pp.status, pp.quantity, pp.completed_quantity,
                    COALESCE(pp.start_date, pp.planned_date) AS start_date,
                    COALESCE(pp.end_date, pp.start_date, pp.planned_date) AS end_date,
                    COALESCE(NULLIF(po.po_number, ''), po.order_number, pp.plan_number) AS order_number,
                    s.style_code, s.style_name, b.buyer_name
               FROM production_plans pp
               LEFT JOIN production_orders po ON po.po_id = pp.po_id
               LEFT JOIN styles s ON s.style_id = pp.style_id
               LEFT JOIN buyers b ON b.buyer_id = COALESCE(po.buyer_id, s.buyer_id)
              WHERE pp.status <> 'cancelled'
                AND COALESCE(pp.start_date, pp.planned_date) <= ?
                AND COALESCE(pp.end_date, pp.start_date, pp.planned_date) >= ?
              ORDER BY COALESCE(pp.start_date, pp.planned_date), pp.id",
            [$to, $from]
        )->fetchAll(\PDO::FETCH_ASSOC) as $p) {
            if (!isset($lines[(int) $p['line_id']])) {
                $hidden++;
                continue;
            }
            $p['start_day'] = $p['start_date'] < $from ? 1 : (int) substr($p['start_date'], 8, 2);
            $p['end_day'] = $p['end_date'] > $to ? $days : (int) substr($p['end_date'], 8, 2);
            $p['before'] = $p['start_date'] < $from;
            $p['after'] = $p['end_date'] > $to;
            $p['days'] = $this->days($p['start_date'], $p['end_date']);
            $p['quantity'] = (int) round((float) $p['quantity']);
            $p['completed_quantity'] = (int) round((float) $p['completed_quantity']);
            $p['locked'] = $p['status'] === 'completed';
            $p['removable'] = $p['status'] === 'planned' && $p['completed_quantity'] <= 0;
            $plans[] = $p;
        }

        $offDays = [];
        foreach ($this->insight->nonWorkingDays($from, $to) as $date => $why) {
            $offDays[(int) substr($date, 8, 2)] = $why;
        }

        return [
            'from' => $from,
            'to' => $to,
            'days' => $days,
            'working_days' => $capacity['working_days'],
            'lines' => array_values($lines),
            'plans' => $plans,
            'hidden_plans' => $hidden,
            'off_days' => $offDays,
            'orders' => $this->unplannedOrders(),
            'tolerance_pct' => $this->tolerancePct(),
        ];
    }

    /** Open orders with pieces not yet on a plan, with how many remain. */
    public function unplannedOrders(): array
    {
        $rows = $this->db->query(
            "SELECT po.po_id, COALESCE(NULLIF(po.po_number, ''), po.order_number, CONCAT('PO-', po.po_id)) AS po_number,
                    s.style_code, s.style_name, b.buyer_name, po.ex_factory_date, po.due_date,
                    COALESCE(NULLIF(po.quantity_ordered, 0), po.quantity, 0) AS order_qty,
                    COALESCE((SELECT SUM(pp.quantity) FROM production_plans pp
                               WHERE pp.po_id = po.po_id AND pp.status <> 'cancelled'), 0) AS planned_qty
               FROM production_orders po
               LEFT JOIN styles s ON s.style_id = po.style_id
               LEFT JOIN buyers b ON b.buyer_id = po.buyer_id
              WHERE LOWER(COALESCE(po.status, '')) NOT IN ('completed', 'cancelled', 'closed')
              ORDER BY COALESCE(po.ex_factory_date, po.due_date) IS NULL, COALESCE(po.ex_factory_date, po.due_date), po.po_id"
        )->fetchAll(\PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $r) {
            $r['order_qty'] = (int) $r['order_qty'];
            $r['planned_qty'] = (int) round((float) $r['planned_qty']);
            $r['remaining'] = $r['order_qty'] - $r['planned_qty'];
            if ($r['remaining'] > 0) {
                $out[] = $r;
            }
        }
        return $out;
    }

    public function tolerancePct(): float
    {
        $v = $this->db->query("SELECT value FROM settings WHERE setting_key = 'shipment_excess_tolerance_pct'")->fetchColumn();
        return $v === false || !is_numeric($v) ? 5.0 : max(0.0, (float) $v);
    }

    // ------------------------------------------------------------------
    // Changing
    // ------------------------------------------------------------------

    /**
     * Saves the board's changed and new strips: each
     * ['id' => plan id or a temporary key, 'po_id', 'line_id', 'start_date', 'end_date', 'quantity'].
     * Returns ['created' => n, 'updated' => n].
     */
    public function save(array $strips, int $userId): array
    {
        if (!$strips) {
            throw new LinePlanException('Nothing has changed on the board.');
        }
        if (count($strips) > 500) {
            throw new LinePlanException('Save at most 500 strips at a time.');
        }
        return $this->transaction(function () use ($strips, $userId) {
            $created = $updated = 0;
            $orders = [];
            foreach (array_values($strips) as $i => $s) {
                if (!is_array($s)) {
                    throw new LinePlanException('Strip ' . ($i + 1) . ' could not be read.');
                }
                $id = is_numeric($s['id'] ?? null) ? (int) $s['id'] : 0;
                if ($id > 0) {
                    $po = $this->update($id, $s, $userId);
                    if ($po !== false) {
                        $updated++;
                        if ($po) {
                            $orders[$po] = true;
                        }
                    }
                } else {
                    $po = $this->create($s, $userId);
                    if ($po) {
                        $orders[$po] = true;
                    }
                    $created++;
                }
            }
            foreach (array_keys($orders) as $poId) {
                $this->checkOrderTotal((int) $poId);
            }
            return ['created' => $created, 'updated' => $updated];
        });
    }

    /** Takes a plan off the board (status cancelled). */
    public function remove(int $id, int $userId): void
    {
        $this->transaction(function () use ($id) {
            $p = $this->plan($id, true);
            if ($p['status'] === 'cancelled') {
                throw new LinePlanException("Plan {$p['plan_number']} is already removed.");
            }
            if ($p['status'] === 'completed') {
                throw new LinePlanException("Plan {$p['plan_number']} is completed: it cannot be removed.");
            }
            if ($p['status'] !== 'planned' || (float) $p['completed_quantity'] > 0) {
                throw new LinePlanException("Plan {$p['plan_number']} has started (" . $this->statusText($p) . '): it cannot be removed. Shorten it or reduce its quantity instead.');
            }
            $this->db->update('production_plans', ['status' => 'cancelled'], ['id' => $id]);
            AuditLog::record('line_plan_removed', 'production_plan', $id, "Plan {$p['plan_number']} removed from line {$p['line_id']} ({$p['start_date']} to {$p['end_date']})");
        });
    }

    // ------------------------------------------------------------------
    // Internals
    // ------------------------------------------------------------------

    /**
     * A new plan: for a production order (its style), or for a style alone
     * ('style_id', no order: a capacity booking ahead of the order). Optional
     * 'plan_number' (else one from the order number); optional 'remarks'.
     *
     * @return int|null the order id (null for a style-only plan)
     */
    private function create(array $s, int $userId): ?int
    {
        $poId = (int) ($s['po_id'] ?? 0);
        $styleId = (int) ($s['style_id'] ?? 0);
        $order = null;
        if ($poId > 0) {
            $order = $this->order($poId);
            if (in_array(strtolower((string) $order['status']), self::CLOSED_ORDER, true)) {
                throw new LinePlanException("Order {$order['po_number']} is {$order['status']}: it cannot be planned.");
            }
            if (!(int) $order['style_id']) {
                throw new LinePlanException("Order {$order['po_number']} has no style: set it on the production order first.");
            }
            if ($styleId && $styleId !== (int) $order['style_id']) {
                throw new LinePlanException("Order {$order['po_number']} is for another style: choose the order's style or leave the order out.");
            }
            $styleId = (int) $order['style_id'];
            $label = "New plan for {$order['po_number']}";
        } elseif ($styleId > 0) {
            $style = $this->db->query('SELECT style_code FROM styles WHERE style_id = ?', [$styleId])->fetchColumn();
            if ($style === false) {
                throw new LinePlanException('The style chosen does not exist.');
            }
            $label = "New plan for style {$style}";
        } else {
            throw new LinePlanException('A new plan must be for a production order: drag one from the unplanned orders.');
        }
        $lineId = $this->line($s['line_id'] ?? null, $label);
        [$start, $end] = $this->dates($s['start_date'] ?? null, $s['end_date'] ?? null, $label);
        $qty = $this->quantity($s['quantity'] ?? null, 0, $label);

        $custom = trim((string) ($s['plan_number'] ?? ''));
        if ($custom !== '') {
            if (mb_strlen($custom) > 50) {
                throw new LinePlanException("{$label}: the plan code can be at most 50 characters.");
            }
            if ($this->db->query('SELECT 1 FROM production_plans WHERE plan_number = ? FOR UPDATE', [$custom])->fetchColumn()) {
                throw new LinePlanException("Plan code {$custom} is already used.");
            }
            $number = $custom;
        } else {
            $number = $this->nextPlanNumber($order ? (string) $order['po_number'] : 'PLN-' . str_replace('-', '', $start));
        }
        $remarks = mb_substr(trim((string) ($s['remarks'] ?? '')), 0, 2000);
        $id = $this->db->insert('production_plans', [
            'plan_number' => $number,
            'po_id' => $poId ?: null,
            'line_id' => $lineId,
            'style_id' => $styleId,
            'remarks' => $remarks !== '' ? $remarks : null,
            'planned_date' => $start,
            'start_date' => $start,
            'end_date' => $end,
            'quantity' => $qty,
            'completed_quantity' => 0,
            'status' => 'planned',
            'created_by' => $userId ?: null,
        ]);
        AuditLog::record('line_plan_created', 'production_plan', $id, "Plan {$number}: {$qty} pcs of " . ($order ? $order['po_number'] : 'style ' . $styleId) . " on line {$lineId}, {$start} to {$end}");
        $this->lastCreatedId = $id;
        return $order ? $poId : null;
    }

    /**
     * One new plan (the Production Planning form, the "Add Order Strip" form).
     * Takes the same fields as a new board strip. Returns the plan id.
     */
    public function createOne(array $plan, int $userId): int
    {
        $plan['id'] = null;
        $this->save([$plan], $userId);
        return (int) $this->lastCreatedId;
    }

    /** @return int|false|null the plan's order id (null without one), false when nothing changed */
    private function update(int $id, array $s, int $userId): int|false|null
    {
        $p = $this->plan($id, true);
        $label = "Plan {$p['plan_number']}";
        if ($p['status'] === 'completed' || $p['status'] === 'cancelled') {
            throw new LinePlanException("{$label} is {$p['status']}: it cannot be changed.");
        }
        $lineId = (int) ($s['line_id'] ?? 0) === (int) $p['line_id'] ? (int) $p['line_id'] : $this->line($s['line_id'] ?? null, $label);
        [$start, $end] = $this->dates($s['start_date'] ?? null, $s['end_date'] ?? null, $label);
        $qty = $this->quantity($s['quantity'] ?? null, (int) ceil((float) $p['completed_quantity']), $label);

        $changes = [];
        if ($lineId !== (int) $p['line_id']) {
            $changes['line_id'] = $lineId;
        }
        if ($start !== $p['start_date']) {
            $changes['start_date'] = $start;
            $changes['planned_date'] = $start;
        }
        if ($end !== $p['end_date']) {
            $changes['end_date'] = $end;
        }
        if (abs($qty - (float) $p['quantity']) > 0.001) {
            $changes['quantity'] = $qty;
        }
        if (!$changes) {
            return false;
        }
        $this->db->update('production_plans', $changes, ['id' => $id]);
        AuditLog::record('line_plan_changed', 'production_plan', $id, "{$label}: line {$p['line_id']} {$p['start_date']} to {$p['end_date']} "
            . round((float) $p['quantity']) . " pcs -> line {$lineId} {$start} to {$end} {$qty} pcs");
        return $p['po_id'] !== null ? (int) $p['po_id'] : null;
    }

    private function checkOrderTotal(int $poId): void
    {
        $order = $this->order($poId);
        $planned = (float) $this->db->query(
            "SELECT COALESCE(SUM(quantity), 0) FROM production_plans WHERE po_id = ? AND status <> 'cancelled'",
            [$poId]
        )->fetchColumn();
        $tol = $this->tolerancePct();
        $limit = (int) floor((int) $order['order_qty'] * (1 + $tol / 100));
        if ($planned > $limit + 0.001) {
            throw new LinePlanException("Order {$order['po_number']} is for " . number_format((int) $order['order_qty'])
                . " pcs; its plans may book up to " . number_format($limit) . " ({$tol}% over) but would book " . number_format($planned) . '.');
        }
    }

    private function plan(int $id, bool $lock): array
    {
        $p = $this->db->query(
            "SELECT id, plan_number, po_id, line_id, status, quantity, completed_quantity,
                    COALESCE(start_date, planned_date) AS start_date, COALESCE(end_date, start_date, planned_date) AS end_date
               FROM production_plans WHERE id = ?" . ($lock ? ' FOR UPDATE' : ''),
            [$id]
        )->fetch(\PDO::FETCH_ASSOC);
        if (!$p) {
            throw new LinePlanException("Plan {$id} no longer exists: reload the board.");
        }
        return $p;
    }

    private function order(int $poId): array
    {
        $o = $this->db->query(
            "SELECT po_id, COALESCE(NULLIF(po_number, ''), order_number, CONCAT('PO-', po_id)) AS po_number, status, style_id,
                    COALESCE(NULLIF(quantity_ordered, 0), quantity, 0) AS order_qty
               FROM production_orders WHERE po_id = ? FOR UPDATE",
            [$poId]
        )->fetch(\PDO::FETCH_ASSOC);
        if (!$o) {
            throw new LinePlanException("Production order {$poId} does not exist.");
        }
        return $o;
    }

    private function line(mixed $lineId, string $label): int
    {
        $id = is_numeric($lineId) ? (int) $lineId : 0;
        $line = $id > 0 ? $this->db->query('SELECT line_name, status FROM production_lines WHERE production_line_id = ?', [$id])->fetch(\PDO::FETCH_ASSOC) : null;
        if (!$line) {
            throw new LinePlanException("{$label}: choose a sewing line.");
        }
        if ($line['status'] !== 'active') {
            throw new LinePlanException("{$label}: line {$line['line_name']} is not active.");
        }
        return $id;
    }

    /** @return array{string, string} */
    private function dates(mixed $start, mixed $end, string $label): array
    {
        $s = $this->date($start);
        $e = $this->date($end);
        if (!$s || !$e) {
            throw new LinePlanException("{$label}: enter a start and an end date.");
        }
        if ($e < $s) {
            throw new LinePlanException("{$label}: it ends ({$e}) before it starts ({$s}).");
        }
        if ($this->days($s, $e) > self::MAX_DAYS) {
            throw new LinePlanException("{$label}: a plan can run at most " . self::MAX_DAYS . ' days.');
        }
        return [$s, $e];
    }

    private function quantity(mixed $qty, int $min, string $label): int
    {
        if (!is_numeric($qty) || (float) $qty != floor((float) $qty) || (int) $qty <= 0) {
            throw new LinePlanException("{$label}: enter the pieces planned as a whole number above 0.");
        }
        if ((int) $qty < $min) {
            throw new LinePlanException("{$label}: {$min} pcs are already completed; the quantity cannot be lower.");
        }
        return (int) $qty;
    }

    private function date(mixed $v): ?string
    {
        if (!is_string($v)) {
            return null;
        }
        $d = \DateTime::createFromFormat('!Y-m-d', $v);
        return $d && $d->format('Y-m-d') === $v ? $v : null;
    }

    private function days(string $from, string $to): int
    {
        return (int) (new \DateTimeImmutable($from))->diff(new \DateTimeImmutable($to))->days + 1;
    }

    private function statusText(array $p): string
    {
        return (float) $p['completed_quantity'] > 0
            ? round((float) $p['completed_quantity']) . ' pcs completed'
            : str_replace('_', ' ', (string) $p['status']);
    }

    /**
     * A free plan number based on $base (the order number): $base itself,
     * else $base-2, $base-3, ... (plan_number is unique, and one order is
     * often planned on several lines).
     */
    private function nextPlanNumber(string $base): string
    {
        $base = mb_substr($base, 0, 44);
        $taken = $this->db->query(
            'SELECT plan_number FROM production_plans WHERE plan_number = ? OR plan_number LIKE ? FOR UPDATE',
            [$base, $base . '-%']
        )->fetchAll(\PDO::FETCH_COLUMN);
        if (!in_array($base, $taken, true)) {
            return $base;
        }
        $n = 2;
        while (in_array($base . '-' . $n, $taken, true)) {
            $n++;
        }
        return $base . '-' . $n;
    }

    /** Runs $work all or nothing; inside a caller's transaction, through a savepoint. */
    private function transaction(callable $work): mixed
    {
        if ($this->db->inTransaction()) {
            $this->db->query('SAVEPOINT line_plan');
            try {
                $r = $work();
                $this->db->query('RELEASE SAVEPOINT line_plan');
                return $r;
            } catch (\Throwable $e) {
                $this->db->query('ROLLBACK TO SAVEPOINT line_plan');
                throw $e;
            }
        }
        $this->db->beginTransaction();
        try {
            $r = $work();
            $this->db->commit();
            return $r;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
