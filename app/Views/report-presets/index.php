<?php
/** @var array<int, array<string, mixed>> $presets */
?>
<div class="page-head">
    <div>
        <h1>Report Presets</h1>
        <p class="muted">Save and reuse your filter configurations</p>
    </div>
    <a class="btn" href="<?= e(url('/inventory')) ?>">Return to Inventory</a>
</div>

<div class="card">
    <h2>My Presets</h2>
    <form method="post" action="<?= e(url('/report-presets')) ?>" id="presetForm">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="presetName">Preset Name</label>
            <input type="text" id="presetName" name="name" class="input-sm" required>
        </div>
        <div class="form-group">
            <label for="filterType">Filter Type</label>
            <select id="filterType" name="filterType" class="input-sm">
                <option value="inventory">Inventory</option>
                <option value="sales">Sales</option>
                <option value="purchases">Purchases</option>
                <option value="returns">Returns</option>
                <option value="shifts">Shifts</option>
            </select>
            <small class="hint">Type of report this preset applies to.</small>
        </div>
        <div class="form-group">
            <label for="searchTerm">Search Term</label>
            <input type="text" id="searchTerm" name="search_term" class="input-sm" placeholder="Optional search term">
            <small class="hint">Optional term to filter by name, SKU, etc.</small>
        </div>
        <div class="form-check">
            <input type="checkbox" id="isShared" name="is_shared" class="form-check-input">
            <label for="isShared" class="form-check-label">Shared with all users</label>
        </div>
        <button type="submit" class="btn btn-primary">Save Preset</button>
    </form>
</div>

<div class="card">
    <h2>My Saved Presets</h2>
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Report presets</caption>
        <thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">Filter</th>
                <th scope="col">Search</th>
                <th scope="col">Shared</th>
                <th scope="col" class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($presets as $preset): ?>
            <tr>
                <td><?= e($preset['name']) ?></td>
                <td><?= e($preset['filter_type']) ?></td>
                <td><?= e($preset['search_term'] ?? '') ?></td>
                <td><?= $preset['is_shared'] ? 'Yes' : 'No' ?></td>
                <td class="text-right">
                    <a class="btn btn-sm" href="<?= e(url("/inventory?filter={$preset['filter_type']}&search={$preset['search_term']}")) ?>">Apply</a>
                    <a class="btn btn-sm btn-danger delete-preset" data-id="<?= $preset['id'] ?>">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($presets) === 0): ?>
            <tr><td colspan="5" class="empty">No presets saved yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

