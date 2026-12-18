<?php
/** @var array<int, array<string, mixed>> $logs */
/** @var int $total */
/** @var int $page */
/** @var int $per_page */
/** @var int $last_page */
?>
<div class="page-head">
    <div>
        <h1>Audit Log</h1>
        <p class="muted"><?= (int) $total ?> audit record(s)</p>
    </div>
</div>

<div class="card">
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Audit log entries</caption>
        <thead>
            <tr>
                <th scope="col">#</th>
                <th scope="col">WHEN</th>
                <th scope="col">User</th>
                <th scope="col">Action</th>
                <th scope="col">Entity Type</th>
                <th scope="col">Entity ID</th>
                <th scope="col" class="text-right">Details</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($logs as $i => $log): ?>
            <tr>
                <td><?= $i + 1 + (($page - 1) * $per_page) ?></td>
                <td><?= e(date('Y-m-d H:i', strtotime((string) $log['created_at']))) ?></td>
                <td><?= e($log['user_name'] ?? '-') ?></td>
                <td><?= e($log['action'] ?? '-') ?></td>
                <td><?= e($log['entity_type'] ?? '-') ?></td>
                <td class="text-right"><?= (int) ($log['entity_id'] ?? 0) ?></td>
                <td class="text-right"><?= e(substr($log['details'] ?? '', 0, 80)) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($logs) === 0): ?>
            <tr><td colspan="7" class="empty">No audit records found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?= partial('partials.pagination', ['total' => $total, 'page' => $page, 'per_page' => $per_page, 'last_page' => $last_page]) ?>