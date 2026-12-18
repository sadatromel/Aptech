<?php
/**
 * One document per number: a unique key on the document number columns that
 * had none.
 *
 * These numbers used to end in rand(100, 999), so two documents of one day
 * could share a number; they now come in sequence (App\Services\DocumentNumber)
 * and the unique key refuses a duplicate, whether generated or typed in.
 * A table that already holds a duplicate number is left without the key and
 * reported, so nothing is changed or lost: fix the duplicates and run again.
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_document_numbers.php
 */

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Core\Container;
use Core\Database;

$db = Container::get(Database::class);

$targets = [
    'export_documents' => 'document_number',
    'cutting_plans' => 'plan_number',
    'markers' => 'marker_number',
    'lay_sheets' => 'lay_number',
    'bundle_generation' => 'bundle_number',
    'cutting_executions' => 'execution_number',
    'packing_plans' => 'plan_number',
    'shipments' => 'shipment_no',
    'wash_batches' => 'batch_number',
];

$added = 0;
foreach ($targets as $table => $column) {
    $exists = (int) $db->query(
        'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
        [$table, $column]
    )->fetchColumn();
    if (!$exists) {
        echo "[document-numbers] {$table}.{$column} not present: skipped\n";
        continue;
    }
    $unique = (int) $db->query(
        "SELECT COUNT(*) FROM information_schema.statistics s
          WHERE s.table_schema = DATABASE() AND s.table_name = ? AND s.non_unique = 0
            AND s.column_name = ? AND s.seq_in_index = 1
            AND NOT EXISTS (SELECT 1 FROM information_schema.statistics x
                             WHERE x.table_schema = s.table_schema AND x.table_name = s.table_name
                               AND x.index_name = s.index_name AND x.seq_in_index = 2)",
        [$table, $column]
    )->fetchColumn();
    if ($unique) {
        continue;
    }
    $dups = $db->query(
        "SELECT `{$column}` AS v, COUNT(*) AS n FROM `{$table}` WHERE `{$column}` IS NOT NULL GROUP BY `{$column}` HAVING COUNT(*) > 1 LIMIT 5"
    )->fetchAll(\PDO::FETCH_ASSOC);
    if ($dups) {
        $list = implode(', ', array_map(fn ($d) => "'{$d['v']}' x{$d['n']}", $dups));
        echo "[document-numbers] {$table}.{$column} has duplicate numbers ({$list}): unique key not added\n";
        continue;
    }
    $db->query("ALTER TABLE `{$table}` ADD UNIQUE KEY `uq_{$table}_{$column}` (`{$column}`)");
    echo "[document-numbers] added unique key on {$table}.{$column}\n";
    $added++;
}

echo "[document-numbers] done ({$added} key(s) added)\n";
