<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\Totp;
use App\Core\Validator;

class AuthController
{
    public function showLoginForm(): string
    {
        return view('auth.login', ['title' => 'Sign In']);
    }

    public function login(Request $request)
    {
        $errors = Validator::validate($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($errors) {
            Session::flashOld($request->all());
            flash_error($errors['email'] ?? $errors['password'] ?? 'Invalid credentials.');

            return back('/login');
        }

        $result = Auth::attemptResult(
            (string) $request->input('email'),
            (string) $request->input('password')
        );

        if ($result['needs_2fa']) {
            return redirect('/login/2fa');
        }

        if (!$result['ok']) {
            Session::flashOld(['email' => (string) $request->input('email')]);
            flash_error($result['message']);

            return back('/login');
        }

        return redirect(auth_role() === 'cashier' ? '/pos' : '/dashboard');
    }

    public function showTwoFactorForm(): string
    {
        if (Auth::pendingTwoFactorUser() === null) {
            redirect('/login');
        }

        return view('auth.two-factor', [
            'title' => 'Two-Factor Authentication',
            'error' => (string) (Session::get('_2fa_error') ?? ''),
        ]);
    }

    public function verifyTwoFactor(Request $request)
    {
        $code = (string) $request->input('code', '');

        if (!Auth::verifyTwoFactor($code)) {
            return redirect('/login/2fa');
        }

        return redirect(auth_role() === 'cashier' ? '/pos' : '/dashboard');
    }

    public function cancelTwoFactor()
    {
        Auth::clearTwoFactor();

        return redirect('/login');
    }

    public function logout()
    {
        Auth::logout();

        return redirect('/login');
    }
}
