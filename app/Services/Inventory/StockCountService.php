<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Services\AuditLog;
use Core\Database;

/**
 * Physical stock counts:
 *
 *   schedule  snapshots what the system holds of every item in a store
 *   count     records what was found on the shelves
 *   post      turns the differences into pending stock adjustments (one for
 *             surpluses, one for shortages, reason "count difference")
 *
 * A pending adjustment changes nothing until it is approved under Inventory
 * Control; approve() then moves stock by each line's difference through the
 * StockLedger. A count is never applied twice: its lines remember the
 * adjustment they became.
 */
final class StockCountService
{
    public function __construct(private Database $db, private StockLedger $ledger)
    {
    }

    public function schedule(string $title, int $locationId, string $date, string $notes, int $userId): array
    {
        $title = trim($title);
        $loc = $this->db->query("SELECT location_id, location_name FROM store_locations WHERE location_id = ? AND status = 'active'", [$locationId])->fetch(\PDO::FETCH_ASSOC);
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        match (true) {
            $title === '' || mb_strlen($title) > 150 => throw new \DomainException('Enter a title of up to 150 characters.'),
            !$loc => throw new \DomainException('Choose the store to count.'),
            !$d || $d->format('Y-m-d') !== $date => throw new \DomainException('Enter the count date.'),
            (bool) $this->db->query("SELECT 1 FROM stock_counts WHERE location_id = ? AND status IN ('scheduled', 'counted')", [$locationId])->fetchColumn()
                => throw new \DomainException("{$loc['location_name']} already has a count in progress: finish or cancel it first."),
            default => null,
        };

        return $this->inTransaction(function () use ($title, $locationId, $date, $notes, $userId, $loc) {
            $last = (int) $this->db->query("SELECT MAX(CAST(SUBSTRING(count_no, 10) AS UNSIGNED)) FROM stock_counts WHERE count_no LIKE ?", ['PC-' . date('Y') . '-%'])->fetchColumn();
            $no = 'PC-' . date('Y') . '-' . sprintf('%04d', $last + 1);
            $id = $this->db->insert('stock_counts', [
                'count_no' => $no, 'title' => $title, 'location_id' => $locationId, 'count_date' => $date,
                'status' => 'scheduled', 'notes' => mb_substr(trim($notes), 0, 255) ?: null, 'created_by' => $userId ?: null,
            ]);
            // Every item the store holds, plus active items it holds none of
            // (so a found item can be counted)
            $this->db->query(
                "INSERT INTO stock_count_lines (count_id, item_id, system_qty, unit_cost)
                 SELECT ?, i.item_id, COALESCE(s.quantity_on_hand, 0), COALESCE(i.unit_price, 0)
                 FROM items i
                 LEFT JOIN stock s ON s.item_id = i.item_id AND s.location_id = ?
                 WHERE i.status = 'active' OR s.quantity_on_hand <> 0",
                [$id, $locationId]
            );
            $lines = (int) $this->db->query('SELECT COUNT(*) FROM stock_count_lines WHERE count_id = ?', [$id])->fetchColumn();
            AuditLog::record('schedule_count', 'stock_count', $id, "{$no} {$title} at {$loc['location_name']} ({$lines} items)");
            return ['id' => $id, 'number' => $no, 'lines' => $lines];
        });
    }

    /** The count with its lines and their differences. */
    public function get(int $countId): ?array
    {
        $count = $this->db->query(
            'SELECT c.*, sl.location_name, sl.location_code, u.username AS counted_by_name
             FROM stock_counts c
             LEFT JOIN store_locations sl ON sl.location_id = c.location_id
             LEFT JOIN users u ON u.user_id = c.counted_by
             WHERE c.count_id = ?',
            [$countId]
        )->fetch(\PDO::FETCH_ASSOC);
        if (!$count) {
            return null;
        }
        $count['lines'] = $this->db->query(
            'SELECT l.*, i.item_code, i.item_name, i.unit_of_measure,
                    l.counted_qty - l.system_qty AS difference,
                    (l.counted_qty - l.system_qty) * l.unit_cost AS difference_value
             FROM stock_count_lines l
             JOIN items i ON i.item_id = l.item_id
             WHERE l.count_id = ?
             ORDER BY i.item_code',
            [$countId]
        )->fetchAll(\PDO::FETCH_ASSOC);
        return $count;
    }

    /** Records counted quantities ([line_id => qty]); blanks stay uncounted. */
    public function record(int $countId, array $quantities, int $userId): int
    {
        $count = $this->get($countId);
        if (!$count || !in_array($count['status'], ['scheduled', 'counted'], true)) {
            throw new \DomainException('Only a scheduled or counted count can be changed.');
        }
        $saved = 0;
        $lineIds = array_column($count['lines'], 'line_id');
        foreach ($quantities as $lineId => $qty) {
            if (!in_array((int) $lineId, array_map('intval', $lineIds), true)) {
                continue;
            }
            if ($qty === '' || $qty === null) {
                $this->db->query('UPDATE stock_count_lines SET counted_qty = NULL WHERE line_id = ?', [(int) $lineId]);
                continue;
            }
            if (!is_numeric($qty) || (float) $qty < 0) {
                throw new \DomainException('Counted quantities must be numbers of zero or more.');
            }
            $this->db->query('UPDATE stock_count_lines SET counted_qty = ? WHERE line_id = ?', [round((float) $qty, 2), (int) $lineId]);
            $saved++;
        }
        $this->db->query("UPDATE stock_counts SET status = 'counted', counted_by = ?, counted_at = NOW() WHERE count_id = ?", [$userId ?: null, $countId]);
        AuditLog::record('record_count', 'stock_count', $countId, "{$count['count_no']}: {$saved} quantities recorded");
        return $saved;
    }

    /**
     * Turns the counted differences into pending adjustments. Every line must
     * be counted. Returns the adjustment numbers (none if nothing differs).
     */
    public function post(int $countId, int $userId): array
    {
        return $this->inTransaction(function () use ($countId, $userId) {
            $count = $this->db->query('SELECT * FROM stock_counts WHERE count_id = ? FOR UPDATE', [$countId])->fetch(\PDO::FETCH_ASSOC);
            if (!$count || $count['status'] !== 'counted') {
                throw new \DomainException('Record the counted quantities before posting the count.');
            }
            $full = $this->get($countId);
            $missing = array_filter($full['lines'], fn ($l) => $l['counted_qty'] === null);
            if ($missing) {
                throw new \DomainException(count($missing) . ' item(s) have no counted quantity yet (enter 0 for none found).');
            }

            $numbers = [];
            foreach (['positive' => fn ($l) => $l['difference'] > 0, 'negative' => fn ($l) => $l['difference'] < 0] as $type => $wanted) {
                $lines = array_filter($full['lines'], $wanted);
                if (!$lines) {
                    continue;
                }
                $no = $this->nextAdjustmentNo();
                $value = round(array_sum(array_map(fn ($l) => abs((float) $l['difference_value']), $lines)), 2);
                $adjId = $this->db->insert('stock_adjustments', [
                    'adjustment_no' => $no,
                    'location_id' => $count['location_id'],
                    'adjustment_date' => date('Y-m-d'),
                    'adjustment_type' => $type,
                    'reason' => 'count_difference',
                    'reference_no' => $count['count_no'],
                    'status' => 'pending',
                    'total_adjustment_value' => $value,
                    'remarks' => "Physical count {$count['count_no']} ({$count['title']}): " . ($type === 'positive' ? 'surplus' : 'shortage'),
                    'created_by' => $userId ?: null,
                ]);
                foreach ($lines as $l) {
                    $this->db->insert('stock_adjustment_lines', [
                        'adjustment_id' => $adjId,
                        'item_id' => $l['item_id'],
                        'quantity_before' => $l['system_qty'],
                        'quantity_after' => $l['counted_qty'],
                        'unit_cost_before' => $l['unit_cost'],
                        'unit_cost_after' => $l['unit_cost'],
                        'adjustment_value' => round(abs((float) $l['difference_value']), 2),
                        'remarks' => 'Counted ' . $l['counted_qty'] . ', system ' . $l['system_qty'],
                    ]);
                    $this->db->query('UPDATE stock_count_lines SET adjustment_id = ? WHERE line_id = ?', [$adjId, $l['line_id']]);
                }
                $numbers[] = $no;
            }
            $this->db->query("UPDATE stock_counts SET status = 'posted', posted_at = NOW() WHERE count_id = ?", [$countId]);
            AuditLog::record('post_count', 'stock_count', $countId, "{$count['count_no']} posted" . ($numbers ? ': ' . implode(', ', $numbers) . ' pending approval' : ': no differences'));
            return $numbers;
        });
    }

    public function cancel(int $countId): void
    {
        $done = $this->db->query("UPDATE stock_counts SET status = 'cancelled' WHERE count_id = ? AND status IN ('scheduled', 'counted')", [$countId])->rowCount();
        if (!$done) {
            throw new \DomainException('Only a count that is not yet posted can be cancelled.');
        }
        AuditLog::record('cancel_count', 'stock_count', $countId, 'Count cancelled');
    }

    /**
     * Approves a pending adjustment: each line's difference (after - before)
     * is moved into or out of the store now. Returns the number of lines.
     */
    public function approveAdjustment(int $adjustmentId, int $userId): int
    {
        return $this->inTransaction(function () use ($adjustmentId, $userId) {
            $adj = $this->db->query("SELECT * FROM stock_adjustments WHERE adjustment_id = ? FOR UPDATE", [$adjustmentId])->fetch(\PDO::FETCH_ASSOC);
            if (!$adj || $adj['status'] !== 'pending') {
                throw new \DomainException('Adjustment not found, or it is no longer pending.');
            }
            $lines = $this->db->query('SELECT * FROM stock_adjustment_lines WHERE adjustment_id = ?', [$adjustmentId])->fetchAll(\PDO::FETCH_ASSOC);
            $moved = 0;
            foreach ($lines as $l) {
                $delta = round((float) $l['quantity_after'] - (float) $l['quantity_before'], 2);
                if ($delta == 0.0) {
                    continue;
                }
                $this->ledger->move((int) $l['item_id'], (int) $adj['location_id'], $delta, 'adjustment', [
                    'reference_type' => 'adjustment', 'reference_id' => $adjustmentId, 'reference_no' => $adj['adjustment_no'],
                    'unit_cost' => (float) $l['unit_cost_after'], 'remarks' => 'Approved adjustment: ' . str_replace('_', ' ', $adj['reason']),
                ]);
                $moved++;
            }
            $this->db->query("UPDATE stock_adjustments SET status = 'approved', approved_by = ?, approved_date = NOW() WHERE adjustment_id = ?", [$userId ?: null, $adjustmentId]);
            AuditLog::record('approve_adjustment', 'stock_adjustment', $adjustmentId, "{$adj['adjustment_no']} approved: {$moved} line(s) applied to stock");
            return $moved;
        });
    }

    private function nextAdjustmentNo(): string
    {
        $prefix = 'ADJ-' . date('Y') . '-';
        $last = (int) $this->db->query(
            'SELECT MAX(CAST(SUBSTRING(adjustment_no, ?) AS UNSIGNED)) FROM stock_adjustments WHERE adjustment_no LIKE ?',
            [strlen($prefix) + 1, $prefix . '%']
        )->fetchColumn();
        return $prefix . sprintf('%05d', $last + 1);
    }

    private function inTransaction(callable $work): mixed
    {
        if ($this->db->inTransaction()) {
            return $work();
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
