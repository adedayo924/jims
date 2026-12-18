<?php
/** @var array<int, array<string, mixed>> $products */
/** @var array<int, array<string, mixed>> $lowStock */
/** @var array<int, array<string, mixed>> $expiringSoon */
/** @var array<int, array<string, mixed>> $deadStock */
/** @var array<int, array<string, mixed>> $movements */
/** @var array<int, array<string, mixed>> $allProducts */
/** @var array<int, array<string, mixed>> $stores */
/** @var int $total */
/** @var int $page */
/** @var int $per_page */
/** @var int $last_page */
/** @var string $search */
/** @var string $filter */
/** @var int $expiryAlertDays */
$isManager = in_array(auth_role(), ['admin', 'manager'], true);
?>
<div class="page-head">
    <div>
        <h1>Inventory</h1>
        <p class="muted"><?= (int) $total ?> product(s) in the current view</p>
    </div>
    <div class="btn-row">
        <?php if ($isManager): ?>
        <a href="<?= e(url('/inventory/export')) ?>" class="btn" download="inventory_export.csv">Export CSV</a>
        <?php endif; ?>
        <a href="<?= e(url('/pos')) ?>" class="btn btn-primary">New Sale</a>
    </div>
</div>

<div class="stats">
    <div class="stat-card">
        <div class="stat-label">Low Stock</div>
        <div class="stat-value <?= count($lowStock) > 0 ? 'danger' : '' ?>"><?= count($lowStock) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Expiring Soon</div>
        <div class="stat-value <?= count($expiringSoon) > 0 ? 'danger' : '' ?>"><?= count($expiringSoon) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Dead Stock (90 days)</div>
        <div class="stat-value"><?= count($deadStock) ?></div>
    </div>
</div>

<?php if (count($expiringSoon) > 0): ?>
<div class="card">
    <h2>Expiry Alerts <span class="badge badge-danger"><?= (int) count($expiringSoon) ?></span>
        <small class="hint">within <?= (int) $expiryAlertDays ?> day(s) or already expired</small>
    </h2>
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Products nearing expiry</caption>
        <thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">SKU</th>
                <th scope="col" class="text-right">In Stock</th>
                <th scope="col">Expiry Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($expiringSoon as $p): ?>
            <tr>
                <td><?= e($p['name']) ?></td>
                <td><?= e($p['sku']) ?></td>
                <td class="text-right"><?= (int) $p['stock'] ?></td>
                <td>
                    <?php $expiryStatus = expiry_status($p['expiry_date'] ?? null, $expiryAlertDays); ?>
                    <span class="badge <?= e(expiry_badge_class($expiryStatus)) ?>"><?= e($p['expiry_date']) ?> <?= $expiryStatus === 'expired' ? '(Expired)' : '(Soon)' ?></span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

<?php if (count($lowStock) > 0): ?>
<div class="card">
    <h2>Reorder Suggestions <span class="badge badge-danger"><?= (int) count($lowStock) ?></span></h2>
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Products at or below reorder level</caption>
        <thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">SKU</th>
                <th scope="col" class="text-right">In Stock</th>
                <th scope="col" class="text-right">Reorder At</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lowStock as $p): ?>
            <tr>
                <td><?= e($p['name']) ?></td>
                <td><?= e($p['sku']) ?></td>
                <td class="text-right"><span class="badge badge-danger"><?= (int) $p['stock'] ?></span></td>
                <td class="text-right"><?= (int) $p['store_alert'] ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

<div class="filter-bar">
    <form method="get" action="<?= e(url('/inventory')) ?>" class="filter-bar-search">
        <input type="hidden" name="filter" value="<?= e($filter) ?>">
        <input type="search" name="search" value="<?= e($search) ?>" placeholder="Search by name, SKU or barcode...">
        <button type="submit" class="btn btn-primary">Search</button>
        <a href="<?= e(url('/inventory')) ?>" class="btn">Reset</a>
    </form>
    <?php if ($isManager): ?>
    <form method="post" action="<?= e(url('/report-presets')) ?>" class="filter-bar-preset">
        <?= csrf_field() ?>
        <input type="hidden" name="filter_type" value="<?= e($filter) ?>">
        <input type="hidden" name="search_term" value="<?= e($search) ?>">
        <label class="sr-only" for="quickPresetName">Preset name</label>
        <input type="text" id="quickPresetName" name="name" class="preset-name-input" maxlength="191" placeholder="Preset name..." required>
        <button type="submit" class="btn btn-sm" title="Save current filter as preset">Save Preset</button>
        <a href="<?= e(url('/report-presets')) ?>" class="btn btn-sm" title="Manage saved presets">Presets</a>
    </form>
    <?php endif; ?>
</div>

<div class="tab-row" role="navigation" aria-label="Inventory filters">
    <a class="tab <?= $filter === 'in' ? 'active' : '' ?>" href="<?= e(url('/inventory?filter=in')) ?>">In Stock</a>
    <a class="tab <?= $filter === 'low' ? 'active' : '' ?>" href="<?= e(url('/inventory?filter=low')) ?>">Low Stock</a>
    <a class="tab <?= $filter === 'out' ? 'active' : '' ?>" href="<?= e(url('/inventory?filter=out')) ?>">Out of Stock</a>
    <a class="tab <?= $filter === 'all' ? 'active' : '' ?>" href="<?= e(url('/inventory?filter=all')) ?>">All Products</a>
</div>

<div class="card">
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Inventory products</caption>
        <thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">SKU</th>
                <th scope="col">Category</th>
                <th scope="col">Unit</th>
                <th scope="col" class="text-right">Sell Price</th>
                <th scope="col" class="text-right">In Stock</th>
                <th scope="col" class="text-right">Alert Level</th>
                <th scope="col">Expiry</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
            <tr>
                <td><?= e($p['name']) ?></td>
                <td><?= e($p['sku']) ?></td>
                <td><?= e($p['category_name'] ?? '-') ?></td>
                <td><?= e($p['unit_name'] ?? '-') ?></td>
                <td class="text-right"><?= e(money($p['sell_price'])) ?></td>
                <td class="text-right">
                    <span class="badge <?= (int) $p['stock'] <= (int) $p['store_alert'] ? 'badge-danger' : 'badge-success' ?>"><?= (int) $p['stock'] ?></span>
                </td>
                <td class="text-right"><?= (int) $p['store_alert'] ?></td>
                <td>
                    <?php $expiryStatus = expiry_status($p['expiry_date'] ?? null, $expiryAlertDays); ?>
                    <?php if ($expiryStatus !== null): ?>
                        <span class="badge <?= e(expiry_badge_class($expiryStatus)) ?>"><?= e($p['expiry_date']) ?></span>
                    <?php else: ?>
                        <span class="muted">-</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($products) === 0): ?>
            <tr><td colspan="8" class="empty">No products match this view<?= $search !== '' ? ' for your search' : '' ?>.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?= partial('partials.pagination', ['total' => $total, 'page' => $page, 'per_page' => $per_page, 'last_page' => $last_page]) ?>

<?php if ($isManager): ?>
<div class="grid-2">
    <div class="card">
        <h2>Stock Adjustment</h2>
        <p class="muted">Use positive numbers to add stock, negative to remove.</p>
        <form method="post" action="<?= e(url('/inventory/adjust')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="adjust_product">Product</label>
                <select id="adjust_product" name="product_id" required>
                    <option value="">-- Select Product --</option>
                    <?php foreach ($allProducts as $p): ?>
                        <option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?> (<?= e($p['sku']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="adjust_quantity">Quantity Change</label>
                <input type="number" id="adjust_quantity" name="quantity" step="1" placeholder="e.g. 5 or -3" required>
            </div>
            <div class="form-group">
                <label for="adjust_note">Reason / Note</label>
                <input type="text" id="adjust_note" name="note" placeholder="Stock count correction, damage, etc.">
            </div>
            <button type="submit" class="btn btn-primary">Save Adjustment</button>
        </form>
    </div>

    <div class="card">
        <h2>Transfer Stock</h2>
        <?php if (count($stores) === 0): ?>
            <p class="muted">Add another active store before transferring stock.</p>
        <?php else: ?>
        <form method="post" action="<?= e(url('/inventory/transfer')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="transfer_product">Product</label>
                <select id="transfer_product" name="product_id" required>
                    <option value="">-- Select Product --</option>
                    <?php foreach ($allProducts as $p): ?>
                        <option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?> (<?= e($p['sku']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="store_to">Destination Store</label>
                <select id="store_to" name="store_to" required>
                    <option value="">-- Select Store --</option>
                    <?php foreach ($stores as $store): ?>
                        <option value="<?= (int) $store['id'] ?>"><?= e($store['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="transfer_quantity">Quantity</label>
                <input type="number" id="transfer_quantity" name="quantity" min="1" step="1" required>
            </div>
            <div class="form-group">
                <label for="transfer_note">Note</label>
                <input type="text" id="transfer_note" name="note">
            </div>
            <button type="submit" class="btn btn-primary">Transfer Stock</button>
        </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if (count($deadStock) > 0): ?>
<div class="card">
    <h2>Dead Stock <small class="hint">No sales in the last 90 days</small></h2>
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Products with stock but no recent sales</caption>
        <thead><tr><th scope="col">Name</th><th scope="col">SKU</th><th scope="col" class="text-right">In Stock</th><th scope="col" class="text-right">Stock Value</th></tr></thead>
        <tbody>
            <?php foreach ($deadStock as $p): ?>
            <tr>
                <td><?= e($p['name']) ?></td>
                <td><?= e($p['sku']) ?></td>
                <td class="text-right"><?= (int) $p['stock'] ?></td>
                <td class="text-right"><?= e(money((float) $p['stock'] * (float) $p['cost_price'])) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <h2>Recent Stock Movements</h2>
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Recent stock ledger entries</caption>
        <thead><tr><th scope="col">Date</th><th scope="col">Product</th><th scope="col">Type</th><th scope="col" class="text-right">Change</th><th scope="col">By</th><th scope="col">Note</th></tr></thead>
        <tbody>
            <?php foreach ($movements as $movement): ?>
            <tr>
                <td><?= e(date('Y-m-d H:i', strtotime((string) $movement['created_at']))) ?></td>
                <td><?= e($movement['product_name']) ?> <small class="muted"><?= e($movement['sku']) ?></small></td>
                <td><?= e(ucfirst(str_replace('_', ' ', (string) $movement['type']))) ?></td>
                <td class="text-right"><span class="badge <?= (int) $movement['quantity'] < 0 ? 'badge-danger' : 'badge-success' ?>"><?= (int) $movement['quantity'] > 0 ? '+' : '' ?><?= (int) $movement['quantity'] ?></span></td>
                <td><?= e($movement['user_name'] ?? '-') ?></td>
                <td><?= e($movement['note'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($movements) === 0): ?>
            <tr><td colspan="6" class="empty">No stock movements recorded yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
