<?php
/** @var array<string, mixed> $supplier */
?>
<div class="page-head">
    <div>
        <h1>Edit Supplier</h1>
        <p class="muted"><?= e((string) $supplier['name']) ?></p>
    </div>
    <a class="btn" href="<?= e(url('/suppliers')) ?>">&larr; Back to Suppliers</a>
</div>

<div class="card">
    <h2>Supplier Details</h2>
    <form method="post" action="<?= e(url('/suppliers/' . $supplier['id'])) ?>">
        <?= csrf_field() ?>
        <?= method_field('PUT') ?>
        <div class="form-group">
            <label for="name">Name <span class="req">*</span></label>
            <input type="text" id="name" name="name" value="<?= e((string) ($supplier['name'] ?? '')) ?>" required>
            <?= field_error('name') ?>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e((string) ($supplier['email'] ?? '')) ?>">
            <?= field_error('email') ?>
        </div>
        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="<?= e((string) ($supplier['phone'] ?? '')) ?>">
            <?= field_error('phone') ?>
        </div>
        <div class="form-group">
            <label for="address">Address</label>
            <textarea id="address" name="address" rows="2"><?= e((string) ($supplier['address'] ?? '')) ?></textarea>
            <?= field_error('address') ?>
        </div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
</div>

<div class="card">
    <h2>Payable Balance</h2>
    <div class="stats">
        <div class="stat-card">
            <div class="stat-label">Payable</div>
            <div class="stat-value danger"><?= e(money($supplier['payable'] ?? 0)) ?></div>
        </div>
    </div>
</div>

<div class="card">
    <h2>Danger Zone</h2>
    <form method="post" action="<?= e(url('/suppliers/' . $supplier['id'])) ?>" data-confirm="Delete this supplier? Purchase history will remain but the supplier record will be removed.">
        <?= csrf_field() ?>
        <?= method_field('DELETE') ?>
        <button type="submit" class="btn btn-danger">Delete Supplier</button>
    </form>
</div>
