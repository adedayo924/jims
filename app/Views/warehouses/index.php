<?php
/** @var array<int, array<string, mixed>> $warehouses */
?>
<div class="page-head">
    <div>
        <h1>Warehouses</h1>
        <p class="muted"><?= (int) count($warehouses) ?> storage location(s)</p>
    </div>
    <a class="btn" href="<?= e(url('/inventory')) ?>">&larr; Return to Inventory</a>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Add Warehouse</h2>
        <form method="post" action="<?= e(url('/warehouses')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="wh_name">Warehouse Name <span class="req">*</span></label>
                <input type="text" id="wh_name" name="name" value="<?= e(old('name')) ?>" maxlength="191" required>
                <?= field_error('name') ?>
            </div>
            <div class="form-group">
                <label for="wh_code">Code</label>
                <input type="text" id="wh_code" name="code" value="<?= e(old('code')) ?>" maxlength="191" placeholder="e.g. WH-MAIN">
                <?= field_error('code') ?>
            </div>
            <div class="form-group">
                <label for="wh_phone">Phone</label>
                <input type="text" id="wh_phone" name="phone" value="<?= e(old('phone')) ?>" maxlength="50">
                <?= field_error('phone') ?>
            </div>
            <div class="form-group">
                <label for="wh_address">Address</label>
                <textarea id="wh_address" name="address" rows="2"><?= e(old('address')) ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Save Warehouse</button>
        </form>
    </div>

    <div class="card">
        <h2>Warehouse Directory</h2>
        <div class="table-scroll">
        <table class="table">
            <caption class="sr-only">Warehouses</caption>
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Code</th>
                    <th scope="col">Phone</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($warehouses as $w): ?>
                <tr>
                    <td>
                        <strong><?= e($w['name']) ?></strong>
                        <?php if (!empty($w['address'])): ?><br><small class="muted"><?= e($w['address']) ?></small><?php endif; ?>
                    </td>
                    <td><?= e($w['code'] ?? '-') ?></td>
                    <td><?= e($w['phone'] ?? '-') ?></td>
                    <td>
                        <span class="badge <?= !empty($w['is_active']) ? 'badge-success' : 'badge-danger' ?>">
                            <?= !empty($w['is_active']) ? 'Active' : 'Inactive' ?>
                        </span>
                    </td>
                    <td class="text-right">
                        <div class="inline-form">
                            <form method="post" action="<?= e(url('/warehouses/' . (int) $w['id'])) ?>" class="inline">
                                <?= csrf_field() ?>
                                <?= method_field('PUT') ?>
                                <input type="hidden" name="name" value="<?= e($w['name']) ?>">
                                <input type="hidden" name="code" value="<?= e($w['code'] ?? '') ?>">
                                <input type="hidden" name="phone" value="<?= e($w['phone'] ?? '') ?>">
                                <input type="hidden" name="address" value="<?= e($w['address'] ?? '') ?>">
                                <input type="hidden" name="is_active" value="<?= !empty($w['is_active']) ? '0' : '1' ?>">
                                <button type="submit" class="btn btn-sm <?= !empty($w['is_active']) ? 'btn-warning' : 'btn-success' ?>">
                                    <?= !empty($w['is_active']) ? 'Deactivate' : 'Activate' ?>
                                </button>
                            </form>
                            <form method="post" action="<?= e(url('/warehouses/' . (int) $w['id'])) ?>" class="inline" data-confirm="Delete this warehouse?">
                                <?= csrf_field() ?>
                                <?= method_field('DELETE') ?>
                                <button type="submit" class="btn btn-sm btn-danger" title="Delete">&times;</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($warehouses) === 0): ?>
                <tr><td colspan="5" class="empty">No warehouses added yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
