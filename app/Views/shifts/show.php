<?php
/** @var array<string, mixed> $shift */
$isOpen = $shift['status'] === 'open';
?>
<div class="page-head no-print">
    <div>
        <h1>Shift #<?= (int) $shift['id'] ?></h1>
        <p class="muted"><?= e($shift['user_name'] ?? '') ?> &middot; <?= e($shift['store_name'] ?? '') ?></p>
    </div>
    <div class="btn-row">
        <a class="btn" href="<?= e(url('/shifts')) ?>">&larr; Back to Shifts</a>
        <button type="button" class="btn btn-primary" data-print>Print Z-Report</button>
    </div>
</div>

<div class="stats">
    <div class="stat-card">
        <div class="stat-label">Status</div>
        <div class="stat-value"><?= e(ucfirst((string) $shift['status'])) ?></div>
        <?php if ($isOpen): $opened = new DateTime((string) $shift['opened_at']); $now = new DateTime(); $diff = $diff = $diff = $now->diff($opened); $hours = (int) $diff->h; $hoursDisplay = $hours > 0 ? $hours . 'h' : (($diff->i > 0 ? $diff->i . 'min' : 'just now')); ?><span class="pos-shift-warning" style="font-size: 0.78rem; margin-left: 0.5rem;">Open <?= $hoursDisplay ?></span><?php endif; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Opening Float</div>
        <div class="stat-value"><?= e(money($shift['opening_float'])) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Expected Cash</div>
        <div class="stat-value"><?= e(money($shift['expected'])) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Counted</div>
        <div class="stat-value"><?= $shift['closing_amount'] !== null ? e(money($shift['closing_amount'])) : '-' ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Variance</div>
        <div class="stat-value <?= (float) $shift['variance'] < 0 ? 'danger' : '' ?>"><?= $shift['closing_amount'] !== null ? e(money($shift['variance'])) : '-' ?></div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Sales by Method</h2>
        <div class="table-scroll">
        <table class="table">
            <caption class="sr-only">Sales by payment method</caption>
            <thead><tr><th scope="col">Method</th><th scope="col" class="text-right">Sales</th><th scope="col" class="text-right">Total</th></tr></thead>
            <tbody>
                <?php foreach ($shift['sales'] as $sale): ?>
                <tr>
                    <td><?= e(ucfirst(str_replace('_', ' ', (string) $sale['payment_method']))) ?></td>
                    <td class="text-right"><?= (int) $sale['sale_count'] ?></td>
                    <td class="text-right"><?= e(money($sale['total'])) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($shift['sales']) === 0): ?>
                <tr><td colspan="3" class="empty">No sales on this shift.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>

    <div class="card">
        <h2>Cash Movements</h2>
        <div class="table-scroll">
        <table class="table">
            <caption class="sr-only">Cash movements</caption>
            <thead><tr><th scope="col">Time</th><th scope="col">Type</th><th scope="col" class="text-right">Amount</th><th scope="col">Note</th></tr></thead>
            <tbody>
                <?php foreach ($shift['movements'] as $movement): ?>
                <tr>
                    <td><?= e(date('H:i:s', strtotime((string) $movement['created_at']))) ?></td>
                    <td><?= e(ucfirst(str_replace('_', ' ', (string) $movement['type']))) ?></td>
                    <td class="text-right"><?= e(money($movement['amount'])) ?></td>
                    <td><?= e($movement['note'] ?? '-') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($shift['movements']) === 0): ?>
                <tr><td colspan="4" class="empty">No cash movements.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php if ($isOpen): ?>
<div class="grid-2 no-print">
    <div class="card">
        <h2>Cash In / Out</h2>
        <form method="post" action="<?= e(url('/shifts/' . $shift['id'] . '/movement')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="type">Type</label>
                <select id="type" name="type">
                    <option value="pay_in">Pay In (add cash)</option>
                    <option value="pay_out">Pay Out (remove cash)</option>
                </select>
            </div>
            <div class="form-group">
                <label for="amount">Amount</label>
                <input type="number" id="amount" name="amount" min="0.01" step="0.01" required>
            </div>
            <div class="form-group">
                <label for="note">Note</label>
                <input type="text" id="note" name="note">
            </div>
            <button type="submit" class="btn btn-primary">Record Movement</button>
        </form>
    </div>

    <div class="card">
        <h2>Close Shift</h2>
        <form method="post" action="<?= e(url('/shifts/' . $shift['id'] . '/close')) ?>" data-confirm="Close this shift? This cannot be reopened.">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="closing_amount">Counted Cash</label>
                <input type="number" id="closing_amount" name="closing_amount" min="0" step="0.01" value="<?= e((string) $shift['expected']) ?>" required>
                <small class="hint">Enter the actual cash counted in the drawer.</small>
            </div>
            <div class="form-group">
                <label for="close_notes">Notes</label>
                <input type="text" id="close_notes" name="notes">
            </div>
            <button type="submit" class="btn btn-danger">Close Shift</button>
        </form>
    </div>
</div>
<?php endif; ?>
