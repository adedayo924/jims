<?php
/** @var array<int, array<string, mixed>> $expenses */
/** @var float $totalExpenses */
/** @var int $total */
/** @var int $page */
/** @var int $per_page */
/** @var int $last_page */
/** @var string $dateFrom */
/** @var string $dateTo */
?>
<div class="page-head">
    <div>
        <h1>Expenses</h1>
        <p class="muted">Total for period: <strong><?= e(money($totalExpenses)) ?></strong></p>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Record Expense</h2>
        <form method="post" action="<?= e(url('/expenses')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="type">Type <span class="req">*</span></label>
                <select id="type" name="type">
                    <option value="expense" <?= old('type') === 'expense' ? 'selected' : '' ?>>Expense</option>
                    <option value="purchase" <?= old('type') === 'purchase' ? 'selected' : '' ?>>Purchase</option>
                </select>
                <?= field_error('type') ?>
            </div>
            <div class="form-group">
                <label for="description">Description <span class="req">*</span></label>
                <input type="text" id="description" name="description" value="<?= e(old('description')) ?>" placeholder="e.g. Electricity bill" required>
                <?= field_error('description') ?>
            </div>
            <div class="form-group">
                <label for="amount">Amount <span class="req">*</span></label>
                <input type="number" id="amount" name="amount" step="0.01" min="0" value="<?= e(old('amount')) ?>" required>
                <?= field_error('amount') ?>
            </div>
            <div class="form-group">
                <label for="note">Note</label>
                <textarea id="note" name="note" rows="2"><?= e(old('note')) ?></textarea>
                <?= field_error('note') ?>
            </div>
            <button type="submit" class="btn btn-primary">Save Expense</button>
        </form>
    </div>

    <div class="card">
        <h2>Expense History</h2>
        <form method="get" action="<?= e(url('/expenses')) ?>" class="filter-bar">
            <label class="filter-item">
                <span>From</span>
                <input type="date" name="date_from" value="<?= e($dateFrom) ?>">
            </label>
            <label class="filter-item">
                <span>To</span>
                <input type="date" name="date_to" value="<?= e($dateTo) ?>">
            </label>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="<?= e(url('/expenses')) ?>" class="btn">Reset</a>
        </form>
        <div class="table-scroll">
        <table class="table">
            <caption class="sr-only">Expenses</caption>
            <thead>
                <tr>
                    <th scope="col">Date</th>
                    <th scope="col">Type</th>
                    <th scope="col">Description</th>
                    <th scope="col">By</th>
                    <th scope="col" class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($expenses as $ex): ?>
                <tr>
                    <td><?= e(date('Y-m-d H:i', strtotime((string) $ex['created_at']))) ?></td>
                    <td><span class="badge <?= $ex['type'] === 'purchase' ? 'badge-warning' : '' ?>"><?= e(ucfirst((string) $ex['type'])) ?></span></td>
                    <td><?= e($ex['description']) ?></td>
                    <td><?= e($ex['user_name'] ?? '-') ?></td>
                    <td class="text-right"><?= e(money($ex['amount'])) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($expenses) === 0): ?>
                <tr><td colspan="5" class="empty">No expenses recorded for this period.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?= partial('partials.pagination', ['total' => $total, 'page' => $page, 'per_page' => $per_page, 'last_page' => $last_page]) ?>
