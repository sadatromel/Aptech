<?php
/**
 * The columns Commercial › Quotations saves and shows, and its line table.
 *
 * The quotation form saves a reference, attention, subject, terms, currency,
 * grand total and creator, and one line per style (style no., description,
 * quantity, unit price); quotations had none of those columns and
 * quotation_lines did not exist, so no quotation could be created.
 * (The validity date is the existing valid_until column.)
 *
 * Run from the command line: php database/migrate_quotations.php
 * Safe to run again: it only adds what is missing.
 */

if (PHP_SAPI !== 'cli') {
    exit("Run this from the command line.\n");
}

$config = require __DIR__ . '/../config/database.php';

$port = $config['port'] ?? 3306;
$dsn = "mysql:host={$config['host']};port={$port};dbname={$config['database']};charset=utf8mb4";
$pdo = new PDO($dsn, $config['username'], $config['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$hasTable = static function (string $table) use ($pdo): bool {
    $stmt = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $stmt->execute([$table]);
    return (bool) $stmt->fetchColumn();
};
$hasColumn = static function (string $table, string $column) use ($pdo): bool {
    $stmt = $pdo->prepare('SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
    $stmt->execute([$table, $column]);
    return (bool) $stmt->fetchColumn();
};

if (!$hasTable('quotations')) {
    fwrite(STDERR, "Table quotations does not exist. Nothing was changed.\n");
    exit(1);
}

echo "Quotations:\n";
$columns = [
    'reference_no' => 'VARCHAR(50) NULL AFTER valid_until',
    'attention_to' => 'VARCHAR(100) NULL AFTER reference_no',
    'subject' => 'VARCHAR(200) NULL AFTER attention_to',
    'terms_conditions' => 'TEXT NULL AFTER subject',
    'currency' => "VARCHAR(10) NOT NULL DEFAULT 'USD' AFTER terms_conditions",
    'grand_total' => 'DECIMAL(15,2) NULL AFTER total_amount',
    'created_by' => 'INT NULL AFTER status',
    'updated_by' => 'INT NULL AFTER created_by',
];
foreach ($columns as $name => $def) {
    if ($hasColumn('quotations', $name)) {
        echo "  quotations.{$name}: exists\n";
        continue;
    }
    $pdo->exec("ALTER TABLE quotations ADD COLUMN `{$name}` {$def}");
    echo "  quotations.{$name}: added\n";
}

if ($hasTable('quotation_lines')) {
    echo "  quotation_lines: exists\n";
} else {
    $pdo->exec("CREATE TABLE quotation_lines (
        line_id          INT NOT NULL AUTO_INCREMENT,
        quotation_id     INT NOT NULL,
        line_number      INT NOT NULL,
        style_no         VARCHAR(50) NOT NULL,
        description      VARCHAR(255) NULL,
        quantity         DECIMAL(12,2) NOT NULL,
        unit_price       DECIMAL(12,4) NOT NULL DEFAULT 0,
        discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
        discount_amount  DECIMAL(12,2) NOT NULL DEFAULT 0,
        delivery_date    DATE NULL,
        remarks          TEXT NULL,
        created_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (line_id),
        KEY idx_ql_quotation (quotation_id),
        CONSTRAINT fk_quotation_lines_quotation FOREIGN KEY (quotation_id) REFERENCES quotations (quotation_id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  quotation_lines: created\n";
}

echo "Done.\n";
