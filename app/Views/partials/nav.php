<?php
$role = auth_role();
$isManager = in_array($role, ['admin', 'manager'], true);
$path = App\Core\Request::capture()->path();

$isCatalogActive = str_starts_with($path, '/products') || str_starts_with($path, '/inventory') || str_starts_with($path, '/purchases') || str_starts_with($path, '/suppliers') || str_starts_with($path, '/warehouses');
$isSalesActive = str_starts_with($path, '/sales') || str_starts_with($path, '/returns') || str_starts_with($path, '/customers') || str_starts_with($path, '/distributors');
$isFinanceActive = str_starts_with($path, '/shifts') || str_starts_with($path, '/expenses') || str_starts_with($path, '/reports') || str_starts_with($path, '/audit-logs');
$isSettingsActive = str_starts_with($path, '/settings') || str_starts_with($path, '/users');
?>
<nav class="main-nav desktop-nav" aria-label="Main navigation">
    <?php if ($isManager): ?>
        <a href="<?= e(url('/dashboard')) ?>" class="nav-link <?= $path === '/dashboard' ? 'active' : '' ?>">
            <svg class="nav-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
            <span>Dashboard</span>
        </a>
    <?php endif; ?>

    <a href="<?= e(url('/pos')) ?>" class="nav-link nav-link-pos <?= $path === '/pos' ? 'active' : '' ?>">
        <svg class="nav-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
        <span>POS Terminal</span>
    </a>

    <?php if ($isManager): ?>
        <div class="nav-dropdown">
            <button type="button" class="nav-link nav-dropdown-btn <?= $isCatalogActive ? 'active' : '' ?>" aria-expanded="false" aria-haspopup="true">
                <svg class="nav-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                <span>Catalog & Stock</span>
                <svg class="chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
            <div class="nav-dropdown-menu" role="menu">
                <a href="<?= e(url('/products')) ?>" class="dropdown-item <?= str_starts_with($path, '/products') ? 'active' : '' ?>" role="menuitem">
                    <strong>Products</strong>
                    <span class="item-desc">Catalog items, prices & categories</span>
                </a>
                <a href="<?= e(url('/inventory')) ?>" class="dropdown-item <?= str_starts_with($path, '/inventory') ? 'active' : '' ?>" role="menuitem">
                    <strong>Inventory</strong>
                    <span class="item-desc">Current stock, low stock & alerts</span>
                </a>
                <a href="<?= e(url('/purchases')) ?>" class="dropdown-item <?= str_starts_with($path, '/purchases') ? 'active' : '' ?>" role="menuitem">
                    <strong>Purchases</strong>
                    <span class="item-desc">Purchase orders & stock receipts</span>
                </a>
                <a href="<?= e(url('/suppliers')) ?>" class="dropdown-item <?= str_starts_with($path, '/suppliers') ? 'active' : '' ?>" role="menuitem">
                    <strong>Suppliers</strong>
                    <span class="item-desc">Vendor directory & payables</span>
                </a>
                <a href="<?= e(url('/warehouses')) ?>" class="dropdown-item <?= str_starts_with($path, '/warehouses') ? 'active' : '' ?>" role="menuitem">
                    <strong>Warehouses</strong>
                    <span class="item-desc">Storage locations & facilities</span>
                </a>
            </div>
        </div>

        <div class="nav-dropdown">
            <button type="button" class="nav-link nav-dropdown-btn <?= $isSalesActive ? 'active' : '' ?>" aria-expanded="false" aria-haspopup="true">
                <svg class="nav-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                <span>Sales & Orders</span>
                <svg class="chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
            <div class="nav-dropdown-menu" role="menu">
                <a href="<?= e(url('/sales')) ?>" class="dropdown-item <?= str_starts_with($path, '/sales') ? 'active' : '' ?>" role="menuitem">
                    <strong>Sales Records</strong>
                    <span class="item-desc">Completed sales & receipts</span>
                </a>
                <a href="<?= e(url('/returns')) ?>" class="dropdown-item <?= str_starts_with($path, '/returns') ? 'active' : '' ?>" role="menuitem">
                    <strong>Returns & Refunds</strong>
                    <span class="item-desc">Returned items & customer credits</span>
                </a>
                <a href="<?= e(url('/customers')) ?>" class="dropdown-item <?= str_starts_with($path, '/customers') ? 'active' : '' ?>" role="menuitem">
                    <strong>Customers</strong>
                    <span class="item-desc">Customer balances & credit limits</span>
                </a>
                <a href="<?= e(url('/distributors')) ?>" class="dropdown-item <?= str_starts_with($path, '/distributors') ? 'active' : '' ?>" role="menuitem">
                    <strong>Distributors</strong>
                    <span class="item-desc">Sales reps & commission management</span>
                </a>
            </div>
        </div>

        <div class="nav-dropdown">
            <button type="button" class="nav-link nav-dropdown-btn <?= $isFinanceActive ? 'active' : '' ?>" aria-expanded="false" aria-haspopup="true">
                <svg class="nav-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                <span>Finance & Reports</span>
                <svg class="chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
            <div class="nav-dropdown-menu" role="menu">
                <a href="<?= e(url('/shifts')) ?>" class="dropdown-item <?= str_starts_with($path, '/shifts') ? 'active' : '' ?>" role="menuitem">
                    <strong>Cash Shifts</strong>
                    <span class="item-desc">Register drawer floats & reconciliation</span>
                </a>
                <a href="<?= e(url('/expenses')) ?>" class="dropdown-item <?= str_starts_with($path, '/expenses') ? 'active' : '' ?>" role="menuitem">
                    <strong>Expenses</strong>
                    <span class="item-desc">Operating costs & petty cash outflows</span>
                </a>
                <a href="<?= e(url('/reports')) ?>" class="dropdown-item <?= $path === '/reports' ? 'active' : '' ?>" role="menuitem">
                    <strong>Sales Reports</strong>
                    <span class="item-desc">Revenue, COGS, gross & net margins</span>
                </a>
                <a href="<?= e(url('/reports/commissions')) ?>" class="dropdown-item <?= str_starts_with($path, '/reports/commissions') ? 'active' : '' ?>" role="menuitem">
                    <strong>Commission Reports</strong>
                    <span class="item-desc">Distributor commissions ledger</span>
                </a>
                <a href="<?= e(url('/report-presets')) ?>" class="dropdown-item <?= str_starts_with($path, '/report-presets') ? 'active' : '' ?>" role="menuitem">
                    <strong>Report Presets</strong>
                    <span class="item-desc">Saved inventory & report filters</span>
                </a>
                <a href="<?= e(url('/audit-logs')) ?>" class="dropdown-item <?= str_starts_with($path, '/audit-logs') ? 'active' : '' ?>" role="menuitem">
                    <strong>Audit Logs</strong>
                    <span class="item-desc">System security & activity trail</span>
                </a>
            </div>
        </div>

        <div class="nav-dropdown">
            <button type="button" class="nav-link nav-dropdown-btn <?= $isSettingsActive ? 'active' : '' ?>" aria-expanded="false" aria-haspopup="true">
                <svg class="nav-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                <span>Settings</span>
                <svg class="chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
            <div class="nav-dropdown-menu" role="menu">
                <a href="<?= e(url('/settings')) ?>" class="dropdown-item <?= str_starts_with($path, '/settings') ? 'active' : '' ?>" role="menuitem">
                    <strong>Store Settings</strong>
                    <span class="item-desc">Business details, currency & receipt config</span>
                </a>
                <?php if ($role === 'admin'): ?>
                    <a href="<?= e(url('/users')) ?>" class="dropdown-item <?= str_starts_with($path, '/users') ? 'active' : '' ?>" role="menuitem">
                        <strong>User Management</strong>
                        <span class="item-desc">Staff accounts, roles & access permissions</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <a href="<?= e(url('/sales')) ?>" class="nav-link <?= str_starts_with($path, '/sales') ? 'active' : '' ?>">Sales</a>
        <a href="<?= e(url('/returns')) ?>" class="nav-link <?= str_starts_with($path, '/returns') ? 'active' : '' ?>">Returns</a>
        <a href="<?= e(url('/inventory')) ?>" class="nav-link <?= str_starts_with($path, '/inventory') ? 'active' : '' ?>">Inventory</a>
        <a href="<?= e(url('/shifts')) ?>" class="nav-link <?= str_starts_with($path, '/shifts') ? 'active' : '' ?>">Shifts</a>
        <a href="<?= e(url('/reports')) ?>" class="nav-link <?= str_starts_with($path, '/reports') ? 'active' : '' ?>">Reports</a>
    <?php endif; ?>
</nav>
