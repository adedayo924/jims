<?php
$role = auth_role();
$isManager = in_array($role, ['admin', 'manager'], true);
$path = App\Core\Request::capture()->path();
?>
<nav class="mobile-nav" aria-label="Mobile navigation">
    <?php if ($isManager): ?>
        <a href="<?= e(url('/dashboard')) ?>" class="mobile-nav-link <?= $path === '/dashboard' ? 'active' : '' ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
            <span>Dashboard</span>
        </a>
    <?php endif; ?>

    <a href="<?= e(url('/pos')) ?>" class="mobile-nav-link mobile-nav-pos <?= $path === '/pos' ? 'active' : '' ?>">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
        <span>POS Terminal</span>
    </a>

    <?php if ($isManager): ?>
        <div class="mobile-nav-group">
            <div class="mobile-group-title">Catalog & Stock</div>
            <a href="<?= e(url('/products')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/products') ? 'active' : '' ?>">Products</a>
            <a href="<?= e(url('/inventory')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/inventory') ? 'active' : '' ?>">Inventory</a>
            <a href="<?= e(url('/purchases')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/purchases') ? 'active' : '' ?>">Purchases</a>
            <a href="<?= e(url('/suppliers')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/suppliers') ? 'active' : '' ?>">Suppliers</a>
            <a href="<?= e(url('/warehouses')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/warehouses') ? 'active' : '' ?>">Warehouses</a>
        </div>

        <div class="mobile-nav-group">
            <div class="mobile-group-title">Sales & Customers</div>
            <a href="<?= e(url('/sales')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/sales') ? 'active' : '' ?>">Sales Records</a>
            <a href="<?= e(url('/returns')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/returns') ? 'active' : '' ?>">Returns & Refunds</a>
            <a href="<?= e(url('/customers')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/customers') ? 'active' : '' ?>">Customers</a>
            <a href="<?= e(url('/distributors')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/distributors') ? 'active' : '' ?>">Distributors</a>
        </div>

        <div class="mobile-nav-group">
            <div class="mobile-group-title">Finance & Analytics</div>
            <a href="<?= e(url('/shifts')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/shifts') ? 'active' : '' ?>">Cash Shifts</a>
            <a href="<?= e(url('/expenses')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/expenses') ? 'active' : '' ?>">Expenses</a>
            <a href="<?= e(url('/reports')) ?>" class="mobile-nav-link <?= $path === '/reports' ? 'active' : '' ?>">Sales Reports</a>
            <a href="<?= e(url('/reports/commissions')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/reports/commissions') ? 'active' : '' ?>">Commissions</a>
            <a href="<?= e(url('/report-presets')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/report-presets') ? 'active' : '' ?>">Report Presets</a>
            <a href="<?= e(url('/audit-logs')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/audit-logs') ? 'active' : '' ?>">Audit Logs</a>
        </div>

        <div class="mobile-nav-group">
            <div class="mobile-group-title">Administration</div>
            <a href="<?= e(url('/settings')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/settings') ? 'active' : '' ?>">Store Settings</a>
            <?php if ($role === 'admin'): ?>
                <a href="<?= e(url('/users')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/users') ? 'active' : '' ?>">User Management</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="mobile-nav-group">
            <div class="mobile-group-title">Operations</div>
            <a href="<?= e(url('/sales')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/sales') ? 'active' : '' ?>">Sales Records</a>
            <a href="<?= e(url('/returns')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/returns') ? 'active' : '' ?>">Returns</a>
            <a href="<?= e(url('/inventory')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/inventory') ? 'active' : '' ?>">Inventory</a>
            <a href="<?= e(url('/shifts')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/shifts') ? 'active' : '' ?>">Cash Shifts</a>
            <a href="<?= e(url('/reports')) ?>" class="mobile-nav-link <?= str_starts_with($path, '/reports') ? 'active' : '' ?>">Reports</a>
        </div>
    <?php endif; ?>
</nav>
