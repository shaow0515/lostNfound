<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Pagination partial. Expects $pagination.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

$page = (int) ($pagination['page'] ?? 1);
$lastPage = (int) ($pagination['last_page'] ?? 1);

if ($lastPage <= 1) {
    return;
}

$query = $_GET;
unset($query['page']);

$pageUrl = static function (int $target) use ($query): string {
    return url(current_path()) . '?' . http_build_query(array_merge($query, ['page' => $target]));
};

$start = max(1, $page - 2);
$end = min($lastPage, $page + 2);
?>
<nav class="pagination" aria-label="Pagination">
    <?php if ($page > 1): ?>
        <a class="page-link" href="<?= e($pageUrl($page - 1)) ?>" aria-label="Previous page">‹ Prev</a>
    <?php endif; ?>

    <?php if ($start > 1): ?>
        <a class="page-link" href="<?= e($pageUrl(1)) ?>">1</a>
        <?php if ($start > 2): ?><span class="page-gap">…</span><?php endif; ?>
    <?php endif; ?>

    <?php for ($i = $start; $i <= $end; $i++): ?>
        <?php if ($i === $page): ?>
            <span class="page-link current" aria-current="page"><?= $i ?></span>
        <?php else: ?>
            <a class="page-link" href="<?= e($pageUrl($i)) ?>"><?= $i ?></a>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if ($end < $lastPage): ?>
        <?php if ($end < $lastPage - 1): ?><span class="page-gap">…</span><?php endif; ?>
        <a class="page-link" href="<?= e($pageUrl($lastPage)) ?>"><?= $lastPage ?></a>
    <?php endif; ?>

    <?php if ($page < $lastPage): ?>
        <a class="page-link" href="<?= e($pageUrl($page + 1)) ?>" aria-label="Next page">Next ›</a>
    <?php endif; ?>
</nav>
