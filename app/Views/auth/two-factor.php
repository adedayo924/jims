<?php
$appName = (string) config('app.name', 'Jeilo IMS');
$pending = App\Core\Auth::pendingTwoFactorUser();
?>
<div class="login-wrap">
    <div class="login-card">
        <div class="login-brand">
            <img class="login-logo" src="<?= e(url('assets/img/logo.svg')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/img/logo.svg') ?>" alt="<?= e($appName) ?>" width="72" height="72">
            <h1 id="twoFaHeading">Two-Factor Authentication</h1>
            <?php if ($pending !== null): ?>
                <p id="twoFaSubheading">Enter the code for <strong><?= e($pending['email']) ?></strong>.</p>
            <?php else: ?>
                <p>Your authentication session has expired.</p>
            <?php endif; ?>
        </div>
        <?php if (!empty($error)): ?>
            <p class="alert alert-error" role="alert"><?= e($error) ?></p>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/login/2fa')) ?>" id="twoFaForm">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="code" id="codeLabel">Authentication Code</label>
                <input type="text" id="code" name="code" inputmode="numeric" pattern="([0-9]{6}|[A-Za-z0-9\-]{8,20})" maxlength="20" autocomplete="one-time-code" placeholder="000000" required autofocus style="text-align: center; font-size: 1.25rem; font-weight: 700; letter-spacing: 0.15em;">
                <small class="hint" id="codeHint" style="display: block; margin-top: 0.4rem; text-align: center;">Enter the 6-digit code from your authenticator app.</small>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg" id="btnSubmit">Verify &amp; Sign In</button>
            <button type="button" class="btn btn-link btn-sm" id="btnToggleRecovery" style="margin-top: 0.75rem; width: 100%; text-align: center; font-size: 0.88rem;">Lost phone? Use a backup recovery code</button>
        </form>
        <form method="post" action="<?= e(url('/login/2fa/cancel')) ?>" class="login-footer">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-link">Cancel and return to sign in</button>
        </form>
    </div>
</div>

<script nonce="<?= e(csp_nonce()) ?>">
(function() {
    var isRecovery = false;
    var toggleBtn = document.getElementById('btnToggleRecovery');
    var codeInput = document.getElementById('code');
    var codeLabel = document.getElementById('codeLabel');
    var codeHint = document.getElementById('codeHint');
    var submitBtn = document.getElementById('btnSubmit');

    if (toggleBtn && codeInput && codeLabel && codeHint && submitBtn) {
        toggleBtn.addEventListener('click', function() {
            isRecovery = !isRecovery;
            if (isRecovery) {
                codeLabel.textContent = 'Backup Recovery Code';
                codeInput.placeholder = 'XXXX-XXXX';
                codeInput.inputMode = 'text';
                codeInput.value = '';
                codeHint.textContent = 'Enter one of your 8-character backup recovery codes.';
                submitBtn.textContent = 'Verify with Recovery Code';
                toggleBtn.textContent = 'Use authenticator app code instead';
            } else {
                codeLabel.textContent = 'Authentication Code';
                codeInput.placeholder = '000000';
                codeInput.inputMode = 'numeric';
                codeInput.value = '';
                codeHint.textContent = 'Enter the 6-digit code from your authenticator app.';
                submitBtn.textContent = 'Verify & Sign In';
                toggleBtn.textContent = 'Lost phone? Use a backup recovery code';
            }
            codeInput.focus();
        });
    }
})();
</script>
