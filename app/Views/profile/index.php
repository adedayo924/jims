<?php
/** @var array<string, mixed> $user */
/** @var string $setupSecret */
/** @var string $setupUri */
$enabled = (int) ($user['two_factor_enabled'] ?? 0) === 1;
?>
<div class="page-head">
    <div>
        <h1>My Profile</h1>
        <p class="muted">Manage your account details and sign-in security.</p>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Account Details</h2>
        <form method="post" action="<?= e(url('/profile')) ?>">
            <?= csrf_field() ?>
            <?= method_field('PUT') ?>
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" value="<?= e(old('name', (string) $user['name'])) ?>" required>
                <?= field_error('name') ?>
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?= e(old('email', (string) $user['email'])) ?>" autocomplete="username" required>
                <?= field_error('email') ?>
            </div>
            <div class="form-group">
                <label>Role</label>
                <input type="text" value="<?= e(ucfirst((string) $user['role'])) ?>" disabled>
            </div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
    </div>

    <div class="card">
        <h2>Change Password</h2>
        <form method="post" action="<?= e(url('/profile/password')) ?>">
            <?= csrf_field() ?>
            <?= method_field('PUT') ?>
            <div class="form-group">
                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
            </div>
            <div class="form-group">
                <label for="password">New Password</label>
                <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>
                <small class="hint">At least 8 characters.</small>
            </div>
            <div class="form-group">
                <label for="password_confirmation">Confirm New Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" required>
            </div>
            <button type="submit" class="btn btn-primary">Update Password</button>
        </form>
    </div>
</div>

<div class="card">
    <h2>Two-Factor Authentication</h2>
    <?php if ($enabled): ?>
        <p><span class="badge badge-success">Enabled</span> Your account requires an authenticator code when signing in.</p>

        <!-- Recovery Codes Status & Actions -->
        <div class="recovery-panel">
            <div class="recovery-panel-head">
                <h3 class="recovery-panel-title">Backup Recovery Codes</h3>
                <span class="badge <?= ($recoveryCount ?? 0) > 2 ? 'badge-primary' : 'badge-danger' ?>">
                    <?= (int) ($recoveryCount ?? 0) ?> of 8 unused
                </span>
            </div>
            <p class="muted recovery-panel-desc">
                Recovery codes allow you to regain access to your account if you lose or damage your phone. Each code can be used once.
            </p>

            <?php if (($recoveryCount ?? 0) <= 2): ?>
                <div class="flash flash-warning recovery-warning">
                    <span><strong>Warning:</strong> You only have <?= (int) ($recoveryCount ?? 0) ?> recovery code(s) remaining. Generate a new set to avoid getting locked out.</span>
                </div>
            <?php endif; ?>

            <details class="accordion-box">
                <summary class="accordion-summary">
                    Generate New Backup Recovery Codes
                </summary>
                <form method="post" action="<?= e(url('/profile/2fa/recovery-codes/regenerate')) ?>" class="mt-2" data-confirm="Generate new backup recovery codes? Your existing recovery codes will become invalid immediately.">
                    <?= csrf_field() ?>
                    <p class="hint mb-2">Enter your current password to create 8 fresh recovery codes. Any previous codes will be invalidated.</p>
                    <div class="form-group max-w-sm">
                        <label for="regen_password">Current Password <span class="req">*</span></label>
                        <input type="password" id="regen_password" name="password" autocomplete="current-password" placeholder="Confirm your password" required>
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm">Regenerate Recovery Codes</button>
                </form>
            </details>
        </div>

        <form method="post" action="<?= e(url('/profile/2fa/disable')) ?>" data-confirm="Disable two-factor authentication? This will remove 2FA protection from your account." class="twofa-disable-form">
            <?= csrf_field() ?>
            <div class="form-group max-w-sm">
                <label for="disable_password">Confirm your password to disable</label>
                <input type="password" id="disable_password" name="password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-danger">Disable 2FA</button>
        </form>
    <?php elseif ($setupSecret !== ''): ?>
        <p><span class="badge badge-warning">Setup in progress</span> Scan the QR code with your authenticator app, then enter the generated code.</p>
        
        <div class="qr-setup-box">
            <div id="profileQrCode" class="qr-frame"></div>
            <p class="hint mt-1">Scan with Google Authenticator, Microsoft Authenticator, or Authy</p>
        </div>

        <details class="accordion-box mb-2">
            <summary class="accordion-summary">
                Cannot scan? View manual setup key
            </summary>
            <div class="mt-2">
                <div class="form-group">
                    <label for="setup_secret">Manual Setup Secret</label>
                    <input type="text" id="setup_secret" value="<?= e($setupSecret) ?>" readonly class="mono-input">
                </div>
                <div class="form-group">
                    <label for="setup_uri">Provisioning URI</label>
                    <textarea id="setup_uri" rows="2" readonly class="mono-textarea"><?= e($setupUri) ?></textarea>
                </div>
            </div>
        </details>

        <form method="post" action="<?= e(url('/profile/2fa/enable')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="code">6-digit Code <span class="req">*</span></label>
                <input type="text" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="123456" required class="totp-code-input">
            </div>
            <button type="submit" class="btn btn-success">Enable 2FA</button>
        </form>

        <script src="<?= e(url('assets/js/qrcode.min.js')) ?>"></script>
        <script nonce="<?= e(csp_nonce()) ?>">
        (function() {
            var qrEl = document.getElementById('profileQrCode');
            var uri = <?= json_encode($setupUri) ?>;
            if (qrEl && typeof QRCode !== 'undefined') {
                new QRCode(qrEl, {
                    text: uri,
                    width: 180,
                    height: 180,
                    colorDark: '#241a2e',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
            }
        })();
        </script>
    <?php else: ?>
        <p><span class="badge">Disabled</span> Add a second factor to protect your account.</p>
        <form method="post" action="<?= e(url('/profile/2fa/start')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-primary">Start 2FA Setup</button>
        </form>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Account Activity</h2>
    <dl class="detail-list">
        <div><dt>Last sign-in</dt><dd><?= !empty($user['last_login_at']) ? e(date('Y-m-d H:i', strtotime((string) $user['last_login_at']))) : 'Never' ?></dd></div>
        <div><dt>Password last changed</dt><dd><?= !empty($user['password_changed_at']) ? e(date('Y-m-d H:i', strtotime((string) $user['password_changed_at']))) : 'Unknown' ?></dd></div>
        <div><dt>Account created</dt><dd><?= !empty($user['created_at']) ? e(date('Y-m-d', strtotime((string) $user['created_at']))) : '-' ?></dd></div>
    </dl>
</div>
