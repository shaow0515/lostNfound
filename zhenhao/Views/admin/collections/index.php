<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Collection arrangement queue.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
?>
<a class="tulfms-back-arrow" href="<?= e(\Shared\Settings::teamUrl('admin/dashboard')) ?>" aria-label="Back to Admin Dashboard"></a>
<div class="admin-stage" data-admin-stage>
<div class="page-head admin-stage-item" style="--stage-delay: 0ms;">
    <div>
        <span class="eyebrow">Administration</span>
        <h2>Collection arrangements</h2>
        <p class="text-muted">Coordinate item collection for approved ownership claims.</p>
    </div>
    <nav class="admin-flow-tabs" aria-label="Claim administration views">
        <a class="admin-flow-tab" href="<?= e(url('/admin/claims')) ?>" data-admin-transition>Claim queue</a>
        <a class="admin-flow-tab active" aria-current="page" href="<?= e(url('/admin/collections')) ?>" data-admin-transition>Collections</a>
        <a class="admin-flow-tab" href="<?= e(url('/admin/handovers')) ?>" data-admin-transition>Handover history</a>
    </nav>
</div>

<div class="stat-strip admin-stage-item" style="--stage-delay: 55ms;">
    <div class="stat-chip stat-chip-teal">
        <span>Approved, awaiting arrangement</span><strong><?= count($approved) ?></strong>
    </div>
    <div class="stat-chip stat-chip-violet">
        <span>Scheduled collections</span><strong><?= count($scheduled) ?></strong>
    </div>
    <div class="stat-chip stat-chip-gold">
        <span>Recently completed</span><strong><?= count($completed) ?></strong>
    </div>
</div>

<div class="grid grid-2 admin-stage-item" style="--stage-delay: 110ms; margin-bottom: 1.25rem;">
    <section class="card admin-glass-teal">
        <div class="card-header">
            <div>
                <h3>Ready to arrange</h3>
                <p class="text-muted small">Approved claims without a collection appointment.</p>
            </div>
            <span class="badge badge-green"><?= count($approved) ?></span>
        </div>
        <?php if (empty($approved)): ?>
            <div class="empty-state">
                <span class="empty-icon empty-icon-teal">▣</span>
                <h4>Nothing awaiting arrangement</h4>
                <p>Approved claims will appear here until a collection time is scheduled.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Claim</th>
                            <th>Claimant</th>
                            <th>Approved</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($approved as $approvedClaim): ?>
                            <tr>
                                <td>
                                    <a class="link mono" href="<?= e(url('/admin/claims/' . $approvedClaim->claim_reference)) ?>" data-admin-transition>
                                        <?= e($approvedClaim->claim_reference) ?>
                                    </a>
                                    <div class="small text-muted"><?= e($approvedClaim->item_name) ?></div>
                                </td>
                                <td class="small"><?= e($approvedClaim->claimant()?->name ?? 'Unknown') ?></td>
                                <td class="small"><?= e(format_datetime($approvedClaim->verified_at)) ?></td>
                                <td class="text-right">
                                    <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/claims/' . $approvedClaim->claim_reference . '/collection')) ?>" data-admin-transition>Arrange</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card admin-glass-violet">
        <div class="card-header">
            <div>
                <h3>Scheduled collections</h3>
                <p class="text-muted small">Appointments waiting for the claimant to collect.</p>
            </div>
            <span class="badge badge-purple"><?= count($scheduled) ?></span>
        </div>
        <div class="card-body">
            <?php if (empty($scheduled)): ?>
                <div class="empty-state">
                    <span class="empty-icon empty-icon-violet">◷</span>
                    <h4>No scheduled collections</h4>
                    <p>Collection appointments will appear here once scheduled.</p>
                </div>
            <?php else: ?>
                <ul class="appointment-list">
                    <?php foreach ($scheduled as $collection): ?>
                        <?php $collectionClaim = $collection->claim(); ?>
                        <li class="appointment">
                            <div class="appointment-date">
                                <strong><?= e(date('d', strtotime((string) $collection->scheduled_at))) ?></strong>
                                <span><?= e(date('M', strtotime((string) $collection->scheduled_at))) ?></span>
                            </div>
                            <div class="appointment-body">
                                <div class="flex between wrap gap-sm">
                                    <strong><?= e(date('h:i A', strtotime((string) $collection->scheduled_at))) ?></strong>
                                    <?php $status = $collection->status; require BASE_PATH . '/Views/partials/status-badge.php'; ?>
                                </div>
                                <p class="small"><?= e($collection->location) ?></p>
                                <?php if ($collectionClaim): ?>
                                    <a class="link small mono" href="<?= e(url('/admin/claims/' . $collectionClaim->claim_reference)) ?>" data-admin-transition>
                                        <?= e($collectionClaim->claim_reference) ?> · <?= e($collectionClaim->item_name) ?>
                                    </a>
                                    <div class="appointment-actions">
                                        <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/claims/' . $collectionClaim->claim_reference . '/handover')) ?>" data-admin-transition>Record handover</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>
</div>

<section class="card admin-glass-gold admin-stage-item" style="--stage-delay: 165ms;">
    <div class="card-header">
        <div>
            <h3>Recently completed collections</h3>
            <p class="text-muted small">Collections that ended with a recorded handover.</p>
        </div>
        <a class="link small" href="<?= e(url('/admin/handovers')) ?>" data-admin-transition>View handover history →</a>
    </div>
    <?php if (empty($completed)): ?>
        <div class="empty-state">
            <span class="empty-icon empty-icon-gold">⇄</span>
            <h4>No completed collections yet</h4>
            <p>Completed collections appear after a handover is recorded.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Claim</th>
                        <th>Item</th>
                        <th>Scheduled</th>
                        <th>Location</th>
                        <th>Completed</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($completed as $collection): ?>
                        <?php $collectionClaim = $collection->claim(); ?>
                        <tr>
                            <td class="mono">
                                <?php if ($collectionClaim): ?>
                                    <a class="link" href="<?= e(url('/admin/claims/' . $collectionClaim->claim_reference)) ?>" data-admin-transition><?= e($collectionClaim->claim_reference) ?></a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= e($collectionClaim?->item_name ?? '—') ?></td>
                            <td class="small"><?= e(format_datetime($collection->scheduled_at)) ?></td>
                            <td class="small"><?= e($collection->location) ?></td>
                            <td class="small"><?= e(format_datetime($collection->updated_at)) ?></td>
                            <td class="text-right">
                                <?php if ($collectionClaim): ?>
                                    <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/claims/' . $collectionClaim->claim_reference)) ?>" data-admin-transition>View</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
</div>
<script src="<?= e(asset('js/admin-workflow.js')) ?>" defer></script>
