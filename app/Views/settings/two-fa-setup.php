<?php
/** @var array<string, mixed> $user */
/** @var string $secret */
/** @var string $provisioningUri */
?>
<div class="page-head">
    <div>
        <h1>Two-Factor Authentication Setup</h1>
        <p class="muted">Add an extra layer of security to your JIMS account.</p>
    </div>
</div>

<div class="card" style="max-width: 640px; margin: 0 auto;">
    <h2 style="margin-bottom: 0.5rem;">Configure Authenticator App</h2>
    <p class="muted" style="margin-bottom: 1.5rem; font-size: 0.9rem;">
        Scan the QR code below using Google Authenticator, Microsoft Authenticator, 1Password, or Authy.
    </p>

    <!-- QR Code Scan Section -->
    <div style="text-align: center; margin: 1.5rem 0 2rem; padding: 1.5rem; background: var(--brand-50); border-radius: 12px; border: 1px solid var(--line);">
        <label style="display: block; font-weight: 700; margin-bottom: 1rem; color: var(--ink);">Scan QR Code with your camera</label>
        <div id="qrcodeContainer" style="display: inline-block; padding: 12px; background: #ffffff; border-radius: 10px; border: 1px solid var(--line); box-shadow: var(--shadow); min-width: 224px; min-height: 224px;"></div>
        <p class="hint" style="margin-top: 0.75rem;">Open your authenticator app and tap <strong>+ (Add account)</strong> &gt; <strong>Scan QR code</strong>.</p>
    </div>

    <!-- Manual Key Accordion / Section -->
    <details style="margin-bottom: 1.75rem; border: 1px solid var(--line); border-radius: 8px; padding: 0.75rem 1rem; background: #fff;">
        <summary style="font-weight: 600; cursor: pointer; color: var(--brand-700); font-size: 0.9rem;">
            Cannot scan the QR code? Click for Manual Entry Key
        </summary>
        <div style="margin-top: 1rem;">
            <div class="form-group">
                <label for="secretInput">Manual Setup Secret Key</label>
                <div style="display: flex; gap: 0.5rem; align-items: center;">
                    <input type="text" id="secretInput" value="<?= e($secret) ?>" readonly style="flex: 1; font-family: monospace; font-size: 1.1rem; letter-spacing: 0.08em; font-weight: 700; background: var(--brand-50); text-align: center;">
                    <button type="button" class="btn btn-sm" id="copyBtn">Copy</button>
                </div>
                <small class="hint">In your authenticator app, choose "Enter setup key", name it <code><?= e($user['email'] ?? 'JIMS') ?></code>, and paste this key.</small>
            </div>

            <div class="form-group" style="margin-top: 1rem;">
                <label for="provisioningUri">Provisioning URI</label>
                <textarea id="provisioningUri" rows="2" readonly style="font-family: monospace; font-size: 0.82rem; background: var(--brand-50);"><?= e($provisioningUri) ?></textarea>
            </div>
        </div>
    </details>

    <!-- Verification Form -->
    <form method="post" action="<?= e(url('/settings/2fa-verify')) ?>">
        <?= csrf_field() ?>

        <div class="form-group" style="border-top: 2px solid var(--line); padding-top: 1.5rem;">
            <label for="codeInput" style="font-size: 1rem; font-weight: 700;">Enter 6-Digit Verification Code <span class="req">*</span></label>
            <input type="text" id="codeInput" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="123456" required autofocus style="max-width: 220px; font-size: 1.35rem; font-weight: 700; letter-spacing: 0.25em; text-align: center;">
            <small class="hint">Enter the 6-digit code currently shown in your authenticator app to activate 2FA.</small>
        </div>

        <div class="btn-row" style="margin-top: 1.75rem; display: flex; justify-content: space-between; align-items: center;">
            <a href="<?= e(url('/settings')) ?>" class="btn">Cancel</a>
            <button type="submit" class="btn btn-primary btn-lg">Verify &amp; Enable 2FA</button>
        </div>
    </form>
</div>

<script src="<?= e(url('assets/js/qrcode.min.js')) ?>"></script>
<script nonce="<?= e(csp_nonce()) ?>">
(function() {
    var qrEl = document.getElementById('qrcodeContainer');
    var uri = <?= json_encode($provisioningUri) ?>;

    if (qrEl && typeof QRCode !== 'undefined') {
        new QRCode(qrEl, {
            text: uri,
            width: 200,
            height: 200,
            colorDark: '#241a2e',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });
    }

    var copyBtn = document.getElementById('copyBtn');
    if (copyBtn) {
        copyBtn.addEventListener('click', function() {
            var secretInput = document.getElementById('secretInput');
            if (secretInput) {
                secretInput.select();
                navigator.clipboard.writeText(secretInput.value).then(function() {
                    if (typeof showToast === 'function') {
                        showToast('Secret key copied to clipboard!', 'success');
                    } else {
                        alert('Secret key copied to clipboard!');
                    }
                }).catch(function() {
                    document.execCommand('copy');
                    if (typeof showToast === 'function') {
                        showToast('Secret key copied to clipboard!', 'success');
                    }
                });
            }
        });
    }
})();
</script>
