<?php
/** @var array<int, array<string, mixed>> $returns */
/** @var int $total */
/** @var int $page */
/** @var int $per_page */
/** @var int $last_page */
?>
<div class="page-head">
    <div>
        <h1>Returns</h1>
        <p class="muted"><?= (int) $total ?> return(s)</p>
    </div>
</div>

<div class="card">
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Sales returns</caption>
        <thead>
            <tr>
                <th scope="col">Return</th>
                <th scope="col">Date</th>
                <th scope="col">Original Sale</th>
                <th scope="col">Items</th>
                <th scope="col">Processed By</th>
                <th scope="col" class="text-right">Refund</th>
                <th scope="col" class="text-right">View</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($returns as $return): ?>
            <tr>
                <td><?= e($return['invoice_number']) ?></td>
                <td><?= e(date('Y-m-d H:i', strtotime((string) $return['created_at']))) ?></td>
                <td><a href="<?= e(url('/sales/' . $return['sale_id'])) ?>"><?= e($return['sale_invoice'] ?? '#' . $return['sale_id']) ?></a></td>
                <td><?= (int) $return['item_count'] ?></td>
                <td><?= e($return['user_name'] ?? '-') ?></td>
                <td class="text-right"><?= e(money($return['total'])) ?></td>
                <td class="text-right"><a class="btn btn-sm" href="<?= e(url('/returns/' . $return['id'])) ?>">View</a></td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($returns) === 0): ?>
            <tr><td colspan="7" class="empty">No returns recorded yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?= partial('partials.pagination', ['total' => $total, 'page' => $page, 'per_page' => $per_page, 'last_page' => $last_page]) ?>
