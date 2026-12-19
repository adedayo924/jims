<?php
/** @var string $content */
$user = auth_user();
$store = current_store();
$storeName = $store['name'] ?? 'Jeilo IMS';
$symbol = $store['currency_symbol'] ?? '₦';
$posLayout = !empty($posLayout);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#6d28d9">
    <title><?= e($title ?? $storeName) ?> | <?= e($storeName) ?></title>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= e(url('assets/img/favicon.svg')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/img/favicon.svg') ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(url('assets/img/favicon-32.png')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/img/favicon-32.png') ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= e(url('assets/img/favicon-16.png')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/img/favicon-16.png') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(url('assets/img/apple-touch-icon.png')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/img/apple-touch-icon.png') ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/css/app.css') ?>">
    <script nonce="<?= e(csp_nonce()) ?>">
        window.APP_BASE = <?= json_encode(url('/')) ?>;
        window.APP_CSRF = <?= json_encode(csrf_token()) ?>;
        window.APP_SYMBOL = <?= json_encode($symbol) ?>;
        window.APP_CURRENCY = <?= json_encode($store['currency'] ?? 'NGN') ?>;
    </script>
</head>
<body class="<?= $posLayout ? 'pos-page' : ($user === null ? 'auth-page' : '') ?>">

<a class="skip-link" href="#main-content">Skip to main content</a>

<?php if ($user !== null): ?>
<header class="topbar">
    <div class="topbar-inner">
        <div class="brand-wrap">
            <?php if (!$posLayout): ?>
                <button type="button" id="mobileNavToggle" class="mobile-nav-toggle" aria-label="Toggle navigation menu" aria-expanded="false">
                    <span class="bar"></span>
                    <span class="bar"></span>
                    <span class="bar"></span>
                </button>
            <?php endif; ?>
            <a class="brand" href="<?= e(url('/')) ?>">
                <img class="brand-logo" src="<?= e(url('assets/img/logo.svg')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/img/logo.svg') ?>" alt="<?= e($storeName) ?>" width="34" height="34">
                <span class="brand-name"><?= e($storeName) ?></span>
            </a>
        </div>

        <?php if (!$posLayout): ?>
            <?= partial('partials.nav') ?>
        <?php else: ?>
            <nav class="pos-topbar-links" aria-label="POS quick navigation">
                <?php if (in_array(auth_role(), ['admin', 'manager'], true)): ?>
                    <a href="<?= e(url('/dashboard')) ?>" class="btn btn-sm">&larr; Dashboard</a>
                <?php endif; ?>
                <a href="<?= e(url('/sales')) ?>" class="btn btn-sm">Sales</a>
                <a href="<?= e(url('/shifts')) ?>" class="btn btn-sm">Cash Shift</a>
            </nav>
        <?php endif; ?>

        <div class="user-menu">
            <?php if ($posLayout): ?>
            <button type="button" id="copilotTopBtn" class="btn btn-sm copilot-top-btn" title="Open Jeilo AI Copilot (Alt+K)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9L12 3z"></path></svg>
                <span class="copilot-top-label">Copilot</span>
            </button>
            <?php endif; ?>
            <a class="user-chip" href="<?= e(url('/profile')) ?>" title="Account settings">
                <span class="user-avatar"><?= e(strtoupper(substr((string) ($user['name'] ?? 'U'), 0, 1))) ?></span>
                <span class="user-meta">
                    <span class="user-name"><?= e($user['name']) ?></span>
                    <span class="user-role"><?= e(ucfirst((string) $user['role'])) ?></span>
                </span>
            </a>
            <form method="post" action="<?= e(url('/logout')) ?>" class="inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-ghost-danger" title="Log out">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    <span class="logout-label">Logout</span>
                </button>
            </form>
        </div>
    </div>
</header>

<?php if (!$posLayout): ?>
    <div id="mobileDrawerOverlay" class="mobile-drawer-overlay" aria-hidden="true"></div>
    <aside id="mobileDrawer" class="mobile-drawer" aria-label="Mobile navigation menu">
        <div class="mobile-drawer-head">
            <div class="brand">
                <img class="brand-logo" src="<?= e(url('assets/img/logo.svg')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/img/logo.svg') ?>" alt="<?= e($storeName) ?>" width="32" height="32">
                <span class="brand-name"><?= e($storeName) ?></span>
            </div>
            <button type="button" id="mobileDrawerClose" class="mobile-drawer-close" aria-label="Close navigation">&times;</button>
        </div>
        <div class="mobile-drawer-body">
            <?= partial('partials.mobile-nav') ?>
        </div>
        <div class="mobile-drawer-footer">
            <a class="mobile-user-profile" href="<?= e(url('/profile')) ?>">
                <span class="user-avatar"><?= e(strtoupper(substr((string) ($user['name'] ?? 'U'), 0, 1))) ?></span>
                <div class="user-meta">
                    <div class="user-name"><?= e($user['name']) ?></div>
                    <div class="user-role"><?= e(ucfirst((string) $user['role'])) ?></div>
                </div>
            </a>
        </div>
    </aside>
<?php endif; ?>
<?php endif; ?>

<?= partial('partials.flash') ?>

<main id="main-content" class="<?= $posLayout ? 'container pos-container' : ($user === null ? 'auth-main' : 'container') ?>">
    <?= $content ?>
</main>

<dialog id="confirmDialog" class="confirm-dialog" aria-labelledby="confirmTitle">
    <h2 id="confirmTitle">Please confirm</h2>
    <p id="confirmMessage"></p>
    <div class="confirm-actions">
        <button type="button" class="btn" id="confirmCancel">Cancel</button>
        <button type="button" class="btn btn-danger" id="confirmAccept">Confirm</button>
    </div>
</dialog>

<?php if ($user !== null): ?>
    <?= partial('partials.barcode-scanner-modal') ?>
    <?= partial('partials.copilot-widget') ?>
<?php endif; ?>

<?php if ($posLayout): ?>
<script nonce="<?= e(csp_nonce()) ?>" id="pos-store" type="application/json"><?= json_encode([
    'name' => $storeName,
    'address' => $store['address'] ?? '',
    'phone' => $store['phone'] ?? '',
]) ?></script>
<?php endif; ?>

<script src="<?= e(url('assets/js/barcode-scanner.js')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/js/barcode-scanner.js') ?>"></script>
<script src="<?= e(url('assets/js/app.js')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/js/app.js') ?>"></script>
<?php if ($user !== null): ?>
<script src="<?= e(url('assets/js/copilot.js')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/js/copilot.js') ?>"></script>
<?php endif; ?>
</body>
</html>
