<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Web installer
|--------------------------------------------------------------------------
| Creates the database, runs schema.sql + migrations, seeds the store +
| admin user, writes app/config/config.php, then signs the admin in.
*/
require __DIR__ . '/app/bootstrap.php';

$errors = [];
$old = [];

$isInstalled = is_installed();
$hasValidSession = App\Core\Auth::id() !== null;
$isAdminSession = false;

// Test current database connection if config exists
$dbReady = false;
$dbError = null;
$currentStore = null;

if ($isInstalled) {
    try {
        App\Core\Database::connect(
            (string) config('db.host', '127.0.0.1'),
            (string) config('db.port', '3306'),
            (string) config('db.database', ''),
            (string) config('db.username', 'root'),
            (string) config('db.password', '')
        );
        $dbReady = true;
        $currentStore = App\Core\Database::fetch('SELECT * FROM stores WHERE is_default = 1 LIMIT 1');
        $isAdminSession = $hasValidSession && App\Core\Auth::isAdmin();
    } catch (\Throwable $e) {
        $dbError = $e->getMessage();
    }
}

$isLocked = $isInstalled && $dbReady && !$isAdminSession;
$forceReinstall = !$isLocked && (
    (isset($_GET['reinstall']) && $_GET['reinstall'] === '1')
    || (isset($_POST['reinstall']) && $_POST['reinstall'] === '1')
);

if ($isLocked && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (($_GET['action'] ?? '') === 'test') {
        App\Core\Response::json([
            'success' => false,
            'message' => 'Installer is locked. Sign in as an administrator to test or reconfigure the database.',
        ], 403);
    }
    App\Core\Response::abort(403, 'Installer is locked. Sign in as an administrator to reconfigure.');
}

// System Requirements Check
$reqs = [
    'php' => [
        'label' => 'PHP >= 8.1',
        'value' => 'PHP ' . PHP_VERSION,
        'ok' => version_compare(PHP_VERSION, '8.1.0', '>='),
    ],
    'pdo' => [
        'label' => 'PDO MySQL',
        'value' => extension_loaded('pdo_mysql') ? 'Enabled' : 'Missing',
        'ok' => extension_loaded('pdo_mysql'),
    ],
    'openssl' => [
        'label' => 'OpenSSL',
        'value' => extension_loaded('openssl') ? 'Enabled' : 'Missing',
        'ok' => extension_loaded('openssl'),
    ],
    'writable' => [
        'label' => 'Config Writable',
        'value' => (is_writable(dirname(CONFIG_FILE)) || (file_exists(CONFIG_FILE) && is_writable(CONFIG_FILE))) ? 'Writable' : 'Locked',
        'ok' => is_writable(dirname(CONFIG_FILE)) || (file_exists(CONFIG_FILE) && is_writable(CONFIG_FILE)),
    ],
];

// AJAX: test the database connection without installing.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_GET['action'] ?? '') === 'test') {
    if (!App\Core\Csrf::verify(App\Core\Request::capture())) {
        App\Core\Response::json(['success' => false, 'message' => 'Session expired. Reload the page and try again.'], 403);
    }

    $host = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
    $port = trim((string) ($_POST['db_port'] ?? '3306'));
    $database = trim((string) ($_POST['db_database'] ?? ''));
    $username = trim((string) ($_POST['db_username'] ?? 'root'));
    $password = (string) ($_POST['db_password'] ?? '');

    try {
        $pdo = new PDO(
            "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
            $username,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
        );
        App\Core\Response::json(['success' => true, 'message' => "Connection to database \"$database\" successful!"]);
    } catch (PDOException $e) {
        $hintable = stripos($e->getMessage(), 'Unknown database') !== false
            || stripos($e->getMessage(), 'Access denied') !== false;

        if ($hintable) {
            try {
                $server = new PDO(
                    "mysql:host=$host;port=$port;charset=utf8mb4",
                    $username,
                    $password,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
                );
                App\Core\Response::json([
                    'success' => false,
                    'message' => "MySQL server connected successfully, but database \"$database\" was not found. It will be created automatically on localhost during installation.",
                ], 422);
            } catch (PDOException $e2) {
                App\Core\Response::json(['success' => false, 'message' => 'Could not connect to MySQL server: ' . $e2->getMessage()], 422);
            }
        }

        App\Core\Response::json(['success' => false, 'message' => 'Failed to connect: ' . $e->getMessage()], 422);
    }
}

// Full install submission
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_GET['action'] ?? '') !== 'test') {
    if (!App\Core\Csrf::verify(App\Core\Request::capture())) {
        App\Core\Response::abort(403, 'Session expired. Please reload the page and try again.');
    }

    $input = $_POST;
    $old = $input;

    $errors = App\Core\Validator::validate($input, [
        'db_host' => 'required',
        'db_port' => 'required',
        'db_database' => 'required',
        'db_username' => 'required',
        'store_name' => 'required|max:255',
        'store_code' => 'required|max:255',
        'admin_name' => 'required|max:255',
        'admin_email' => 'required|email',
        'admin_password' => 'required|min:6',
    ]);

    if (($input['admin_password'] ?? '') !== ($input['admin_password_confirmation'] ?? '')) {
        $errors['admin_password_confirmation'] = 'The password confirmation does not match.';
    }

    if (!$errors) {
        try {
            $host = trim((string) $input['db_host']);
            $port = trim((string) $input['db_port']);
            $database = trim((string) $input['db_database']);
            $username = trim((string) $input['db_username']);
            $password = (string) ($input['db_password'] ?? '');

            // 1. Ensure the database exists
            App\Core\Database::ensureDatabase($host, $port, $database, $username, $password);

            // 2. Connect to the database and run schema.sql
            App\Core\Database::connect($host, $port, $database, $username, $password);
            $GLOBALS['config']['db']['host'] = $host;
            $GLOBALS['config']['db']['port'] = $port;
            $GLOBALS['config']['db']['database'] = $database;
            $GLOBALS['config']['db']['username'] = $username;
            $GLOBALS['config']['db']['password'] = $password;

            $schemaFile = APP_PATH . '/schema.sql';
            if (is_file($schemaFile)) {
                $schema = (string) file_get_contents($schemaFile);
                App\Core\Database::execSchema($schema);
            }

            // 3. Run automated schema upgrades and table migrations
            App\Core\Migrations::run();

            // 4. Seed or update the default store
            $defaultStore = App\Core\Database::fetch('SELECT id FROM stores WHERE is_default = 1 LIMIT 1');
            $storeData = [
                'name' => trim((string) $input['store_name']),
                'code' => strtoupper(trim((string) $input['store_code'])),
                'address' => ($input['store_address'] ?? '') ?: null,
                'phone' => ($input['store_phone'] ?? '') ?: null,
                'email' => ($input['store_email'] ?? '') ?: null,
                'currency' => strtoupper(trim((string) ($input['store_currency'] ?? 'NGN'))),
                'currency_symbol' => $input['store_currency_symbol'] ?? '₦',
                'is_active' => 1,
                'is_default' => 1,
            ];

            if ($defaultStore !== null) {
                $storeId = (int) $defaultStore['id'];
                App\Core\Database::update('stores', $storeData, 'id = ?', [(string) $storeId]);
            } else {
                $storeId = App\Core\Database::insert('stores', $storeData);
            }

            // 5. Seed or update the administrator account
            $adminEmail = strtolower(trim((string) $input['admin_email']));
            $existingAdmin = App\Core\Database::fetch('SELECT id FROM users WHERE email = ? LIMIT 1', [$adminEmail]);
            $adminData = [
                'store_id' => $storeId,
                'name' => trim((string) $input['admin_name']),
                'email' => $adminEmail,
                'password' => password_hash((string) $input['admin_password'], PASSWORD_DEFAULT),
                'role' => 'admin',
                'is_active' => 1,
            ];

            if ($existingAdmin !== null) {
                $adminId = (int) $existingAdmin['id'];
                App\Core\Database::update('users', $adminData, 'id = ?', [(string) $adminId]);
            } else {
                $adminId = App\Core\Database::insert('users', $adminData);
            }

            // 6. Write the configuration file
            $config = [
                'app' => [
                    'name' => trim((string) $input['store_name']) ?: 'Jeilo IMS',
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
                throw new \RuntimeException('Could not write to ' . CONFIG_FILE . '. Please verify directory permissions.');
            }

            // 7. Sign the admin in and redirect to dashboard
            App\Core\Auth::login($adminId);
            flash_success('Installation completed successfully! Welcome to Jeilo IMS.');
            App\Core\Response::redirect('/dashboard');
        } catch (\Throwable $e) {
            $errors['install'] = 'Installation failed: ' . $e->getMessage();
        }
    }
}

$currencies = [
    'NGN' => '₦',
    'USD' => '$',
    'EUR' => '€',
    'GBP' => '£',
    'KES' => 'KSh',
    'GHS' => 'GH₵',
    'ZAR' => 'R',
    'INR' => '₹',
];

$prefill = [
    'db_host' => $old['db_host'] ?? (string) config('db.host', '127.0.0.1'),
    'db_port' => $old['db_port'] ?? (string) config('db.port', '3306'),
    'db_database' => $old['db_database'] ?? (string) config('db.database', 'jeilo_ims'),
    'db_username' => $old['db_username'] ?? (string) config('db.username', 'root'),
    'store_name' => $old['store_name'] ?? (string) ($currentStore['name'] ?? config('app.name', 'Jeilo IMS')),
    'store_code' => $old['store_code'] ?? (string) ($currentStore['code'] ?? 'DMF'),
    'store_currency' => $old['store_currency'] ?? (string) ($currentStore['currency'] ?? 'NGN'),
    'store_currency_symbol' => $old['store_currency_symbol'] ?? (string) ($currentStore['currency_symbol'] ?? '₦'),
    'store_phone' => $old['store_phone'] ?? (string) ($currentStore['phone'] ?? ''),
    'store_email' => $old['store_email'] ?? (string) ($currentStore['email'] ?? ''),
    'store_address' => $old['store_address'] ?? (string) ($currentStore['address'] ?? ''),
    'admin_name' => $old['admin_name'] ?? 'Administrator',
    'admin_email' => $old['admin_email'] ?? 'admin@jeiloims.com',
];

$appName = (string) config('app.name', 'Jeilo IMS');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#6d28d9">
    <title>Installer &amp; Setup Wizard &mdash; <?= e($appName) ?></title>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= e(url('assets/img/favicon.svg')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/img/favicon.svg') ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(url('assets/img/favicon-32.png')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/img/favicon-32.png') ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= e(url('assets/img/favicon-16.png')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/img/favicon-16.png') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(url('assets/img/apple-touch-icon.png')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/img/apple-touch-icon.png') ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body class="install-page">

<div class="installer-wrap">
    <div class="installer-card">

        <!-- Header -->
        <div class="installer-header">
            <img class="installer-logo" src="<?= e(url('assets/img/logo.svg')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/img/logo.svg') ?>" alt="<?= e($appName) ?>" width="68" height="68">
            <h1><?= e($appName) ?></h1>
            <p>Point of Sale &amp; Inventory Management System</p>
        </div>

        <?php if ($isInstalled && $dbReady && !$forceReinstall): ?>
            <!-- Already Installed Status Screen -->
            <div class="installer-installed-box">
                <div class="installer-status-badge-wrap">
                    <span class="badge badge-success installer-status-badge">
                        &#10003; Application Installed &amp; Ready
                    </span>
                </div>

                <?php if ($isAdminSession): ?>
                <div class="installer-installed-details">
                    <dl>
                        <dt>System Status:</dt>
                        <dd><span class="text-success-strong">Online &amp; Operational</span></dd>
                        <dt>Database:</dt>
                        <dd><?= e((string) config('db.database')) ?> (<?= e((string) config('db.host')) ?>:<?= e((string) config('db.port')) ?>)</dd>
                        <dt>Active Store:</dt>
                        <dd><?= e($currentStore['name'] ?? $appName) ?> (Code: <?= e($currentStore['code'] ?? 'DMF') ?>)</dd>
                        <dt>Currency:</dt>
                        <dd><?= e($currentStore['currency'] ?? 'NGN') ?> (<?= e($currentStore['currency_symbol'] ?? '₦') ?>)</dd>
                    </dl>
                </div>

                <div class="btn-row installer-installed-actions">
                    <a href="<?= e(url('/dashboard')) ?>" class="btn btn-primary btn-lg">Open Dashboard</a>
                    <a href="<?= e(url('/login')) ?>" class="btn btn-lg">Go to Login</a>
                </div>

                <div class="installer-reinstall-wrap">
                    <a href="<?= e(url('install.php?reinstall=1')) ?>" class="btn btn-warning btn-sm" onclick="return confirm('Re-running the installer allows you to reconfigure database settings or update credentials. Continue?');">
                        Reinstall or Reconfigure Database
                    </a>
                </div>
                <?php else: ?>
                <p class="muted installer-locked-note">
                    This instance is already configured. Sign in as an administrator to manage settings or reconfigure the installation.
                </p>

                <?php if (isset($_GET['reinstall']) && $_GET['reinstall'] === '1'): ?>
                <div class="flash flash-warning installer-mb" role="alert">
                    <span>Installer reconfiguration is locked for guests. Sign in as an administrator first.</span>
                </div>
                <?php endif; ?>

                <div class="btn-row installer-installed-actions">
                    <a href="<?= e(url('/login')) ?>" class="btn btn-primary btn-lg">Go to Login</a>
                </div>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <!-- Installation Wizard -->

            <?php if (isset($errors['install'])): ?>
                <div class="flash flash-error" style="margin-bottom: 1.5rem;" role="alert">
                    <span><?= e($errors['install']) ?></span>
                </div>
            <?php elseif ($dbError): ?>
                <div class="flash flash-warning" style="margin-bottom: 1.5rem;" role="alert">
                    <span>Database connection failed: <?= e($dbError) ?>. Please verify your credentials below.</span>
                </div>
            <?php endif; ?>

            <!-- System Requirements Checklist -->
            <div class="installer-reqs">
                <?php foreach ($reqs as $req): ?>
                    <div class="req-badge <?= $req['ok'] ? 'ok' : 'fail' ?>">
                        <span><?= $req['ok'] ? '&#10003;' : '&#10007;' ?></span>
                        <span><?= e($req['label']) ?> (<?= e($req['value']) ?>)</span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div id="testResult" style="margin-bottom: 1.25rem;"></div>

            <form method="post" action="<?= e(url('install.php' . ($forceReinstall ? '?reinstall=1' : ''))) ?>" id="installForm">
                <?= csrf_field() ?>
                <?php if ($forceReinstall): ?>
                    <input type="hidden" name="reinstall" value="1">
                <?php endif; ?>

                <!-- Step 1: Database Setup -->
                <div class="installer-section">
                    <div class="installer-section-title">
                        <span class="installer-step-num">1</span>
                        <span>Database Configuration</span>
                    </div>

                    <div class="installer-grid-2">
                        <div class="form-group">
                            <label for="db_host">Host <span class="req">*</span></label>
                            <input type="text" name="db_host" id="db_host" value="<?= e($prefill['db_host']) ?>" required autocomplete="off">
                            <?= field_error('db_host') ?>
                        </div>
                        <div class="form-group">
                            <label for="db_port">Port <span class="req">*</span></label>
                            <input type="text" name="db_port" id="db_port" value="<?= e($prefill['db_port']) ?>" required autocomplete="off">
                            <?= field_error('db_port') ?>
                        </div>
                    </div>

                    <div class="installer-grid-2">
                        <div class="form-group">
                            <label for="db_database">Database Name <span class="req">*</span></label>
                            <input type="text" name="db_database" id="db_database" value="<?= e($prefill['db_database']) ?>" required autocomplete="off">
                            <small class="hint">Will be created automatically on localhost if it does not exist.</small>
                            <?= field_error('db_database') ?>
                        </div>
                        <div class="form-group">
                            <label for="db_username">Username <span class="req">*</span></label>
                            <input type="text" name="db_username" id="db_username" value="<?= e($prefill['db_username']) ?>" required autocomplete="off">
                            <?= field_error('db_username') ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="db_password">Password</label>
                        <input type="password" name="db_password" id="db_password" placeholder="Leave empty for local WAMP/XAMPP default" autocomplete="new-password">
                    </div>

                    <button type="button" class="btn btn-sm" id="testDbBtn">
                        <span id="testDbBtnText">&#128268; Test Database Connection</span>
                    </button>
                </div>

                <!-- Step 2: Store Information -->
                <div class="installer-section">
                    <div class="installer-section-title">
                        <span class="installer-step-num">2</span>
                        <span>Store Information</span>
                    </div>

                    <div class="installer-grid-2">
                        <div class="form-group">
                            <label for="store_name">Store Name <span class="req">*</span></label>
                            <input type="text" name="store_name" id="store_name" value="<?= e($prefill['store_name']) ?>" required>
                            <?= field_error('store_name') ?>
                        </div>
                        <div class="form-group">
                            <label for="store_code">Store Code <span class="req">*</span></label>
                            <input type="text" name="store_code" id="store_code" value="<?= e($prefill['store_code']) ?>" required maxlength="10">
                            <?= field_error('store_code') ?>
                        </div>
                    </div>

                    <div class="installer-grid-2">
                        <div class="form-group">
                            <label for="store_currency">Currency <span class="req">*</span></label>
                            <select name="store_currency" id="store_currency">
                                <?php foreach ($currencies as $code => $symbol): ?>
                                    <option value="<?= e($code) ?>" <?= $prefill['store_currency'] === $code ? 'selected' : '' ?>>
                                        <?= e($code) ?> (<?= e($symbol) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="store_currency_symbol">Currency Symbol <span class="req">*</span></label>
                            <input type="text" name="store_currency_symbol" id="store_currency_symbol" value="<?= e($prefill['store_currency_symbol']) ?>" required>
                        </div>
                    </div>

                    <div class="installer-grid-2">
                        <div class="form-group">
                            <label for="store_phone">Store Phone</label>
                            <input type="text" name="store_phone" id="store_phone" value="<?= e($prefill['store_phone']) ?>" placeholder="e.g. +234 800 000 0000">
                        </div>
                        <div class="form-group">
                            <label for="store_email">Store Email</label>
                            <input type="email" name="store_email" id="store_email" value="<?= e($prefill['store_email']) ?>" placeholder="store@example.com">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="store_address">Store Address</label>
                        <input type="text" name="store_address" id="store_address" value="<?= e($prefill['store_address']) ?>" placeholder="Street, City, State">
                    </div>
                </div>

                <!-- Step 3: Administrator Account -->
                <div class="installer-section">
                    <div class="installer-section-title">
                        <span class="installer-step-num">3</span>
                        <span>Administrator Account</span>
                    </div>

                    <div class="installer-grid-2">
                        <div class="form-group">
                            <label for="admin_name">Full Name <span class="req">*</span></label>
                            <input type="text" name="admin_name" id="admin_name" value="<?= e($prefill['admin_name']) ?>" required>
                            <?= field_error('admin_name') ?>
                        </div>
                        <div class="form-group">
                            <label for="admin_email">Email Address <span class="req">*</span></label>
                            <input type="email" name="admin_email" id="admin_email" value="<?= e($prefill['admin_email']) ?>" required>
                            <?= field_error('admin_email') ?>
                        </div>
                    </div>

                    <div class="installer-grid-2">
                        <div class="form-group">
                            <label for="admin_password">Password (min 6 chars) <span class="req">*</span></label>
                            <input type="password" name="admin_password" id="admin_password" required minlength="6" autocomplete="new-password">
                            <?= field_error('admin_password') ?>
                        </div>
                        <div class="form-group">
                            <label for="admin_password_confirmation">Confirm Password <span class="req">*</span></label>
                            <input type="password" name="admin_password_confirmation" id="admin_password_confirmation" required minlength="6" autocomplete="new-password">
                            <?= field_error('admin_password_confirmation') ?>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg" id="submitInstallBtn">
                    Complete Installation &amp; Launch
                </button>
            </form>
        <?php endif; ?>

    </div>
</div>

<script nonce="<?= e(csp_nonce()) ?>">
(function() {
    var currencyEl = document.getElementById('store_currency');
    var symbolEl = document.getElementById('store_currency_symbol');
    var map = <?= json_encode($currencies, JSON_UNESCAPED_UNICODE) ?>;

    if (currencyEl && symbolEl) {
        currencyEl.addEventListener('change', function () {
            if (map[this.value]) {
                symbolEl.value = map[this.value];
            }
        });
    }

    var testBtn = document.getElementById('testDbBtn');
    var testBtnText = document.getElementById('testDbBtnText');
    var testResult = document.getElementById('testResult');

    if (testBtn && testResult) {
        testBtn.addEventListener('click', function () {
            testBtn.disabled = true;
            if (testBtnText) { testBtnText.textContent = 'Testing connection...'; }
            testResult.innerHTML = '<div class="flash flash-warning" style="margin-bottom: 1rem;"><span>Connecting to MySQL server...</span></div>';

            var data = new FormData();
            data.append('_token', <?= json_encode(csrf_token()) ?>);
            data.append('db_host', document.getElementById('db_host').value);
            data.append('db_port', document.getElementById('db_port').value);
            data.append('db_database', document.getElementById('db_database').value);
            data.append('db_username', document.getElementById('db_username').value);
            data.append('db_password', document.getElementById('db_password').value);

            var testUrl = <?= json_encode(url('install.php?action=test')) ?>;

            fetch(testUrl, { method: 'POST', body: data })
                .then(function (res) {
                    return res.json().catch(function() {
                        return { success: false, message: 'Server returned invalid response.' };
                    });
                })
                .then(function (data) {
                    testBtn.disabled = false;
                    if (testBtnText) { testBtnText.textContent = '🔌 Test Database Connection'; }

                    if (data.success) {
                        testResult.innerHTML = '<div class="flash flash-success" style="margin-bottom: 1rem;"><span>&#10003; ' + data.message + '</span></div>';
                    } else {
                        testResult.innerHTML = '<div class="flash flash-error" style="margin-bottom: 1rem;"><span>&#10007; ' + data.message + '</span></div>';
                    }
                })
                .catch(function (err) {
                    testBtn.disabled = false;
                    if (testBtnText) { testBtnText.textContent = '🔌 Test Database Connection'; }
                    testResult.innerHTML = '<div class="flash flash-error" style="margin-bottom: 1rem;"><span>&#10007; Network error testing connection: ' + err.message + '</span></div>';
                });
        });
    }

    var form = document.getElementById('installForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            var p1 = document.getElementById('admin_password');
            var p2 = document.getElementById('admin_password_confirmation');
            if (p1 && p2 && p1.value !== p2.value) {
                e.preventDefault();
                alert('The password confirmation does not match.');
                p2.focus();
                return;
            }

            var submitBtn = document.getElementById('submitInstallBtn');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Installing Jeilo IMS... Please wait';
            }
        });
    }
})();
</script>
</body>
</html>
