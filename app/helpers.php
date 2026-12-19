<?php

declare(strict_types=1);

use App\Core\Session;
use App\Core\Response;
use App\Core\View;

/*
|--------------------------------------------------------------------------
| Global helper functions
|--------------------------------------------------------------------------
*/

/** Read a configuration value using dot notation. */
function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['config'] ?? [];
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

/** Escape a value for safe HTML output. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Guard a CSV cell against Excel formula injection (=, +, @, and formula-like -). */
function csv_cell(mixed $value): string
{
    $value = (string) $value;
    if ($value === '') {
        return $value;
    }

    $first = $value[0];
    if (in_array($first, ['=', '+', '@'], true)) {
        return "'" . $value;
    }

    if ($first === '-' && isset($value[1]) && $value[1] !== '-' && !ctype_digit($value[1]) && $value[1] !== '.') {
        return "'" . $value;
    }

    return $value;
}

/** Base path of the application on disk. */
function base_path(string $path = ''): string
{
    $path = ltrim($path, '/');

    return $path === '' ? ROOT_PATH : ROOT_PATH . '/' . $path;
}

/**
 * Base URL of the application, computed at runtime from SCRIPT_NAME.
 * Works in a sub-directory (WAMP: /ims/) and at the domain root
 * (InfinityFree: /).
 */
function base_url(string $path = ''): string
{
    static $base = null;

    if ($base === null) {
        $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/');
    }

    $path = ltrim($path, '/');

    return $base . '/' . $path;
}

/** Generate an application URL (alias for base_url). */
function url(string $path = ''): string
{
    return base_url($path);
}

/** Detect the scheme + host + base path of the running application. */
function app_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');

    return $scheme . '://' . $host . $base;
}

/** Is the application installed? */
function is_installed(): bool
{
    return (bool) config('app.installed', false);
}

/** Is passwordless demo mode enabled for public showcase? */
function is_demo_mode(): bool
{
    if ((bool) config('app.demo', false)) {
        return true;
    }

    if (defined('APP_PATH') && is_file(APP_PATH . '/config/demo.enabled')) {
        return true;
    }

    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));

    return $host === 'jims.infinityfree.io';
}

/** Redirect to a URL (via Location header) and stop. */
function redirect(string $path, int $status = 302): never
{
    Response::redirect($path, $status);
}

/** Redirect back to the referer, or a fallback. */
function back(string $fallback = '/'): never
{
    Response::back($fallback);
}

/** Render a view inside the default layout and stop. */
function view(string $view, array $data = [], ?string $layout = 'layouts.app'): string
{
    return View::render($view, $data, $layout);
}

/** Render a partial (no layout) and return the string. */
function partial(string $view, array $data = []): string
{
    return View::render($view, $data, null);
}

/** Send a JSON response and stop. */
function json(mixed $data, int $status = 200, array $headers = []): never
{
    Response::json($data, $status, $headers);
}

/** Abort the request with an HTTP error and stop. */
function abort(int $code, string $message = ''): never
{
    Response::abort($code, $message);
}

/** Currently authenticated user id, or null. */
function auth_id(): ?int
{
    return App\Core\Auth::id();
}

/** Currently authenticated user record, or null. */
function auth_user(): ?array
{
    return App\Core\Auth::user();
}

/** Old input value for re-populating forms after a validation error. */
function old(string $key, string $default = ''): string
{
    $old = Session::old($key);

    return $old !== null ? (string) $old : $default;
}

/** CSRF token for the current session. */
function csrf_token(): string
{
    return App\Core\Csrf::token();
}

/** Hidden input field carrying the CSRF token. */
function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

/** Hidden method override field for PUT / PATCH / DELETE. */
function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
}

/** Current authenticated user's role (shortcut). */
function auth_role(): ?string
{
    return App\Core\Auth::role();
}

/** Store id for the current user: their assigned store, or the default store. */
function user_store_id(): int
{
    $user = auth_user();
    if (!empty($user['store_id'])) {
        return (int) $user['store_id'];
    }

    $store = App\Models\Store::default();

    return (int) ($store['id'] ?? 0);
}

/** Store record for the current user, falling back to the default store. */
function current_store(): ?array
{
    static $resolved = false;
    static $store = null;

    if (!$resolved) {
        $resolved = true;
        $store = App\Models\Store::find(user_store_id()) ?? App\Models\Store::default();
    }

    return $store;
}

/** Per-request nonce used by the Content-Security-Policy header and inline scripts. */
function csp_nonce(): string
{
    static $nonce = null;

    if ($nonce === null) {
        $nonce = base64_encode(random_bytes(16));
    }

    return $nonce;
}

/** Format a money amount with the current store's currency symbol. */
function money(mixed $amount): string
{
    static $symbol = null;

    if ($symbol === null) {
        $symbol = (current_store()['currency_symbol'] ?? '₦');
    }

    return $symbol . number_format((float) $amount, 2);
}

/** Convert text into a URL-friendly slug. */
function slugify(string $text): string
{
    $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
    return $slug !== '' ? $slug : 'item-' . time();
}

/** 'active' class for the nav bar when the current path starts with $prefix. */
function nav_active(string $prefix): string
{
    $path = App\Core\Request::capture()->path();
    $prefix = '/' . trim($prefix, '/');

    return ($path === $prefix || str_starts_with($path, $prefix . '/')) ? ' class="active"' : '';
}

/** Flash success/error helpers. */
function flash_success(string $message): void
{
    Session::flash('success', $message);
}

function flash_info(string $message): void
{
    Session::flash('info', $message);
}

function flash_warning(string $message): void
{
    Session::flash('warning', $message);
}

function flash_error(string $message): void
{
    Session::flash('error', $message);
}

/** Flash a full validation-errors array so fields can render errors inline. */
function flash_errors(array $errors): void
{
    Session::flash('errors', $errors);
}

/** Inline error message markup for a field, or an empty string. */
function field_error(string $key): string
{
    $errors = Session::flashNow('errors');

    if (!is_array($errors) || empty($errors[$key])) {
        return '';
    }

    return '<small class="error">' . e((string) $errors[$key]) . '</small>';
}

/**
 * Expiry status of a product relative to today and the alert window.
 * Returns 'expired', 'expiring' (within $alertDays from today), or null.
 */
function expiry_status(?string $date, int $alertDays): ?string
{
    if ($date === null || $date === '') {
        return null;
    }

    $ts = strtotime($date);
    if ($ts === false) {
        return null;
    }

    $today = strtotime(date('Y-m-d'));

    if ($ts < $today) {
        return 'expired';
    }

    if ($ts <= strtotime('+' . max(0, $alertDays) . ' days', $today)) {
        return 'expiring';
    }

    return null;
}

/** Badge CSS class for an expiry status, or '' when there is none. */
function expiry_badge_class(?string $status): string
{
    return match ($status) {
        'expired' => 'badge-danger',
        'expiring' => 'badge-warning',
        default => '',
    };
}
