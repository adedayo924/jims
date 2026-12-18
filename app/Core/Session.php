<?php

declare(strict_types=1);

namespace App\Core;

class Session
{
    private static array $oldInput = [];
    private static bool $oldInputLoaded = false;

    public static function start(?string $name = null): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if ($name) {
            session_name($name);
        }

        // Ensure session save path is writable, falling back to app/storage/sessions
        $savePath = session_save_path();
        $needCustomPath = false;
        if (empty($savePath) || !@is_dir($savePath)) {
            $needCustomPath = true;
        } else {
            $testFile = rtrim($savePath, '\\/') . '/.sess_test_' . uniqid();
            if (@file_put_contents($testFile, '1') === false) {
                $needCustomPath = true;
            } else {
                @unlink($testFile);
            }
        }

        if ($needCustomPath && defined('STORAGE_PATH')) {
            $storageSessions = STORAGE_PATH . '/sessions';
            if (!@is_dir($storageSessions)) {
                @mkdir($storageSessions, 0755, true);
            }
            session_save_path($storageSessions);
        }

        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    /**
     * Called once per request from bootstrap. Moves flash/old input that was
     * queued during the previous request into the "current" buckets.
     */
    public static function bootstrap(): void
    {
        static::start(config('session.name', 'jeilo_ims_session'));

        if (isset($_SESSION['_flash_next'])) {
            $_SESSION['_flash_now'] = $_SESSION['_flash_next'];
            unset($_SESSION['_flash_next']);
        } else {
            unset($_SESSION['_flash_now']);
        }

        if (isset($_SESSION['_old_next'])) {
            static::$oldInput = $_SESSION['_old_next'];
            unset($_SESSION['_old_next']);
        }

        static::$oldInputLoaded = true;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function all(): array
    {
        return $_SESSION ?? [];
    }

    /** Queue a flash message that will be available on the NEXT request. */
    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash_next'][$key] = $value;
    }

    /** Retrieve a flash message queued for the CURRENT request. */
    public static function flashNow(string $key, mixed $default = null): mixed
    {
        return $_SESSION['_flash_now'][$key] ?? $default;
    }

    /** All flash messages for the current request. */
    public static function flashes(): array
    {
        return $_SESSION['_flash_now'] ?? [];
    }

    /** Queue old input for the next request (validation re-population). */
    public static function flashOld(array $data): void
    {
        $_SESSION['_old_next'] = $data;
    }

    /** Retrieve queued old input for the current request. */
    public static function old(string $key, mixed $default = null): mixed
    {
        if (!static::$oldInputLoaded) {
            static::$oldInput = $_SESSION['_old'] ?? [];
            static::$oldInputLoaded = true;
        }

        return static::$oldInput[$key] ?? $default;
    }

    public static function regenerate(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE || headers_sent()) {
            return;
        }

        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
}
