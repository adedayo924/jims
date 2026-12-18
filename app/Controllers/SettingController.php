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
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;

class SettingController
{
    private const CURRENCIES = [
        ['code' => 'NGN', 'symbol' => '₦'],
        ['code' => 'USD', 'symbol' => '$'],
        ['code' => 'EUR', 'symbol' => '€'],
        ['code' => 'GBP', 'symbol' => '£'],
        ['code' => 'KES', 'symbol' => 'KSh'],
        ['code' => 'GHS', 'symbol' => 'GH₵'],
        ['code' => 'ZAR', 'symbol' => 'R'],
        ['code' => 'INR', 'symbol' => '₹'],
    ];

    public function index(): string
    {
        $store = current_store();
        if ($store === null) {
            abort(500, 'No store configured.');
        }

        return view('settings.index', [
            'title' => 'Settings',
            'store' => $store,
            'currencies' => self::CURRENCIES,
            'expiryAlertDays' => (int) Setting::get('expiry_alert_days', 30),
        ]);
    }

    public function update(Request $request)
    {
        $store = current_store();
        if ($store === null) {
            abort(500, 'No store configured.');
        }

        $input = $request->all();
        $input['id'] = (int) $store['id'];
        if (isset($input['expiry_alert_days'])) {
            $input['expiry_alert_days'] = str_replace([' ', ','], '', trim((string) $input['expiry_alert_days']));
        }

        $errors = Validator::validate($input, [
            'name' => 'required|max:255',
            'code' => 'required|max:255',
            'currency' => 'required|max:3',
            'currency_symbol' => 'required|max:10',
            'email' => 'email',
            'expiry_alert_days' => 'required|integer|gte:1|lte:365',
        ]);

        if ($errors) {
            Session::flashOld($input);
            flash_errors($errors);

            return back('/settings');
        }

        Store::update((int) $store['id'], [
            'name' => trim((string) $input['name']),
            'code' => trim((string) $input['code']),
            'currency' => strtoupper(trim((string) $input['currency'])),
            'currency_symbol' => $input['currency_symbol'],
            'address' => ($input['address'] ?? '') ?: null,
            'phone' => ($input['phone'] ?? '') ?: null,
            'email' => ($input['email'] ?? '') ?: null,
        ]);

        Setting::set('expiry_alert_days', (int) $input['expiry_alert_days']);

        flash_success('Settings updated.');

        return back('/settings');
    }

    public function twoFaSetup(): string
    {
        $userId = (int) Auth::id();
        $user = User::find($userId);

        if (!$user) {
            abort(404, 'User not found.');
        }

        $secret = (string) (Session::get('_2fa_setup_secret') ?? '');
        if ($secret === '') {
            $secret = Totp::generateSecret();
            Session::set('_2fa_setup_secret', $secret);
        }

        $provisioningUri = Totp::provisioningUri(
            $secret,
            (string) ($user['email'] ?? $user['name'] ?? 'User'),
            (string) config('app.name', 'Jeilo IMS')
        );

        return view('settings.two-fa-setup', [
            'title' => 'Two-Factor Authentication Setup',
            'secret' => $secret,
            'provisioningUri' => $provisioningUri,
            'user' => $user,
        ]);
    }

    public function twoFaVerify(Request $request)
    {
        $code = preg_replace('/\D/', '', (string) $request->input('code', '')) ?? '';
        $userId = (int) Auth::id();
        $user = User::find($userId);
        $secret = (string) (Session::get('_2fa_setup_secret') ?? '');

        if (!$user || $secret === '') {
            flash_error('Please start the 2FA setup first.');

            return redirect('/settings/2fa-setup');
        }

        if (strlen($code) !== 6 || !Totp::verify($secret, $code)) {
            flash_error('Invalid or expired authentication code. Please check your authenticator app and try again.');

            return back('/settings/2fa-setup');
        }

        $recovery = TwoFactorRecovery::generate(8);
        User::update($userId, [
            'two_factor_secret' => $secret,
            'two_factor_enabled' => 1,
            'two_factor_recovery_codes' => json_encode($recovery['hashed']),
        ]);
        Session::remove('_2fa_setup_secret');
        Session::set('_2fa_new_recovery_codes', $recovery['plain']);

        Audit::log('user.2fa_enabled', 'user', $userId);
        flash_success('Two-factor authentication enabled successfully. Please save your backup recovery codes.');

        return redirect('/settings/2fa-recovery-codes');
    }

    public function twoFaRecoveryCodes(): string
    {
        $codes = Session::get('_2fa_new_recovery_codes');
        if (empty($codes) || !is_array($codes)) {
            return redirect('/settings');
        }

        return view('auth.recovery-codes', [
            'title' => '2FA Backup Recovery Codes',
            'codes' => $codes,
            'returnUrl' => url('/settings'),
            'user' => auth_user(),
        ]);
    }
}
