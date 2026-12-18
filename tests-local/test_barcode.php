<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;
use App\Models\Product;
use App\Models\Store;

echo "=== BARCODE & SKU POS LOOKUP TEST ===\n";

Database::connect(
    config('db.host', '127.0.0.1'),
    config('db.port', '3306'),
    config('db.database', ''),
    config('db.username', 'root'),
    config('db.password', '')
);

$store = Store::default();
$suffix = time();
$barcodeVal = '73500538' . substr((string) $suffix, -5);
$skuVal = 'SKU-' . $suffix;

$prodId = Product::create([
    'name' => 'Barcode Test Product ' . $suffix,
    'slug' => 'barcode-test-' . $suffix,
    'sku' => $skuVal,
    'barcode' => $barcodeVal,
    'cost_price' => 100.00,
    'sell_price' => 150.00,
    'alert_quantity' => 5,
    'is_active' => 1,
]);

Database::pdo()->exec("INSERT INTO product_store (product_id, store_id, quantity, alert_quantity) VALUES ({$prodId}, {$store['id']}, 42, 5)");

// Test 1: Query by Barcode
$foundByBarcode = Database::fetch(
    'SELECT p.*, COALESCE(ps.quantity, 0) AS stock
     FROM products p
     LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
     WHERE p.is_active = 1 AND (p.barcode = ? OR p.sku = ?)
     LIMIT 1',
    [$store['id'], $barcodeVal, $barcodeVal]
);
if (!$foundByBarcode || (int) $foundByBarcode['id'] !== (int) $prodId || (int) $foundByBarcode['stock'] !== 42) {
    echo "FAILED: Query by Barcode did not return product with correct stock\n";
    exit(1);
}
echo "[1/4] Query by 13-digit Barcode found product with stock 42... PASS\n";

// Test 2: Query by SKU
$foundBySku = Database::fetch(
    'SELECT p.*, COALESCE(ps.quantity, 0) AS stock
     FROM products p
     LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
     WHERE p.is_active = 1 AND (p.barcode = ? OR p.sku = ?)
     LIMIT 1',
    [$store['id'], $skuVal, $skuVal]
);
if (!$foundBySku || (int) $foundBySku['id'] !== (int) $prodId) {
    echo "FAILED: Query by SKU did not return product\n";
    exit(1);
}
echo "[2/4] Query by SKU found matching product... PASS\n";

// Test 3: Inactive product guard
Product::update($prodId, ['is_active' => 0]);
$inactiveSearch = Database::fetch(
    'SELECT p.*, COALESCE(ps.quantity, 0) AS stock
     FROM products p
     LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
     WHERE p.is_active = 1 AND (p.barcode = ? OR p.sku = ?)
     LIMIT 1',
    [$store['id'], $barcodeVal, $barcodeVal]
);
if ($inactiveSearch !== null) {
    echo "FAILED: Inactive product should not be returned for barcode lookup\n";
    exit(1);
}
echo "[3/4] Inactive product blocked from POS barcode lookup... PASS\n";

// Test 4: Cleanup
Database::pdo()->exec("DELETE FROM product_store WHERE product_id = {$prodId}");
Database::pdo()->exec("DELETE FROM products WHERE id = {$prodId}");
echo "[4/4] Test cleanup completed... PASS\n";

echo ">>> ALL 4 BARCODE TESTS PASSED! <<<\n";
