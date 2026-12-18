<?php
/**
 * Give vehicle_requisitions the columns the requisition form and list use.
 *
 * The form sends trip type, priority, vehicle type, origin and destination,
 * departure and return dates, seats, passengers and requirements, and the
 * list shows a requisition number; the table had none of these, so no
 * requisition could be saved. Approving one also failed: approved_at was
 * missing. This adds them (and who assigned the vehicle and completed the
 * trip, and when), renames the unused destination column to
 * destination_location (the name the form and list use), and allows the
 * status 'cancelled' (requisition_status lists it).
 *
 * Run from the command line: php database/migrate_vehicle_requisitions.php
 * Safe to run again: it only adds what is missing.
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

$columns = static function () use ($pdo): array {
    return $pdo->query(
        "SELECT column_name AS c, column_type AS t FROM information_schema.columns
          WHERE table_schema = DATABASE() AND table_name = 'vehicle_requisitions'"
    )->fetchAll(PDO::FETCH_KEY_PAIR);
};

$have = $columns();
if (!$have) {
    fwrite(STDERR, "Table vehicle_requisitions does not exist. Nothing was changed.\n");
    exit(1);
}

$changes = [];

// On its own first: the columns added below are placed after the new name
if (isset($have['destination']) && !isset($have['destination_location'])) {
    echo "  CHANGE COLUMN destination destination_location\n";
    $pdo->exec('ALTER TABLE vehicle_requisitions CHANGE COLUMN destination destination_location VARCHAR(200) NULL');
    $changes[] = 'rename';
    $have = $columns();
}
$alter = [];

// column => definition, in the order they should follow each other
$add = [
    'requisition_number'     => "VARCHAR(30) NULL AFTER requisition_id",
    'trip_type'              => "VARCHAR(20) NOT NULL DEFAULT 'official' AFTER purpose",
    'priority'               => "VARCHAR(10) NOT NULL DEFAULT 'medium' AFTER trip_type",
    'preferred_vehicle_type' => "VARCHAR(20) NOT NULL DEFAULT 'any' AFTER priority",
    'origin_location'        => "VARCHAR(200) NULL AFTER preferred_vehicle_type",
    'departure_date'         => "DATE NULL AFTER destination_location",
    'return_date'            => "DATE NULL AFTER departure_time",
    'required_seats'         => "INT NOT NULL DEFAULT 1 AFTER estimated_distance_km",
    'total_passengers'       => "INT NOT NULL DEFAULT 1 AFTER required_seats",
    'passenger_names'        => "TEXT NULL AFTER total_passengers",
    'special_requirements'   => "TEXT NULL AFTER passenger_names",
    'approved_at'            => "DATETIME NULL AFTER approved_by",
    // who assigned the vehicle, and who marked the trip completed, and when
    'vehicle_assigned_by'    => "INT NULL AFTER approved_at",
    'vehicle_assigned_at'    => "DATETIME NULL AFTER vehicle_assigned_by",
    'completed_by'           => "INT NULL AFTER vehicle_assigned_at",
    'completed_at'           => "DATETIME NULL AFTER completed_by",
];
foreach ($add as $column => $definition) {
    if (!isset($have[$column])) {
        $alter[] = "ADD COLUMN $column $definition";
    }
}

if (isset($have['status']) && !str_contains($have['status'], "'cancelled'")) {
    $alter[] = "MODIFY COLUMN status ENUM('pending','approved','rejected','completed','cancelled') DEFAULT 'pending'";
}

if ($alter) {
    foreach ($alter as $change) {
        echo "  $change\n";
    }
    $pdo->exec('ALTER TABLE vehicle_requisitions ' . implode(', ', $alter));
    $changes = array_merge($changes, $alter);
}

$hasIndex = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.statistics
      WHERE table_schema = DATABASE() AND table_name = 'vehicle_requisitions' AND index_name = 'requisition_number'"
)->fetchColumn();
if (!$hasIndex) {
    echo "  ADD UNIQUE KEY requisition_number\n";
    $pdo->exec('ALTER TABLE vehicle_requisitions ADD UNIQUE KEY requisition_number (requisition_number)');
    $changes[] = 'unique key';
}

echo $changes ? "Done.\n" : "vehicle_requisitions already has every column; nothing to do.\n";
