<?php
/** @var array<int, array<string, mixed>> $sales */
/** @var int $total */
/** @var int $page */
/** @var int $per_page */
/** @var int $last_page */
/** @var string $dateFrom */
/** @var string $dateTo */
?>
<div class="page-head">
    <div>
        <h1>Sales</h1>
        <p class="muted"><?= (int) $total ?> sale(s)</p>
    </div>
    <a href="<?= e(url('/pos')) ?>" class="btn btn-primary">New Sale</a>
</div>

<form method="get" action="<?= e(url('/sales')) ?>" class="filter-bar">
    <label class="filter-item">
        <span>From</span>
        <input type="date" name="date_from" value="<?= e($dateFrom) ?>">
    </label>
    <label class="filter-item">
        <span>To</span>
        <input type="date" name="date_to" value="<?= e($dateTo) ?>">
    </label>
    <button type="submit" class="btn btn-primary">Filter</button>
    <a href="<?= e(url('/sales')) ?>" class="btn">Reset</a>
</form>

<div class="card">
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Sales history</caption>
        <thead>
            <tr>
                <th scope="col">Invoice</th>
                <th scope="col">Date</th>
                <th scope="col">Customer</th>
                <th scope="col">Distributor</th>
                <th scope="col">Cashier</th>
                <th scope="col">Payment</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-right">Total</th>
                <th scope="col" class="text-right">View</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($sales as $sale): ?>
            <tr>
                <td><?= e($sale['invoice_number']) ?></td>
                <td><?= e(date('Y-m-d H:i', strtotime((string) $sale['created_at']))) ?></td>
                <td><?= e($sale['customer_name'] ?? 'Walk-in') ?></td>
                <td><?= e($sale['distributor_name'] ?? '-') ?></td>
                <td><?= e($sale['user_name'] ?? '-') ?></td>
                <td><?= e(ucfirst((string) $sale['payment_method'])) ?></td>
                <td>
                    <span class="badge <?= $sale['status'] === 'cancelled' ? 'badge-danger' : 'badge-success' ?>"><?= e(ucfirst((string) $sale['status'])) ?></span>
                    <?php if ((float) ($sale['returned_total'] ?? 0) > 0): ?><span class="badge badge-warning">Returned</span><?php endif; ?>
                </td>
                <td class="text-right"><?= e(money($sale['total'])) ?></td>
                <td class="text-right"><a class="btn btn-sm" href="<?= e(url('/sales/' . $sale['id'])) ?>">View</a></td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($sales) === 0): ?>
            <tr><td colspan="9" class="empty">No sales found for this period.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?= partial('partials.pagination', ['total' => $total, 'page' => $page, 'per_page' => $per_page, 'last_page' => $last_page]) ?>
