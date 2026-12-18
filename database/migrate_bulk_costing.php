<?php
/**
 * Merchandising › Bulk Costing: numbers and the approval step.
 *
 * costing_sheets.costing_number was never filled in, and a sheet could not
 * be approved or rejected from the page. This adds:
 *   - approved_by / approved_at, rejected_by / rejected_at and
 *     rejection_reason on costing_sheets;
 *   - a number (BC<year>-<sequence>, by creation order) on every sheet
 *     without one, and a unique key on costing_number.
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_bulk_costing.php
 */

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Core\Container;
use Core\Database;

$db = Container::get(Database::class);

$tableExists = static fn (string $t): bool => (int) $db->query(
    'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
    [$t]
)->fetchColumn() > 0;
$columnExists = static fn (string $t, string $c): bool => (int) $db->query(
    'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
    [$t, $c]
)->fetchColumn() > 0;

if (!$tableExists('costing_sheets')) {
    echo "[bulk-costing] costing_sheets not present yet. Skipping.\n";
    return;
}

$columns = [
    ['approved_by', "ALTER TABLE costing_sheets ADD COLUMN approved_by INT NULL AFTER status"],
    ['approved_at', "ALTER TABLE costing_sheets ADD COLUMN approved_at DATETIME NULL AFTER approved_by"],
    ['rejected_by', "ALTER TABLE costing_sheets ADD COLUMN rejected_by INT NULL AFTER approved_at"],
    ['rejected_at', "ALTER TABLE costing_sheets ADD COLUMN rejected_at DATETIME NULL AFTER rejected_by"],
    ['rejection_reason', "ALTER TABLE costing_sheets ADD COLUMN rejection_reason VARCHAR(255) NULL AFTER rejected_at"],
];
foreach ($columns as [$col, $sql]) {
    if (!$columnExists('costing_sheets', $col)) {
        $db->query($sql);
        echo "[bulk-costing] added costing_sheets.{$col}\n";
    }
}

// Numbers for sheets without one: BC<year>-<sequence>, continuing each year's highest
$numbered = 0;
foreach ($db->query(
    "SELECT costing_id, YEAR(COALESCE(created_at, costing_date, NOW())) AS y FROM costing_sheets
      WHERE costing_number IS NULL OR costing_number = '' ORDER BY costing_id"
)->fetchAll(\PDO::FETCH_ASSOC) as $row) {
    $prefix = 'BC' . $row['y'] . '-';
    $last = (int) $db->query(
        'SELECT MAX(CAST(SUBSTRING(costing_number, ?) AS UNSIGNED)) FROM costing_sheets WHERE costing_number LIKE ?',
        [strlen($prefix) + 1, $prefix . '%']
    )->fetchColumn();
    $db->query('UPDATE costing_sheets SET costing_number = ? WHERE costing_id = ?', [$prefix . sprintf('%04d', $last + 1), $row['costing_id']]);
    $numbered++;
}
if ($numbered) {
    echo "[bulk-costing] numbered {$numbered} costing sheet(s)\n";
}

$hasUnique = (int) $db->query(
    "SELECT COUNT(*) FROM information_schema.statistics
      WHERE table_schema = DATABASE() AND table_name = 'costing_sheets' AND column_name = 'costing_number' AND non_unique = 0"
)->fetchColumn() > 0;
if (!$hasUnique) {
    $dups = (int) $db->query(
        'SELECT COUNT(*) FROM (SELECT costing_number FROM costing_sheets WHERE costing_number IS NOT NULL GROUP BY costing_number HAVING COUNT(*) > 1) d'
    )->fetchColumn();
    if ($dups) {
        echo "[bulk-costing] {$dups} costing number(s) are used twice: unique key not added; fix them and run again\n";
    } else {
        $db->query('ALTER TABLE costing_sheets ADD UNIQUE KEY uq_costing_number (costing_number)');
        echo "[bulk-costing] added unique key on costing_number\n";
    }
}

echo "[bulk-costing] done\n";
