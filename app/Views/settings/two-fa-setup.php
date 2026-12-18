<?php
/** @var array<string, mixed> $user */
/** @var string $secret */
/** @var string $provisioningUri */
?>
<div class="page-head">
    <div>
        <h1>Two-Factor Authentication Setup</h1>
        <p class="muted">Add an extra layer of security to your Jeilo IMS account.</p>
    </div>
</div>

<div class="card card-centered-md">
    <h2 class="mb-2">Configure Authenticator App</h2>
    <p class="muted mb-2">
        Scan the QR code below using Google Authenticator, Microsoft Authenticator, 1Password, or Authy.
    </p>

    <!-- QR Code Scan Section -->
    <div class="qr-setup-box">
        <label class="qr-label">Scan QR Code with your camera</label>
        <div id="qrcodeContainer" class="qr-frame"></div>
        <p class="hint mt-1">Open your authenticator app and tap <strong>+ (Add account)</strong> &gt; <strong>Scan QR code</strong>.</p>
    </div>

    <!-- Manual Key Accordion / Section -->
    <details class="accordion-box mb-2">
        <summary class="accordion-summary">
            Cannot scan the QR code? Click for Manual Entry Key
        </summary>
        <div class="mt-2">
            <div class="form-group">
                <label for="secretInput">Manual Setup Secret Key</label>
                <div class="input-with-action">
                    <input type="text" id="secretInput" value="<?= e($secret) ?>" readonly class="mono-input">
                    <button type="button" class="btn btn-sm" id="copyBtn">Copy</button>
                </div>
                <small class="hint">In your authenticator app, choose "Enter setup key", name it <code><?= e($user['email'] ?? 'Jeilo IMS') ?></code>, and paste this key.</small>
            </div>

            <div class="form-group mt-2">
                <label for="provisioningUri">Provisioning URI</label>
                <textarea id="provisioningUri" rows="2" readonly class="mono-textarea"><?= e($provisioningUri) ?></textarea>
            </div>
        </div>
    </details>

    <!-- Verification Form -->
    <form method="post" action="<?= e(url('/settings/2fa-verify')) ?>">
        <?= csrf_field() ?>

        <div class="form-group twofa-disable-form">
            <label for="codeInput">Enter 6-Digit Verification Code <span class="req">*</span></label>
            <input type="text" id="codeInput" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="123456" required autofocus class="totp-code-input">
            <small class="hint hint-block">Enter the 6-digit code currently shown in your authenticator app to activate 2FA.</small>
        </div>

        <div class="btn-row btn-row-between mt-2">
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
