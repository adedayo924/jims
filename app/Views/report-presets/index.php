<?php
/** @var array<int, array<string, mixed>> $presets */
/** @var array<string, string> $filterOptions */
$selectedFilter = old('filter_type', 'all');
?>
<div class="page-head">
    <div>
        <h1>Report Presets</h1>
        <p class="muted">Save and reuse quick filter configurations</p>
    </div>
    <a class="btn" href="<?= e(url('/inventory')) ?>">&larr; Return to Inventory</a>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Create Preset</h2>
        <form method="post" action="<?= e(url('/report-presets')) ?>" id="presetForm">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="presetName">Preset Name <span class="req">*</span></label>
                <input type="text" id="presetName" name="name" value="<?= e(old('name')) ?>" maxlength="191" placeholder="e.g. Low Stock Watchlist" required>
                <?= field_error('name') ?>
            </div>
            <div class="form-group">
                <label for="filterType">Target View / Filter <span class="req">*</span></label>
                <select id="filterType" name="filter_type" required>
                    <?php foreach ($filterOptions as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $selectedFilter === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('filter_type') ?>
                <small class="hint">Page or inventory tab this preset opens.</small>
            </div>
            <div class="form-group">
                <label for="searchTerm">Search Term</label>
                <input type="text" id="searchTerm" name="search_term" value="<?= e(old('search_term')) ?>" maxlength="500" placeholder="Optional keyword, SKU, or barcode">
                <?= field_error('search_term') ?>
                <small class="hint">Applied automatically to inventory presets.</small>
            </div>
            <div class="form-group">
                <label class="checkbox-label">
                    <input type="checkbox" id="isShared" name="is_shared" value="1" <?= old('is_shared') !== '' ? 'checked' : '' ?>>
                    <span>Shared with all managers</span>
                </label>
            </div>
            <button type="submit" class="btn btn-primary">Save Preset</button>
        </form>
    </div>

    <div class="card">
        <h2>Saved Presets</h2>
        <div class="table-scroll">
        <table class="table">
            <caption class="sr-only">Report presets</caption>
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Target</th>
                    <th scope="col">Search</th>
                    <th scope="col">Shared</th>
                    <th scope="col" class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($presets as $preset): ?>
                <tr>
                    <td>
                        <strong><?= e($preset['name']) ?></strong>
                        <?php if (!empty($preset['user_name'])): ?>
                            <br><small class="muted">by <?= e($preset['user_name']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= e($preset['filter_label'] ?? $preset['filter_type']) ?></td>
                    <td><?= !empty($preset['search_term']) ? e($preset['search_term']) : '<span class="muted">-</span>' ?></td>
                    <td>
                        <?php if (!empty($preset['is_shared'])): ?>
                            <span class="badge badge-primary">Shared</span>
                        <?php else: ?>
                            <span class="badge">Private</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-right">
                        <div class="inline-form">
                            <a class="btn btn-sm" href="<?= e(url((string) ($preset['apply_url'] ?? '/inventory'))) ?>">Apply</a>
                            <form method="post" action="<?= e(url('/report-presets/' . (int) $preset['id'])) ?>" class="inline" data-confirm="Delete this preset?">
                                <?= csrf_field() ?>
                                <?= method_field('DELETE') ?>
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </div>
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
</div>
