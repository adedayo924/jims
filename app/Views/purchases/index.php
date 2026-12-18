<?php
/** @var array<int, array<string, mixed>> $purchases */
/** @var array<int, array<string, mixed>> $suppliers */
/** @var array<int, array<string, mixed>> $products */
/** @var array<string, mixed> $payables */
/** @var int $total */
/** @var int $page */
/** @var int $per_page */
/** @var int $last_page */
/** @var string $dateFrom */
/** @var string $dateTo */
?>
<div class="page-head">
    <div>
        <h1>Purchases</h1>
        <p class="muted"><?= (int) $total ?> purchase order(s)</p>
    </div>
</div>

<div class="stats">
    <div class="stat-card">
        <div class="stat-label">Outstanding Payables</div>
        <div class="stat-value <?= (float) ($payables['total_due'] ?? 0) > 0 ? 'danger' : '' ?>"><?= e(money($payables['total_due'] ?? 0)) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Unpaid Orders</div>
        <div class="stat-value"><?= (int) ($payables['order_count'] ?? 0) ?></div>
    </div>
</div>

<div class="card">
    <h2>New Purchase Order</h2>
    <form method="post" action="<?= e(url('/purchases')) ?>" id="purchaseForm">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group">
                <label for="supplier_id">Supplier</label>
                <select id="supplier_id" name="supplier_id">
                    <option value="">-- Select Supplier --</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= (int) $s['id'] ?>" <?= (string) old('supplier_id') === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="amount_paid">Amount Paid Now</label>
                <input type="number" id="amount_paid" name="amount_paid" min="0" step="0.01" value="<?= e(old('amount_paid', '0')) ?>">
                <small class="hint">Leave 0 to record the full total as payable.</small>
            </div>
            <div class="form-group">
                <label for="payment_method">Payment Method</label>
                <select id="payment_method" name="payment_method">
                    <option value="cash">Cash</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="card">Card</option>
                    <option value="mobile">Mobile Payment</option>
                </select>
            </div>
        </div>

        <div class="table-scroll">
            <table class="table" id="purchaseItemsTable">
                <caption class="sr-only">New purchase order items</caption>
                <thead>
                    <tr>
                        <th scope="col">Product</th>
                        <th scope="col" class="text-right" style="width:120px;">Quantity</th>
                        <th scope="col" class="text-right" style="width:130px;">Cost Price</th>
                        <th scope="col" class="text-right" style="width:130px;">Subtotal</th>
                        <th scope="col" style="width:70px;"></th>
                    </tr>
                </thead>
                <tbody id="purchaseItemsBody"></tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-right"><strong>Total:</strong></td>
                        <td class="text-right"><strong id="purchaseTotal"><?= e(money(0)) ?></strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="btn-row">
            <button type="button" class="btn" id="addPurchaseRowBtn">+ Add Item</button>
            <button type="submit" class="btn btn-success">Create Purchase &amp; Update Stock</button>
        </div>
    </form>
</div>

<form method="get" action="<?= e(url('/purchases')) ?>" class="filter-bar">
    <label class="filter-item">
        <span>From</span>
        <input type="date" name="date_from" value="<?= e($dateFrom) ?>">
    </label>
    <label class="filter-item">
        <span>To</span>
        <input type="date" name="date_to" value="<?= e($dateTo) ?>">
    </label>
    <button type="submit" class="btn btn-primary">Filter</button>
    <a href="<?= e(url('/purchases')) ?>" class="btn">Reset</a>
</form>

<div class="card">
    <h2>Purchase History</h2>
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Purchase order history</caption>
        <thead>
            <tr>
                <th scope="col">PO Number</th>
                <th scope="col">Date</th>
                <th scope="col">Supplier</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-right">Total</th>
                <th scope="col" class="text-right">Due</th>
                <th scope="col">Record Payment</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($purchases as $pu): ?>
            <?php $due = round((float) $pu['total'] - (float) $pu['paid_amount'], 2); ?>
            <tr>
                <td><?= e($pu['invoice_number']) ?></td>
                <td><?= e(date('Y-m-d H:i', strtotime((string) $pu['created_at']))) ?></td>
                <td><?= e($pu['supplier_name'] ?? 'Walk-in supplier') ?></td>
                <td>
                    <?php if ($due <= 0): ?>
                        <span class="badge badge-success">Paid</span>
                    <?php elseif ((float) $pu['paid_amount'] > 0): ?>
                        <span class="badge badge-warning">Partial</span>
                    <?php else: ?>
                        <span class="badge badge-danger">Unpaid</span>
                    <?php endif; ?>
                </td>
                <td class="text-right"><?= e(money($pu['total'])) ?></td>
                <td class="text-right"><?= e(money($due)) ?></td>
                <td>
                    <?php if ($due > 0): ?>
                    <form method="post" action="<?= e(url('/purchases/' . $pu['id'] . '/pay')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <label class="sr-only" for="pay-amount-<?= (int) $pu['id'] ?>">Amount</label>
                        <input type="number" id="pay-amount-<?= (int) $pu['id'] ?>" name="amount" min="0.01" max="<?= e((string) $due) ?>" step="0.01" value="<?= e((string) $due) ?>" class="input-sm" required>
                        <label class="sr-only" for="pay-method-<?= (int) $pu['id'] ?>">Method</label>
                        <select id="pay-method-<?= (int) $pu['id'] ?>" name="method" class="input-sm">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="card">Card</option>
                            <option value="mobile">Mobile</option>
                        </select>
                        <input type="text" name="reference" class="input-sm" placeholder="Reference" aria-label="Payment reference">
                        <button type="submit" class="btn btn-sm">Pay</button>
                    </form>
                    <?php else: ?>
                        <span class="muted">Settled</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($purchases) === 0): ?>
            <tr><td colspan="7" class="empty">No purchase orders yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?= partial('partials.pagination', ['total' => $total, 'page' => $page, 'per_page' => $per_page, 'last_page' => $last_page]) ?>

<script nonce="<?= e(csp_nonce()) ?>" id="purchase-products" type="application/json"><?= json_encode(array_map(static function (array $p): array {
    return [
        'id' => (int) $p['id'],
        'name' => $p['name'],
        'sku' => $p['sku'],
        'stock' => (int) $p['stock'],
        'cost_price' => (float) $p['cost_price'],
    ];
}, $products), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
