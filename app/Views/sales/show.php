<?php
/** @var array<string, mixed> $sale */
/** @var array<int, array<string, mixed>> $items */
/** @var array<string, mixed>|null $store */
/** @var array<int, array<string, mixed>> $returns */
$symbol = $store['currency_symbol'] ?? '₦';
$returnedTotal = 0.0;
foreach ($returns as $return) {
    $returnedTotal += (float) $return['total'];
}
$due = max(0.0, round((float) $sale['total'] - (float) $sale['paid'], 2));
$canReturn = $sale['status'] === 'completed';
?>
<div class="page-head no-print">
    <div>
        <h1>Sale <?= e($sale['invoice_number']) ?></h1>
        <p class="muted"><?= e(date('Y-m-d H:i', strtotime((string) $sale['created_at']))) ?></p>
    </div>
    <div class="btn-row">
        <a href="<?= e(url('/sales')) ?>" class="btn">&larr; Back to Sales</a>
        <button type="button" class="btn btn-primary" data-print>Print Receipt</button>
        <?php if ($sale['status'] !== 'cancelled' && in_array(auth_role(), ['admin', 'manager'], true)): ?>
        <form method="post" action="<?= e(url('/sales/' . $sale['id'] . '/cancel')) ?>" class="inline" data-confirm="Cancel this sale? This will reverse stock and commissions.">
            <?= csrf_field() ?>
            <?= method_field('POST') ?>
            <button type="submit" class="btn btn-danger">Cancel Sale</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="invoice-card">
    <div class="invoice-head">
        <div>
            <h2><?= e($store['name'] ?? 'Jeilo IMS') ?></h2>
            <?php if (!empty($store['address'])): ?><p><?= e($store['address']) ?></p><?php endif; ?>
            <?php if (!empty($store['phone'])): ?><p><?= e($store['phone']) ?></p><?php endif; ?>
        </div>
        <div class="invoice-meta">
            <p><strong>Invoice:</strong> <?= e($sale['invoice_number']) ?></p>
            <p><strong>Date:</strong> <?= e(date('Y-m-d H:i', strtotime((string) $sale['created_at']))) ?></p>
            <p><strong>Cashier:</strong> <?= e($sale['user_name'] ?? '-') ?></p>
            <p><strong>Customer:</strong> <?= e($sale['customer_name'] ?? 'Walk-in') ?></p>
            <?php if (!empty($sale['distributor_name'])): ?><p><strong>Distributor:</strong> <?= e($sale['distributor_name']) ?></p><?php endif; ?>
            <p><strong>Payment:</strong> <?= e(ucfirst((string) $sale['payment_method'])) ?></p>
            <p><strong>Status:</strong> <?= e(ucfirst((string) $sale['status'])) ?></p>
        </div>
    </div>

    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Items on this sale</caption>
        <thead>
            <tr>
                <th scope="col">Item</th>
                <th scope="col">SKU</th>
                <th scope="col" class="text-right">Qty</th>
                <th scope="col" class="text-right">Unit Price</th>
                <th scope="col" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
            <tr>
                <td><?= e($item['product_name']) ?></td>
                <td><?= e($item['product_sku']) ?></td>
                <td class="text-right"><?= (int) $item['quantity'] ?></td>
                <td class="text-right"><?= e($symbol . number_format((float) $item['unit_price'], 2)) ?></td>
                <td class="text-right"><?= e($symbol . number_format((float) $item['subtotal'], 2)) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <div class="invoice-totals">
        <p>Subtotal: <span><?= e($symbol . number_format((float) $sale['subtotal'], 2)) ?></span></p>
        <?php if ((float) ($sale['discount_amount'] ?? 0) > 0): ?>
        <p>Discount: <span>-<?= e($symbol . number_format((float) $sale['discount_amount'], 2)) ?></span></p>
        <?php endif; ?>
        <p>Tax: <span><?= e($symbol . number_format((float) $sale['tax_amount'], 2)) ?></span></p>
        <p class="total">Total: <span><?= e($symbol . number_format((float) $sale['total'], 2)) ?></span></p>
        <p>Paid: <span><?= e($symbol . number_format((float) $sale['paid'], 2)) ?></span></p>
        <p>Change: <span><?= e($symbol . number_format((float) $sale['change'], 2)) ?></span></p>
        <?php if ($due > 0): ?><p class="danger">Balance Due: <span><?= e($symbol . number_format($due, 2)) ?></span></p><?php endif; ?>
        <?php if ($returnedTotal > 0): ?><p>Refunded: <span><?= e($symbol . number_format($returnedTotal, 2)) ?></span></p><?php endif; ?>
    </div>

    <div class="invoice-footer">
        <p>Thank you for shopping with us!</p>
    </div>
</div>

<?php if (count($returns) > 0): ?>
<div class="card no-print">
    <h2>Returns on This Sale</h2>
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Returns recorded for this sale</caption>
        <thead><tr><th scope="col">Return</th><th scope="col">Date</th><th scope="col">By</th><th scope="col" class="text-right">Refund</th><th scope="col" class="text-right">View</th></tr></thead>
        <tbody>
            <?php foreach ($returns as $return): ?>
            <tr>
                <td><?= e($return['invoice_number']) ?></td>
                <td><?= e(date('Y-m-d H:i', strtotime((string) $return['created_at']))) ?></td>
                <td><?= e($return['user_name'] ?? '-') ?></td>
                <td class="text-right"><?= e(money($return['total'])) ?></td>
                <td class="text-right"><a class="btn btn-sm" href="<?= e(url('/returns/' . $return['id'])) ?>">View</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

<?php if ($canReturn): ?>
<?php $anyReturnable = false; foreach ($items as $item) { if ((int) $item['returnable'] > 0) { $anyReturnable = true; break; } } ?>
<?php if ($anyReturnable): ?>
<div class="card no-print">
    <h2>Process Return</h2>
    <p class="muted">Enter the quantity being returned. Stock is restored immediately.</p>
    <form method="post" action="<?= e(url('/sales/' . $sale['id'] . '/returns')) ?>">
        <?= csrf_field() ?>
        <div class="table-scroll">
        <table class="table">
            <caption class="sr-only">Choose items to return</caption>
            <thead><tr><th scope="col">Item</th><th scope="col" class="text-right">Sold</th><th scope="col" class="text-right">Already Returned</th><th scope="col" class="text-right">Return Qty</th></tr></thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <?php if ((int) $item['returnable'] <= 0) { continue; } ?>
                <tr>
                    <td><?= e($item['product_name']) ?> <small class="muted"><?= e($item['product_sku']) ?></small></td>
                    <td class="text-right"><?= (int) $item['quantity'] ?></td>
                    <td class="text-right"><?= (int) ($item['returned_quantity'] ?? 0) ?></td>
                    <td class="text-right">
                        <label class="sr-only" for="return-qty-<?= (int) $item['id'] ?>">Return quantity for <?= e($item['product_name']) ?></label>
                        <input type="number" id="return-qty-<?= (int) $item['id'] ?>" name="items[<?= (int) $item['id'] ?>]" min="0" max="<?= (int) $item['returnable'] ?>" value="0" class="input-sm">
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="form-group">
            <label for="return_reason">Reason for Return</label>
            <textarea id="return_reason" name="reason" rows="2" placeholder="Optional: damaged, wrong item, customer request..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary" data-confirm="Record this return and restore stock?">Record Return</button>
    </form>
</div>
<?php endif; ?>
<?php endif; ?>
