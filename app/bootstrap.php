<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Application bootstrap
|--------------------------------------------------------------------------
| Constants, autoloader, config loader, session, error handling.
| This is the entry point for the front controller (index.php), the
| installer (install.php) and local CLI tests.
*/

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('VIEW_PATH', APP_PATH . '/Views');
define('CONFIG_FILE', APP_PATH . '/config/config.php');
define('STORAGE_PATH', APP_PATH . '/storage');

/*
|--------------------------------------------------------------------------
| PSR-4 style autoloader (App\ -> app/)
|--------------------------------------------------------------------------
*/
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = APP_PATH . '/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

/*
|--------------------------------------------------------------------------
| Helpers (global functions)
|--------------------------------------------------------------------------
*/
require APP_PATH . '/helpers.php';

/*
|--------------------------------------------------------------------------
| Configuration
|--------------------------------------------------------------------------
*/
$GLOBALS['config'] = is_file(CONFIG_FILE) ? (require CONFIG_FILE) : [];

/*
|--------------------------------------------------------------------------
| Security headers
|--------------------------------------------------------------------------
| The installer is excluded from CSP because it owns a standalone document
| with inline setup JavaScript. Regular application pages use a nonce.
*/
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(self), microphone=(self), geolocation=()');

    $scriptName = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptName !== 'install.php') {
        $nonce = csp_nonce();
        header(
            "Content-Security-Policy: default-src 'self'; "
            . "script-src 'self' 'nonce-$nonce'; "
            . "style-src 'self' 'unsafe-inline'; "
            . "img-src 'self' data:; font-src 'self'; connect-src 'self'; "
            . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'"
        );
    }
}

/*
|--------------------------------------------------------------------------
| Error reporting
|--------------------------------------------------------------------------
*/
error_reporting(E_ALL);
ini_set('display_errors', config('app.debug', false) ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/app.log');

set_exception_handler(static function (Throwable $e): void {
    $message = $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine();
    @error_log($message);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "[EXCEPTION] $message\n" . $e->getTraceAsString() . "\n");
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (config('app.debug', false) || !is_installed()) {
        // Setup phase or debug mode: surface the real error so a failed
        // installation can be diagnosed instead of showing a generic message.
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Error</title></head>'
            . '<body style="font-family:sans-serif;padding:2rem;">'
            . '<h1>Application error</h1>'
            . '<pre style="white-space:pre-wrap;background:#f5f5f5;padding:1rem;border:1px solid #ddd;">'
            . htmlspecialchars($message . "\n\n" . $e->getTraceAsString(), ENT_QUOTES, 'UTF-8')
            . '</pre><p><a href="' . e(url('/')) . '">Go home</a></p></body></html>';
    } elseif (!empty($GLOBALS['db_connect_error'])) {
        // Installed but the database cannot be reached: say so clearly without
        // disclosing the connection details (host/user) to anonymous visitors.
        // The full error is already in the application log (above).
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Database error</title></head>'
            . '<body style="font-family:sans-serif;padding:2rem;">'
            . '<h1>Database connection failed</h1>'
            . '<p>The application could not connect to its database. This usually happens when the '
            . 'database was moved, removed, or the credentials in <code>app/config/config.php</code> '
            . 'no longer match the server.</p>'
            . '<p>Check your database settings in <code>app/config/config.php</code>, or run '
            . '<a href="' . e(url('install.php')) . '">install.php</a> to fix them.</p>'
            . '</body></html>';
    } else {
        echo 'An unexpected error occurred. Please try again.';
    }
    exit(1);
});

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    // Deprecations should be logged, not throw runtime exceptions
    if ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
        @error_log("Deprecated: $message in $file on line $line");
        return true;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

/*
|--------------------------------------------------------------------------
| Session
|--------------------------------------------------------------------------
*/
App\Core\Session::bootstrap();

/*
|--------------------------------------------------------------------------
| Database
|--------------------------------------------------------------------------
| Only connect when a database has been configured (i.e. after install).
| This keeps install.php and CLI tooling working before config exists.
*/
if (config('db.database', '') !== '') {
    try {
        App\Core\Database::connect(config('db.host', '127.0.0.1'), config('db.port', '3306'), config('db.database', ''), config('db.username', 'root'), config('db.password', ''));
    } catch (\Throwable $e) {
        // Remember the failure so the installer (or the error page) can explain
        // it. On install.php we must NOT die here — the installer shows a
        // rescue form so a stale/unreachable config can be fixed in the browser.
        $GLOBALS['db_connect_error'] = $e->getMessage();
        $isInstaller = basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'install.php';
        if (!$isInstaller) {
            throw $e;
        }
    }
}
