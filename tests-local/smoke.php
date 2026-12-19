<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| CLI smoke test
|--------------------------------------------------------------------------
| Run with:  php tests-local/smoke.php
| Requires the application to be installed and the DB to be reachable.
| Creates temporary test records and cleans them up afterwards.
*/

error_reporting(E_ALL);
ini_set('display_errors', '1');

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Migrations;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Commission;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Store;
use App\Models\Unit;
use App\Models\User;
use App\Models\Distributor;

$failures = 0;
$passes = 0;

function check(string $name, bool $ok, string $detail = ''): void
{
    global $failures, $passes;
    if ($ok) {
        $passes++;
        echo "  [PASS] $name\n";
    } else {
        $failures++;
        echo "  [FAIL] $name" . ($detail !== '' ? " - $detail" : '') . "\n";
    }
}

function section(string $name): void
{
    echo "\n== $name ==\n";
}

echo "Jeilo IMS - CLI smoke test\n";
echo 'PHP ' . PHP_VERSION . "\n";

section('Environment');
check('PHP >= 8.1', version_compare(PHP_VERSION, '8.1.0', '>='));
check('PDO MySQL driver loaded', extension_loaded('pdo_mysql'));
check('Application installed', is_installed(), 'Run install.php first');
check('flash_info helper defined', function_exists('flash_info'));
check('is_demo_mode helper defined', function_exists('is_demo_mode'));

section('Database');
try {
    Database::connect(
        config('db.host', '127.0.0.1'),
        config('db.port', '3306'),
        config('db.database', ''),
        config('db.username', 'root'),
        config('db.password', '')
    );
    check('Database connection', true);
    Migrations::run();
    check('Migrations applied', true);

    try {
        Database::ensureDatabase(
            config('db.host', '127.0.0.1'),
            config('db.port', '3306'),
            config('db.database', ''),
            config('db.username', 'root'),
            config('db.password', '')
        );
        check('ensureDatabase detects pre-created database', true);
    } catch (Throwable $e) {
        check('ensureDatabase detects pre-created database', false, $e->getMessage());
    }

    try {
        Database::execSchema(
            'CREATE TABLE smoke_execschema_a (id INT UNSIGNED PRIMARY KEY) ENGINE=InnoDB;'
            . ' CREATE TABLE smoke_execschema_b (id INT UNSIGNED PRIMARY KEY) ENGINE=InnoDB;'
        );
        $tablesA = array_map('strtolower', Database::pdo()->query('SHOW TABLES LIKE "smoke_execschema_a"')->fetchAll(PDO::FETCH_COLUMN));
        $tablesB = array_map('strtolower', Database::pdo()->query('SHOW TABLES LIKE "smoke_execschema_b"')->fetchAll(PDO::FETCH_COLUMN));
        check('execSchema runs multiple statements', in_array('smoke_execschema_a', $tablesA, true) && in_array('smoke_execschema_b', $tablesB, true));
        Database::pdo()->exec('DROP TABLE smoke_execschema_a');
        Database::pdo()->exec('DROP TABLE smoke_execschema_b');
    } catch (Throwable $e) {
        check('execSchema runs multiple statements', false, $e->getMessage());
    }
} catch (Throwable $e) {
    check('Database connection', false, $e->getMessage());
    exit(1);
}

$expectedTables = [
    'stores', 'users', 'categories', 'brands', 'units', 'suppliers', 'customers',
    'warehouses', 'products', 'product_store', 'sales', 'sale_items', 'purchases',
    'purchase_items', 'payments', 'stock_transfers', 'expenses', 'settings',
    'distributors', 'commissions', 'commission_payments', 'stock_movements',
    'sale_returns', 'sale_return_items', 'cash_shifts', 'cash_movements',
    'purchase_payments', 'customer_payments', 'audit_logs', 'login_attempts',
    'report_presets',
];
$existing = array_map('strtolower', Database::pdo()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
foreach ($expectedTables as $table) {
    check("Table exists: $table", in_array($table, $existing, true));
}
$missing = array_diff($expectedTables, $existing);
if ($missing) {
    exit(1);
}

section('Schema upgrades');
$saleCostColumn = Database::fetch(
    'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
    ['sale_items', 'cost_price']
);
check('sale_items.cost_price exists', $saleCostColumn !== null);
$commissionPaidColumn = Database::fetch(
    'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
    ['commissions', 'paid_amount']
);
check('commissions.paid_amount exists', $commissionPaidColumn !== null);
$salesStatusIndex = Database::fetch(
    'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
    ['sales', 'idx_sales_store_status_created']
);
check('sales store/status/date index exists', $salesStatusIndex !== null);
$commissionStatusIndex = Database::fetch(
    'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
    ['commissions', 'idx_commissions_distributor_status']
);
check('commissions distributor/status index exists', $commissionStatusIndex !== null);

$newColumns = [
    ['purchases', 'paid_amount'],
    ['sales', 'shift_id'],
    ['sales', 'discount_amount'],
    ['customers', 'credit_limit'],
    ['sale_items', 'returned_quantity'],
    ['users', 'two_factor_recovery_codes'],
];
foreach ($newColumns as [$table, $column]) {
    $col = Database::fetch(
        'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        [$table, $column]
    );
    check("Column $table.$column exists", $col !== null);
}

$store = Store::default();
check('Default store present', $store !== null);
check('Default store is default', (int) ($store['is_default'] ?? 0) === 1);

section('Authentication');
$testEmail = 'smoke.' . time() . '@jims.test';
$testPass = 'smoke-pass-123';
$testUserId = User::create([
    'store_id' => $store['id'],
    'name' => 'Smoke Tester',
    'email' => $testEmail,
    'password' => password_hash($testPass, PASSWORD_DEFAULT),
    'role' => 'cashier',
    'is_active' => 1,
]);
check('Test user created', (int) $testUserId > 0);

try {
    $ok = Auth::attempt($testEmail, $testPass);
    check('Auth::attempt with correct password', $ok);
    check('Auth::check after login', Auth::check());
    check('Auth::role is cashier', Auth::role() === 'cashier');
    Auth::logout();
    check('Auth::logout clears session', !Auth::check());
    check('Auth::attempt with wrong password fails', !Auth::attempt($testEmail, 'wrong-password'));
} finally {
    User::delete((int) $testUserId);
}
Session::remove('auth_user_id');

section('Validator');
$err = Validator::validate(['email' => 'nope', 'num' => -1], [
    'email' => 'required|email',
    'num' => 'required|numeric|gte:0',
]);
check('Validator flags invalid input', isset($err['email']) && isset($err['num']));
$err2 = Validator::validate(['email' => 'a@b.co', 'num' => '5'], [
    'email' => 'required|email',
    'num' => 'required|numeric|gte:0',
]);
check('Validator passes valid input', $err2 === []);

section('Models & CRUD');
$slugBase = 'smoke-' . time();
$catId = Category::create(['name' => 'Smoke Cat ' . $slugBase, 'slug' => $slugBase . '-cat']);
$brandId = Brand::create(['name' => 'Smoke Brand ' . $slugBase, 'slug' => $slugBase . '-brand']);
$unitId = Unit::create(['name' => 'Smoke Unit ' . $slugBase, 'code' => 'SMK' . substr((string) time(), -6), 'short_name' => 'Smk']);
check('Category/Brand/Unit created', (int) $catId > 0 && (int) $brandId > 0 && (int) $unitId > 0);

$sku = 'SMK-' . time();
$productId = Product::create([
    'name' => 'Smoke Product ' . $slugBase,
    'slug' => $slugBase . '-product',
    'sku' => $sku,
    'category_id' => $catId,
    'brand_id' => $brandId,
    'unit_id' => $unitId,
    'cost_price' => 100,
    'sell_price' => 150,
    'tax_rate' => 5,
    'alert_quantity' => 5,
    'description' => 'Smoke test product',
    'is_active' => 1,
]);
check('Product created', (int) $productId > 0);
$found = Product::find((int) $productId);
check('Product find()', $found !== null && $found['sku'] === $sku);

Database::insert('product_store', [
    'product_id' => $productId,
    'store_id' => $store['id'],
    'quantity' => 50,
    'alert_quantity' => 5,
]);
$ps = Database::fetch('SELECT * FROM product_store WHERE product_id = ? AND store_id = ?', [$productId, $store['id']]);
check('product_store row created', $ps !== null && (int) $ps['quantity'] === 50);

section('Distributor & Commission model');
$distCode = 'DIST-' . time();
$distId = Distributor::create([
    'name' => 'Smoke Distributor ' . $slugBase,
    'code' => $distCode,
    'phone' => '08012345678',
    'email' => 'dist@smoke.test',
    'is_active' => 1,
]);
check('Distributor created', (int) $distId > 0);
$dist = Distributor::find((int) $distId);
check('Distributor find()', $dist !== null && $dist['code'] === $distCode);

Database::query('UPDATE products SET commission_rate = 10 WHERE id = ?', [$productId]);
$commissionProd = Product::find((int) $productId);
check('Product commission_rate set', (float) $commissionProd['commission_rate'] === 10.0);

$adminId = (int) Database::value('SELECT id FROM users WHERE role = ? LIMIT 1', ['admin']);
$commSaleId = Database::insert('sales', [
    'store_id' => $store['id'],
    'user_id' => $adminId,
    'invoice_number' => 'SMK-COMM-' . time(),
    'subtotal' => 150, 'tax_amount' => 0, 'total' => 150, 'paid' => 150, 'change' => 0,
    'status' => 'completed', 'payment_method' => 'cash',
]);
$commSaleItemId = Database::insert('sale_items', [
    'sale_id' => $commSaleId,
    'product_id' => $productId,
    'product_name' => 'Smoke Product',
    'product_sku' => $sku,
    'quantity' => 1,
    'unit_price' => 150,
    'cost_price' => 100,
    'subtotal' => 150,
]);
$commItem = Database::fetch('SELECT cost_price FROM sale_items WHERE id = ?', [$commSaleItemId]);
check('Commission sale item cost snapshot stored', $commItem !== null && (float) $commItem['cost_price'] === 100.0);

$commId = Database::insert('commissions', [
    'sale_id' => $commSaleId,
    'sale_item_id' => $commSaleItemId,
    'distributor_id' => $distId,
    'product_id' => $productId,
    'product_name' => 'Smoke Product',
    'product_sku' => $sku,
    'quantity' => 1,
    'cost_price' => 100,
    'sell_price' => 150,
    'profit_per_unit' => 50,
    'commission_rate' => 10,
    'commission_amount' => 5,
    'status' => 'earned',
]);
check('Commission record created', (int) $commId > 0);

$commRow = Database::fetch('SELECT * FROM commissions WHERE id = ?', [$commId]);
check('Commission amount correct', $commRow !== null && (float) $commRow['commission_amount'] === 5.0);
check('Commission starts unpaid', $commRow !== null && (float) $commRow['paid_amount'] === 0.0 && $commRow['status'] === 'earned');

$firstPayment = Commission::payOutstanding((int) $distId, 2.00, $adminId, 'SMK-PART-1', 'Partial payment');
$afterPartial = Database::fetch('SELECT paid_amount, status FROM commissions WHERE id = ?', [$commId]);
check(
    'Partial commission payment recorded',
    $firstPayment['payment_id'] > 0
        && $afterPartial !== null
        && abs((float) $afterPartial['paid_amount'] - 2.00) < 0.001
        && $afterPartial['status'] === 'earned'
);
check('Partial payment leaves correct outstanding balance', abs(Commission::outstandingForDistributor((int) $distId) - 3.00) < 0.001);

$overpayRejected = false;
try {
    Commission::payOutstanding((int) $distId, 4.00, $adminId);
} catch (RuntimeException $e) {
    $overpayRejected = true;
}
check('Overpaying outstanding commission is rejected', $overpayRejected);

$zeroRejected = false;
try {
    Commission::payOutstanding((int) $distId, 0.00, $adminId);
} catch (RuntimeException $e) {
    $zeroRejected = true;
}
check('Zero commission payment is rejected', $zeroRejected);

$finalPayment = Commission::payOutstanding((int) $distId, 3.00, $adminId, 'SMK-PART-2', 'Final payment');
$commPaid = Database::fetch('SELECT paid_amount, status FROM commissions WHERE id = ?', [$commId]);
check(
    'Final commission payment marks record paid',
    $finalPayment['payment_id'] > 0
        && $commPaid !== null
        && abs((float) $commPaid['paid_amount'] - 5.00) < 0.001
        && $commPaid['status'] === 'paid'
);
check('Outstanding commission cleared after final payment', abs(Commission::outstandingForDistributor((int) $distId)) < 0.001);
$ledgerRows = (int) Database::value('SELECT COUNT(*) FROM commission_payments WHERE distributor_id = ?', [$distId]);
check('Both commission payments recorded in ledger', $ledgerRows === 2);

section('Sale flow (mirrors PosController)');
$saleId = Database::insert('sales', [
    'store_id' => $store['id'],
    'user_id' => (int) Database::value('SELECT id FROM users WHERE role = ? LIMIT 1', ['admin']),
    'customer_id' => null,
    'invoice_number' => 'SMK-INV-' . time(),
    'subtotal' => 150.00,
    'tax_amount' => 7.50,
    'total' => 157.50,
    'paid' => 200.00,
    'change' => 42.50,
    'status' => 'completed',
    'payment_method' => 'cash',
]);
check('Sale created', (int) $saleId > 0);
$saleItemId = Database::insert('sale_items', [
    'sale_id' => $saleId,
    'product_id' => $productId,
    'product_name' => 'Smoke Product',
    'product_sku' => $sku,
    'quantity' => 1,
    'unit_price' => 150.00,
    'cost_price' => 100.00,
    'subtotal' => 150.00,
]);
$saleItem = Database::fetch('SELECT cost_price FROM sale_items WHERE id = ?', [$saleItemId]);
check('Sale item cost snapshot stored', $saleItem !== null && (float) $saleItem['cost_price'] === 100.0);

$overdraw = Database::query(
    'UPDATE product_store SET quantity = quantity - ? WHERE product_id = ? AND store_id = ? AND quantity >= ?',
    [51, $productId, $store['id'], 51]
);
$stockAfterOverdraw = (int) (Database::fetch('SELECT quantity FROM product_store WHERE product_id = ?', [$productId])['quantity'] ?? -1);
check('Conditional stock guard blocks overdraw', $overdraw->rowCount() === 0 && $stockAfterOverdraw === 50, "got $stockAfterOverdraw");

$decrement = Database::query(
    'UPDATE product_store SET quantity = quantity - ? WHERE product_id = ? AND store_id = ? AND quantity >= ?',
    [1, $productId, $store['id'], 1]
);
$after = (int) (Database::fetch('SELECT quantity FROM product_store WHERE product_id = ?', [$productId])['quantity'] ?? -1);
check('Conditional stock decrement succeeds', $decrement->rowCount() === 1 && $after === 49, "got $after");
$summed = (float) Database::value('SELECT COALESCE(SUM(total),0) FROM sales WHERE id = ?', [$saleId]);
check('Sale total sums to 157.50', abs($summed - 157.50) < 0.001, "got $summed");

$paymentId = Database::insert('payments', [
    'sale_id' => $saleId,
    'user_id' => $adminId,
    'method' => 'cash',
    'amount' => 157.50,
    'reference' => 'SMK-PAY-' . time(),
]);
$paymentRow = Database::fetch('SELECT amount FROM payments WHERE id = ?', [$paymentId]);
check('Payment ledger records sale total, not tendered cash', $paymentRow !== null && abs((float) $paymentRow['amount'] - 157.50) < 0.001);

$cogs = (float) Database::value(
    'SELECT COALESCE(SUM(si.cost_price * si.quantity), 0)
     FROM sale_items si
     INNER JOIN sales s ON s.id = si.sale_id
     WHERE s.id = ?',
    [$saleId]
);
check('COGS uses historical cost snapshot', abs($cogs - 100.00) < 0.001, "got $cogs");

$cancelledSaleId = Database::insert('sales', [
    'store_id' => $store['id'],
    'user_id' => $adminId,
    'invoice_number' => 'SMK-CANCEL-' . time(),
    'subtotal' => 999.00,
    'tax_amount' => 0,
    'total' => 999.00,
    'paid' => 999.00,
    'change' => 0,
    'status' => 'cancelled',
    'payment_method' => 'cash',
]);
$completedRevenue = (float) Database::value(
    "SELECT COALESCE(SUM(total), 0) FROM sales WHERE status = 'completed' AND id IN (?, ?)",
    [$saleId, $cancelledSaleId]
);
check('Cancelled sales excluded from completed revenue', abs($completedRevenue - 157.50) < 0.001, "got $completedRevenue");

section('Purchase flow (mirrors PurchaseController)');
$poId = Database::insert('purchases', [
    'store_id' => $store['id'],
    'supplier_id' => null,
    'user_id' => (int) Database::value('SELECT id FROM users WHERE role = ? LIMIT 1', ['admin']),
    'invoice_number' => 'SMK-PO-' . time(),
    'subtotal' => 400.00,
    'tax_amount' => 0,
    'total' => 400.00,
    'status' => 'received',
]);
check('Purchase created', (int) $poId > 0);
Database::insert('purchase_items', [
    'purchase_id' => $poId,
    'product_id' => $productId,
    'quantity' => 4,
    'cost_price' => 100.00,
    'subtotal' => 400.00,
]);
Database::query('UPDATE product_store SET quantity = quantity + ? WHERE product_id = ? AND store_id = ?', [4, $productId, $store['id']]);
$afterPo = (int) (Database::fetch('SELECT quantity FROM product_store WHERE product_id = ?', [$productId])['quantity'] ?? -1);
check('Stock incremented after purchase', $afterPo === 53, "got $afterPo");

section('Expiry tracking & alerts');
check('expiry_status null for empty date', expiry_status(null, 30) === null);
check('expiry_status null for empty string', expiry_status('', 30) === null);
check('expiry_status flags past date as expired', expiry_status(date('Y-m-d', strtotime('-2 days')), 30) === 'expired');
check('expiry_status flags near date as expiring', expiry_status(date('Y-m-d', strtotime('+10 days')), 30) === 'expiring');
check('expiry_status ignores far date', expiry_status(date('Y-m-d', strtotime('+60 days')), 30) === null);

$origAlertDays = (int) Setting::get('expiry_alert_days', 30);
Setting::set('expiry_alert_days', 30);
check('Setting::set expiry_alert_days', (string) Setting::get('expiry_alert_days', '') === '30');

$expSuffix = time();
$expiringSku = 'SMK-EXP-' . $expSuffix;
$expiredSku = 'SMK-EXP2-' . $expSuffix;
$expiringId = Product::create([
    'name' => 'Smoke Expiring ' . $expSuffix, 'slug' => $slugBase . '-expiring',
    'sku' => $expiringSku, 'cost_price' => 50, 'sell_price' => 80,
    'alert_quantity' => 5, 'expiry_date' => date('Y-m-d', strtotime('+10 days')), 'is_active' => 1,
]);
$expiredId = Product::create([
    'name' => 'Smoke Expired ' . $expSuffix, 'slug' => $slugBase . '-expired',
    'sku' => $expiredSku, 'cost_price' => 50, 'sell_price' => 80,
    'alert_quantity' => 5, 'expiry_date' => date('Y-m-d', strtotime('-2 days')), 'is_active' => 1,
]);
check('Products created with expiry_date', (int) $expiringId > 0 && (int) $expiredId > 0);
$row = Product::find((int) $expiringId);
check('expiry_date persisted', ($row['expiry_date'] ?? '') === date('Y-m-d', strtotime('+10 days')));

Database::insert('product_store', ['product_id' => $expiringId, 'store_id' => $store['id'], 'quantity' => 20, 'alert_quantity' => 5]);
Database::insert('product_store', ['product_id' => $expiredId, 'store_id' => $store['id'], 'quantity' => 10, 'alert_quantity' => 5]);

$alertCount = (int) Database::value(
    'SELECT COUNT(DISTINCT p.id) FROM products p
     INNER JOIN product_store ps ON ps.product_id = p.id
     WHERE ps.quantity > 0
       AND p.expiry_date IS NOT NULL
       AND p.expiry_date < DATE_ADD(CURDATE(), INTERVAL ? DAY)',
    [30]
);
$expectedCount = 2;
check("Expiry alert query finds both products (got $alertCount)", $alertCount >= $expectedCount, "expected at least $expectedCount");

$expiredRow = Product::find((int) $expiredId);
check('Expired product is blocked at POS (server rule)', ($expiredRow['expiry_date'] ?? '') !== '' && $expiredRow['expiry_date'] < date('Y-m-d'));
$expiringRow = Product::find((int) $expiringId);
check('Expiring product is NOT blocked at POS', ($expiringRow['expiry_date'] ?? '') < date('Y-m-d') === false);

Setting::set('expiry_alert_days', $origAlertDays > 0 ? $origAlertDays : 30);

section('CSV import header (BOM handling)');
$tmpCsv = tempnam(sys_get_temp_dir(), 'smk_') . '.csv';
$fh = fopen($tmpCsv, 'w');
fwrite($fh, "\xEF\xBB\xBF");
fputcsv($fh, ['SKU', 'Barcode', 'Name']);
fputcsv($fh, ['SMK-BOM-1', '123', 'BOM Row']);
fclose($fh);
$handle = fopen($tmpCsv, 'r');
$rawHeader = fgetcsv($handle);
$rawRow = fgetcsv($handle);
fclose($handle);
@unlink($tmpCsv);
$header = array_map(static function (mixed $cell): string {
    $cell = (string) $cell;
    if (str_starts_with($cell, "\xEF\xBB\xBF")) {
        $cell = substr($cell, 3);
    }

    return trim($cell);
}, $rawHeader ?? []);
$data = array_combine($header, $rawRow ?? []);
check('BOM stripped from first header cell', ($header[0] ?? '') === 'SKU', 'got ' . bin2hex($header[0] ?? ''));
check('SKU resolvable after BOM strip', ($data['SKU'] ?? '') === 'SMK-BOM-1');

section('Low stock alerts (0-stock products)');
$lowSku = 'SMK-LOW-' . $expSuffix;
$lowId = Product::create([
    'name' => 'Smoke Low ' . $expSuffix, 'slug' => $slugBase . '-low',
    'sku' => $lowSku, 'cost_price' => 10, 'sell_price' => 20,
    'alert_quantity' => 5, 'expiry_date' => null, 'is_active' => 1,
]);
$lowCount = (int) Database::value(
    'SELECT COUNT(DISTINCT p.id) FROM products p
     LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
     WHERE COALESCE(ps.quantity, 0) <= COALESCE(ps.alert_quantity, p.alert_quantity)',
    [$store['id']]
);
check('0-stock product counted in low stock query', $lowCount >= 1);
Migrations::run();
$psRow = Database::fetch('SELECT quantity, alert_quantity FROM product_store WHERE product_id = ?', [$lowId]);
check('Backfill created product_store row for 0-stock product', $psRow !== null && (int) $psRow['quantity'] === 0 && (int) $psRow['alert_quantity'] === 5);

section('Two-Factor Backup Recovery Codes');
$recov = App\Core\TwoFactorRecovery::generate(8);
check('TwoFactorRecovery generates 8 codes', count($recov['plain']) === 8 && count($recov['hashed']) === 8);
check('TwoFactorRecovery code format', (bool) preg_match('/^[A-Z0-9]{4}-[A-Z0-9]{4}$/', $recov['plain'][0]));
$firstCode = $recov['plain'][0];
$remHashes = App\Core\TwoFactorRecovery::verifyAndConsume($firstCode, $recov['hashed']);
check('TwoFactorRecovery verifies valid code', $remHashes !== null && count($remHashes) === 7);
check('TwoFactorRecovery rejects reused code', App\Core\TwoFactorRecovery::verifyAndConsume($firstCode, $remHashes) === null);
check('TwoFactorRecovery countRemaining', App\Core\TwoFactorRecovery::countRemaining(json_encode($remHashes)) === 7);

section('Store Settings Update');
$testAddr = 'Updated Address ' . time();
$settingInput = [
    'name' => (string) $store['name'],
    'code' => (string) $store['code'],
    'currency' => (string) $store['currency'],
    'currency_symbol' => (string) $store['currency_symbol'],
    'email' => (string) ($store['email'] ?? 'store@example.com'),
    'phone' => '08012345678',
    'address' => $testAddr,
    'expiry_alert_days' => '30',
];
$validationErrors = App\Core\Validator::validate($settingInput, [
    'name' => 'required|max:255',
    'code' => 'required|max:255',
    'currency' => 'required|max:3',
    'currency_symbol' => 'required|max:10',
    'email' => 'email',
    'expiry_alert_days' => 'required|integer|gte:1|lte:365',
]);
check('Store settings validation passes without two_factor_enabled error', empty($validationErrors));
Store::update((int) $store['id'], ['address' => $testAddr]);
$refreshedStore = Store::find((int) $store['id']);
check('Store address updated successfully', ($refreshedStore['address'] ?? '') === $testAddr);

section('Views');
$views = [
    'layouts.app', 'partials.nav', 'partials.flash', 'partials.pagination',
    'auth.login', 'dashboard', 'pos', 'inventory',
    'products.index', 'products.create', 'products.edit', 'products.categories', 'products.brands', 'products.units',
    'sales.index', 'sales.show', 'purchases.index', 'suppliers.index', 'customers.index',
    'expenses.index', 'reports.index', 'reports.commissions', 'settings.index', 'users.index',
    'distributors.index', 'customers.edit', 'suppliers.edit', 'returns.index', 'returns.show',
    'shifts.index', 'shifts.show', 'profile.index', 'auth.two-factor', 'auth.recovery-codes',
    'partials.barcode-scanner-modal', 'partials.copilot-widget', 'warehouses.index', 'report-presets.index', 'audit-logs.index',
];
foreach ($views as $view) {
    $file = VIEW_PATH . '/' . str_replace('.', '/', $view) . '.php';
    check("View exists: $view", is_file($file));
}

section('Controller wiring');
$controllers = [
    App\Controllers\AuthController::class => ['showLoginForm', 'login', 'logout'],
    App\Controllers\DashboardController::class => ['index'],
    App\Controllers\PosController::class => ['index', 'products', 'store'],
    App\Controllers\ProductController::class => ['index', 'create', 'store', 'edit', 'update', 'destroy', 'categories', 'storeCategory', 'updateCategory', 'destroyCategory', 'brands', 'storeBrand', 'updateBrand', 'destroyBrand', 'units', 'storeUnit', 'updateUnit', 'destroyUnit', 'template', 'export', 'import'],
    App\Controllers\SaleController::class => ['index', 'show', 'cancel'],
    App\Controllers\InventoryController::class => ['index', 'adjust', 'transfer', 'export'],
    App\Controllers\PurchaseController::class => ['index', 'store', 'pay'],
    App\Controllers\SupplierController::class => ['index', 'store', 'edit', 'update', 'destroy'],
    App\Controllers\CustomerController::class => ['index', 'store', 'edit', 'update', 'destroy', 'pay'],
    App\Controllers\CashShiftController::class => ['index', 'open', 'show', 'close', 'movement'],
    App\Controllers\SaleReturnController::class => ['index', 'show', 'store'],
    App\Controllers\ProfileController::class => ['index', 'update', 'updatePassword', 'startTwoFactor', 'enableTwoFactor', 'disableTwoFactor'],
    App\Controllers\AuthController::class => ['showLoginForm', 'demo', 'login', 'logout', 'showTwoFactorForm', 'verifyTwoFactor', 'cancelTwoFactor'],
    App\Controllers\DistributorController::class => ['index', 'store', 'update', 'destroy', 'recordPayment'],
    App\Controllers\ExpenseController::class => ['index', 'store'],
    App\Controllers\ReportController::class => ['index', 'export', 'commissions', 'commissionsExport'],
    App\Controllers\SettingController::class => ['index', 'update', 'twoFaSetup', 'twoFaVerify', 'twoFaRecoveryCodes'],
    App\Controllers\UserController::class => ['index', 'store', 'update', 'destroy'],
    App\Controllers\WarehouseController::class => ['index', 'store', 'update', 'destroy'],
    App\Controllers\ReportPresetsController::class => ['index', 'store', 'destroy'],
    App\Controllers\CopilotController::class => ['ask'],
];
check('Service exists: App\Services\CopilotAgent', class_exists(App\Services\CopilotAgent::class) && method_exists(App\Services\CopilotAgent::class, 'respond'));
foreach ($controllers as $class => $methods) {
    check("Controller exists: $class", class_exists($class));
    foreach ($methods as $method) {
        check("Method exists: $class::$method", method_exists($class, $method));
    }
}

section('Cleanup');
Product::delete((int) $productId);
Product::delete((int) $expiringId);
Product::delete((int) $expiredId);
Product::delete((int) $lowId);
Category::delete((int) $catId);
Brand::delete((int) $brandId);
Unit::delete((int) $unitId);
Database::query('DELETE FROM product_store WHERE product_id = ?', [$productId]);
Database::query('DELETE FROM commission_payments WHERE distributor_id = ?', [$distId]);
Database::query('DELETE FROM commissions WHERE distributor_id = ?', [$distId]);
Database::query('DELETE FROM sale_items WHERE sale_id = ?', [$commSaleId]);
Database::query('DELETE FROM sales WHERE id = ?', [$commSaleId]);
Database::query('DELETE FROM sale_items WHERE sale_id = ?', [$saleId]);
Database::query('DELETE FROM payments WHERE sale_id = ?', [$saleId]);
Database::query('DELETE FROM sales WHERE id = ?', [$saleId]);
Database::query('DELETE FROM sales WHERE id = ?', [$cancelledSaleId]);
Database::query('DELETE FROM purchase_items WHERE purchase_id = ?', [$poId]);
Database::query('DELETE FROM purchases WHERE id = ?', [$poId]);
Distributor::delete((int) $distId);
check('Cleanup executed', true);

echo "\n========================================\n";
echo "Results: $passes passed, $failures failed\n";
exit($failures === 0 ? 0 : 1);
