<?php

declare(strict_types=1);

namespace App\Core;

class Csrf
{
    public static function token(): string
    {
        if (!Session::has('_csrf')) {
            Session::set('_csrf', bin2hex(random_bytes(32)));
        }

        return (string) Session::get('_csrf');
    }

    public static function rotate(): void
    {
        Session::set('_csrf', bin2hex(random_bytes(32)));
    }

    public static function verify(Request $request): bool
    {
        $sent = $request->input('_token') ?? $request->header('X-CSRF-TOKEN');

        if (!is_string($sent) || $sent === '') {
            return false;
        }

        return hash_equals(self::token(), $sent);
    }
}
