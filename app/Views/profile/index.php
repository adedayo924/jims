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
        <div style="margin: 1.25rem 0; padding: 1.25rem; background: var(--brand-50); border: 1px solid var(--line); border-radius: 10px;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.5rem;">
                <h3 style="font-size: 1rem; font-weight: 700; margin: 0; color: var(--ink);">Backup Recovery Codes</h3>
                <span class="badge <?= ($recoveryCount ?? 0) > 2 ? 'badge-info' : 'badge-danger' ?>">
                    <?= (int) ($recoveryCount ?? 0) ?> of 8 unused
                </span>
            </div>
            <p class="muted" style="font-size: 0.88rem; margin-bottom: 0.75rem;">
                Recovery codes allow you to regain access to your account if you lose or damage your phone. Each code can be used once.
            </p>

            <?php if (($recoveryCount ?? 0) <= 2): ?>
                <div class="flash flash-warning" style="margin: 0 0 1rem; font-size: 0.85rem; padding: 0.6rem 0.85rem;">
                    <span><strong>Warning:</strong> You only have <?= (int) ($recoveryCount ?? 0) ?> recovery code(s) remaining. Generate a new set to avoid getting locked out.</span>
                </div>
            <?php endif; ?>

            <details style="border: 1px solid var(--line); border-radius: 8px; padding: 0.75rem 1rem; background: #ffffff;">
                <summary style="font-weight: 600; cursor: pointer; color: var(--brand-700); font-size: 0.9rem;">
                    Generate New Backup Recovery Codes
                </summary>
                <form method="post" action="<?= e(url('/profile/2fa/recovery-codes/regenerate')) ?>" style="margin-top: 1rem;" data-confirm="Generate new backup recovery codes? Your existing recovery codes will become invalid immediately.">
                    <?= csrf_field() ?>
                    <p class="hint" style="margin-bottom: 0.75rem;">Enter your current password to create 8 fresh recovery codes. Any previous codes will be invalidated.</p>
                    <div class="form-group" style="max-width: 320px;">
                        <label for="regen_password">Current Password <span class="req">*</span></label>
                        <input type="password" id="regen_password" name="password" autocomplete="current-password" placeholder="Confirm your password" required>
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm">Regenerate Recovery Codes</button>
                </form>
            </details>
        </div>

        <form method="post" action="<?= e(url('/profile/2fa/disable')) ?>" data-confirm="Disable two-factor authentication? This will remove 2FA protection from your account." style="margin-top: 1.5rem; border-top: 1px solid var(--line); padding-top: 1.25rem;">
            <?= csrf_field() ?>
            <div class="form-group" style="max-width: 320px;">
                <label for="disable_password">Confirm your password to disable</label>
                <input type="password" id="disable_password" name="password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-danger">Disable 2FA</button>
        </form>
    <?php elseif ($setupSecret !== ''): ?>
        <p><span class="badge badge-warning">Setup in progress</span> Scan the QR code with your authenticator app, then enter the generated code.</p>
        
        <div style="text-align: center; margin: 1.25rem 0; padding: 1.25rem; background: var(--brand-50); border-radius: 10px; border: 1px solid var(--line);">
            <div id="profileQrCode" style="display: inline-block; padding: 10px; background: #ffffff; border-radius: 8px; border: 1px solid var(--line); box-shadow: var(--shadow); min-width: 180px; min-height: 180px;"></div>
            <p class="hint" style="margin-top: 0.5rem;">Scan with Google Authenticator, Microsoft Authenticator, or Authy</p>
        </div>

        <details style="margin-bottom: 1.25rem; border: 1px solid var(--line); border-radius: 6px; padding: 0.5rem 0.75rem; background: #fff;">
            <summary style="font-weight: 600; cursor: pointer; color: var(--brand-700); font-size: 0.85rem;">
                Cannot scan? View manual setup key
            </summary>
            <div style="margin-top: 0.75rem;">
                <div class="form-group">
                    <label for="setup_secret">Manual Setup Secret</label>
                    <input type="text" id="setup_secret" value="<?= e($setupSecret) ?>" readonly style="font-family: monospace; font-weight: 700;">
                </div>
                <div class="form-group">
                    <label for="setup_uri">Provisioning URI</label>
                    <textarea id="setup_uri" rows="2" readonly style="font-family: monospace; font-size: 0.8rem;"><?= e($setupUri) ?></textarea>
                </div>
            </div>
        </details>

        <form method="post" action="<?= e(url('/profile/2fa/enable')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="code">6-digit Code <span class="req">*</span></label>
                <input type="text" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="123456" required style="max-width: 180px; font-size: 1.2rem; letter-spacing: 0.2em; text-align: center;">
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
