<?php
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Found item directory (read-only integration demo for Module 3).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

$items = $pagination['items'] ?? [];
?>
<div class="page-head">
    <div>
        <span class="eyebrow">Found item directory</span>
        <h2>Items waiting to be claimed</h2>
        <p class="text-muted">Browse items registered by the found-item module. If an item is yours, submit an ownership claim with evidence.</p>
    </div>
</div>

<form method="get" action="<?= e(url('/found-items')) ?>" class="filter-bar">
    <div class="filter-search">
        <label class="sr-only" for="q">Search found items</label>
        <input class="input" type="search" id="q" name="q" value="<?= e($search) ?>" placeholder="Search item, category or location…">
    </div>
    <div>
        <label class="sr-only" for="status">Status</label>
        <select class="select" id="status" name="status">
            <option value="">All statuses</option>
            <?php foreach (['unclaimed', 'reserved', 'claimed', 'archived'] as $option): ?>
                <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e(status_label($option)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-secondary">Filter</button>
    <?php if ($search !== '' || $status !== ''): ?>
        <a class="link small" href="<?= e(url('/found-items')) ?>">Clear</a>
    <?php endif; ?>
</form>

<?php if (empty($items)): ?>
    <div class="card empty-state">
        <span class="empty-icon">⌕</span>
        <h4>No found items match your search</h4>
        <p>Try a different keyword or clear the filters.</p>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/found-items')) ?>">Clear filters</a>
    </div>
<?php else: ?>
    <div class="item-grid">
        <?php foreach ($items as $item): ?>
            <article class="item-card">
                <div class="item-card-top">
                    <span class="badge badge-grey"><?= e($item->category) ?></span>
                    <?php $status = $item->status; require BASE_PATH . '/app/Views/partials/status-badge.php'; ?>
                </div>
                <h3><?= e($item->item_name) ?></h3>
                <p class="item-description"><?= e(truncate($item->description, 130)) ?></p>
                <dl class="item-meta">
                    <div><dt>Found at</dt><dd><?= e($item->found_location) ?></dd></div>
                    <div><dt>Found on</dt><dd><?= e(format_date($item->found_date)) ?></dd></div>
                </dl>
                <a class="btn btn-secondary btn-sm btn-block" href="<?= e(url('/found-items/' . $item->id)) ?>">View details</a>
            </article>
        <?php endforeach; ?>
    </div>

    <?php require BASE_PATH . '/app/Views/partials/pagination.php'; ?>
<?php endif; ?>

<p class="note">
    This directory is a local demonstration of the found-item records owned by Module 3. In the integrated system, the full directory and search are provided by that module's service.
</p>
