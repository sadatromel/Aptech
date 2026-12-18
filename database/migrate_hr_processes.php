<?php

/**
 * Tables behind the HR payroll processes, which saved nothing:
 *
 *   hr_payroll_rules       the money rules the processes and payroll use
 *                          (defaults in App\Services\HR\HrRules; a row
 *                          overrides one)
 *   hr_process_runs        one run of a process for a month (and department);
 *                          re-processing reverses the earlier run
 *   hr_process_run_lines   what each employee (or cost center) gets in a run
 *
 * It also removes the made-up rows the HR register pages (/hr/showcase/...)
 * inserted into hr_extended_records on their first visit: a row is removed
 * only when its data is exactly one of those made-up rows.
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_hr_processes.php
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

if (!$tableExists('employees')) {
    echo "[hr] employees not present yet. Skipping.\n";
    return;
}

$tables = [
    'hr_payroll_rules' => "CREATE TABLE hr_payroll_rules (
        rule_key VARCHAR(60) NOT NULL,
        rule_value VARCHAR(120) NOT NULL,
        updated_by INT NULL,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (rule_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'hr_process_runs' => "CREATE TABLE hr_process_runs (
        run_id INT NOT NULL AUTO_INCREMENT,
        process_type VARCHAR(40) NOT NULL,
        period CHAR(7) NOT NULL COMMENT 'YYYY-MM (yearly runs: YYYY-12)',
        department_id INT NULL,
        params TEXT NULL,
        employee_count INT NOT NULL DEFAULT 0,
        total_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        status ENUM('processed','reversed') NOT NULL DEFAULT 'processed',
        remarks VARCHAR(255) NULL,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        reversed_by INT NULL,
        reversed_at DATETIME NULL,
        PRIMARY KEY (run_id),
        KEY idx_run_lookup (process_type, period, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'hr_process_run_lines' => "CREATE TABLE hr_process_run_lines (
        line_id INT NOT NULL AUTO_INCREMENT,
        run_id INT NOT NULL,
        employee_id INT NULL,
        cost_center_id INT NULL,
        basis DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'days, hours, nights ... the amount is based on',
        rate DECIMAL(12,2) NOT NULL DEFAULT 0,
        amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        note VARCHAR(255) NULL,
        PRIMARY KEY (line_id),
        KEY idx_line_run (run_id),
        KEY idx_line_employee (employee_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

foreach ($tables as $name => $ddl) {
    if (!$tableExists($name)) {
        $db->query($ddl);
        echo "[hr] Created {$name}.\n";
    }
}

// Made-up register rows: the HR dashboard controller holds them
if ($tableExists('hr_extended_records') && class_exists(\App\Controllers\HR\HRDashboardController::class)) {
    $mock = new \ReflectionMethod(\App\Controllers\HR\HRDashboardController::class, 'getMockData');
    $controller = (new \ReflectionClass(\App\Controllers\HR\HRDashboardController::class))->newInstanceWithoutConstructor();
    $removed = 0;
    $pairs = $db->query('SELECT DISTINCT section, page FROM hr_extended_records')->fetchAll(\PDO::FETCH_ASSOC);
    foreach ($pairs as $p) {
        $rows = $mock->invoke($controller, $p['section'], $p['page'])['rows'] ?? [];
        foreach ($rows as $row) {
            $removed += $db->query(
                'DELETE FROM hr_extended_records WHERE section = ? AND page = ? AND data = ?',
                [$p['section'], $p['page'], json_encode($row)]
            )->rowCount();
        }
    }
    if ($removed) {
        echo "[hr] Removed {$removed} made-up HR register row(s).\n";
    }
}

echo "[hr] HR process tables are up to date.\n";
