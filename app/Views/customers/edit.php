<?php
/** @var array<string, mixed> $customer */
?>
<div class="page-head">
    <div>
        <h1>Edit Customer</h1>
        <p class="muted"><?= e((string) $customer['name']) ?></p>
    </div>
    <a class="btn" href="<?= e(url('/customers')) ?>">&larr; Back to Customers</a>
</div>

<div class="card">
    <h2>Customer Details</h2>
    <form method="post" action="<?= e(url('/customers/' . $customer['id'])) ?>">
        <?= csrf_field() ?>
        <?= method_field('PUT') ?>
        <div class="form-group">
            <label for="name">Name <span class="req">*</span></label>
            <input type="text" id="name" name="name" value="<?= e((string) ($customer['name'] ?? '')) ?>" required>
            <?= field_error('name') ?>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e((string) ($customer['email'] ?? '')) ?>">
            <?= field_error('email') ?>
        </div>
        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="<?= e((string) ($customer['phone'] ?? '')) ?>">
            <?= field_error('phone') ?>
        </div>
        <div class="form-group">
            <label for="address">Address</label>
            <textarea id="address" name="address" rows="2"><?= e((string) ($customer['address'] ?? '')) ?></textarea>
            <?= field_error('address') ?>
        </div>
        <div class="form-group">
            <label for="credit_limit">Credit Limit</label>
            <input type="number" id="credit_limit" name="credit_limit" min="0" step="0.01" value="<?= e((string) ($customer['credit_limit'] ?? '0')) ?>">
            <small class="hint">Maximum amount this customer can owe on credit sales.</small>
            <?= field_error('credit_limit') ?>
        </div>
        <div class="form-group">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="2"><?= e((string) ($customer['notes'] ?? '')) ?></textarea>
            <?= field_error('notes') ?>
        </div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
</div>

<div class="card">
    <h2>Outstanding Balance</h2>
    <div class="stats">
        <div class="stat-card">
            <div class="stat-label">Outstanding</div>
            <div class="stat-value danger"><?= e(money($customer['outstanding'] ?? 0)) ?></div>
        </div>
    </div>
    <form method="post" action="<?= e(url('/customers/' . $customer['id'] . '/pay')) ?>" class="payment-form">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="pay_amount">Receive Payment</label>
            <input type="number" id="pay_amount" name="amount" min="0.01" step="0.01" value="<?= e((string) max(0, (float) ($customer['outstanding'] ?? 0))) ?>" placeholder="Amount">
        </div>
        <div class="form-group">
            <label for="pay_method">Method</label>
            <select id="pay_method" name="method">
                <option value="cash">Cash</option>
                <option value="card">Card</option>
                <option value="mobile">Mobile Payment</option>
                <option value="bank_transfer">Bank Transfer</option>
            </select>
        </div>
        <div class="form-group">
            <label for="pay_reference">Reference</label>
            <input type="text" id="pay_reference" name="reference" placeholder="Receipt / transaction reference">
        </div>
        <button type="submit" class="btn btn-success">Record Payment</button>
    </form>
</div>

<div class="card">
    <h2>Danger Zone</h2>
    <form method="post" action="<?= e(url('/customers/' . $customer['id'])) ?>" data-confirm="Delete this customer? Sales and payment history will remain but the customer record will be removed.">
        <?= csrf_field() ?>
        <?= method_field('DELETE') ?>
        <button type="submit" class="btn btn-danger">Delete Customer</button>
    </form>
</div>
