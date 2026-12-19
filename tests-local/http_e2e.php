<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Jeilo IMS HTTP end-to-end smoke
|--------------------------------------------------------------------------
| Starts the PHP built-in server, logs a cashier in through real HTTP,
| and exercises the POS, sales, returns, shifts and protected-route guards.
|
| Usage: php tests-local/http_e2e.php
*/

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;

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

echo "Jeilo IMS - HTTP E2E smoke\n";
echo 'PHP ' . PHP_VERSION . "\n";

Database::connect(
    config('db.host', '127.0.0.1'),
    config('db.port', '3306'),
    config('db.database', ''),
    config('db.username', 'root'),
    config('db.password', '')
);
\App\Core\Migrations::run();

$suffix = (string) time();
$password = 'e2e-pass-' . $suffix;

$adminId = (int) Database::insert('users', [
    'store_id' => 1,
    'name' => 'E2E Admin ' . $suffix,
    'email' => 'e2e.admin.' . $suffix . '@jims.test',
    'password' => password_hash($password, PASSWORD_DEFAULT),
    'role' => 'admin',
    'is_active' => 1,
]);
$cashierId = (int) Database::insert('users', [
    'store_id' => 1,
    'name' => 'E2E Cashier ' . $suffix,
    'email' => 'e2e.cashier.' . $suffix . '@jims.test',
    'password' => password_hash($password, PASSWORD_DEFAULT),
    'role' => 'cashier',
    'is_active' => 1,
]);
check('E2E users created', $adminId > 0 && $cashierId > 0);

$productSku = 'E2E-PROD-' . $suffix;
$productId = (int) Database::insert('products', [
    'name' => 'E2E Product ' . $suffix,
    'slug' => 'e2e-product-' . $suffix,
    'sku' => $productSku,
    'cost_price' => 40.00,
    'sell_price' => 60.00,
    'tax_rate' => 0,
    'alert_quantity' => 5,
    'is_active' => 1,
]);
Database::insert('product_store', [
    'product_id' => $productId,
    'store_id' => 1,
    'quantity' => 100,
    'alert_quantity' => 5,
]);
check('E2E product created', $productId > 0);

$port = 8999;
$base = "http://127.0.0.1:$port";
$serverBinary = PHP_BINARY;
$cmd = "$serverBinary -S 127.0.0.1:$port index.php";
$descriptors = [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']];
$proc = proc_open($cmd, $descriptors, $pipes, ROOT_PATH);
if ($proc === false) {
    check('Built-in server started', false, 'proc_open failed');
    echo "\nResults: $passes passed, $failures failed\n";
    exit($failures === 0 ? 0 : 1);
}

function curlRequest(string $url, string $method = 'GET', array $post = [], string $cookieJar = '', array $headers = []): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    if ($cookieJar !== '') {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieJar);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieJar);
    }
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    if ($headers !== []) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    $response = curl_exec($ch);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headersRaw = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $location = '';
    foreach (explode("\n", $headersRaw) as $line) {
        if (stripos($line, 'Location:') === 0) {
            $location = trim(substr($line, 9));
        }
    }

    return ['code' => $code, 'body' => $body, 'location' => $location, 'headers' => $headersRaw];
}

function waitForServer(string $url, int $seconds = 10): bool
{
    $deadline = time() + $seconds;
    while (time() < $deadline) {
        $r = @curlRequest($url);
        if ($r['code'] > 0) {
            return true;
        }
        usleep(200000);
    }
    return false;
}

function tokenFromBody(string $body, string $pattern = '/name="_token"[^>]*value="([^"]+)"/'): ?string
{
    if (preg_match($pattern, $body, $m)) {
        return $m[1];
    }
    return null;
}

$cookieJar = sys_get_temp_dir() . '/jeilo_ims_e2e_' . time() . '.txt';
@unlink($cookieJar);

try {
    check('Built-in server started', waitForServer("$base/login"));

    // Unauthenticated protected routes must redirect to login.
    $r = curlRequest("$base/pos");
    check('GET /pos redirects unauthenticated users', $r['code'] === 302 && str_starts_with($r['location'], '/login'), "code {$r['code']}");

    $r = curlRequest("$base/sales");
    check('GET /sales redirects unauthenticated users', $r['code'] === 302 && str_starts_with($r['location'], '/login'), "code {$r['code']}");

    // Demo instant entry signs in without manual credentials when demo mode is enabled.
    $demoJar = sys_get_temp_dir() . '/jeilo_ims_demo_' . time() . '.txt';
    @unlink($demoJar);
    $r = curlRequest("$base/demo", 'GET', [], $demoJar);
    check('GET /demo signs in without manual login', $r['code'] === 302 && (str_starts_with($r['location'], '/dashboard') || str_starts_with($r['location'], '/pos')), "code {$r['code']} loc {$r['location']}");
    @unlink($demoJar);

    // Log in as cashier.
    $r = curlRequest("$base/login", 'GET', [], $cookieJar);
    $loginToken = tokenFromBody($r['body']);
    check('Login page returns CSRF token', $loginToken !== null);

    $r = curlRequest("$base/login", 'POST', [
        '_token' => $loginToken,
        'email' => 'e2e.cashier.' . $suffix . '@jims.test',
        'password' => $password,
    ], $cookieJar);
    check('Cashier login redirects to POS', $r['code'] === 302 && str_starts_with($r['location'], '/pos'), "code {$r['code']} loc {$r['location']}");

    $r = curlRequest("$base/pos", 'GET', [], $cookieJar);
    check('GET /pos is reachable after login', $r['code'] === 200, "code {$r['code']}");

    $csrf = tokenFromBody($r['body'], '/window\.APP_CSRF\s*=\s*["\']([^"\']+)["\']/');
    check('CSRF token available in POS page', $csrf !== null);

    // Empty POS sale must be rejected with JSON.
    $r = curlRequest("$base/pos/sale", 'POST', [], $cookieJar, [
        'Content-Type: application/json',
        'Accept: application/json',
        'X-CSRF-TOKEN: ' . ($csrf ?? ''),
    ]);
    check('Empty POS sale is rejected', $r['code'] === 422, "code {$r['code']}");

    // Cashier can view sales and inventory.
    $r = curlRequest("$base/sales", 'GET', [], $cookieJar);
    check('GET /sales is reachable for cashier', $r['code'] === 200, "code {$r['code']}");

    $r = curlRequest("$base/inventory", 'GET', [], $cookieJar);
    check('GET /inventory is reachable for cashier', $r['code'] === 200, "code {$r['code']}");

    // Create a completed sale directly, then open a shift and view it.
    $saleId = (int) Database::insert('sales', [
        'store_id' => 1,
        'user_id' => $cashierId,
        'invoice_number' => 'E2E-SALE-' . $suffix,
        'subtotal' => 60.00,
        'tax_amount' => 0,
        'total' => 60.00,
        'paid' => 60.00,
        'change' => 0,
        'status' => 'completed',
        'payment_method' => 'cash',
    ]);
    Database::insert('sale_items', [
        'sale_id' => $saleId,
        'product_id' => $productId,
        'product_name' => 'E2E Product ' . $suffix,
        'product_sku' => $productSku,
        'quantity' => 1,
        'unit_price' => 60.00,
        'cost_price' => 40.00,
        'subtotal' => 60.00,
    ]);
    check('E2E sale created', $saleId > 0);

    $r = curlRequest("$base/shifts/open", 'POST', [
        '_token' => $csrf,
        'opening_float' => '100.00',
    ], $cookieJar);
    check('Shift opened via HTTP', $r['code'] === 302 && preg_match('#/shifts/\d+#', $r['location']), "code {$r['code']} loc {$r['location']}");
    $shiftId = 0;
    if (preg_match('#/shifts/(\d+)#', $r['location'], $m)) {
        $shiftId = (int) $m[1];
    }

    $r = curlRequest("$base/shifts/$shiftId", 'GET', [], $cookieJar);
    check('GET shift report is reachable', $r['code'] === 200, "code {$r['code']}");

    $r = curlRequest("$base/shifts/$shiftId/close", 'POST', [
        '_token' => $csrf,
        'closing_amount' => '100.00',
    ], $cookieJar);
    check('Shift closed via HTTP', $r['code'] === 302 && str_starts_with($r['location'], '/shifts/' . $shiftId), "code {$r['code']}");

    // Record a partial return for the cash sale.
    $r = curlRequest("$base/sales/$saleId", 'GET', [], $cookieJar);
    $returnToken = tokenFromBody($r['body'], '/window\.APP_CSRF\s*=\s*["\']([^"\']+)["\']/');
    $saleItemId = (int) (Database::fetch('SELECT id FROM sale_items WHERE sale_id = ? ORDER BY id LIMIT 1', [$saleId])['id'] ?? 0);

    $r = curlRequest("$base/sales/$saleId/returns", 'POST', [
        '_token' => $returnToken ?? $csrf,
        'items' => [(string) $saleItemId => 1],
        'reason' => 'E2E smoke return',
    ], $cookieJar);
    check('Return created via HTTP', $r['code'] === 302 && str_starts_with($r['location'], '/returns/'), "code {$r['code']} loc {$r['location']}");

    $r = curlRequest("$base/returns", 'GET', [], $cookieJar);
    check('GET returns list is reachable', $r['code'] === 200, "code {$r['code']}");

    // Manager-only routes must redirect cashiers away to /pos.
    $r = curlRequest("$base/report-presets", 'GET', [], $cookieJar);
    check('GET /report-presets redirects cashier to POS', $r['code'] === 302 && str_starts_with($r['location'], '/pos'), "code {$r['code']} loc {$r['location']}");

    $r = curlRequest("$base/warehouses", 'GET', [], $cookieJar);
    check('GET /warehouses redirects cashier to POS', $r['code'] === 302 && str_starts_with($r['location'], '/pos'), "code {$r['code']} loc {$r['location']}");

    // Copilot text/voice endpoint responds with JSON for authenticated users.
    $r = curlRequest("$base/copilot/ask", 'POST', [
        '_token' => $csrf,
        'message' => 'How do I scan barcodes?',
        'input_mode' => 'voice',
    ], $cookieJar, ['Accept: application/json']);
    $copilotData = json_decode($r['body'], true);
    check('POST /copilot/ask returns structured JSON response', $r['code'] === 200 && !empty($copilotData['success']) && !empty($copilotData['reply']), "code {$r['code']}");

    echo "\nE2E smoke completed\n";
} finally {
    if (isset($proc) && is_resource($proc)) {
        proc_terminate($proc);
        proc_close($proc);
    }
    @unlink($cookieJar);

    Database::query('DELETE FROM sale_return_items WHERE sale_return_id IN (SELECT id FROM sale_returns WHERE invoice_number LIKE ?)', ['RET-' . date('Ymd') . '-%' . $suffix]);
    Database::query('DELETE FROM sale_returns WHERE invoice_number LIKE ?', ['RET-' . date('Ymd') . '-%' . $suffix]);
    Database::query('DELETE FROM sale_items WHERE sale_id = ?', [$saleId ?? 0]);
    Database::query('DELETE FROM payments WHERE sale_id = ?', [$saleId ?? 0]);
    Database::query('DELETE FROM sales WHERE invoice_number = ?', ['E2E-SALE-' . $suffix]);
    Database::query('DELETE FROM product_store WHERE product_id = ?', [$productId]);
    Database::query('DELETE FROM products WHERE sku = ?', [$productSku]);
    Database::query('DELETE FROM users WHERE email LIKE ?', ['e2e.cashier.' . $suffix . '@jims.test']);
    Database::query('DELETE FROM users WHERE email LIKE ?', ['e2e.admin.' . $suffix . '@jims.test']);
}

echo "\n========================================\n";
echo "Results: $passes passed, $failures failed\n";
exit($failures === 0 ? 0 : 1);
