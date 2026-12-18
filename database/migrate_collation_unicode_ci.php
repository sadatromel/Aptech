<?php

/**
 * One collation for the whole database: utf8mb4_unicode_ci.
 *
 * Tables were created over time under two collations (utf8mb4_unicode_ci and
 * MySQL 8's default utf8mb4_0900_ai_ci), so comparing or joining text
 * columns across them failed with "Illegal mix of collations" unless the
 * query named a collation. This converts every base table (and its text
 * columns) that is not on utf8mb4_unicode_ci, and sets the database default
 * so tables created later follow it.
 *
 * Safety:
 *   - only utf8mb4 tables are converted (the character set does not change,
 *     so no column or index grows); anything else is reported and left;
 *   - a table with a binary (_bin) column collation is left, so a deliberate
 *     case-sensitive column is not silently changed;
 *   - before converting a table, each unique key with text columns is
 *     checked for values that would become equal under utf8mb4_unicode_ci
 *     (it ignores trailing spaces, and weighs some characters differently);
 *     a table that would collide is left and its duplicates reported;
 *   - foreign key checks are off only while each table is converted.
 *
 * Idempotent: once converted, a run finds nothing to do. Take a backup first
 * on a database with real data.
 *   php database/migrate_collation_unicode_ci.php            convert
 *   php database/migrate_collation_unicode_ci.php --dry-run  report only
 */

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Core\Container;

$target = 'utf8mb4_unicode_ci';
$dryRun = in_array('--dry-run', $argv ?? [], true);
$pdo = Container::get(\PDO::class);
$q = static fn (string $sql, array $args = []): \PDOStatement => (function () use ($pdo, $sql, $args) {
    $st = $pdo->prepare($sql);
    $st->execute($args);
    return $st;
})();

$dbDefault = (string) $q('SELECT @@collation_database')->fetchColumn();
if ($dbDefault !== $target) {
    if ($dryRun) {
        echo "[collation] database default {$dbDefault}: would become {$target}\n";
    } else {
        $name = (string) $q('SELECT DATABASE()')->fetchColumn();
        $pdo->exec("ALTER DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE {$target}");
        echo "[collation] database default set to {$target}\n";
    }
}

// Base tables whose default or any text column is not on the target
$tables = $q(
    "SELECT t.table_name AS name, t.table_collation AS coll
       FROM information_schema.tables t
      WHERE t.table_schema = DATABASE() AND t.table_type = 'BASE TABLE'
        AND (t.table_collation != ? OR EXISTS (
             SELECT 1 FROM information_schema.columns c
              WHERE c.table_schema = t.table_schema AND c.table_name = t.table_name
                AND c.collation_name IS NOT NULL AND c.collation_name != ?))
      ORDER BY t.table_name",
    [$target, $target]
)->fetchAll(\PDO::FETCH_ASSOC);

if (!$tables) {
    echo "[collation] every table is on {$target}\n";
    return;
}

$converted = 0;
$left = [];
foreach ($tables as $t) {
    $name = $t['name'];
    $cols = $q(
        'SELECT column_name AS c, character_set_name AS cs, collation_name AS coll FROM information_schema.columns
          WHERE table_schema = DATABASE() AND table_name = ? AND collation_name IS NOT NULL',
        [$name]
    )->fetchAll(\PDO::FETCH_ASSOC);
    $otherCharset = array_filter($cols, fn ($c) => $c['cs'] !== 'utf8mb4');
    if (!str_starts_with((string) $t['coll'], 'utf8mb4_') || $otherCharset) {
        $left[$name] = 'not utf8mb4';
        continue;
    }
    if (array_filter($cols, fn ($c) => str_ends_with((string) $c['coll'], '_bin'))) {
        $left[$name] = 'has a binary (_bin) column collation';
        continue;
    }

    // Unique keys with text columns: would any values become equal?
    $textCols = array_column($cols, 'c');
    $keys = [];
    foreach ($q(
        "SELECT index_name AS i, column_name AS c FROM information_schema.statistics
          WHERE table_schema = DATABASE() AND table_name = ? AND non_unique = 0 ORDER BY index_name, seq_in_index",
        [$name]
    )->fetchAll(\PDO::FETCH_ASSOC) as $k) {
        $keys[$k['i']][] = $k['c'];
    }
    $clash = null;
    foreach ($keys as $index => $kcols) {
        if (!array_intersect($kcols, $textCols)) {
            continue;
        }
        $expr = implode(', ', array_map(fn ($c) => in_array($c, $textCols, true) ? "`{$c}` COLLATE {$target}" : "`{$c}`", $kcols));
        $dups = (int) $q("SELECT COUNT(*) FROM (SELECT 1 FROM `{$name}` GROUP BY {$expr} HAVING COUNT(*) > 1) d")->fetchColumn();
        if ($dups > 0) {
            $clash = "unique key {$index} (" . implode(', ', $kcols) . ") would have {$dups} duplicate value(s) under {$target}";
            break;
        }
    }
    if ($clash) {
        $left[$name] = $clash;
        continue;
    }

    if ($dryRun) {
        echo "[collation] {$name} ({$t['coll']}): would convert\n";
        $converted++;
        continue;
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    try {
        $pdo->exec("ALTER TABLE `{$name}` CONVERT TO CHARACTER SET utf8mb4 COLLATE {$target}");
        $converted++;
    } catch (\Throwable $e) {
        $left[$name] = 'conversion failed: ' . $e->getMessage();
    } finally {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}

echo '[collation] ' . ($dryRun ? 'would convert' : 'converted') . " {$converted} table(s) to {$target}\n";
foreach ($left as $name => $why) {
    echo "[collation] LEFT {$name}: {$why}\n";
}
