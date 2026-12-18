<?php
/** @var array<int, array<string, mixed>> $categories */
/** @var array<int, array<string, mixed>> $brands */
/** @var array<int, array<string, mixed>> $units */
?>
<div class="page-head">
    <div>
        <h1>Add Product</h1>
        <p class="muted">Create a new product and set its initial stock.</p>
    </div>
    <a href="<?= e(url('/products')) ?>" class="btn">&larr; Back to Products</a>
</div>

<div class="card">
    <form method="post" action="<?= e(url('/products')) ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group">
                <label for="name">Product Name <span class="req">*</span></label>
                <input type="text" id="name" name="name" value="<?= e(old('name')) ?>" required>
                <?= field_error('name') ?>
            </div>
            <div class="form-group">
                <label for="sku">SKU <span class="req">*</span></label>
                <input type="text" id="sku" name="sku" value="<?= e(old('sku')) ?>" required>
                <?= field_error('sku') ?>
            </div>
            <div class="form-group">
                <label for="barcode">Barcode</label>
                <div style="display: flex; gap: 0.5rem; align-items: center;">
                    <input type="text" id="barcode" name="barcode" value="<?= e(old('barcode')) ?>" style="flex: 1;">
                    <button type="button" class="btn btn-sm btn-barcode-scan" data-target="#barcode" title="Scan with camera">📷 Scan</button>
                </div>
                <?= field_error('barcode') ?>
            </div>
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id">
                    <option value="">-- None --</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (string) old('category_id') === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('category_id') ?>
            </div>
            <div class="form-group">
                <label for="brand_id">Brand</label>
                <select id="brand_id" name="brand_id">
                    <option value="">-- None --</option>
                    <?php foreach ($brands as $b): ?>
                        <option value="<?= (int) $b['id'] ?>" <?= (string) old('brand_id') === (string) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('brand_id') ?>
            </div>
            <div class="form-group">
                <label for="unit_id">Unit</label>
                <select id="unit_id" name="unit_id">
                    <option value="">-- None --</option>
                    <?php foreach ($units as $u): ?>
                        <option value="<?= (int) $u['id'] ?>" <?= (string) old('unit_id') === (string) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('unit_id') ?>
            </div>
            <div class="form-group">
                <label for="cost_price">Cost Price <span class="req">*</span></label>
                <input type="number" id="cost_price" name="cost_price" step="0.01" min="0" value="<?= e(old('cost_price')) ?>" required>
                <?= field_error('cost_price') ?>
            </div>
            <div class="form-group">
                <label for="sell_price">Sell Price <span class="req">*</span></label>
                <input type="number" id="sell_price" name="sell_price" step="0.01" min="0" value="<?= e(old('sell_price')) ?>" required>
                <?= field_error('sell_price') ?>
            </div>
            <div class="form-group">
                <label for="tax_rate">Tax Rate (%)</label>
                <input type="number" id="tax_rate" name="tax_rate" step="0.01" min="0" max="100" value="<?= e(old('tax_rate', '0')) ?>">
                <?= field_error('tax_rate') ?>
            </div>
            <div class="form-group">
                <label for="commission_rate">Commission Rate (%)</label>
                <input type="number" id="commission_rate" name="commission_rate" step="0.01" min="0" max="100" value="<?= e(old('commission_rate', '0')) ?>">
                <small class="hint">Percentage of profit paid to distributors per unit sold. 0 = no commission.</small>
                <?= field_error('commission_rate') ?>
            </div>
            <div class="form-group">
                <label for="alert_quantity">Low Stock Alert Quantity</label>
                <input type="number" id="alert_quantity" name="alert_quantity" step="1" min="0" value="<?= e(old('alert_quantity', '10')) ?>">
                <?= field_error('alert_quantity') ?>
            </div>
            <div class="form-group">
                <label for="expiry_date">Expiry Date</label>
                <input type="date" id="expiry_date" name="expiry_date" value="<?= e(old('expiry_date')) ?>">
                <small class="hint">Leave blank if the product does not expire. Expired products are blocked in POS.</small>
                <?= field_error('expiry_date') ?>
            </div>
            <div class="form-group">
                <label for="stock_quantity">Initial Stock</label>
                <input type="number" id="stock_quantity" name="stock_quantity" step="1" min="0" value="<?= e(old('stock_quantity', '0')) ?>">
                <?= field_error('stock_quantity') ?>
            </div>
            <div class="form-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="is_active" value="1" checked>
                    Active (available in POS)
                </label>
            </div>
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?= e(old('description')) ?></textarea>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Save Product</button>
            <a href="<?= e(url('/products')) ?>" class="btn">Cancel</a>
        </div>
    </form>
</div>
