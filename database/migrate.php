<?php
/**
 * Idempotent database migration for the enhanced Squid System.
 * Run once from the project root:  php database/migrate.php
 */

require_once __DIR__ . '/../db.php';

function column_exists(mysqli $conn, string $table, string $column): bool
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS c
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
    ");
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $exists = (int) $stmt->get_result()->fetch_assoc()['c'] > 0;
    $stmt->close();
    return $exists;
}

function index_exists(mysqli $conn, string $table, string $index): bool
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS c
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?
    ");
    $stmt->bind_param('ss', $table, $index);
    $stmt->execute();
    $exists = (int) $stmt->get_result()->fetch_assoc()['c'] > 0;
    $stmt->close();
    return $exists;
}

$steps = [];

if (!column_exists($conn, 'menu_items', 'description')) {
    $steps[] = "ALTER TABLE menu_items ADD COLUMN description VARCHAR(255) NULL AFTER dish_name";
}
if (!column_exists($conn, 'menu_items', 'is_available')) {
    $steps[] = "ALTER TABLE menu_items ADD COLUMN is_available TINYINT(1) NOT NULL DEFAULT 1 AFTER price";
}
if (!column_exists($conn, 'order_logs', 'served_by')) {
    $steps[] = "ALTER TABLE order_logs ADD COLUMN served_by VARCHAR(100) NULL AFTER total_amount";
}
if (!column_exists($conn, 'order_logs', 'note')) {
    $steps[] = "ALTER TABLE order_logs ADD COLUMN note VARCHAR(255) NULL AFTER served_by";
}
if (!index_exists($conn, 'stock_movements', 'idx_movements_created')) {
    $steps[] = "ALTER TABLE stock_movements ADD INDEX idx_movements_created (created_at)";
}
if (!index_exists($conn, 'order_logs', 'idx_orders_served')) {
    $steps[] = "ALTER TABLE order_logs ADD INDEX idx_orders_served (served_at)";
}

// Keep the inventory category list in sync with the app (Condiments is a separate category).
if (column_exists($conn, 'inventory', 'category')) {
    $catStmt = $conn->prepare("
        SELECT COLUMN_TYPE
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inventory' AND COLUMN_NAME = 'category'
        LIMIT 1
    ");
    $catStmt->execute();
    $catRow = $catStmt->get_result()->fetch_assoc();
    $catStmt->close();
    $columnType = (string) ($catRow['COLUMN_TYPE'] ?? '');
    if ($columnType !== '' && stripos($columnType, 'Condiments') === false) {
        $steps[] = "ALTER TABLE inventory MODIFY category ENUM('Fresh Catch','Kitchen Ingredients','Condiments','Beverages','Takeout & Packaging','Cooking Supplies') NOT NULL";
    }
}

// Allow fractional ingredient amounts (e.g. 0.50 kg squid per serving).
if (column_exists($conn, 'menu_ingredients', 'qty_needed')) {
    $typeStmt = $conn->prepare("
        SELECT DATA_TYPE
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'menu_ingredients' AND COLUMN_NAME = 'qty_needed'
        LIMIT 1
    ");
    $typeStmt->execute();
    $typeRow = $typeStmt->get_result()->fetch_assoc();
    $typeStmt->close();
    $dataType = strtolower((string) ($typeRow['DATA_TYPE'] ?? ''));
    if ($dataType !== '' && $dataType !== 'decimal') {
        $steps[] = "ALTER TABLE menu_ingredients MODIFY qty_needed DECIMAL(10,2) NOT NULL DEFAULT 1.00";
    }
}

if (!$steps) {
    echo "Database is already up to date.\n";
    exit(0);
}

foreach ($steps as $sql) {
    if ($conn->query($sql)) {
        echo "OK: {$sql}\n";
    } else {
        echo "FAILED: {$sql}\n  -> {$conn->error}\n";
    }
}

echo "Migration complete.\n";
