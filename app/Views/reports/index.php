<?php
/** @var array<int, array<string, mixed>> $sales */
/** @var array<int, array<string, mixed>> $topProducts */
/** @var float $grossSales */
/** @var float $returnsTotal */
/** @var float $totalSales */
/** @var int $totalItems */
/** @var float $avgSale */
/** @var float $cogs */
/** @var float $expenses */
/** @var float $profit */
/** @var string $dateFrom */
/** @var string $dateTo */
/** @var int $total */
/** @var int $page */
/** @var int $last_page */
?>
<div class="page-head">
    <div>
        <h1>Reports</h1>
        <p class="muted">Period: <?= e($dateFrom) ?> to <?= e($dateTo) ?></p>
    </div>
    <?php if (in_array(auth_role(), ['admin', 'manager'], true)): ?>
        <div class="btn-row">
            <a class="btn btn-success" href="<?= e(url('/reports/export?date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo))) ?>" download="sales_report.csv">Export CSV</a>
            <a class="btn btn-primary" href="<?= e(url('/reports/commissions')) ?>">Commission Report</a>
        </div>
    <?php else: ?>
        <span class="hint">CSV export is available to managers and admins.</span>
    <?php endif; ?>
</div>

<form method="get" action="<?= e(url('/reports')) ?>" class="filter-bar">
    <label class="filter-item">
        <span>From</span>
        <input type="date" name="date_from" value="<?= e($dateFrom) ?>">
    </label>
    <label class="filter-item">
        <span>To</span>
        <input type="date" name="date_to" value="<?= e($dateTo) ?>">
    </label>
    <button type="submit" class="btn btn-primary">Generate</button>
</form>

<div class="stats">
    <div class="stat-card">
        <div class="stat-label">Net Sales</div>
        <div class="stat-value"><?= e(money($totalSales)) ?></div>
        <?php if (($returnsTotal ?? 0) > 0): ?>
            <div class="stat-footer muted">Gross <?= e(money($grossSales ?? $totalSales)) ?> &minus; Returns <?= e(money($returnsTotal)) ?></div>
        <?php endif; ?>
    </div>
    <div class="stat-card">
        <div class="stat-label">Items Sold</div>
        <div class="stat-value"><?= (int) $totalItems ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Average Sale</div>
        <div class="stat-value"><?= e(money($avgSale)) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Cost of Goods</div>
        <div class="stat-value"><?= e(money($cogs)) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Expenses</div>
        <div class="stat-value"><?= e(money($expenses)) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Net Profit</div>
        <div class="stat-value <?= $profit < 0 ? 'danger' : '' ?>"><?= e(money($profit)) ?></div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Top Products</h2>
        <div class="table-scroll">
        <table class="table">
            <caption class="sr-only">Top products by revenue</caption>
            <thead>
                <tr>
                    <th scope="col">Product</th>
                    <th scope="col" class="text-right">Qty Sold</th>
                    <th scope="col" class="text-right">Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($topProducts as $tp): ?>
                <tr>
                    <td><?= e($tp['product_name']) ?></td>
                    <td class="text-right"><?= (int) $tp['total_qty'] ?></td>
                    <td class="text-right"><?= e(money($tp['total'])) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($topProducts) === 0): ?>
                <tr><td colspan="3" class="empty">No sales in this period.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>

    <div class="card">
        <h2>Daily Sales</h2>
        <div class="table-scroll">
            <table class="table">
                <caption class="sr-only">Sales in the selected period</caption>
                <thead>
                    <tr>
                        <th scope="col">Invoice</th>
                        <th scope="col">Date</th>
                        <th scope="col" class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sales as $sale): ?>
                    <tr>
                        <td><?= e($sale['invoice_number']) ?></td>
                        <td><?= e(date('Y-m-d H:i', strtotime((string) $sale['created_at']))) ?></td>
                        <td class="text-right"><?= e(money($sale['total'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (count($sales) === 0): ?>
                    <tr><td colspan="3" class="empty">No sales in this period.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= partial('partials.pagination', ['total' => $total, 'page' => $page, 'last_page' => $last_page]) ?>
    </div>
</div>
