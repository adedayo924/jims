<?php
/** @var array|null $user */
/** @var int $productsCount */
/** @var int $salesCount */
/** @var int $todayOrders */
/** @var float $todaySales */
/** @var int $lowStock */
/** @var int $expiringSoon */
/** @var array<int, array<string, mixed>> $recentSales */
?>
<div class="page-head">
    <div>
        <h1>Executive Dashboard</h1>
        <p class="muted">Welcome back, <?= e($user['name'] ?? 'User') ?>. Here is the operational overview of <?= e(current_store()['name'] ?? 'your store') ?>.</p>
    </div>
    <div class="btn-row">
        <a href="<?= e(url('/pos')) ?>" class="btn btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
            <span>Open POS Terminal</span>
        </a>
        <a href="<?= e(url('/reports')) ?>" class="btn">View Reports</a>
    </div>
</div>

<div class="stats">
    <div class="stat-card stat-card-primary">
        <div class="stat-header">
            <span class="stat-label">Total Products</span>
            <span class="stat-icon-wrap stat-icon-primary">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
            </span>
        </div>
        <div class="stat-value"><?= (int) $productsCount ?></div>
        <div class="stat-footer"><a href="<?= e(url('/products')) ?>">Browse products &rarr;</a></div>
    </div>

    <div class="stat-card stat-card-success">
        <div class="stat-header">
            <span class="stat-label">Today's Revenue</span>
            <span class="stat-icon-wrap stat-icon-success">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
            </span>
        </div>
        <div class="stat-value text-success"><?= e(money($todaySales)) ?></div>
        <div class="stat-footer muted"><?= (int) $todayOrders ?> transaction(s) today</div>
    </div>

    <div class="stat-card stat-card-info">
        <div class="stat-header">
            <span class="stat-label">Total Orders</span>
            <span class="stat-icon-wrap stat-icon-info">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
            </span>
        </div>
        <div class="stat-value"><?= (int) $salesCount ?></div>
        <div class="stat-footer"><a href="<?= e(url('/sales')) ?>">View all sales &rarr;</a></div>
    </div>

    <div class="stat-card stat-card-warning">
        <div class="stat-header">
            <span class="stat-label">Low Stock Alerts</span>
            <span class="stat-icon-wrap stat-icon-warning">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
            </span>
        </div>
        <div class="stat-value <?= $lowStock > 0 ? 'text-warning' : '' ?>"><?= (int) $lowStock ?></div>
        <div class="stat-footer"><a href="<?= e(url('/inventory?filter=low')) ?>">Review low stock &rarr;</a></div>
    </div>

    <div class="stat-card stat-card-danger">
        <div class="stat-header">
            <span class="stat-label">Expiring Soon</span>
            <span class="stat-icon-wrap stat-icon-danger">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            </span>
        </div>
        <div class="stat-value <?= $expiringSoon > 0 ? 'text-danger' : '' ?>"><?= (int) $expiringSoon ?></div>
        <div class="stat-footer"><a href="<?= e(url('/inventory')) ?>">Check expiry &rarr;</a></div>
    </div>
</div>

<div class="card">
    <div class="card-head-row">
        <h2>Quick Shortcuts</h2>
        <span class="hint">Frequently used operational modules</span>
    </div>
    <div class="quick-actions-grid">
        <a href="<?= e(url('/pos')) ?>" class="quick-action-tile quick-tile-primary">
            <span class="quick-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
            </span>
            <span class="quick-title">POS Terminal</span>
            <span class="quick-desc">Cashier register & checkout</span>
        </a>
        <a href="<?= e(url('/products/create')) ?>" class="quick-action-tile">
            <span class="quick-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            </span>
            <span class="quick-title">Add Product</span>
            <span class="quick-desc">Create new item or SKU</span>
        </a>
        <a href="<?= e(url('/purchases')) ?>" class="quick-action-tile">
            <span class="quick-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
            </span>
            <span class="quick-title">Stock In / Purchase</span>
            <span class="quick-desc">Record supplier delivery</span>
        </a>
        <a href="<?= e(url('/shifts')) ?>" class="quick-action-tile">
            <span class="quick-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 10"></polyline></svg>
            </span>
            <span class="quick-title">Cash Shifts</span>
            <span class="quick-desc">Open or close drawer shift</span>
        </a>
        <a href="<?= e(url('/reports')) ?>" class="quick-action-tile">
            <span class="quick-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
            </span>
            <span class="quick-title">Sales Analytics</span>
            <span class="quick-desc">P&L, COGS and margins</span>
        </a>
    </div>
</div>

<div class="card">
    <div class="card-head-row">
        <h2>Recent Sales</h2>
        <a href="<?= e(url('/sales')) ?>" class="btn btn-sm">View All Sales</a>
    </div>
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Recent sales</caption>
        <thead>
            <tr>
                <th scope="col">Invoice</th>
                <th scope="col">Date</th>
                <th scope="col">Customer</th>
                <th scope="col">Cashier</th>
                <th scope="col">Payment</th>
                <th scope="col" class="text-right">Total</th>
                <th scope="col" class="text-right">View</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recentSales as $sale): ?>
            <tr>
                <td><?= e($sale['invoice_number']) ?></td>
                <td><?= e(date('Y-m-d H:i', strtotime((string) $sale['created_at']))) ?></td>
                <td><?= e($sale['customer_name'] ?? 'Walk-in') ?></td>
                <td><?= e($sale['user_name'] ?? '-') ?></td>
                <td><?= e(ucfirst((string) $sale['payment_method'])) ?></td>
                <td class="text-right"><?= e(money($sale['total'])) ?></td>
                <td class="text-right"><a class="btn btn-sm" href="<?= e(url('/sales/' . $sale['id'])) ?>">View</a></td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($recentSales) === 0): ?>
            <tr><td colspan="7" class="empty">No sales yet. Head over to POS to make your first sale.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
