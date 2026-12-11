<?php
/**
 * Point bom_components.bom_id at boms (the BOM table the application uses)
 * instead of the older, unused bom table. Until this runs, no BOM component
 * can be saved: every new component fails the foreign key.
 *
 * Run from the command line: php database/migrate_bom_components_fk.php
 * Safe to run again; it stops without changing anything if a component
 * belongs to a BOM that is not in boms.
 */

if (PHP_SAPI !== 'cli') {
    exit("Run this from the command line.\n");
}

$config = require __DIR__ . '/../config/database.php';

$dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4";
$pdo = new PDO($dsn, $config['username'], $config['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$foreignKeys = $pdo->query(
    "SELECT constraint_name AS constraint_name, referenced_table_name AS referenced_table_name
       FROM information_schema.key_column_usage
      WHERE table_schema = DATABASE() AND table_name = 'bom_components'
        AND column_name = 'bom_id' AND referenced_table_name IS NOT NULL"
)->fetchAll();

if (count($foreignKeys) === 1 && $foreignKeys[0]['referenced_table_name'] === 'boms') {
    echo "bom_components.bom_id already references boms; nothing to do.\n";
    exit(0);
}

$orphans = (int) $pdo->query(
    'SELECT COUNT(*) FROM bom_components c LEFT JOIN boms b ON b.bom_id = c.bom_id WHERE b.bom_id IS NULL'
)->fetchColumn();
if ($orphans > 0) {
    fwrite(STDERR, "$orphans component(s) belong to a BOM that is not in boms. Nothing was changed.\n");
    exit(1);
}

foreach ($foreignKeys as $fk) {
    echo "Dropping {$fk['constraint_name']} (references {$fk['referenced_table_name']})...\n";
    $pdo->exec("ALTER TABLE bom_components DROP FOREIGN KEY `{$fk['constraint_name']}`");
}

echo "Adding bom_components_boms_fk (references boms)...\n";
$pdo->exec(
    'ALTER TABLE bom_components ADD CONSTRAINT bom_components_boms_fk
       FOREIGN KEY (bom_id) REFERENCES boms (bom_id) ON DELETE CASCADE'
);

echo "Done.\n";
