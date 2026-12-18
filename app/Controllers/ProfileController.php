<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\Totp;
use App\Core\TwoFactorRecovery;
use App\Core\Validator;
use App\Models\User;

class ProfileController
{
    public function index(): string
    {
        $user = User::findOrFail((int) Auth::id());
        $setupSecret = (string) (Session::get('_2fa_setup_secret') ?? '');

        return view('profile.index', [
            'title' => 'My Profile',
            'user' => $user,
            'setupSecret' => $setupSecret,
            'setupUri' => $setupSecret !== ''
                ? Totp::provisioningUri($setupSecret, (string) $user['email'], (string) config('app.name', 'Jeilo IMS'))
                : '',
            'recoveryCount' => TwoFactorRecovery::countRemaining($user['two_factor_recovery_codes'] ?? null),
        ]);
    }

    public function update(Request $request)
    {
        $input = $request->all();
        $input['id'] = Auth::id();

        $errors = Validator::validate($input, [
            'name' => 'required|max:255',
            'email' => 'required|email|unique:users,email',
        ]);

        if ($errors) {
            Session::flashOld($input);
            flash_errors($errors);

            return back('/profile');
        }

        User::update((int) Auth::id(), [
            'name' => trim((string) $input['name']),
            'email' => strtolower(trim((string) $input['email'])),
        ]);

        Audit::log('profile.updated', 'user', (int) Auth::id());
        flash_success('Profile updated.');

        return redirect('/profile');
    }

    public function updatePassword(Request $request)
    {
        $current = (string) $request->input('current_password', '');
        $new = (string) $request->input('password', '');
        $confirm = (string) $request->input('password_confirmation', '');
        $user = User::findOrFail((int) Auth::id());

        if (!password_verify($current, (string) $user['password'])) {
            flash_error('Your current password is incorrect.');

            return back('/profile');
        }

        if (strlen($new) < 8) {
            flash_error('The new password must be at least 8 characters.');

            return back('/profile');
        }

        if ($new !== $confirm) {
            flash_error('The new passwords do not match.');

            return back('/profile');
        }

        User::update((int) Auth::id(), [
            'password' => password_hash($new, PASSWORD_DEFAULT),
            'password_changed_at' => date('Y-m-d H:i:s'),
        ]);

        Audit::log('profile.password_changed', 'user', (int) Auth::id());
        flash_success('Password changed.');

        return redirect('/profile');
    }

    public function startTwoFactor()
    {
        Session::set('_2fa_setup_secret', Totp::generateSecret());
        flash_success('Scan the new secret with your authenticator app, then enter a code to enable 2FA.');

        return redirect('/profile');
    }

    public function enableTwoFactor(Request $request)
    {
        $secret = (string) (Session::get('_2fa_setup_secret') ?? '');
        $code = (string) $request->input('code', '');

        if ($secret === '' || !Totp::verify($secret, $code)) {
            flash_error('Enter a valid 6-digit code from your authenticator app.');

            return back('/profile');
        }

        $recovery = TwoFactorRecovery::generate(8);
        User::update((int) Auth::id(), [
            'two_factor_secret' => $secret,
            'two_factor_enabled' => 1,
            'two_factor_recovery_codes' => json_encode($recovery['hashed']),
        ]);
        Session::remove('_2fa_setup_secret');
        Session::set('_2fa_new_recovery_codes', $recovery['plain']);

        Audit::log('profile.2fa_enabled', 'user', (int) Auth::id());
        flash_success('Two-factor authentication enabled successfully. Please save your backup recovery codes.');

        return redirect('/profile/2fa/recovery-codes');
    }

    public function showRecoveryCodes(): string
    {
        $codes = Session::get('_2fa_new_recovery_codes');
        if (empty($codes) || !is_array($codes)) {
            return redirect('/profile');
        }

        return view('auth.recovery-codes', [
            'title' => '2FA Backup Recovery Codes',
            'codes' => $codes,
            'returnUrl' => url('/profile'),
            'user' => auth_user(),
        ]);
    }

    public function regenerateRecoveryCodes(Request $request)
    {
        $user = User::findOrFail((int) Auth::id());

        if (empty($user['two_factor_enabled'])) {
            flash_error('Two-factor authentication is not enabled on your account.');

            return redirect('/profile');
        }

        if (!password_verify((string) $request->input('password', ''), (string) $user['password'])) {
            flash_error('Incorrect password. Password confirmation is required to regenerate backup codes.');

            return back('/profile');
        }

        $recovery = TwoFactorRecovery::generate(8);
        User::update((int) Auth::id(), [
            'two_factor_recovery_codes' => json_encode($recovery['hashed']),
        ]);
        Session::set('_2fa_new_recovery_codes', $recovery['plain']);

        Audit::log('profile.2fa_recovery_regenerated', 'user', (int) Auth::id());
        flash_success('New recovery codes generated. Your previous recovery codes have been invalidated.');

        return redirect('/profile/2fa/recovery-codes');
    }

    public function disableTwoFactor(Request $request)
    {
        $user = User::findOrFail((int) Auth::id());

        if (!password_verify((string) $request->input('password', ''), (string) $user['password'])) {
            flash_error('Password is incorrect.');

            return back('/profile');
        }

        User::update((int) Auth::id(), [
            'two_factor_secret' => null,
            'two_factor_enabled' => 0,
            'two_factor_recovery_codes' => null,
        ]);

        Audit::log('profile.2fa_disabled', 'user', (int) Auth::id());
        flash_success('Two-factor authentication disabled.');

        return redirect('/profile');
    }
}
