<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| CLI installer
|--------------------------------------------------------------------------
| Run with:  php tests-local/install.php
| Does exactly what install.php does but from the command line, so the
| application can be installed on a server without opening a browser.
| Works with a pre-created database (shared hosting) or creates it (localhost).
|
| Usage: php tests-local/install.php [host] [port] [database] [username] [password]
*/

error_reporting(E_ALL);
ini_set('display_errors', '1');

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;

$args = array_slice($argv, 1);
$host = $args[0] ?? '127.0.0.1';
$port = $args[1] ?? '3306';
$database = $args[2] ?? 'jeilo_ims';
$username = $args[3] ?? 'root';
$password = $args[4] ?? '';

if (is_installed()) {
    echo "Already installed (config says so). Nothing to do.\n";
    exit(0);
}

$storeName = 'Jeilo IMS';
$storeCode = 'JEILO';
$adminName = 'Administrator';
$adminEmail = 'admin@jeiloims.com';
$adminPass = 'password';

try {
    echo "Connecting to MySQL at $host:$port as $username...\n";
    Database::ensureDatabase($host, $port, $database, $username, $password);
    echo "[OK] Database '$database' ready (created or already present).\n";

    Database::connect($host, $port, $database, $username, $password);
    $schema = (string) file_get_contents(APP_PATH . '/schema.sql');
    Database::execSchema($schema);
    echo "[OK] Schema applied.\n";

    $storeId = Database::insert('stores', [
        'name' => $storeName,
        'code' => $storeCode,
        'address' => '',
        'phone' => '',
        'email' => $adminEmail,
        'currency' => 'NGN',
        'currency_symbol' => '₦',
        'is_active' => 1,
        'is_default' => 1,
    ]);
    $adminId = Database::insert('users', [
        'store_id' => $storeId,
        'name' => $adminName,
        'email' => $adminEmail,
        'password' => password_hash($adminPass, PASSWORD_DEFAULT),
        'role' => 'admin',
        'is_active' => 1,
    ]);
    echo "[OK] Store '$storeName' and admin '$adminEmail' seeded.\n";

    $config = [
        'app' => [
            'name' => 'Jeilo IMS',
            'debug' => false,
            'installed' => true,
        ],
        'db' => [
            'host' => $host,
            'port' => $port,
            'database' => $database,
            'username' => $username,
            'password' => $password,
        ],
        'session' => [
            'name' => 'jeilo_ims_session',
        ],
    ];
    $content = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n";
    if (@file_put_contents(CONFIG_FILE, $content) === false) {
        throw new RuntimeException('Could not write ' . CONFIG_FILE . '. Check folder permissions.');
    }
    echo "[OK] Config written to " . CONFIG_FILE . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, "[FAIL] " . $e->getMessage() . "\n");
    exit(1);
}

echo "\nInstallation complete.\n";
echo "Login: $adminEmail / $adminPass\n";
echo "Change the password after your first login.\n";
exit(0);
