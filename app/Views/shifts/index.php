<?php
/** @var array<int, array<string, mixed>> $shifts */
/** @var array<string, mixed>|null $current */
/** @var float $currentExpected */
?>
<div class="page-head">
    <div>
        <h1>Cash Shifts</h1>
        <p class="muted">Open and close cashier drawers, record cash movements and review Z-reports.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('/pos')) ?>">Go to POS</a>
</div>

<?php if ($current === null): ?>
<div class="card">
    <h2>Open Shift</h2>
    <form method="post" action="<?= e(url('/shifts/open')) ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group">
                <label for="opening_float">Opening Cash Float</label>
                <input type="number" id="opening_float" name="opening_float" min="0" step="0.01" value="0">
            </div>
            <div class="form-group">
                <label for="notes">Notes</label>
                <input type="text" id="notes" name="notes" placeholder="Optional note">
            </div>
        </div>
        <button type="submit" class="btn btn-success">Open Cash Drawer</button>
    </form>
</div>
<?php else: ?>
<div class="card">
    <h2>Current Shift</h2>
    <div class="stats">
        <div class="stat-card">
            <div class="stat-label">Opened</div>
            <div class="stat-value"><?= e(date('H:i', strtotime((string) $current['opened_at']))) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Opening Float</div>
            <div class="stat-value"><?= e(money($current['opening_float'])) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Expected in Drawer</div>
            <div class="stat-value"><?= e(money($currentExpected)) ?></div>
        </div>
    </div>
    <div class="btn-row">
        <a class="btn btn-primary" href="<?= e(url('/shifts/' . $current['id'])) ?>">View Shift</a>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <h2>Shift History</h2>
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Cash shift history</caption>
        <thead>
            <tr>
                <th scope="col">#</th>
                <th scope="col">Cashier</th>
                <th scope="col">Opened</th>
                <th scope="col">Closed</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-right">Expected</th>
                <th scope="col" class="text-right">Counted</th>
                <th scope="col" class="text-right">Variance</th>
                <th scope="col" class="text-right">View</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($shifts as $s): ?>
            <tr>
                <td><?= (int) $s['id'] ?></td>
                <td><?= e($s['user_name'] ?? '-') ?></td>
                <td><?= e(date('Y-m-d H:i', strtotime((string) $s['opened_at']))) ?></td>
                <td><?= e($s['closed_at'] ? date('Y-m-d H:i', strtotime((string) $s['closed_at'])) : '-') ?></td>
                <td><span class="badge <?= $s['status'] === 'open' ? 'badge-warning' : 'badge-success' ?>"><?= e(ucfirst((string) $s['status'])) ?></span></td>
                <td class="text-right"><?= e(money($s['expected'])) ?></td>
                <td class="text-right"><?= $s['closing_amount'] !== null ? e(money($s['closing_amount'])) : '-' ?></td>
                <td class="text-right <?= (float) $s['variance'] < 0 ? 'danger' : '' ?>"><?= $s['closing_amount'] !== null ? e(money($s['variance'])) : '-' ?></td>
                <td class="text-right"><a class="btn btn-sm" href="<?= e(url('/shifts/' . $s['id'])) ?>">View</a></td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($shifts) === 0): ?>
            <tr><td colspan="9" class="empty">No shifts recorded yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
