<?php
/** @var array<int, array<string, mixed>> $warehouses */
?>
<div class="page-head">
    <div>
        <h1>Warehouses</h1>
        <p class="muted"><?= (int) count($warehouses) ?> warehouse(s)</p>
    </div>
    <a class="btn" href="<?= e(url('/inventory')) ?>">Return to Inventory</a>
</div>

<div class="card">
    <h2>Warehouse List</h2>
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Warehouses</caption>
        <thead>
            <tr>
                <th scope="col">#</th>
                <th scope="col">Name</th>
                <th scope="col">Code</th>
                <th scope="col">Products in Stock</th>
                <th scope="col" class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($warehouses as $i => $w): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($w['name']) ?></td>
                <td><?= e($w['code'] ?? '-') ?></td>
                <td class="text-right"><?= (int) ($w['product_count'] ?? 0) ?></td>
                <td class="text-right">
                    <a class="btn btn-sm" href="<?= e(url('/warehouses')) ?>">View</a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($warehouses) === 0): ?>
            <tr><td colspan="5" class="empty">No warehouses found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>