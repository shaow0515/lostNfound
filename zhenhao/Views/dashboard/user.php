<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Claimant dashboard.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
?>
<a class="tulfms-back-arrow" href="<?= e(url('/claims')) ?>" aria-label="Back to my claims"></a>
<div class="page-head">
    <div>
        <span class="eyebrow">My workspace</span>
        <h2>Welcome back, <?= e(explode(' ', (string) ($authUser->name ?? 'student'))[0]) ?></h2>
        <p class="text-muted">Track your ownership claims and collection appointments.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="<?= e(url('/found-items')) ?>">Browse found items</a>
    </div>
</div>

<div class="grid grid-4">
    <div class="stat-card">
        <span class="stat-label">Total claims</span>
        <strong class="stat-value"><?= (int) $totalClaims ?></strong>
        <span class="stat-foot">All time</span>
    </div>
    <div class="stat-card stat-blue">
        <span class="stat-label">Under review</span>
        <strong class="stat-value"><?= (int) ($counts['submitted'] + $counts['under_review']) ?></strong>
        <span class="stat-foot">Awaiting a decision</span>
    </div>
    <div class="stat-card stat-green">
        <span class="stat-label">Approved</span>
        <strong class="stat-value"><?= (int) ($counts['approved'] + $counts['collection_arranged']) ?></strong>
        <span class="stat-foot">Ready for collection</span>
    </div>
    <div class="stat-card stat-teal">
        <span class="stat-label">Handed over</span>
        <strong class="stat-value"><?= (int) $counts['handed_over'] ?></strong>
        <span class="stat-foot">Successfully returned</span>
    </div>
</div>

<div class="grid grid-2-1">
    <section class="card">
        <div class="card-header">
            <div>
                <h3>Recent claims</h3>
                <p class="text-muted small">Your latest ownership claims and their progress.</p>
            </div>
            <a class="btn btn-secondary btn-sm" href="<?= e(url('/claims')) ?>">View all</a>
        </div>
        <?php if (empty($recentClaims)): ?>
            <div class="empty-state">
                <span class="empty-icon">◈</span>
                <h4>No claims yet</h4>
                <p>Found something that belongs to you? Browse the found-item directory to get started.</p>
                <a class="btn btn-primary btn-sm" href="<?= e(url('/found-items')) ?>">Browse found items</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Item</th>
                            <th>Submitted</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentClaims as $claim): ?>
                            <tr>
                                <td class="mono"><?= e($claim->claim_reference) ?></td>
                                <td>
                                    <strong><?= e($claim->item_name) ?></strong>
                                    <div class="small text-muted"><?= e($claim->found_location) ?></div>
                                </td>
                                <td class="small"><?= e(format_datetime($claim->created_at)) ?></td>
                                <td><?php $status = $claim->status; require BASE_PATH . '/Views/partials/status-badge.php'; ?></td>
                                <td class="text-right"><a class="link" href="<?= e(url('/claims/' . $claim->claim_reference)) ?>">View</a></td>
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
                <h3>Upcoming collection</h3>
            </div>
            <div class="card-body">
                <?php if ($upcomingCollection): ?>
                    <?php $collectionClaim = $upcomingCollection->claim(); ?>
                    <div class="callout callout-teal">
                        <span class="eyebrow">Collection appointment</span>
                        <strong><?= e(format_datetime($upcomingCollection->scheduled_at)) ?></strong>
                        <p class="small"><?= e($upcomingCollection->location) ?></p>
                        <?php if ($collectionClaim): ?>
                            <a class="link small" href="<?= e(url('/claims/' . $collectionClaim->claim_reference)) ?>">
                                <?= e($collectionClaim->claim_reference) ?> · <?= e($collectionClaim->item_name) ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small">No collection appointments are scheduled. Approved claims will appear here.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h3>Notifications</h3>
                <a class="link small" href="<?= e(url('/notifications')) ?>">View all</a>
            </div>
            <div class="card-body">
                <?php if (empty($recentNotifications)): ?>
                    <p class="text-muted small">No notifications yet.</p>
                <?php else: ?>
                    <ul class="mini-list">
                        <?php foreach ($recentNotifications as $notification): ?>
                            <li>
                                <span class="dot <?= $notification->is_read ? 'dot-muted' : 'dot-teal' ?>"></span>
                                <div>
                                    <strong class="small"><?= e($notification->title) ?></strong>
                                    <p class="small text-muted"><?= e(truncate($notification->message, 80)) ?></p>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
