<?php
/**
 * Warehouses that hold their own stock, a fabric roll inspection log, and
 * the statuses the purchase request and vendor pages use.
 *
 * 1. store_locations.warehouse_id: each store location belongs to a
 *    warehouse. Stock is kept per item and store location, so a form that
 *    picks a warehouse (GRN, material issue, opening balance, the Stock
 *    page) now uses that warehouse's own store. Existing stores are linked
 *    to the warehouse with the same name; a warehouse left without a store
 *    gets one (same name, its warehouse code as the store code). Stock rows
 *    take the warehouse of their store.
 *    Stock rows saved at another warehouse's store by the old code move to
 *    their own warehouse's store. Stock movement, transfer and adjustment
 *    quantities become DECIMAL(12,2) like stock on hand.
 * 2. fabric_roll_inspections: the 4-point inspection log on Inventory ›
 *    Production Store, which had no table.
 * 3. purchase_requests.status: adds 'rejected' (the page lets a rejected
 *    request be edited again).
 * 4. vendors.status: adds 'blacklisted'.
 *
 * Run from the command line: php database/migrate_warehouse_stores_and_statuses.php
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

$columnType = static function (string $table, string $column) use ($pdo): ?string {
    $stmt = $pdo->prepare(
        'SELECT column_type FROM information_schema.columns
          WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $stmt->execute([$table, $column]);
    $type = $stmt->fetchColumn();
    return $type === false ? null : (string) $type;
};

$tableExists = static function (string $table) use ($pdo): bool {
    $stmt = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $stmt->execute([$table]);
    return (bool) $stmt->fetchColumn();
};

/** Adds $values to an enum column that lacks them, keeping its default */
$extendEnum = static function (string $table, string $column, array $values, string $default) use ($pdo, $columnType): void {
    $type = $columnType($table, $column);
    if ($type === null || !str_starts_with($type, 'enum(')) {
        echo "  {$table}.{$column}: not an enum column, skipped\n";
        return;
    }
    preg_match_all("/'((?:[^']|'')*)'/", $type, $m);
    $current = array_map(static fn ($v) => str_replace("''", "'", $v), $m[1]);
    $missing = array_diff($values, $current);
    if (!$missing) {
        echo "  {$table}.{$column}: already allows " . implode(', ', $values) . "\n";
        return;
    }
    $all = array_merge($current, array_values($missing));
    $list = implode(',', array_map(static fn ($v) => $pdo->quote($v), $all));
    $pdo->exec("ALTER TABLE `{$table}` MODIFY `{$column}` ENUM({$list}) DEFAULT " . $pdo->quote($default));
    echo "  {$table}.{$column}: added " . implode(', ', $missing) . "\n";
};

foreach (['store_locations', 'warehouses', 'stock', 'purchase_requests', 'vendors'] as $table) {
    if (!$tableExists($table)) {
        fwrite(STDERR, "Table {$table} does not exist. Nothing was changed.\n");
        exit(1);
    }
}

// 1. Store locations belong to warehouses
echo "Store locations and warehouses:\n";
if ($columnType('store_locations', 'warehouse_id') === null) {
    $pdo->exec('ALTER TABLE store_locations ADD COLUMN warehouse_id INT NULL AFTER factory_id, ADD KEY idx_store_locations_warehouse (warehouse_id)');
    echo "  added store_locations.warehouse_id\n";
} else {
    echo "  store_locations.warehouse_id exists\n";
}

$linked = $pdo->exec(
    'UPDATE store_locations sl JOIN warehouses w ON sl.location_name = w.warehouse_name
        SET sl.warehouse_id = w.warehouse_id
      WHERE sl.warehouse_id IS NULL'
);
echo "  linked {$linked} store(s) to the warehouse with the same name\n";

$orphans = $pdo->query(
    'SELECT w.warehouse_id, w.warehouse_name, w.warehouse_code FROM warehouses w
      WHERE NOT EXISTS (SELECT 1 FROM store_locations sl WHERE sl.warehouse_id = w.warehouse_id)
      ORDER BY w.warehouse_id'
)->fetchAll();
$codeTaken = $pdo->prepare('SELECT 1 FROM store_locations WHERE location_code = ?');
$addStore = $pdo->prepare(
    "INSERT INTO store_locations (location_code, location_name, warehouse_id, location_type, status)
     VALUES (?, ?, ?, 'General', 'active')"
);
foreach ($orphans as $wh) {
    $base = trim((string) $wh['warehouse_code']) !== '' ? (string) $wh['warehouse_code'] : 'WH-' . $wh['warehouse_id'];
    $code = $base;
    for ($n = 2; ; $n++) {
        $codeTaken->execute([$code]);
        if (!$codeTaken->fetchColumn()) {
            break;
        }
        $code = $base . '-' . $n;
    }
    $addStore->execute([$code, $wh['warehouse_name'], $wh['warehouse_id']]);
    echo "  created store {$code} for warehouse {$wh['warehouse_name']}\n";
}

// Stock rows saved before stores belonged to warehouses: the old code kept
// every warehouse's stock at the first store location, with the warehouse
// the user chose on the row. A row whose store is not in that warehouse is
// that warehouse's stock: it moves to the warehouse's own store (joining
// the item's row there if it has one). Rows without a warehouse take their
// store's. Later rows always match, so this does nothing on a rerun.
$filled = $pdo->exec(
    'UPDATE stock s JOIN store_locations sl ON s.location_id = sl.location_id
        SET s.warehouse_id = sl.warehouse_id
      WHERE s.warehouse_id IS NULL AND sl.warehouse_id IS NOT NULL'
);
echo "  {$filled} stock row(s) without a warehouse given their store's\n";

$misplaced = $pdo->query(
    'SELECT s.stock_id, s.item_id, s.warehouse_id, s.quantity_on_hand
       FROM stock s JOIN store_locations sl ON s.location_id = sl.location_id
      WHERE s.warehouse_id IS NOT NULL AND (sl.warehouse_id IS NULL OR sl.warehouse_id <> s.warehouse_id)'
)->fetchAll();
$storeOf = $pdo->prepare("SELECT location_id FROM store_locations WHERE warehouse_id = ? ORDER BY status = 'active' DESC, location_id LIMIT 1");
$rowAt = $pdo->prepare('SELECT stock_id FROM stock WHERE item_id = ? AND location_id = ?');
$moveRow = $pdo->prepare('UPDATE stock SET location_id = ? WHERE stock_id = ?');
$addTo = $pdo->prepare('UPDATE stock SET quantity_on_hand = quantity_on_hand + ? WHERE stock_id = ?');
$drop = $pdo->prepare('DELETE FROM stock WHERE stock_id = ?');
$moved = 0;
foreach ($misplaced as $row) {
    $storeOf->execute([$row['warehouse_id']]);
    $target = $storeOf->fetchColumn();
    if (!$target) {
        echo "  stock row {$row['stock_id']}: warehouse {$row['warehouse_id']} has no store, left as it is\n";
        continue;
    }
    $pdo->beginTransaction();
    $rowAt->execute([$row['item_id'], $target]);
    $there = $rowAt->fetchColumn();
    if ($there) {
        $addTo->execute([$row['quantity_on_hand'], $there]);
        $drop->execute([$row['stock_id']]);
    } else {
        $moveRow->execute([$target, $row['stock_id']]);
    }
    $pdo->commit();
    $moved++;
}
echo "  {$moved} stock row(s) moved to their warehouse's store\n";

// 1b. Fractional quantities: stock on hand has two decimals (yards, kg), but
// the movement, transfer and adjustment logs kept whole numbers, so 10.4 kg
// was logged as 10
echo "Stock quantities:\n";
$decimal = [
    'stock_movements' => ['quantity' => 'DECIMAL(12,2) NOT NULL', 'balance_before' => "DECIMAL(12,2) DEFAULT '0.00'", 'balance_after' => "DECIMAL(12,2) DEFAULT '0.00'"],
    'stock_transfer_lines' => ['quantity_requested' => "DECIMAL(12,2) DEFAULT '0.00'", 'quantity_approved' => "DECIMAL(12,2) DEFAULT '0.00'", 'quantity_transferred' => "DECIMAL(12,2) DEFAULT '0.00'"],
    'stock_adjustment_lines' => ['quantity_before' => "DECIMAL(12,2) DEFAULT '0.00'", 'quantity_after' => "DECIMAL(12,2) DEFAULT '0.00'"],
];
foreach ($decimal as $table => $cols) {
    if (!$tableExists($table)) {
        echo "  {$table}: missing, skipped\n";
        continue;
    }
    $changes = [];
    foreach ($cols as $col => $def) {
        $type = $columnType($table, $col);
        if ($type !== null && !str_starts_with($type, 'decimal')) {
            $changes[] = "MODIFY `{$col}` {$def}";
        }
    }
    // the generated difference must hold decimals too
    if ($table === 'stock_adjustment_lines' && ($t = $columnType($table, 'quantity_adjusted')) !== null && !str_starts_with($t, 'decimal')) {
        $changes[] = 'MODIFY `quantity_adjusted` DECIMAL(12,2) GENERATED ALWAYS AS (`quantity_after` - `quantity_before`) STORED';
    }
    if ($changes) {
        $pdo->exec("ALTER TABLE `{$table}` " . implode(', ', $changes));
        echo "  {$table}: " . count($changes) . " column(s) now DECIMAL(12,2)\n";
    } else {
        echo "  {$table}: already decimal\n";
    }
}

// 2. Fabric roll inspections
echo "Fabric roll inspections:\n";
if ($tableExists('fabric_roll_inspections')) {
    echo "  table exists\n";
} else {
    $pdo->exec("CREATE TABLE fabric_roll_inspections (
        inspection_id        INT NOT NULL AUTO_INCREMENT,
        roll_no              VARCHAR(60) NOT NULL,
        item_id              INT NOT NULL,
        grn_id               INT NULL,
        length_yards         DECIMAL(10,2) NOT NULL,
        width_inches         DECIMAL(8,2) NOT NULL,
        defect_points        INT NOT NULL DEFAULT 0,
        points_per_100_sq_yd DECIMAL(8,2) NOT NULL,
        grade                CHAR(1) NOT NULL,
        result               ENUM('passed','failed') NOT NULL,
        remarks              TEXT NULL,
        inspected_by         INT NULL,
        inspection_date      DATE NOT NULL,
        created_at           TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (inspection_id),
        KEY idx_fri_item (item_id),
        KEY idx_fri_roll (roll_no),
        KEY idx_fri_date (inspection_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  created\n";
}

// 3 and 4. Statuses
echo "Statuses:\n";
$extendEnum('purchase_requests', 'status', ['rejected'], 'draft');
$extendEnum('vendors', 'status', ['blacklisted'], 'active');

echo "Done.\n";
