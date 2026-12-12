<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Administrator claim verification workspace.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
$claimOrigin = claim_origin_navigation($claim, $claimSource ?? null);
$claimNavigation = $claimOrigin['query'];
$claimBackHref = $claimOrigin['href'] ?? url('/admin/claims');
?>
<a class="tulfms-back-arrow" href="<?= e($claimBackHref) ?>" aria-label="<?= $claimOrigin['label'] ?? 'Back to claim queue' ?>"></a>

<div class="page-head">
    <div>
        <span class="eyebrow">Verification workspace</span>
        <h2><?= e($claim->claim_reference) ?></h2>
        <p class="text-muted"><?= e($claim->claimant()?->name ?? 'Unknown claimant') ?> · <?= e($claim->item_name) ?></p>
    </div>
    <div class="page-actions">
        <?php $status = $claim->status; require BASE_PATH . '/Views/partials/status-badge.php'; ?>
        <a class="btn btn-secondary" href="<?= e(url('/claims/' . $claim->claim_reference) . $claimNavigation) ?>">Claimant view</a>
    </div>
</div>

<?php require BASE_PATH . '/Views/partials/claim-progress.php'; ?>

<div class="grid grid-2-1">
    <div class="stack">
        <section class="card">
            <div class="card-header"><h3>Claim and claimant details</h3></div>
            <div class="card-body">
                <div class="grid grid-2">
                    <dl class="detail-list compact">
                        <div><dt>Reference</dt><dd class="mono"><?= e($claim->claim_reference) ?></dd></div>
                        <div><dt>Item</dt><dd><?= e($claim->item_name) ?></dd></div>
                        <div><dt>Found location</dt><dd><?= e($claim->found_location) ?></dd></div>
                        <div><dt>Found date</dt><dd><?= e(format_date($claim->found_date)) ?></dd></div>
                        <div><dt>Submitted</dt><dd><?= e(format_datetime($claim->created_at)) ?></dd></div>
                    </dl>
                    <dl class="detail-list compact">
                        <div><dt>Claimant</dt><dd><?= e($claimant?->name ?? '—') ?></dd></div>
                        <div><dt>Email</dt><dd class="break-word"><?= e($claimant?->email ?? '—') ?></dd></div>
                        <div><dt>Phone</dt><dd><?= e($claim->contact_phone) ?></dd></div>
                        <div><dt>Lost date</dt><dd><?= e(format_date($claim->lost_date)) ?></dd></div>
                        <div><dt>Lost location</dt><dd><?= e($claim->lost_location ?: '—') ?></dd></div>
                    </dl>
                </div>

                <h4 class="section-title">Claimant's item description</h4>
                <p><?= nl2br(e($claim->claimant_description)) ?></p>

                <h4 class="section-title">Proof of ownership</h4>
                <p><?= nl2br(e($claim->proof_details)) ?></p>
                <?php if (preg_match('/^Claim submitted from original Lost Report #([1-9][0-9]*)\./', (string) $claim->proof_details, $sourceReport)): ?>
                    <a class="btn btn-secondary" href="<?= e(\Shared\Settings::teamUrl('reports/show', ['id' => $sourceReport[1]])) ?>">View original report and photograph</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h3>Evidence</h3>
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
                                    <span class="small text-muted"><?= e($file->humanSize()) ?> · <?= e(format_datetime($file->created_at)) ?></span>
                                    <a class="link small" href="<?= e(url('/evidence/' . $file->id)) ?>">Download</a>
                                </figcaption>
                            </figure>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h3>Live Found Item API check</h3>
                <span class="badge badge-grey">Module 3</span>
            </div>
            <div class="card-body">
                <?php if ($liveItem): ?>
                    <div class="api-result alert-success">
                        <span class="status-dot status-dot-green"></span>
                        <span class="small">Retrieved successfully for verification.</span>
                    </div>
                    <dl class="detail-list compact">
                        <div><dt>Item name</dt><dd><?= e($liveItem['itemName'] ?? '—') ?></dd></div>
                        <div><dt>Current status</dt><dd><?= e(status_label($liveItem['status'] ?? '')) ?></dd></div>
                        <div><dt>Found location</dt><dd><?= e($liveItem['foundLocation'] ?? '—') ?></dd></div>
                        <div><dt>Found date</dt><dd><?= e(format_date($liveItem['foundDate'] ?? null)) ?></dd></div>
                        <div><dt>Registered by</dt><dd><?= e($liveItem['registeredBy'] ?? '—') ?></dd></div>
                    </dl>
                <?php elseif ($liveItemError): ?>
                    <div class="alert alert-warning small">
                        <span>The Found Item API could not be reached: <?= e($liveItemError) ?>. The claim snapshot is shown below.</span>
                    </div>
                <?php else: ?>
                    <p class="text-muted small">No live item data available.</p>
                <?php endif; ?>

                <h4 class="section-title">Claim-time snapshot</h4>
                <dl class="detail-list compact">
                    <div><dt>Item</dt><dd><?= e($claim->item_name) ?></dd></div>
                    <div><dt>Description</dt><dd><?= e(truncate($claim->item_description, 200)) ?></dd></div>
                    <div><dt>Found at</dt><dd><?= e($claim->found_location) ?></dd></div>
                    <div><dt>Found on</dt><dd><?= e(format_date($claim->found_date)) ?></dd></div>
                </dl>
            </div>
        </section>

        <?php if ($claim->isDecided()): ?>
            <section class="card">
                <div class="card-header">
                    <h3>Recorded decision</h3>
                    <?php $status = $claim->status; require BASE_PATH . '/Views/partials/status-badge.php'; ?>
                </div>
                <div class="card-body">
                    <dl class="detail-list compact">
                        <div><dt>Decision</dt><dd><?= e(ucfirst($claim->decisionOutcome())) ?></dd></div>
                        <div><dt>Verified by</dt><dd><?= e($verifier?->name ?? '—') ?></dd></div>
                        <div><dt>Verified at</dt><dd><?= e(format_datetime($claim->verified_at)) ?></dd></div>
                    </dl>
                    <h4 class="section-title">Remarks</h4>
                    <p><?= nl2br(e($claim->decision_remarks ?? 'No remarks recorded.')) ?></p>
                </div>
            </section>
        <?php endif; ?>

        <section class="card">
            <div class="card-header"><h3>Audit trail</h3></div>
            <div class="card-body">
                <?php require BASE_PATH . '/Views/partials/timeline.php'; ?>
            </div>
        </section>
    </div>

    <aside class="stack">
        <section class="card">
            <div class="card-header"><h3>Verification actions</h3></div>
            <div class="card-body">
                <?php if (!$canReview): ?>
                    <div class="alert alert-warning small">
                        <span>You cannot review or decide on your own claim. Separation of duties is enforced.</span>
                    </div>
                <?php elseif ($workflow->can('begin_review')): ?>
                    <form method="post" action="<?= e(url('/admin/claims/' . $claim->claim_reference . '/review')) ?>" class="form">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="label" for="review_remarks">Review note <span class="label-optional">(optional)</span></label>
                            <input class="input" type="text" id="review_remarks" name="remarks" maxlength="500" placeholder="e.g. Checking evidence with the registrar">
                        </div>
                        <button type="submit" class="btn btn-secondary btn-block">Start verification</button>
                    </form>
                <?php endif; ?>

                <?php if ($canReview && ($workflow->can('approve') || $workflow->can('reject'))): ?>
                    <form method="post" action="<?= e(url('/admin/claims/' . $claim->claim_reference . '/decision')) ?>" class="form" novalidate data-inline-validation data-confirm-form>
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="label" for="remarks">Verification remarks <span class="required">*</span></label>
                            <textarea class="textarea <?= error_for('remarks') ? 'input-error' : '' ?>" id="remarks" name="remarks" rows="4" minlength="5" maxlength="1000" required aria-describedby="remarks-hint"
                                      placeholder="Record what you checked and why the claim is approved or rejected…"><?= e(old('remarks')) ?></textarea>
                            <span class="hint" id="remarks-hint">5–1000 characters. These remarks are visible to the claimant.</span>
                            <?php if (error_for('remarks')): ?><span class="error-text"><?= e(error_for('remarks')) ?></span><?php endif; ?>
                        </div>
                        <div class="decision-actions">
                            <button type="submit" name="decision" value="approve" class="btn btn-success" data-confirm="Approve this ownership claim?">
                                Approve claim
                            </button>
                            <button type="submit" name="decision" value="reject" class="btn btn-danger" data-confirm="Reject this ownership claim?">
                                Reject claim
                            </button>
                        </div>
                    </form>
                <?php endif; ?>

                <?php if ($canReview && $workflow->can('arrange_collection')): ?>
                    <a class="btn btn-primary btn-block" href="<?= e(url('/admin/claims/' . $claim->claim_reference . '/collection')) ?>">Arrange collection</a>
                <?php endif; ?>

                <?php if ($canReview && $workflow->can('confirm_handover')): ?>
                    <a class="btn btn-primary btn-block" href="<?= e(url('/admin/claims/' . $claim->claim_reference . '/handover')) ?>">Record handover</a>
                <?php endif; ?>

                <?php if ($canReview && $workflow->can('cancel_approval')): ?>
                    <form method="post" action="<?= e(url('/admin/claims/' . $claim->claim_reference . '/cancel-approval')) ?>" class="form" data-confirm-form>
                        <?= csrf_field() ?>
                        <label class="label" for="cancel-reason">Reason for cancelling approval</label>
                        <textarea class="textarea" id="cancel-reason" name="remarks" required minlength="5" maxlength="1000" rows="3"></textarea>
                        <button class="btn btn-danger" type="submit" data-confirm="Cancel this approval and release the item?">Cancel approval</button>
                    </form>
                <?php endif; ?>
                <?php if ($claim->isTerminal()): ?>
                    <p class="note small">This claim is in a terminal state. No further verification actions are available.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h3>Collection</h3></div>
            <div class="card-body">
                <?php if ($collection): ?>
                    <dl class="detail-list compact">
                        <div><dt>Scheduled</dt><dd><?= e(format_datetime($collection->scheduled_at)) ?></dd></div>
                        <div><dt>Location</dt><dd><?= e($collection->location) ?></dd></div>
                        <div><dt>Status</dt><dd><?= e(status_label($collection->status)) ?></dd></div>
                    </dl>
                    <?php if ($collection->instructions): ?>
                        <p class="small text-muted"><?= nl2br(e($collection->instructions)) ?></p>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-muted small">No collection appointment has been arranged.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h3>Handover</h3></div>
            <div class="card-body">
                <?php if ($handover): ?>
                    <dl class="detail-list compact">
                        <div><dt>Handed over</dt><dd><?= e(format_datetime($handover->handover_at)) ?></dd></div>
                        <div><dt>Received by</dt><dd><?= e($handover->received_by_name) ?></dd></div>
                        <div><dt>ID number</dt><dd><?= e($handover->received_by_id_number ?: '—') ?></dd></div>
                        <div><dt>Officer</dt><dd><?= e($handover->officer()?->name ?? '—') ?></dd></div>
                    </dl>
                <?php else: ?>
                    <p class="text-muted small">No handover has been recorded.</p>
                <?php endif; ?>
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
                        <div><dt>Phone</dt><dd><?= e($claim->contact_phone) ?></dd></div>
                    </dl>
                <?php else: ?>
                    <p class="text-muted small">Claimant account is unavailable.</p>
                <?php endif; ?>
            </div>
        </section>
    </aside>
</div>
