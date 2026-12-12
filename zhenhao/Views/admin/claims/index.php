<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Administrator claim queue.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

$claims = $pagination['items'] ?? [];
?>
<a class="tulfms-back-arrow" href="<?= e(\Shared\Settings::teamUrl('admin/dashboard')) ?>" aria-label="Back to Admin Dashboard"></a>
<div class="admin-stage" data-admin-stage>
<div class="page-head admin-stage-item" style="--stage-delay: 0ms;">
    <div>
        <span class="eyebrow">Administration</span>
        <h2>Claim verification queue</h2>
        <p class="text-muted">Review submitted evidence and decide ownership claims.</p>
    </div>
    <nav class="admin-flow-tabs" aria-label="Claim administration views">
        <a class="admin-flow-tab active" aria-current="page" href="<?= e(url('/admin/claims')) ?>" data-admin-transition>Claim queue</a>
        <a class="admin-flow-tab" href="<?= e(url('/admin/collections')) ?>" data-admin-transition>Collections</a>
        <a class="admin-flow-tab" href="<?= e(url('/admin/handovers')) ?>" data-admin-transition>Handover history</a>
    </nav>
</div>

<div class="stat-strip admin-stage-item" style="--stage-delay: 55ms;">
    <?php foreach (['submitted' => 'Submitted', 'under_review' => 'Under review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'collection_arranged' => 'Collection', 'handed_over' => 'Handed over'] as $key => $label): ?>
        <a class="stat-chip <?= $status === $key ? 'active' : '' ?>" href="<?= e(url('/admin/claims?status=' . $key)) ?>" data-admin-transition>
            <span><?= e($label) ?></span><strong><?= (int) ($counts[$key] ?? 0) ?></strong>
        </a>
    <?php endforeach; ?>
</div>

<form method="get" action="<?= e(url('/admin/claims')) ?>" class="filter-bar admin-glass-blue admin-stage-item" style="--stage-delay: 110ms;">
    <div class="filter-search">
        <label class="sr-only" for="q">Search claims</label>
        <input class="input" type="search" id="q" name="q" value="<?= e($search) ?>" placeholder="Search reference, item or location…">
    </div>
    <div>
        <label class="sr-only" for="status">Status</label>
        <select class="select" id="status" name="status">
            <option value="">All statuses</option>
            <?php foreach (['submitted', 'under_review', 'approved', 'rejected', 'collection_arranged', 'handed_over'] as $option): ?>
                <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e(status_label($option)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <?php if ($search !== '' || $status !== ''): ?>
        <a class="link small" href="<?= e(url('/admin/claims')) ?>" data-admin-transition>Clear</a>
    <?php endif; ?>
</form>

<?php if (empty($claims)): ?>
    <div class="card admin-glass-blue empty-state admin-stage-item" style="--stage-delay: 165ms;">
        <span class="empty-icon">☑</span>
        <h4>No claims match this view</h4>
        <p>Try a different status or clear your filters.</p>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/claims')) ?>" data-admin-transition>Clear filters</a>
    </div>
<?php else: ?>
    <div class="card admin-glass-blue admin-stage-item" style="--stage-delay: 165ms;">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Claimant</th>
                        <th>Item</th>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($claims as $claim): ?>
                        <tr>
                            <td class="mono"><?= e($claim->claim_reference) ?></td>
                            <td>
                                <strong class="small"><?= e($claim->claimant()?->name ?? 'Unknown') ?></strong>
                                <div class="small text-muted"><?= e($claim->claimant()?->email ?? '') ?></div>
                            </td>
                            <td>
                                <strong><?= e($claim->item_name) ?></strong>
                                <div class="small text-muted"><?= e($claim->found_location) ?></div>
                            </td>
                            <td class="small"><?= e(format_datetime($claim->created_at)) ?></td>
                            <td><?php $status = $claim->status; require BASE_PATH . '/Views/partials/status-badge.php'; ?></td>
                            <td class="text-right">
                                <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/claims/' . $claim->claim_reference)) ?>" data-admin-transition>Review</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php require BASE_PATH . '/Views/partials/pagination.php'; ?>
<?php endif; ?>
</div>
<script src="<?= e(asset('js/admin-workflow.js')) ?>" defer></script>
