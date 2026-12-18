<?php
$page = max(1, (int) ($page ?? 1));
$last_page = max(1, (int) ($last_page ?? 1));

if ($last_page <= 1) {
    return;
}

$qs = $_GET;
unset($qs['page']);

$path = \App\Core\Request::capture()->path();
$pageHref = static function (int $p) use ($path, $qs): string {
    $qs['page'] = $p;

    return url($path) . '?' . http_build_query($qs);
};
?>
<nav class="pagination" aria-label="Pagination">
    <a class="page-link <?= $page <= 1 ? 'disabled' : '' ?>" href="<?= $page > 1 ? e($pageHref($page - 1)) : '#' ?>">&laquo; Prev</a>
    <span class="page-info">Page <?= (int) $page ?> of <?= (int) $last_page ?></span>
    <a class="page-link <?= $page >= $last_page ? 'disabled' : '' ?>" href="<?= $page < $last_page ? e($pageHref($page + 1)) : '#' ?>">Next &raquo;</a>
</nav>
