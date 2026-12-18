<?php

declare(strict_types=1);

namespace App\Core;

class Auth
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 15;

    public static function check(): bool
    {
        return self::id() !== null;
    }

    public static function id(): ?int
    {
        $id = Session::get('auth_user_id');

        return $id !== null ? (int) $id : null;
    }

    public static function user(): ?array
    {
        static $user = null;

        $id = self::id();
        if ($id === null) {
            return null;
        }

        if ($user === null || (int) $user['id'] !== $id) {
            $user = Database::fetch('SELECT * FROM users WHERE id = ? AND is_active = 1', [$id]);
        }

        return $user;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function isManagerOrAdmin(): bool
    {
        return in_array(self::role(), ['admin', 'manager'], true);
    }

    public static function attempt(string $email, string $password): bool
    {
        return self::attemptResult($email, $password)['ok'];
    }

    /**
     * @return array{ok: bool, needs_2fa: bool, message: string}
     */
    public static function attemptResult(string $email, string $password): array
    {
        $email = strtolower(trim($email));

        if (self::isThrottled($email)) {
            return ['ok' => false, 'needs_2fa' => false, 'message' => 'Too many failed attempts. Please wait 15 minutes and try again.'];
        }

        $user = Database::fetch('SELECT * FROM users WHERE email = ? AND is_active = 1', [$email]);

        if ($user === null || !password_verify($password, $user['password'])) {
            self::recordFailure($email);

            return ['ok' => false, 'needs_2fa' => false, 'message' => 'Invalid credentials. Please try again.'];
        }

        self::clearAttempts($email);
        self::recordAttempt($email, true);

        if ((int) ($user['two_factor_enabled'] ?? 0) === 1 && !empty($user['two_factor_secret'])) {
            Session::set('_2fa_user_id', (int) $user['id']);
            Session::set('_2fa_started_at', time());
            Session::regenerate();

            return ['ok' => false, 'needs_2fa' => true, 'message' => 'Enter the 6-digit code from your authenticator app.'];
        }

        self::login((int) $user['id']);

        return ['ok' => true, 'needs_2fa' => false, 'message' => ''];
    }

    public static function verifyTwoFactor(string $code): bool
    {
        $userId = (int) (Session::get('_2fa_user_id') ?? 0);
        $started = (int) (Session::get('_2fa_started_at') ?? 0);

        if ($userId <= 0 || time() - $started > 300) {
            self::clearTwoFactor();

            return false;
        }

        if (self::isThrottled((string) self::pendingTwoFactorEmail())) {
            return false;
        }

        $user = Database::fetch('SELECT * FROM users WHERE id = ? AND is_active = 1', [$userId]);
        if ($user === null) {
            self::recordFailure('2fa');
            Session::set('_2fa_error', 'Invalid or expired authentication session.');

            return false;
        }

        // 1. Try TOTP authenticator code
        $cleanTotp = preg_replace('/\D/', '', $code) ?? '';
        if (strlen($cleanTotp) === 6 && !empty($user['two_factor_secret']) && Totp::verify((string) $user['two_factor_secret'], $cleanTotp)) {
            self::clearTwoFactor();
            self::login((int) $user['id']);

            return true;
        }

        // 2. Try one-time backup recovery code
        $storedCodesJson = $user['two_factor_recovery_codes'] ?? null;
        if (!empty($storedCodesJson)) {
            $hashes = json_decode((string) $storedCodesJson, true);
            if (is_array($hashes)) {
                $remaining = TwoFactorRecovery::verifyAndConsume($code, $hashes);
                if ($remaining !== null) {
                    \App\Models\User::update((int) $user['id'], [
                        'two_factor_recovery_codes' => json_encode($remaining),
                    ]);
                    Audit::log('user.2fa_recovery_used', 'user', (int) $user['id']);
                    self::clearTwoFactor();
                    self::login((int) $user['id']);

                    $remCount = count($remaining);
                    if ($remCount > 0) {
                        flash_warning("Signed in using a backup recovery code. You have {$remCount} recovery code(s) remaining.");
                    } else {
                        flash_error("Signed in using your LAST backup recovery code! Please generate new backup codes or re-link your authenticator app in your Profile.");
                    }

                    return true;
                }
            }
        }

        self::recordFailure((string) ($user['email'] ?? '2fa'));
        Session::set('_2fa_error', 'Invalid authentication code or backup recovery code.');

        return false;
    }

    public static function pendingTwoFactorUser(): ?array
    {
        $userId = (int) (Session::get('_2fa_user_id') ?? 0);
        if ($userId <= 0) {
            return null;
        }

        return Database::fetch('SELECT id, name, email FROM users WHERE id = ? AND is_active = 1', [$userId]);
    }

    public static function pendingTwoFactorEmail(): ?string
    {
        return self::pendingTwoFactorUser()['email'] ?? null;
    }

    public static function clearTwoFactor(): void
    {
        Session::remove('_2fa_user_id');
        Session::remove('_2fa_started_at');
        Session::remove('_2fa_error');
    }

    public static function login(int $userId): void
    {
        Session::regenerate();
        Session::set('auth_user_id', $userId);
        Csrf::rotate();

        Database::query('UPDATE users SET last_login_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $userId]);
        $user = Database::fetch('SELECT email FROM users WHERE id = ?', [$userId]);
        if ($user !== null) {
            self::recordAttempt((string) $user['email'], true);
        }
        Audit::log('auth.login', 'user', $userId);
    }

    public static function logout(): void
    {
        $userId = self::id();
        if ($userId !== null) {
            Audit::log('auth.logout', 'user', $userId);
        }

        Session::remove('auth_user_id');
        Session::regenerate();
        Csrf::rotate();
        self::clearTwoFactor();
    }

    public static function isThrottled(string $email): bool
    {
        $email = strtolower(trim($email));

        if (Database::isConnected()) {
            try {
                $emailFailures = (int) Database::value(
                    'SELECT COUNT(*) FROM login_attempts
                     WHERE email = ? AND successful = 0 AND attempted_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)',
                    [$email, self::LOCKOUT_MINUTES]
                );
                $ipFailures = (int) Database::value(
                    'SELECT COUNT(*) FROM login_attempts
                     WHERE ip = ? AND successful = 0 AND attempted_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)',
                    [$_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', self::LOCKOUT_MINUTES]
                );

                return $emailFailures >= self::MAX_ATTEMPTS || $ipFailures >= (self::MAX_ATTEMPTS * 4);
            } catch (\Throwable $e) {
                // Fall back to the session store if the audit tables are unavailable.
            }
        }

        $key = self::throttleKey($email);
        $attempts = Session::get($key, []);
        $attempts = array_filter($attempts, static fn (int $ts): bool => $ts > time() - (self::LOCKOUT_MINUTES * 60));

        if (count($attempts) >= self::MAX_ATTEMPTS) {
            return true;
        }

        Session::set($key, array_values($attempts));

        return false;
    }

    private static function recordFailure(string $email): void
    {
        $key = self::throttleKey($email);
        $attempts = Session::get($key, []);
        $attempts[] = time();
        Session::set($key, array_values($attempts));
        self::recordAttempt($email, false);
    }

    private static function recordAttempt(string $email, bool $successful): void
    {
        if (!Database::isConnected()) {
            return;
        }

        try {
            Database::insert('login_attempts', [
                'email' => strtolower(trim($email)),
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                'successful' => $successful ? 1 : 0,
                'attempted_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            error_log('Login attempt log failed: ' . $e->getMessage());
        }
    }

    private static function clearAttempts(string $email): void
    {
        Session::remove(self::throttleKey($email));

        if (Database::isConnected()) {
            try {
                Database::query(
                    'DELETE FROM login_attempts WHERE email = ? AND successful = 0',
                    [strtolower(trim($email))]
                );
            } catch (\Throwable $e) {
                // ignore
            }
        }
    }

    private static function throttleKey(string $email): string
    {
        return '_login_attempts_' . md5(strtolower($email));
    }
}
