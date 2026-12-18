<?php
/**
 * Tables and columns the production tabs write to but the database lacks.
 *
 * Cutting: the lay sheet, execution, panel numbering, ticketing and cutting
 * QC forms insert into tables that were never created (and the cutting
 * pages list fabric rolls from a missing table); each form failed with an
 * SQL error and the lists after the first missing table stayed empty.
 * Columns follow the cutting controller's INSERT and SELECT statements.
 *
 * Washing: wash_batches predates the washing page, which stores the recipe,
 * machine and start time and moves batches through washing, extracting,
 * drying and QC; adds those columns and statuses.
 *
 * Packing: the carton register (Packing › Cartons, and Scan) keeps a
 * carton's style code, order number, verification result and scan date,
 * and knows no order id, style id, size or quantity; adds the columns and
 * lets those four be empty.
 *
 * Sewing: the hourly output log is kept in line_performance; adds the
 * recorded hour. Creates the tables for the sewing input, output, inline
 * QC, machine, operator and incentive records.
 *
 * Run from the command line: php database/migrate_production_tables.php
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

$tableExists = static function (string $table) use ($pdo): bool {
    $stmt = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $stmt->execute([$table]);
    return (bool) $stmt->fetchColumn();
};
$column = static function (string $table, string $col) use ($pdo): ?array {
    $stmt = $pdo->prepare(
        'SELECT column_type AS column_type, is_nullable AS is_nullable FROM information_schema.columns
          WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $stmt->execute([$table, $col]);
    return $stmt->fetch() ?: null;
};
$create = static function (string $table, string $ddl) use ($pdo, $tableExists): void {
    if ($tableExists($table)) {
        echo "  {$table}: exists\n";
        return;
    }
    $pdo->exec("CREATE TABLE `{$table}` ({$ddl}) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  {$table}: created\n";
};
$addColumns = static function (string $table, array $cols) use ($pdo, $column): void {
    foreach ($cols as $name => $def) {
        if ($column($table, $name)) {
            echo "  {$table}.{$name}: exists\n";
            continue;
        }
        $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$name}` {$def}");
        echo "  {$table}.{$name}: added\n";
    }
};
$makeNullable = static function (string $table, array $cols) use ($pdo, $column): void {
    foreach ($cols as $name) {
        $c = $column($table, $name);
        if (!$c) {
            echo "  {$table}.{$name}: missing, skipped\n";
        } elseif ($c['is_nullable'] === 'YES') {
            echo "  {$table}.{$name}: already optional\n";
        } else {
            $pdo->exec("ALTER TABLE `{$table}` MODIFY `{$name}` {$c['column_type']} NULL");
            echo "  {$table}.{$name}: now optional\n";
        }
    }
};
/** Adds $values to an enum column that lacks them, keeping its default */
$extendEnum = static function (string $table, string $col, array $values, string $default) use ($pdo, $column): void {
    $c = $column($table, $col);
    if (!$c || !str_starts_with($c['column_type'], 'enum(')) {
        echo "  {$table}.{$col}: not an enum column, skipped\n";
        return;
    }
    preg_match_all("/'((?:[^']|'')*)'/", $c['column_type'], $m);
    $current = array_map(static fn ($v) => str_replace("''", "'", $v), $m[1]);
    $missing = array_values(array_diff($values, $current));
    if (!$missing) {
        echo "  {$table}.{$col}: already allows " . implode(', ', $values) . "\n";
        return;
    }
    $list = implode(',', array_map(static fn ($v) => $pdo->quote($v), array_merge($current, $missing)));
    $pdo->exec("ALTER TABLE `{$table}` MODIFY `{$col}` ENUM({$list}) DEFAULT " . $pdo->quote($default));
    echo "  {$table}.{$col}: added " . implode(', ', $missing) . "\n";
};

foreach (['wash_batches', 'cartons', 'line_performance'] as $table) {
    if (!$tableExists($table)) {
        fwrite(STDERR, "Table {$table} does not exist. Nothing was changed.\n");
        exit(1);
    }
}

echo "Cutting:\n";
$create('lay_sheets', "
    lay_id           INT NOT NULL AUTO_INCREMENT,
    lay_number       VARCHAR(50) NOT NULL,
    plan_id          INT NULL,
    style_id         INT NULL,
    marker_id        INT NULL,
    cutting_room_id  INT NULL,
    total_plies      INT NOT NULL DEFAULT 0,
    fabric_width     DECIMAL(10,2) NOT NULL DEFAULT 0,
    lay_length       DECIMAL(10,2) NOT NULL DEFAULT 0,
    spreading_method VARCHAR(50) NULL,
    relaxation_hours INT NOT NULL DEFAULT 24,
    lay_date         DATE NULL,
    notes            TEXT NULL,
    status           VARCHAR(30) NOT NULL DEFAULT 'pending',
    created_by       INT NULL,
    created_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (lay_id), KEY idx_lay_plan (plan_id), KEY idx_lay_style (style_id)");
$create('cutting_executions', "
    execution_id     INT NOT NULL AUTO_INCREMENT,
    execution_number VARCHAR(50) NOT NULL,
    plan_id          INT NULL,
    style_id         INT NULL,
    cutting_room_id  INT NULL,
    operator_name    VARCHAR(100) NULL,
    cutting_date     DATE NULL,
    start_time       TIME NULL,
    end_time         TIME NULL,
    cut_quantity     INT NOT NULL DEFAULT 0,
    defect_quantity  INT NOT NULL DEFAULT 0,
    notes            TEXT NULL,
    status           VARCHAR(30) NOT NULL DEFAULT 'completed',
    created_by       INT NULL,
    created_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (execution_id), KEY idx_ce_plan (plan_id), KEY idx_ce_style (style_id)");
$create('panel_numbering', "
    numbering_id   INT NOT NULL AUTO_INCREMENT,
    bundle_id      INT NULL,
    style_id       INT NULL,
    size_name      VARCHAR(30) NULL,
    panel_count    INT NOT NULL DEFAULT 0,
    numbering_date DATE NULL,
    operator_name  VARCHAR(100) NULL,
    notes          TEXT NULL,
    status         VARCHAR(30) NOT NULL DEFAULT 'completed',
    created_by     INT NULL,
    created_at     TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (numbering_id), KEY idx_pn_bundle (bundle_id)");
$create('bundle_tickets', "
    ticket_id     INT NOT NULL AUTO_INCREMENT,
    bundle_id     INT NULL,
    style_id      INT NULL,
    size_name     VARCHAR(30) NULL,
    ticket_count  INT NOT NULL DEFAULT 0,
    ticket_type   VARCHAR(30) NULL,
    printed_date  DATE NULL,
    operator_name VARCHAR(100) NULL,
    notes         TEXT NULL,
    status        VARCHAR(30) NOT NULL DEFAULT 'printed',
    created_by    INT NULL,
    created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ticket_id), KEY idx_bt_bundle (bundle_id)");
$create('cutting_qc', "
    qc_id            INT NOT NULL AUTO_INCREMENT,
    plan_id          INT NULL,
    style_id         INT NULL,
    cutting_room_id  INT NULL,
    inspector_name   VARCHAR(100) NULL,
    inspection_date  DATE NULL,
    checked_quantity INT NOT NULL DEFAULT 0,
    defect_quantity  INT NOT NULL DEFAULT 0,
    defect_type      VARCHAR(100) NULL,
    result           VARCHAR(20) NOT NULL DEFAULT 'pass',
    notes            TEXT NULL,
    created_by       INT NULL,
    created_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (qc_id), KEY idx_cq_plan (plan_id)");
$create('fabric_rolls', "
    roll_id          INT NOT NULL AUTO_INCREMENT,
    roll_number      VARCHAR(60) NOT NULL,
    barcode          VARCHAR(100) NULL,
    style_id         INT NULL,
    cutting_room_id  INT NULL,
    length           DECIMAL(10,2) NULL,
    width            DECIMAL(10,2) NULL,
    weight           DECIMAL(10,2) NULL,
    shade            VARCHAR(30) NULL,
    relaxation_start DATETIME NULL,
    status           VARCHAR(30) NOT NULL DEFAULT 'received',
    created_by       INT NULL,
    created_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (roll_id), KEY idx_fr_style (style_id)");

echo "Washing:\n";
$addColumns('wash_batches', [
    'recipe_name' => 'VARCHAR(100) NULL AFTER wash_type',
    'machine_no' => 'VARCHAR(50) NULL AFTER total_quantity',
    'start_time' => 'TIME NULL AFTER wash_date',
]);
$extendEnum('wash_batches', 'status', ['washing', 'extracting', 'drying', 'qc_passed', 'qc_failed'], 'pending');

echo "Packing:\n";
$addColumns('cartons', [
    'style_code' => 'VARCHAR(50) NULL AFTER carton_number',
    'order_no' => 'VARCHAR(50) NULL AFTER style_code',
    'verification_status' => "VARCHAR(30) NULL DEFAULT 'passed'",
    'scanned_date' => 'DATE NULL',
]);
$makeNullable('cartons', ['order_id', 'style_id', 'size_name', 'quantity']);

echo "Sewing:\n";
$addColumns('line_performance', ['recorded_hour' => 'TIME NULL AFTER shift']);

// The sewing tabs' own records (input, output, inline QC, machines,
// operators, incentives), which had no tables: their forms saved nothing.
$create('sewing_inputs', "
    input_id       INT NOT NULL AUTO_INCREMENT,
    line_id        INT NOT NULL,
    style_id       INT NULL,
    order_id       INT NULL,
    bundle_count   INT NOT NULL,
    pcs_per_bundle INT NOT NULL,
    total_pcs      INT NOT NULL,
    input_date     DATE NOT NULL,
    input_time     TIME NULL,
    remarks        TEXT NULL,
    created_by     INT NULL,
    created_at     TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (input_id), KEY idx_si_line_date (line_id, input_date)");
$create('sewing_outputs', "
    output_id   INT NOT NULL AUTO_INCREMENT,
    line_id     INT NOT NULL,
    output_qty  INT NOT NULL,
    destination VARCHAR(30) NOT NULL,
    output_date DATE NOT NULL,
    created_by  INT NULL,
    created_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (output_id), KEY idx_so_line_date (line_id, output_date)");
// Outputs name their style and order, so work in progress can be told per style
$addColumns('sewing_outputs', ['style_id' => 'INT NULL AFTER line_id', 'order_id' => 'INT NULL AFTER style_id']);
$create('sewing_qc_checks', "
    qc_id           INT NOT NULL AUTO_INCREMENT,
    line_id         INT NOT NULL,
    defect_type     VARCHAR(50) NOT NULL,
    qty_inspected   INT NOT NULL,
    qty_defects     INT NOT NULL,
    severity        ENUM('minor','major','critical') NOT NULL DEFAULT 'minor',
    inspector_name  VARCHAR(100) NULL,
    inspection_date DATE NOT NULL,
    created_by      INT NULL,
    created_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (qc_id), KEY idx_sq_line_date (line_id, inspection_date)");
$create('sewing_machines', "
    machine_id     INT NOT NULL AUTO_INCREMENT,
    line_id        INT NOT NULL,
    machine_type   VARCHAR(60) NOT NULL,
    machine_model  VARCHAR(100) NULL,
    machine_status ENUM('operational','maintenance','breakdown') NOT NULL DEFAULT 'operational',
    notes          TEXT NULL,
    created_by     INT NULL,
    created_at     TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (machine_id), KEY idx_sm_line (line_id)");
$create('sewing_operators', "
    assignment_id INT NOT NULL AUTO_INCREMENT,
    line_id       INT NOT NULL,
    operator_name VARCHAR(100) NOT NULL,
    employee_code VARCHAR(50) NULL,
    operation     VARCHAR(60) NULL,
    skill_grade   ENUM('A','B','C') NOT NULL DEFAULT 'B',
    smv           DECIMAL(8,2) NULL,
    created_by    INT NULL,
    created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (assignment_id), KEY idx_sop_line (line_id)");
$create('sewing_incentives', "
    incentive_id      INT NOT NULL AUTO_INCREMENT,
    operator_name     VARCHAR(100) NOT NULL,
    month             CHAR(7) NOT NULL,
    incentive_type    ENUM('production','attendance','quality','efficiency') NOT NULL DEFAULT 'production',
    base_salary       DECIMAL(12,2) NULL,
    production_target INT NULL,
    actual_production INT NULL,
    incentive_amount  DECIMAL(12,2) NOT NULL DEFAULT 0,
    attendance_rate   DECIMAL(5,2) NULL,
    quality_rate      DECIMAL(5,2) NULL,
    efficiency_rate   DECIMAL(5,2) NULL,
    remarks           TEXT NULL,
    created_by        INT NULL,
    created_at        TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (incentive_id), KEY idx_sinc_month (month)");

echo "Done.\n";
