<?php
/** @var array<int, array<string, mixed>> $distributors */
/** @var string $search */
/** @var int $total */
/** @var int $page */
/** @var int $last_page */
?>
<div class="page-head">
    <div>
        <h1>Distributors</h1>
        <p class="muted"><?= (int) $total ?> distributor(s) total</p>
    </div>
</div>

<form method="get" action="<?= e(url('/distributors')) ?>" class="filter-bar">
    <input type="search" name="search" value="<?= e($search) ?>" placeholder="Search distributors...">
    <button type="submit" class="btn btn-primary">Search</button>
    <?php if ($search !== ''): ?>
        <a href="<?= e(url('/distributors')) ?>" class="btn">Reset</a>
    <?php endif; ?>
</form>

<div class="grid-2">
    <div class="card">
        <h2>Add Distributor</h2>
        <form method="post" action="<?= e(url('/distributors')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="name">Name <span class="req">*</span></label>
                <input type="text" id="name" name="name" value="<?= e(old('name')) ?>" required>
                <?= field_error('name') ?>
            </div>
            <div class="form-group">
                <label for="code">Code</label>
                <input type="text" id="code" name="code" value="<?= e(old('code')) ?>" placeholder="e.g. DIST-001">
                <?= field_error('code') ?>
            </div>
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" value="<?= e(old('phone')) ?>">
                <?= field_error('phone') ?>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e(old('email')) ?>">
                <?= field_error('email') ?>
            </div>
            <div class="form-group">
                <label for="address">Address</label>
                <textarea id="address" name="address" rows="2"><?= e(old('address')) ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Save Distributor</button>
        </form>
    </div>

    <div class="card">
        <h2>All Distributors</h2>
        <div class="table-scroll">
            <table class="table">
                <caption class="sr-only">Distributors and commission balances</caption>
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Code</th>
                        <th scope="col">Phone</th>
                        <th scope="col">Sales</th>
                        <th scope="col" class="text-right">Pending Comm.</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($distributors as $d): ?>
                    <?php $pending = round((float) $d['pending_commission'], 2); ?>
                    <tr>
                        <td>
                            <strong><?= e($d['name']) ?></strong>
                            <?php if (!empty($d['email'])): ?><br><small class="muted"><?= e($d['email']) ?></small><?php endif; ?>
                        </td>
                        <td><?= e($d['code'] ?? '-') ?></td>
                        <td><?= e($d['phone'] ?? '-') ?></td>
                        <td><?= (int) $d['sale_count'] ?></td>
                        <td class="text-right"><?= e(money($pending)) ?></td>
                        <td><span class="badge <?= $d['is_active'] ? 'badge-success' : 'badge-danger' ?>"><?= $d['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                        <td>
                            <div class="inline-form">
                                <?php if ($pending > 0): ?>
                                <form method="post" action="<?= e(url('/distributors/' . $d['id'] . '/pay')) ?>" class="inline pay-commission" data-confirm="Record a commission payment for <?= e($d['name']) ?>?">
                                    <?= csrf_field() ?>
                                    <?= method_field('POST') ?>
                                    <label class="sr-only" for="pay-<?= (int) $d['id'] ?>">Commission amount for <?= e($d['name']) ?></label>
                                    <input type="number" id="pay-<?= (int) $d['id'] ?>" class="input-sm pay-amount" name="amount" min="0.01" max="<?= e(number_format($pending, 2, '.', '')) ?>" step="0.01" value="<?= e(number_format($pending, 2, '.', '')) ?>" required>
                                    <button type="submit" class="btn btn-sm btn-success" title="Record commission payment">Pay</button>
                                </form>
                                <?php endif; ?>
                                <form method="post" action="<?= e(url('/distributors/' . $d['id'])) ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <?= method_field('PUT') ?>
                                    <input type="hidden" name="name" value="<?= e($d['name']) ?>">
                                    <input type="hidden" name="code" value="<?= e($d['code'] ?? '') ?>">
                                    <input type="hidden" name="phone" value="<?= e($d['phone'] ?? '') ?>">
                                    <input type="hidden" name="email" value="<?= e($d['email'] ?? '') ?>">
                                    <input type="hidden" name="address" value="<?= e($d['address'] ?? '') ?>">
                                    <input type="hidden" name="is_active" value="0">
                                    <?php if ($d['is_active']): ?>
                                        <button type="submit" class="btn btn-sm btn-warning" title="Deactivate">Deactivate</button>
                                    <?php else: ?>
                                        <input type="hidden" name="is_active" value="1">
                                        <button type="submit" class="btn btn-sm btn-success" title="Activate">Activate</button>
                                    <?php endif; ?>
                                </form>
                                <form method="post" action="<?= e(url('/distributors/' . $d['id'])) ?>" class="inline" data-confirm="Delete this distributor?">
                                    <?= csrf_field() ?>
                                    <?= method_field('DELETE') ?>
                                    <button type="submit" class="btn btn-sm btn-danger" title="Delete">&times;</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (count($distributors) === 0): ?>
                    <tr><td colspan="7" class="empty">No distributors found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= partial('partials.pagination', ['total' => $distributors, 'page' => $page, 'last_page' => $last_page]) ?>
    </div>
</div>
