<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Claim status tracker.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
$claimOrigin = claim_origin_navigation($claim, $claimSource ?? null);
$claimNavigation = $claimOrigin['query'];
$claimBackHref = $claimOrigin['href'] ?? url('/claims/' . $claim->claim_reference);
?>
<a class="tulfms-back-arrow" href="<?= e($claimBackHref) ?>" aria-label="<?= $claimOrigin['label'] ?? 'Back to claim details' ?>"></a>

<div class="page-head">
    <div>
        <span class="eyebrow">Claim status</span>
        <h2><?= e($claim->item_name) ?></h2>
        <p class="text-muted">Reference <?= e($claim->claim_reference) ?></p>
    </div>
    <div class="page-actions">
        <?php $status = $claim->status; require BASE_PATH . '/Views/partials/status-badge.php'; ?>
        <a class="btn btn-secondary" href="<?= e(url('/claims/' . $claim->claim_reference) . $claimNavigation) ?>">Full details</a>
    </div>
</div>

<?php require BASE_PATH . '/Views/partials/claim-progress.php'; ?>

<div class="grid grid-2-1">
    <div class="stack">
        <section class="card">
            <div class="card-header"><h3>Progress history</h3></div>
            <div class="card-body">
                <?php require BASE_PATH . '/Views/partials/timeline.php'; ?>
            </div>
        </section>

        <?php if ($collection): ?>
            <section class="card card-highlight">
                <div class="card-header">
                    <h3>Collection appointment</h3>
                    <?php $status = $collection->status; require BASE_PATH . '/Views/partials/status-badge.php'; ?>
                </div>
                <div class="card-body">
                    <div class="callout callout-teal">
                        <span class="eyebrow">Scheduled collection</span>
                        <strong><?= e(format_datetime($collection->scheduled_at)) ?></strong>
                        <p><?= e($collection->location) ?></p>
                        <?php if ($collection->instructions): ?><p class="small"><?= nl2br(e($collection->instructions)) ?></p><?php endif; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($handover): ?>
            <section class="card">
                <div class="card-header">
                    <h3>Handover completed</h3>
                    <span class="badge badge-teal">Completed</span>
                </div>
                <div class="card-body">
                    <dl class="detail-list compact">
                        <div><dt>Handed over</dt><dd><?= e(format_datetime($handover->handover_at)) ?></dd></div>
                        <div><dt>Received by</dt><dd><?= e($handover->received_by_name) ?></dd></div>
                        <div><dt>Officer</dt><dd><?= e($handover->officer()?->name ?? '—') ?></dd></div>
                    </dl>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <aside class="stack">
        <section class="card card-highlight">
            <div class="card-header"><h3>Current status</h3></div>
            <div class="card-body">
                <div class="status-panel">
                    <?php $status = $claim->status; require BASE_PATH . '/Views/partials/status-badge.php'; ?>
                    <p class="small text-muted">Last updated <?= e(format_datetime($claim->updated_at)) ?></p>
                </div>
                <dl class="detail-list compact" style="margin-bottom:1.15rem;">
                    <div><dt>Submitted</dt><dd><?= e(format_datetime($claim->created_at)) ?></dd></div>
                    <div><dt>Claimant</dt><dd><?= e($claim->claimant()?->name ?? '—') ?></dd></div>
                    <div><dt>Contact</dt><dd><?= e($claim->contact_phone) ?></dd></div>
                </dl>
                <div class="stack-sm">
                    <a class="btn btn-primary btn-block" href="<?= e(url('/claims/' . $claim->claim_reference) . $claimNavigation) ?>">View full claim details</a>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h3>Need help?</h3></div>
            <div class="card-body">
                <p class="small text-muted">If your claim is approved, bring your student or staff ID to the collection location. Contact the lost-and-found office if you cannot make the appointment.</p>
            </div>
        </section>
    </aside>
</div>
