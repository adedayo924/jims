<?php
/** @var array<string, mixed> $return */
/** @var array<int, array<string, mixed>> $items */
?>
<div class="page-head no-print">
    <div>
        <h1>Return <?= e($return['invoice_number']) ?></h1>
        <p class="muted"><?= e(date('Y-m-d H:i', strtotime((string) $return['created_at']))) ?></p>
    </div>
    <div class="btn-row">
        <a class="btn" href="<?= e(url('/returns')) ?>">&larr; Back to Returns</a>
        <a class="btn" href="<?= e(url('/sales/' . $return['sale_id'])) ?>">Original Sale</a>
        <button type="button" class="btn btn-primary" data-print>Print Return Note</button>
    </div>
</div>

<div class="invoice-card">
    <div class="invoice-head">
        <div>
            <h2>Return Note</h2>
            <p>Original invoice: <?= e($return['sale_invoice'] ?? '#' . $return['sale_id']) ?></p>
            <p>Processed by: <?= e($return['user_name'] ?? '-') ?></p>
        </div>
        <div class="invoice-meta">
            <p><strong>Return:</strong> <?= e($return['invoice_number']) ?></p>
            <p><strong>Date:</strong> <?= e(date('Y-m-d H:i', strtotime((string) $return['created_at']))) ?></p>
            <?php if (!empty($return['reason'])): ?><p><strong>Reason:</strong> <?= e($return['reason']) ?></p><?php endif; ?>
        </div>
    </div>

    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Items returned</caption>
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
                <td class="text-right"><?= e(money($item['unit_price'])) ?></td>
                <td class="text-right"><?= e(money($item['subtotal'])) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <div class="invoice-totals">
        <p>Subtotal: <span><?= e(money($return['subtotal'])) ?></span></p>
        <p>Tax: <span><?= e(money($return['tax_amount'])) ?></span></p>
        <p class="total">Refund Total: <span><?= e(money($return['total'])) ?></span></p>
    </div>

    <div class="invoice-footer">
        <p>Stock has been returned to inventory.</p>
    </div>
</div>
