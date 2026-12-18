<?php
/** @var array<int, array<string, mixed>> $suppliers */
/** @var int $total */
/** @var int $page */
/** @var int $per_page */
/** @var int $last_page */
/** @var string $search */
?>
<div class="page-head">
    <div>
        <h1>Suppliers</h1>
        <p class="muted"><?= (int) $total ?> supplier(s)</p>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Add Supplier</h2>
        <form method="post" action="<?= e(url('/suppliers')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="name">Name <span class="req">*</span></label>
                <input type="text" id="name" name="name" value="<?= e(old('name')) ?>" required>
                <?= field_error('name') ?>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e(old('email')) ?>">
                <?= field_error('email') ?>
            </div>
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" value="<?= e(old('phone')) ?>">
                <?= field_error('phone') ?>
            </div>
            <div class="form-group">
                <label for="address">Address</label>
                <textarea id="address" name="address" rows="2"><?= e(old('address')) ?></textarea>
                <?= field_error('address') ?>
            </div>
            <button type="submit" class="btn btn-primary">Add Supplier</button>
        </form>
    </div>

    <div class="card">
        <h2>All Suppliers</h2>
        <form method="get" action="<?= e(url('/suppliers')) ?>" class="filter-bar">
            <input type="search" name="search" value="<?= e($search) ?>" placeholder="Search by name...">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
        <div class="table-scroll">
        <table class="table">
            <caption class="sr-only">Suppliers</caption>
<thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">Email</th>
                <th scope="col">Phone</th>
                <th scope="col" class="text-right">Payable</th>
                <th scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($suppliers as $s): ?>
            <tr>
                <td><?= e($s['name']) ?></td>
                <td><?= e($s['email'] ?? '-') ?></td>
                <td><?= e($s['phone'] ?? '-') ?></td>
                <td class="text-right danger"><?= e(money($s['payable'] ?? 0)) ?></td>
                <td class="text-right">
                    <a class="btn btn-sm" href="<?= e(url('/suppliers/' . (int) $s['id'] . '/edit')) ?>">Edit</a>
                </td>
            </tr>
            <?php endforeach; ?>
                <?php if (count($suppliers) === 0): ?>
                <tr><td colspan="4" class="empty">No suppliers found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?= partial('partials.pagination', ['total' => $total, 'page' => $page, 'per_page' => $per_page, 'last_page' => $last_page]) ?>
