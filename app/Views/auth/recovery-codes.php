<?php
/** @var array<string> $codes */
/** @var string $returnUrl */
/** @var array<string, mixed>|null $user */
$appName = (string) config('app.name', 'Jeilo IMS');
$userEmail = (string) ($user['email'] ?? auth_user()['email'] ?? 'User');
?>
<div class="page-head">
    <div>
        <h1>Backup Recovery Codes</h1>
        <p class="muted">Store these emergency recovery codes in a secure location.</p>
    </div>
</div>

<div class="card recovery-codes-card" style="max-width: 680px; margin: 0 auto;">
    <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1rem;">
        <span class="badge badge-success" style="font-size: 0.85rem; padding: 0.35rem 0.65rem;">2FA Active</span>
        <h2 style="margin: 0; font-size: 1.25rem;">Your Emergency Backup Codes</h2>
    </div>

    <div class="flash flash-warning" style="margin: 0 0 1.5rem; display: flex; align-items: flex-start; gap: 0.75rem;">
        <div>
            <strong style="display: block; margin-bottom: 0.25rem;">Keep these codes in a safe place.</strong>
            <span>If you ever lose, damage, or replace your phone, you can use these one-time codes to sign in. Each code can be used <strong>only once</strong>.</span>
        </div>
    </div>

    <!-- Codes Display Grid -->
    <div class="recovery-codes-grid" id="recoveryCodesList" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.75rem; margin-bottom: 1.75rem; padding: 1.25rem; background: var(--brand-50); border: 1px solid var(--line); border-radius: 12px;">
        <?php foreach ($codes as $index => $code): ?>
            <div style="display: flex; align-items: center; justify-content: space-between; background: #ffffff; border: 1px solid var(--line); border-radius: 8px; padding: 0.6rem 1rem; font-family: monospace; font-size: 1.15rem; font-weight: 700; letter-spacing: 0.08em; color: var(--ink); box-shadow: var(--shadow-sm);">
                <span style="font-size: 0.75rem; font-weight: 600; color: var(--muted); margin-right: 0.5rem; font-family: sans-serif;"><?= $index + 1 ?>.</span>
                <span><?= e($code) ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Action Bar -->
    <div style="display: flex; flex-wrap: wrap; gap: 0.65rem; margin-bottom: 1.5rem;">
        <button type="button" class="btn btn-sm" id="btnCopyCodes">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: -2px; margin-right: 4px;"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
            Copy All Codes
        </button>
        <button type="button" class="btn btn-sm" id="btnDownloadCodes">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: -2px; margin-right: 4px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
            Download Text (.txt)
        </button>
        <button type="button" class="btn btn-sm" id="btnPrintCodes">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: -2px; margin-right: 4px;"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
            Print
        </button>
    </div>

    <!-- Done / Acknowledge Confirmation -->
    <div style="border-top: 1px solid var(--line); padding-top: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
        <span class="hint">Be sure you have recorded or downloaded these codes before proceeding.</span>
        <a href="<?= e($returnUrl) ?>" class="btn btn-primary btn-lg">I Have Saved My Codes</a>
    </div>
</div>

<script nonce="<?= e(csp_nonce()) ?>">
(function() {
    var rawCodes = <?= json_encode($codes) ?>;
    var userEmail = <?= json_encode($userEmail) ?>;
    var appName = <?= json_encode($appName) ?>;
    var formattedText = appName + " - 2FA Emergency Backup Recovery Codes\n" +
        "Account: " + userEmail + "\n" +
        "Generated: " + new Date().toISOString().slice(0, 10) + "\n" +
        "-----------------------------------------\n" +
        rawCodes.map(function(c, i) { return (i + 1) + ". " + c; }).join("\n") +
        "\n-----------------------------------------\n" +
        "* NOTE: Each code can only be used once if you lose access to your authenticator app.";

    var copyBtn = document.getElementById('btnCopyCodes');
    if (copyBtn) {
        copyBtn.addEventListener('click', function() {
            navigator.clipboard.writeText(formattedText).then(function() {
                if (typeof showToast === 'function') {
                    showToast('All recovery codes copied to clipboard!', 'success');
                } else {
                    alert('All recovery codes copied to clipboard!');
                }
            }).catch(function() {
                var ta = document.createElement('textarea');
                ta.value = formattedText;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                if (typeof showToast === 'function') {
                    showToast('All recovery codes copied to clipboard!', 'success');
                } else {
                    alert('All recovery codes copied to clipboard!');
                }
            });
        });
    }

    var downloadBtn = document.getElementById('btnDownloadCodes');
    if (downloadBtn) {
        downloadBtn.addEventListener('click', function() {
            var blob = new Blob([formattedText], { type: 'text/plain;charset=utf-8' });
            var url = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = url;
            a.download = 'jeilo-ims-backup-recovery-codes.txt';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
            if (typeof showToast === 'function') {
                showToast('Recovery codes downloaded (.txt)', 'success');
            }
        });
    }

    var printBtn = document.getElementById('btnPrintCodes');
    if (printBtn) {
        printBtn.addEventListener('click', function() {
            window.print();
        });
    }
})();
</script>
