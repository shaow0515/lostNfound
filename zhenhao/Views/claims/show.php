<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Claim details page shared by claimants and administrators.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

$isAdminView = is_admin();
$sourceReportId = null;
if (preg_match('/^Claim submitted from original Lost Report #([1-9][0-9]*)\./', (string) $claim->proof_details, $sourceReport)) {
    $sourceReportId = $sourceReport[1];
}
$backHref = $sourceReportId
    ? \Shared\Settings::teamUrl('reports/show', ['id' => $sourceReportId])
    : url($isAdminView ? '/admin/claims' : '/claims');
$claimOrigin = claim_origin_navigation($claim, $claimSource ?? null);
$claimNavigation = $claimOrigin['query'];
$backHref = $claimOrigin['href'] ?? $backHref;
?>
<a class="tulfms-back-arrow" href="<?= e($backHref) ?>"
   aria-label="<?= $claimOrigin['label'] ?? ($sourceReportId ? 'Back to my lost report' : ($isAdminView ? 'Back to claim queue' : 'Back to my claims')) ?>"></a>

<div class="page-head">
    <div>
        <span class="eyebrow">Ownership claim</span>
        <h2><?= e($claim->claim_reference) ?></h2>
        <p class="text-muted"><?= e($claim->item_name) ?> · submitted <?= e(format_datetime($claim->created_at)) ?></p>
    </div>
    <div class="page-actions">
        <?php $status = $claim->status; require BASE_PATH . '/Views/partials/status-badge.php'; ?>
        <a class="btn btn-secondary" href="<?= e(url('/claims/' . $claim->claim_reference . '/status') . $claimNavigation) ?>">Status tracker</a>
        <?php if ($canReview): ?>
            <a class="btn btn-primary" href="<?= e(url('/admin/claims/' . $claim->claim_reference) . $claimNavigation) ?>">Open review workspace</a>
        <?php endif; ?>
    </div>
</div>

<?php require BASE_PATH . '/Views/partials/claim-progress.php'; ?>

<div class="grid grid-2-1">
    <div class="stack">
        <section class="card">
            <div class="card-header"><h3>Claim information</h3></div>
            <div class="card-body">
                <dl class="detail-list">
                    <div><dt>Reference</dt><dd class="mono"><?= e($claim->claim_reference) ?></dd></div>
                    <div><dt>Found item</dt><dd><?= e($claim->item_name) ?></dd></div>
                    <div><dt>Found location</dt><dd><?= e($claim->found_location) ?></dd></div>
                    <div><dt>Found date</dt><dd><?= e(format_date($claim->found_date)) ?></dd></div>
                    <div><dt>Lost date</dt><dd><?= e(format_date($claim->lost_date)) ?></dd></div>
                    <div><dt>Lost location</dt><dd><?= e($claim->lost_location ?: '—') ?></dd></div>
                    <div><dt>Contact phone</dt><dd><?= e($claim->contact_phone) ?></dd></div>
                    <div><dt>Submitted</dt><dd><?= e(format_datetime($claim->created_at)) ?></dd></div>
                </dl>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h3>Claimant statement</h3></div>
            <div class="card-body">
                <h4 class="section-title">Item description</h4>
                <p><?= nl2br(e($claim->claimant_description)) ?></p>
                <h4 class="section-title">Proof of ownership</h4>
                <p><?= nl2br(e($claim->proof_details)) ?></p>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h3>Supporting evidence</h3>
                <span class="small text-muted"><?= count($evidence) ?> file(s)</span>
            </div>
            <div class="card-body">
                <?php if (empty($evidence)): ?>
                    <p class="text-muted small">No evidence files were attached.</p>
                <?php else: ?>
                    <div class="evidence-grid">
                        <?php foreach ($evidence as $file): ?>
                            <figure class="evidence-item">
                                <?php if ($file->isImage()): ?>
                                    <a href="<?= e(url('/evidence/' . $file->id)) ?>" target="_blank" rel="noopener">
                                        <img class="evidence-thumb" src="<?= e(url('/evidence/' . $file->id . '?inline=1')) ?>" alt="Evidence: <?= e($file->original_name) ?>" loading="lazy">
                                    </a>
                                <?php else: ?>
                                    <div class="evidence-file">PDF</div>
                                <?php endif; ?>
                                <figcaption>
                                    <strong class="small break-word"><?= e($file->original_name) ?></strong>
                                    <span class="small text-muted"><?= e($file->humanSize()) ?> · <?= e(format_date($file->created_at)) ?></span>
                                    <a class="link small" href="<?= e(url('/evidence/' . $file->id)) ?>">Download</a>
                                </figcaption>
                            </figure>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($claim->isDecided()): ?>
            <section class="card">
                <div class="card-header">
                    <h3>Verification decision</h3>
                    <?php $status = $claim->status; require BASE_PATH . '/Views/partials/status-badge.php'; ?>
                </div>
                <div class="card-body">
                    <dl class="detail-list compact">
                        <div><dt>Decision</dt><dd><?= e(ucfirst($claim->decisionOutcome())) ?></dd></div>
                        <div><dt>Verified by</dt><dd><?= e($verifier?->name ?? '—') ?></dd></div>
                        <div><dt>Verified at</dt><dd><?= e(format_datetime($claim->verified_at)) ?></dd></div>
                    </dl>
                    <h4 class="section-title">Administrator remarks</h4>
                    <p><?= nl2br(e($claim->decision_remarks ?? 'No remarks recorded.')) ?></p>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($collection): ?>
            <section class="card card-highlight">
                <div class="card-header">
                    <h3>Collection arrangement</h3>
                    <?php $status = $collection->status; require BASE_PATH . '/Views/partials/status-badge.php'; ?>
                </div>
                <div class="card-body">
                    <dl class="detail-list compact">
                        <div><dt>Scheduled</dt><dd><?= e(format_datetime($collection->scheduled_at)) ?></dd></div>
                        <div><dt>Location</dt><dd><?= e($collection->location) ?></dd></div>
                        <div><dt>Arranged by</dt><dd><?= e($collection->arranger()?->name ?? '—') ?></dd></div>
                    </dl>
                    <?php if ($collection->instructions): ?>
                        <h4 class="section-title">Instructions</h4>
                        <p><?= nl2br(e($collection->instructions)) ?></p>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($handover): ?>
            <section class="card">
                <div class="card-header">
                    <h3>Handover record</h3>
                    <span class="badge badge-teal">Completed</span>
                </div>
                <div class="card-body">
                    <dl class="detail-list compact">
                        <div><dt>Handed over at</dt><dd><?= e(format_datetime($handover->handover_at)) ?></dd></div>
                        <div><dt>Received by</dt><dd><?= e($handover->received_by_name) ?></dd></div>
                        <div><dt>ID number</dt><dd><?= e($handover->received_by_id_number ?: '—') ?></dd></div>
                        <div><dt>Handed over by</dt><dd><?= e($handover->officer()?->name ?? '—') ?></dd></div>
                    </dl>
                    <?php if ($handover->remarks): ?>
                        <h4 class="section-title">Remarks</h4>
                        <p><?= nl2br(e($handover->remarks)) ?></p>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="card">
            <div class="card-header"><h3>Status history</h3></div>
            <div class="card-body">
                <?php require BASE_PATH . '/Views/partials/timeline.php'; ?>
            </div>
        </section>
    </div>

    <aside class="stack">
        <section class="card card-highlight">
            <div class="card-header"><h3>Claim status</h3></div>
            <div class="card-body">
                <div class="status-panel">
                    <?php $status = $claim->status; require BASE_PATH . '/Views/partials/status-badge.php'; ?>
                    <p class="small text-muted">Last updated <?= e(format_datetime($claim->updated_at)) ?></p>
                </div>
                <div class="stack-sm">
                    <?php if ($canReview): ?>
                        <a class="btn btn-primary btn-block" href="<?= e(url('/admin/claims/' . $claim->claim_reference)) ?>">Review this claim</a>
                    <?php elseif ($isAdminView): ?>
                        <p class="note small">You are the claimant, so you cannot review or decide this claim. Separation of duties is enforced.</p>
                    <?php endif; ?>
                    <a class="btn <?= $canReview ? 'btn-secondary' : 'btn-primary' ?> btn-block" href="<?= e(url('/claims/' . $claim->claim_reference . '/status') . $claimNavigation) ?>">Open status tracker</a>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h3>Claimant</h3></div>
            <div class="card-body">
                <?php if ($claimant): ?>
                    <div class="person">
                        <span class="avatar"><?= e(initials($claimant->name)) ?></span>
                        <div>
                            <strong><?= e($claimant->name) ?></strong>
                            <span class="small text-muted"><?= e($claimant->roleLabel()) ?></span>
                        </div>
                    </div>
                    <dl class="detail-list compact">
                        <div><dt>Email</dt><dd class="break-word"><?= e($claimant->email) ?></dd></div>
                        <div><dt>Phone</dt><dd><?= e($claimant->phone ?: $claim->contact_phone) ?></dd></div>
                        <?php if ($claimant->student_staff_id): ?>
                            <div><dt>ID number</dt><dd><?= e($claimant->student_staff_id) ?></dd></div>
                        <?php endif; ?>
                    </dl>
                <?php else: ?>
                    <p class="text-muted small">Claimant account is unavailable.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h3>Found item</h3></div>
            <div class="card-body">
                <dl class="detail-list compact">
                    <div><dt>Item</dt><dd><?= e($claim->item_name) ?></dd></div>
                    <div><dt>Category</dt><dd><?= e($claim->foundItem()?->category ?? '—') ?></dd></div>
                    <div><dt>Found at</dt><dd><?= e($claim->found_location) ?></dd></div>
                    <div><dt>Found on</dt><dd><?= e(format_date($claim->found_date)) ?></dd></div>
                </dl>
                <?php if (!empty($claim->item_description)): ?>
                    <p class="small text-muted" style="margin-top:0.85rem;"><?= e(truncate($claim->item_description, 200)) ?></p>
                <?php endif; ?>
            </div>
        </section>
    </aside>
</div>
