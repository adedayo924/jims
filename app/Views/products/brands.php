<?php
/** @var array<int, array<string, mixed>> $brands */
?>
<div class="page-head">
    <div>
        <h1>Brands</h1>
        <p class="muted"><?= (int) count($brands) ?> brand(s)</p>
    </div>
    <a href="<?= e(url('/products')) ?>" class="btn">&larr; Back to Products</a>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Add Brand</h2>
        <form method="post" action="<?= e(url('/products/brands')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="name">Name <span class="req">*</span></label>
                <input type="text" id="name" name="name" value="<?= e(old('name')) ?>" required>
                <?= field_error('name') ?>
            </div>
            <button type="submit" class="btn btn-primary">Add Brand</button>
        </form>
    </div>

    <div class="card">
        <h2>All Brands</h2>
        <div class="table-scroll">
        <table class="table">
            <caption class="sr-only">Brands</caption>
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Slug</th>
                    <th scope="col" class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($brands as $b): ?>
                <tr>
                    <td><?= e($b['name']) ?></td>
                    <td><?= e($b['slug']) ?></td>
                    <td class="text-right">
                        <form method="post" action="<?= e(url('/products/brands/' . $b['id'])) ?>" class="inline">
                            <?= csrf_field() ?>
                            <?= method_field('PUT') ?>
                            <input type="text" name="name" value="<?= e($b['name']) ?>" required class="input-sm">
                            <button type="submit" class="btn btn-sm">Update</button>
                        </form>
                        <form method="post" action="<?= e(url('/products/brands/' . $b['id'])) ?>" class="inline" data-confirm="Delete this brand?">
                            <?= csrf_field() ?>
                            <?= method_field('DELETE') ?>
                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($brands) === 0): ?>
                <tr><td colspan="3" class="empty">No brands yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
