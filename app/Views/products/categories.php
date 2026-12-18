<?php
/** @var array<int, array<string, mixed>> $categories */
?>
<div class="page-head">
    <div>
        <h1>Categories</h1>
        <p class="muted"><?= (int) count($categories) ?> categor(ies)</p>
    </div>
    <a href="<?= e(url('/products')) ?>" class="btn">&larr; Back to Products</a>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Add Category</h2>
        <form method="post" action="<?= e(url('/products/categories')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="name">Name <span class="req">*</span></label>
                <input type="text" id="name" name="name" value="<?= e(old('name')) ?>" required>
                <?= field_error('name') ?>
            </div>
            <button type="submit" class="btn btn-primary">Add Category</button>
        </form>
    </div>

    <div class="card">
        <h2>All Categories</h2>
        <div class="table-scroll">
        <table class="table">
            <caption class="sr-only">Categories</caption>
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Slug</th>
                    <th scope="col" class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $c): ?>
                <tr>
                    <td><?= e($c['name']) ?></td>
                    <td><?= e($c['slug']) ?></td>
                    <td class="text-right">
                        <form method="post" action="<?= e(url('/products/categories/' . $c['id'])) ?>" class="inline">
                            <?= csrf_field() ?>
                            <?= method_field('PUT') ?>
                            <input type="text" name="name" value="<?= e($c['name']) ?>" required class="input-sm">
                            <button type="submit" class="btn btn-sm">Update</button>
                        </form>
                        <form method="post" action="<?= e(url('/products/categories/' . $c['id'])) ?>" class="inline" data-confirm="Delete this category? Products in it will be uncategorised.">
                            <?= csrf_field() ?>
                            <?= method_field('DELETE') ?>
                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($categories) === 0): ?>
                <tr><td colspan="3" class="empty">No categories yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
