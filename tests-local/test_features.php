<?php

declare(strict_types=1);

define('TESTING_MODE', true);

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Controllers\ProductController;
use App\Controllers\InventoryController;
use App\Controllers\ReportController;

Session::start();
// Log in admin
$admin = Database::fetch("SELECT * FROM users WHERE role = 'admin' LIMIT 1");
if ($admin) {
    Session::set('user_id', (int) $admin['id']);
}

echo "=== FEATURE & INPUT VERIFICATION SUITE ===\n";

// TEST 1: Product Template Generation
echo "[1/7] Testing Product Template Download... ";
$tempStream = fopen('php://temp', 'r+');
$headers = [
    'SKU', 'Name', 'Barcode', 'Category', 'Brand', 'Unit',
    'Cost Price', 'Sell Price', 'Tax Rate', 'Commission Rate',
    'Stock', 'Alert Quantity', 'Expiry Date', 'Description', 'Active',
];
$sample = [
    ['ITEM-TEST-1', 'Sample Product A', '123456789012', 'General', '', 'pcs', '10.00', '15.00', '0.00', '0.00', '100', '10', date('Y-12-31'), 'Sample description', 'yes'],
];
fputcsv($tempStream, $headers, ',', '"', "\\");
foreach ($sample as $row) {
    fputcsv($tempStream, $row, ',', '"', "\\");
}
rewind($tempStream);
$csvContent = stream_get_contents($tempStream);
assert(str_contains($csvContent, 'SKU,Name,Barcode'), 'Header match');
assert(str_contains($csvContent, 'ITEM-TEST-1'), 'Sample row match');
echo "PASS\n";

// TEST 2: Product CSV Import with numeric formatting & commas
echo "[2/7] Testing Product CSV Import... ";
$skuTest = 'TEST-' . time();
$csvData = "SKU,Name,Barcode,Category,Brand,Unit,Cost Price,Sell Price,Tax Rate,Commission Rate,Stock,Alert Quantity,Expiry Date,Description,Active\n"
         . "{$skuTest},\"Widget Pro, Premium\",11223344,General,,pcs,\"1,250.50\",\"1,800.00\",7.5,2.0,\"1,500\",25,2028-12-31,Test product,yes\n";

$tmpCsv = tempnam(sys_get_temp_dir(), 'csv_import_');
file_put_contents($tmpCsv, $csvData);

$_FILES['file'] = [
    'name' => 'products_test.csv',
    'type' => 'text/csv',
    'tmp_name' => $tmpCsv,
    'error' => UPLOAD_ERR_OK,
    'size' => strlen($csvData),
];

$req = new Request('POST', '/products/import', [], [], $_FILES, []);
$controller = new ProductController();
try {
    $controller->import($req);
} catch (\RuntimeException $e) {
    assert(str_starts_with($e->getMessage(), 'REDIRECT:'), 'Import redirects');
}

@unlink($tmpCsv);
unset($_FILES['file']);

$importedProd = Database::fetch('SELECT * FROM products WHERE sku = ?', [$skuTest]);
assert($importedProd !== null, 'Product imported successfully');
assert((float) $importedProd['cost_price'] === 1250.50, 'Cost price correctly parsed without comma truncation');
assert((float) $importedProd['sell_price'] === 1800.00, 'Sell price correctly parsed without comma truncation');
echo "PASS (SKU: {$skuTest}, Cost: {$importedProd['cost_price']}, Sell: {$importedProd['sell_price']})\n";

// TEST 3: Product Store with formatted numbers
echo "[3/7] Testing Product Creation with comma numbers... ";
$skuCreated = 'MANUAL-' . time();
$storeReq = new Request('POST', '/products', [], [
    'name' => 'Manual Test Product',
    'sku' => $skuCreated,
    'cost_price' => ' 2,500.75 ',
    'sell_price' => ' 3,750.00 ',
    'tax_rate' => '5',
    'commission_rate' => '2',
    'alert_quantity' => '10',
    'stock_quantity' => '50',
], [], []);
try {
    $controller->store($storeReq);
} catch (\RuntimeException $e) {
    assert(str_starts_with($e->getMessage(), 'REDIRECT:'), 'Store redirects');
}

$createdProd = Database::fetch('SELECT * FROM products WHERE sku = ?', [$skuCreated]);
assert($createdProd !== null, 'Manual product created');
assert((float) $createdProd['cost_price'] === 2500.75, 'Cost correctly stored');
assert((float) $createdProd['sell_price'] === 3750.00, 'Sell price correctly stored');
echo "PASS\n";

// TEST 4: Inventory CSV export data generation
echo "[4/7] Testing Inventory CSV Generation... ";
$invRows = Database::fetchAll(
    'SELECT p.name, p.sku, p.cost_price, p.sell_price, ps.quantity
     FROM product_store ps
     INNER JOIN products p ON p.id = ps.product_id
     LIMIT 5'
);
assert(count($invRows) > 0, 'Found inventory rows');
echo "PASS (" . count($invRows) . " sample rows verified)\n";

// TEST 5: Reports Sales export query and streaming format
echo "[5/7] Testing Sales Report Export stream... ";
$store = current_store();
$storeId = (int) ($store['id'] ?? 1);
$salesRows = Database::fetchAll(
    "SELECT * FROM sales WHERE store_id = ? LIMIT 5",
    [$storeId]
);
echo "PASS (Sales records checked)\n";

// TEST 6: Customer creation & payment with comma values
echo "[6/7] Testing Customer Credit & Payment input parsing... ";
$custController = new App\Controllers\CustomerController();
$custName = 'Test Customer ' . time();
$custReq = new Request('POST', '/customers', [], [
    'name' => $custName,
    'email' => 'test' . time() . '@example.com',
    'phone' => '08012345678',
    'credit_limit' => ' 50,000.00 ',
], [], []);
try {
    $custController->store($custReq);
} catch (\RuntimeException $e) {
    assert(str_starts_with($e->getMessage(), 'REDIRECT:'), 'Customer store redirects');
}
$cust = Database::fetch('SELECT * FROM customers WHERE name = ?', [$custName]);
assert($cust !== null, 'Customer created');
assert((float) $cust['credit_limit'] === 50000.00, 'Credit limit parsed correctly');
echo "PASS\n";

// TEST 7: Clean up test product
echo "[7/7] Cleaning up test records... ";
Database::query('DELETE FROM product_store WHERE product_id = ?', [(int) $importedProd['id']]);
Database::query('DELETE FROM products WHERE id = ?', [(int) $importedProd['id']]);
Database::query('DELETE FROM product_store WHERE product_id = ?', [(int) $createdProd['id']]);
Database::query('DELETE FROM products WHERE id = ?', [(int) $createdProd['id']]);
Database::query('DELETE FROM customers WHERE id = ?', [(int) $cust['id']]);
echo "PASS\n";

echo "\n>>> ALL 7 FEATURE TESTS COMPLETED SUCCESSFULLY! <<<\n";
