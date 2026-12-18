<?php
/** @var array<int, array<string, mixed>> $units */
?>
<div class="page-head">
    <div>
        <h1>Units</h1>
        <p class="muted"><?= (int) count($units) ?> unit(s)</p>
    </div>
    <a href="<?= e(url('/products')) ?>" class="btn">&larr; Back to Products</a>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Add Unit</h2>
        <form method="post" action="<?= e(url('/products/units')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="name">Name <span class="req">*</span></label>
                <input type="text" id="name" name="name" value="<?= e(old('name')) ?>" required>
                <?= field_error('name') ?>
            </div>
            <div class="form-group">
                <label for="code">Code <span class="req">*</span></label>
                <input type="text" id="code" name="code" value="<?= e(old('code')) ?>" placeholder="e.g. PC, PCS" required>
                <?= field_error('code') ?>
            </div>
            <div class="form-group">
                <label for="short_name">Short Name <span class="req">*</span></label>
                <input type="text" id="short_name" name="short_name" value="<?= e(old('short_name')) ?>" placeholder="e.g. Piece" required>
                <?= field_error('short_name') ?>
            </div>
            <button type="submit" class="btn btn-primary">Add Unit</button>
        </form>
    </div>

    <div class="card">
        <h2>All Units</h2>
        <div class="table-scroll">
        <table class="table">
            <caption class="sr-only">Units</caption>
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Code</th>
                    <th scope="col">Short Name</th>
                    <th scope="col" class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($units as $u): ?>
                <tr>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['code']) ?></td>
                    <td><?= e($u['short_name']) ?></td>
                    <td class="text-right">
                        <form method="post" action="<?= e(url('/products/units/' . $u['id'])) ?>" class="inline">
                            <?= csrf_field() ?>
                            <?= method_field('PUT') ?>
                            <input type="text" name="name" value="<?= e($u['name']) ?>" required class="input-sm">
                            <input type="text" name="code" value="<?= e($u['code']) ?>" required class="input-sm" style="width:70px;">
                            <input type="text" name="short_name" value="<?= e($u['short_name']) ?>" required class="input-sm">
                            <button type="submit" class="btn btn-sm">Update</button>
                        </form>
                        <form method="post" action="<?= e(url('/products/units/' . $u['id'])) ?>" class="inline" data-confirm="Delete this unit?">
                            <?= csrf_field() ?>
                            <?= method_field('DELETE') ?>
                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($units) === 0): ?>
                <tr><td colspan="4" class="empty">No units yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
