<?php $appName = (string) config('app.name', 'Jeilo IMS'); ?>
<div class="login-wrap">
    <div class="login-card">
        <div class="login-brand">
            <img class="login-logo" src="<?= e(url('assets/img/logo.svg')) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/img/logo.svg') ?>" alt="<?= e($appName) ?>" width="72" height="72">
            <h1><?= e($appName) ?></h1>
            <p>Point of Sale Management System</p>
        </div>
        <form method="post" action="<?= e(url('/login')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" placeholder="you@example.com" autocomplete="username" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Your password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg">Sign In</button>
        </form>
        <?php if (is_demo_mode()): ?>
            <div class="login-demo-divider"><span>or</span></div>
            <a href="<?= e(url('/demo')) ?>" class="btn btn-demo btn-block btn-lg">Open Live Demo (No Sign-In)</a>
        <?php endif; ?>
        <p class="login-footer">Authorized personnel only.</p>
    </div>
</div>
