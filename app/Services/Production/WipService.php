<?php

declare(strict_types=1);

namespace App\Services\Production;

use Core\Database;

/**
 * Work in progress per style, from what each floor has recorded:
 *
 *   ordered            production orders (not cancelled)
 *   cut                cutting executions
 *   sewing_input       sewing inputs
 *   sewing_output      sewing outputs (those recorded with their style)
 *   washed             completed wash batches
 *   finishing_received finishing receipts
 *   packed             finishing packing
 *
 * and the balance waiting at each stage: cut but not yet input to sewing,
 * on the sewing lines (and washing), in finishing, packed.
 */
final class WipService
{
    public function __construct(private Database $db)
    {
    }

    /** One row per style with any order or floor activity, newest activity first. */
    public function byStyle(int $limit = 50): array
    {
        $has = fn (string $t, string $c) => (bool) $this->db->query(
            'SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
            [$t, $c]
        )->fetchColumn();

        $sources = [
            'ordered' => "SELECT style_id, SUM(COALESCE(quantity, quantity_ordered, 0)) q, MAX(COALESCE(updated_at, created_at)) at
                          FROM production_orders WHERE status NOT IN ('cancelled', 'Cancelled') GROUP BY style_id",
            'cut' => 'SELECT style_id, SUM(cut_quantity) q, MAX(cutting_date) at FROM cutting_executions GROUP BY style_id',
            'sewing_input' => 'SELECT style_id, SUM(total_pcs) q, MAX(input_date) at FROM sewing_inputs GROUP BY style_id',
            'washed' => 'SELECT style_id, SUM(COALESCE(completed_quantity, 0)) q, MAX(COALESCE(actual_completion_date, wash_date)) at FROM wash_batches GROUP BY style_id',
            'finishing_received' => 'SELECT s.style_id, SUM(f.qty_received) q, MAX(f.received_date) at FROM finishing_receive f JOIN styles s ON s.style_code = f.style_code GROUP BY s.style_id',
            'packed' => 'SELECT s.style_id, SUM(f.qty_packed) q, MAX(f.pack_date) at FROM finishing_packing f JOIN styles s ON s.style_code = f.style_code GROUP BY s.style_id',
        ];
        if ($has('sewing_outputs', 'style_id')) {
            $sources['sewing_output'] = 'SELECT style_id, SUM(output_qty) q, MAX(output_date) at FROM sewing_outputs WHERE style_id IS NOT NULL GROUP BY style_id';
        }

        $rows = [];
        foreach ($sources as $stage => $sql) {
            try {
                $result = $this->db->query($sql)->fetchAll(\PDO::FETCH_ASSOC);
            } catch (\Throwable) {
                continue; // a floor whose table is not set up yet
            }
            foreach ($result as $r) {
                if ($r['style_id'] === null) {
                    continue;
                }
                $id = (int) $r['style_id'];
                $rows[$id][$stage] = (float) $r['q'];
                $rows[$id]['last_activity'] = max($rows[$id]['last_activity'] ?? '', (string) $r['at']);
            }
        }
        if (!$rows) {
            return [];
        }

        $styles = [];
        foreach ($this->db->query(
            'SELECT s.style_id, s.style_code, s.style_name, b.buyer_name FROM styles s LEFT JOIN buyers b ON b.buyer_id = s.buyer_id WHERE s.style_id IN (' . implode(',', array_keys($rows)) . ')'
        )->fetchAll(\PDO::FETCH_ASSOC) as $s) {
            $styles[(int) $s['style_id']] = $s;
        }

        $out = [];
        foreach ($rows as $id => $r) {
            $q = fn (string $k) => (float) ($r[$k] ?? 0);
            $out[] = [
                'style_id' => $id,
                'style_code' => $styles[$id]['style_code'] ?? "#{$id}",
                'style_name' => $styles[$id]['style_name'] ?? '',
                'buyer_name' => $styles[$id]['buyer_name'] ?? '',
                'ordered' => $q('ordered'),
                'cut' => $q('cut'),
                'sewing_input' => $q('sewing_input'),
                'sewing_output' => isset($r['sewing_output']) ? $q('sewing_output') : null,
                'washed' => $q('washed'),
                'finishing_received' => $q('finishing_received'),
                'packed' => $q('packed'),
                // What waits at each stage (never below zero)
                'wip_cutting' => max(0, $q('cut') - $q('sewing_input')),
                'wip_sewing' => max(0, $q('sewing_input') - $q('finishing_received')),
                'wip_finishing' => max(0, $q('finishing_received') - $q('packed')),
                'balance_to_cut' => max(0, $q('ordered') - $q('cut')),
                'last_activity' => $r['last_activity'] ?? null,
            ];
        }
        usort($out, fn ($a, $b) => strcmp((string) $b['last_activity'], (string) $a['last_activity']));
        return array_slice($out, 0, $limit);
    }
}
