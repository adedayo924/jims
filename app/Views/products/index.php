<?php
/** @var array<int, array<string, mixed>> $products */
/** @var array<int, array<string, mixed>> $categories */
/** @var int $total */
/** @var int $page */
/** @var int $per_page */
/** @var int $last_page */
/** @var string $search */
/** @var int $categoryId */
/** @var int $expiryAlertDays */
?>
<div class="page-head">
    <div>
        <h1>Products</h1>
        <p class="muted"><?= (int) $total ?> product(s)</p>
    </div>
    <div class="btn-row">
        <a href="<?= e(url('/products/create')) ?>" class="btn btn-primary">Add Product</a>
        <a href="<?= e(url('/products/template')) ?>" class="btn" download="products_template.csv">Download Template</a>
        <a href="<?= e(url('/products/export')) ?>" class="btn" download="products_export.csv">Export CSV</a>
        <a href="<?= e(url('/products/categories')) ?>" class="btn">Categories</a>
        <a href="<?= e(url('/products/brands')) ?>" class="btn">Brands</a>
        <a href="<?= e(url('/products/units')) ?>" class="btn">Units</a>
    </div>
</div>

<form method="get" action="<?= e(url('/products')) ?>" class="filter-bar">
    <input type="search" name="search" value="<?= e($search) ?>" placeholder="Search by name, SKU or barcode...">
    <select name="category_id">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $categoryId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Filter</button>
</form>

<div class="card">
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Products</caption>
        <thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">SKU</th>
                <th scope="col">Category</th>
                <th scope="col">Brand</th>
                <th scope="col">Unit</th>
                <th scope="col" class="text-right">Cost</th>
                <th scope="col" class="text-right">Price</th>
                <th scope="col" class="text-right">Tax</th>
                <th scope="col" class="text-right">Comm.%</th>
                <th scope="col" class="text-right">Stock</th>
                <th scope="col">Expiry</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
            <tr>
                <td><?= e($p['name']) ?></td>
                <td><?= e($p['sku']) ?></td>
                <td><?= e($p['category_name'] ?? '-') ?></td>
                <td><?= e($p['brand_name'] ?? '-') ?></td>
                <td><?= e($p['unit_name'] ?? '-') ?></td>
                <td class="text-right"><?= e(money($p['cost_price'])) ?></td>
                <td class="text-right"><?= e(money($p['sell_price'])) ?></td>
                <td class="text-right"><?= e(number_format((float) $p['tax_rate'], 2)) ?>%</td>
                <td class="text-right"><?= e(number_format((float) $p['commission_rate'], 2)) ?>%</td>
                <td class="text-right">
                    <span class="badge <?= (int) $p['stock'] <= (int) $p['alert_quantity'] ? 'badge-danger' : 'badge-success' ?>"><?= (int) $p['stock'] ?></span>
                </td>
                <td>
                    <?php $expiryStatus = expiry_status($p['expiry_date'] ?? null, $expiryAlertDays); ?>
                    <?php if ($expiryStatus !== null): ?>
                        <span class="badge <?= e(expiry_badge_class($expiryStatus)) ?>"><?= e($p['expiry_date']) ?> <?= $expiryStatus === 'expired' ? '(Expired)' : '(Soon)' ?></span>
                    <?php else: ?>
                        <span class="muted">-</span>
                    <?php endif; ?>
                </td>
                <td><?= $p['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge">Inactive</span>' ?></td>
                <td class="text-right">
                    <a class="btn btn-sm" href="<?= e(url('/products/' . $p['id'] . '/edit')) ?>">Edit</a>
                    <form method="post" action="<?= e(url('/products/' . $p['id'])) ?>" class="inline" data-confirm="Delete this product? This cannot be undone.">
                        <?= csrf_field() ?>
                        <?= method_field('DELETE') ?>
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($products) === 0): ?>
            <tr><td colspan="13" class="empty">No products found. <a href="<?= e(url('/products/create')) ?>">Add your first product</a>.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?= partial('partials.pagination', ['total' => $total, 'page' => $page, 'per_page' => $per_page, 'last_page' => $last_page]) ?>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem;">
        <div>
            <h2>Import Products from CSV</h2>
            <p class="muted">Upload a comma-separated CSV file. Required columns: <strong>SKU</strong>, <strong>Name</strong>. Existing SKUs are skipped.</p>
        </div>
        <div>
            <a href="<?= e(url('/products/template')) ?>" class="btn btn-sm" download="products_template.csv">Get Sample CSV</a>
        </div>
    </div>
    <form method="post" action="<?= e(url('/products/import')) ?>" enctype="multipart/form-data" class="form-inline" style="margin-top:1rem;">
        <?= csrf_field() ?>
        <input type="file" name="file" accept=".csv,.txt" required class="input-file">
        <button type="submit" class="btn btn-success">Upload and Import</button>
    </form>
</div>
