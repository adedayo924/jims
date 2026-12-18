<?php
/** @var array<int, array<string, mixed>> $customers */
/** @var int $total */
/** @var int $page */
/** @var int $per_page */
/** @var int $last_page */
/** @var string $search */
?>
<div class="page-head">
    <div>
        <h1>Customers</h1>
        <p class="muted"><?= (int) $total ?> customer(s)</p>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Add Customer</h2>
        <form method="post" action="<?= e(url('/customers')) ?>">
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
            <div class="form-group">
                <label for="credit_limit">Credit Limit</label>
                <input type="number" id="credit_limit" name="credit_limit" min="0" step="0.01" value="0">
                <small class="hint">Maximum credit this customer can use on POS credit sales.</small>
                <?= field_error('credit_limit') ?>
            </div>
            <div class="form-group">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="1"><?= e(old('notes')) ?></textarea>
                <?= field_error('notes') ?>
            </div>
            <button type="submit" class="btn btn-primary">Add Customer</button>
        </form>
    </div>

    <div class="card">
        <h2>All Customers</h2>
        <form method="get" action="<?= e(url('/customers')) ?>" class="filter-bar">
            <input type="search" name="search" value="<?= e($search) ?>" placeholder="Search by name...">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
        <div class="table-scroll">
        <table class="table">
            <caption class="sr-only">Customers</caption>
<thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">Email</th>
                <th scope="col">Phone</th>
                <th scope="col" class="text-right">Credit Limit</th>
                <th scope="col" class="text-right">Outstanding</th>
                <th scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($customers as $c): ?>
            <tr>
                <td><?= e($c['name']) ?></td>
                <td><?= e($c['email'] ?? '-') ?></td>
                <td><?= e($c['phone'] ?? '-') ?></td>
                <td class="text-right"><?= e(money($c['credit_limit'] ?? 0)) ?></td>
                <td class="text-right danger"><?= e(money($c['outstanding'] ?? 0)) ?></td>
                <td class="text-right">
                    <a class="btn btn-sm" href="<?= e(url('/customers/' . (int) $c['id'] . '/edit')) ?>">Edit</a>
                </td>
            </tr>
            <?php endforeach; ?>
                <?php if (count($customers) === 0): ?>
                <tr><td colspan="4" class="empty">No customers found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?= partial('partials.pagination', ['total' => $total, 'page' => $page, 'per_page' => $per_page, 'last_page' => $last_page]) ?>
