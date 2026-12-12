<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Administrator dashboard.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
?>
<a class="tulfms-back-arrow" href="<?= e(\Shared\Settings::teamUrl('admin/dashboard')) ?>" aria-label="Back to Admin Dashboard"></a>
<div class="page-head">
    <div>
        <span class="eyebrow">Administration</span>
        <h2>Claim verification overview</h2>
        <p class="text-muted">Review evidence, decide ownership claims, and coordinate handovers.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="<?= e(url('/admin/claims?status=submitted')) ?>">Review pending claims</a>
    </div>
</div>

<div class="grid grid-4">
    <div class="stat-card stat-amber">
        <span class="stat-label">Pending review</span>
        <strong class="stat-value"><?= (int) $pendingCount ?></strong>
        <span class="stat-foot">Submitted or under review</span>
    </div>
    <div class="stat-card stat-green">
        <span class="stat-label">Awaiting collection</span>
        <strong class="stat-value"><?= (int) $counts['approved'] ?></strong>
        <span class="stat-foot">Approved, not yet arranged</span>
    </div>
    <div class="stat-card stat-purple">
        <span class="stat-label">Scheduled collections</span>
        <strong class="stat-value"><?= (int) $counts['collection_arranged'] ?></strong>
        <span class="stat-foot">Collection arranged</span>
    </div>
    <div class="stat-card stat-teal">
        <span class="stat-label">Handovers this month</span>
        <strong class="stat-value"><?= (int) $handoversThisMonth ?></strong>
        <span class="stat-foot">Items returned</span>
    </div>
</div>

<div class="grid grid-2-1">
    <section class="card">
        <div class="card-header">
            <div>
                <h3>Recent claims</h3>
                <p class="text-muted small">Newest ownership claims across the system.</p>
            </div>
            <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/claims')) ?>">Open queue</a>
        </div>
        <?php if (empty($recentClaims)): ?>
            <div class="empty-state">
                <span class="empty-icon">☑</span>
                <h4>No claims yet</h4>
                <p>Ownership claims submitted by users will appear here.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Claimant</th>
                            <th>Item</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentClaims as $claim): ?>
                            <tr>
                                <td class="mono"><?= e($claim->claim_reference) ?></td>
                                <td><?= e($claim->claimant()?->name ?? 'Unknown') ?></td>
                                <td><?= e($claim->item_name) ?></td>
                                <td><?php $status = $claim->status; require BASE_PATH . '/Views/partials/status-badge.php'; ?></td>
                                <td class="text-right">
                                    <a class="link" href="<?= e(url('/admin/claims/' . $claim->claim_reference)) ?>">Review</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <div class="stack">
        <section class="card">
            <div class="card-header">
                <h3>Upcoming collections</h3>
                <a class="link small" href="<?= e(url('/admin/collections')) ?>">Manage</a>
            </div>
            <div class="card-body">
                <?php if (empty($upcomingCollections)): ?>
                    <p class="text-muted small">No upcoming collection appointments.</p>
                <?php else: ?>
                    <ul class="mini-list">
                        <?php foreach ($upcomingCollections as $collection): ?>
                            <?php $collectionClaim = $collection->claim(); ?>
                            <li>
                                <span class="dot dot-purple"></span>
                                <div>
                                    <strong class="small"><?= e(format_datetime($collection->scheduled_at)) ?></strong>
                                    <p class="small text-muted"><?= e($collection->location) ?></p>
                                    <?php if ($collectionClaim): ?>
                                        <a class="link small" href="<?= e(url('/admin/claims/' . $collectionClaim->claim_reference)) ?>">
                                            <?= e($collectionClaim->claim_reference) ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h3>Quick actions</h3>
            </div>
            <div class="card-body stack-sm">
                <a class="quick-link" href="<?= e(url('/admin/claims?status=under_review')) ?>">
                    <span>Claims under review</span><span><?= (int) $counts['under_review'] ?></span>
                </a>
                <a class="quick-link" href="<?= e(url('/admin/claims?status=approved')) ?>">
                    <span>Approved claims</span><span><?= (int) $counts['approved'] ?></span>
                </a>
                <a class="quick-link" href="<?= e(url('/admin/handovers')) ?>">
                    <span>Handover history</span>
                </a>
                <a class="quick-link" href="<?= e(url('/admin/claims?status=rejected')) ?>">
                    <span>Rejected claims</span><span><?= (int) $counts['rejected'] ?></span>
                </a>
            </div>
        </section>
    </div>
</div>
