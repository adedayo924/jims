<?php
/** @var array<int, array<string, mixed>> $commissions */
/** @var array<int, array<string, mixed>> $distributors */
/** @var array<string, mixed> $summary */
/** @var int $total */
/** @var int $page */
/** @var int $per_page */
/** @var int $last_page */
/** @var string $dateFrom */
/** @var string $dateTo */
/** @var int $filterDistributorId */
/** @var string $filterStatus */
?>
<div class="page-head">
    <div>
        <h1>Commission Report</h1>
        <p class="muted"><?= (int) $total ?> commission record(s)</p>
    </div>
</div>

<div class="grid-4 summary-grid">
    <div class="card summary-card">
        <p class="summary-label">Total Earned</p>
        <p class="summary-value text-success"><?= e(money($summary['total_earned'])) ?></p>
    </div>
    <div class="card summary-card">
        <p class="summary-label">Total Paid</p>
        <p class="summary-value text-primary"><?= e(money($summary['total_paid'])) ?></p>
    </div>
    <div class="card summary-card">
        <p class="summary-label">Outstanding</p>
        <p class="summary-value text-warning"><?= e(money($summary['total_outstanding'])) ?></p>
    </div>
    <div class="card summary-card">
        <p class="summary-label">Reversed</p>
        <p class="summary-value text-danger"><?= e(money($summary['total_reversed'])) ?></p>
    </div>
</div>

<form method="get" action="<?= e(url('/reports/commissions')) ?>" class="filter-bar">
    <label class="filter-item">
        <span>From</span>
        <input type="date" name="date_from" value="<?= e($dateFrom) ?>">
    </label>
    <label class="filter-item">
        <span>To</span>
        <input type="date" name="date_to" value="<?= e($dateTo) ?>">
    </label>
    <label class="filter-item">
        <span>Distributor</span>
        <select name="distributor_id">
            <option value="0">All Distributors</option>
            <?php foreach ($distributors as $d): ?>
                <option value="<?= (int) $d['id'] ?>" <?= $filterDistributorId === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label class="filter-item">
        <span>Status</span>
        <select name="status">
            <option value="">All</option>
            <option value="earned" <?= $filterStatus === 'earned' ? 'selected' : '' ?>>Earned</option>
            <option value="paid" <?= $filterStatus === 'paid' ? 'selected' : '' ?>>Paid</option>
            <option value="reversed" <?= $filterStatus === 'reversed' ? 'selected' : '' ?>>Reversed</option>
        </select>
    </label>
    <button type="submit" class="btn btn-primary">Filter</button>
    <a href="<?= e(url('/reports/commissions')) ?>" class="btn">Reset</a>
    <a href="<?= e(url('/reports/commissions/export?' . http_build_query(array_filter([
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
        'distributor_id' => $filterDistributorId ?: null,
        'status' => $filterStatus ?: null,
    ])))) ?>" class="btn" download="commissions_report.csv">Export CSV</a>
</form>

<div class="card">
    <div class="table-scroll">
        <table class="table">
            <caption class="sr-only">Commission records</caption>
            <thead>
                <tr>
                    <th scope="col">Date</th>
                    <th scope="col">Invoice</th>
                    <th scope="col">Distributor</th>
                    <th scope="col">Product</th>
                    <th scope="col">SKU</th>
                    <th scope="col" class="text-right">Qty</th>
                    <th scope="col" class="text-right">Cost</th>
                    <th scope="col" class="text-right">Sell</th>
                    <th scope="col" class="text-right">Profit/Unit</th>
                    <th scope="col" class="text-right">Rate %</th>
                    <th scope="col" class="text-right">Commission</th>
                    <th scope="col" class="text-right">Paid</th>
                    <th scope="col" class="text-right">Balance</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($commissions as $c): ?>
                <?php
                    $paid = (float) $c['paid_amount'];
                    $balance = $c['status'] === 'earned' ? round((float) $c['commission_amount'] - $paid, 2) : 0.0;
                    $statusLabel = $c['status'] === 'earned' && $paid > 0 ? 'Part-paid' : ucfirst((string) $c['status']);
                ?>
                <tr>
                    <td><?= e(date('Y-m-d', strtotime((string) $c['created_at']))) ?></td>
                    <td><a href="<?= e(url('/sales/' . $c['sale_id'])) ?>"><?= e($c['invoice_number'] ?? '-') ?></a></td>
                    <td><?= e($c['distributor_name']) ?></td>
                    <td><?= e($c['product_name']) ?></td>
                    <td><?= e($c['product_sku']) ?></td>
                    <td class="text-right"><?= (int) $c['quantity'] ?></td>
                    <td class="text-right"><?= e(money($c['cost_price'])) ?></td>
                    <td class="text-right"><?= e(money($c['sell_price'])) ?></td>
                    <td class="text-right"><?= e(money($c['profit_per_unit'])) ?></td>
                    <td class="text-right"><?= e(number_format((float) $c['commission_rate'], 2)) ?>%</td>
                    <td class="text-right"><strong><?= e(money($c['commission_amount'])) ?></strong></td>
                    <td class="text-right"><?= e(money($paid)) ?></td>
                    <td class="text-right"><?= e(money($balance)) ?></td>
                    <td><span class="badge <?= $c['status'] === 'earned' ? 'badge-success' : ($c['status'] === 'paid' ? 'badge-primary' : 'badge-danger') ?>"><?= e($statusLabel) ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($commissions) === 0): ?>
                <tr><td colspan="14" class="empty">No commission records found for the selected filters.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= partial('partials.pagination', ['total' => $total, 'page' => $page, 'per_page' => $per_page, 'last_page' => $last_page]) ?>
