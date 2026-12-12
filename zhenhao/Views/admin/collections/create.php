<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Arrange a collection appointment for an approved claim.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
?>
<a class="tulfms-back-arrow" href="<?= e(url('/admin/claims/' . $claim->claim_reference)) ?>" aria-label="Back to claim details"></a>

<div class="page-head">
    <div>
        <span class="eyebrow">Collection arrangement</span>
        <h2><?= e($claim->claim_reference) ?></h2>
        <p class="text-muted"><?= e($claim->item_name) ?> · approved for <?= e($claim->claimant()?->name ?? 'claimant') ?></p>
    </div>
    <div class="page-actions">
        <?php $status = $claim->status; require BASE_PATH . '/Views/partials/status-badge.php'; ?>
    </div>
</div>

<div class="grid grid-2-1">
    <section class="card">
        <div class="card-header"><h3>Collection details</h3></div>
        <div class="card-body">
            <form method="post" action="<?= e(url('/admin/claims/' . $claim->claim_reference . '/collection')) ?>" class="form" novalidate data-inline-validation>
                <?= csrf_field() ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="label" for="scheduled_at">Collection date and time <span class="required">*</span></label>
                        <input class="input <?= error_for('scheduled_at') ? 'input-error' : '' ?>" type="datetime-local"
                               id="scheduled_at" name="scheduled_at"
                               value="<?= e(old('scheduled_at', date('Y-m-d\TH:i', strtotime('+3 days 10:00')))) ?>"
                               min="<?= e(date('Y-m-d\TH:i', strtotime('+1 hour'))) ?>"
                               max="<?= e(\Shared\DateWindow::latestAppointment()->format('Y-m-d\TH:i')) ?>"
                               aria-describedby="collection-date-hint" required>
                        <span class="hint" id="collection-date-hint">Choose an appointment within the next <?= \Shared\DateWindow::DAYS ?> days. The claimant is notified immediately.</span>
                        <?php if (error_for('scheduled_at')): ?><span class="error-text"><?= e(error_for('scheduled_at')) ?></span><?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="label" for="location">Collection location <span class="required">*</span></label>
                        <input class="input <?= error_for('location') ? 'input-error' : '' ?>" type="text" id="location"
                               name="location" maxlength="150"
                               value="<?= e(old('location', 'Lost & Found Office, Block A, Level 1')) ?>" required>
                        <?php if (error_for('location')): ?><span class="error-text"><?= e(error_for('location')) ?></span><?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="label" for="instructions">Instructions for the claimant <span class="label-optional">(optional)</span></label>
                    <textarea class="textarea <?= error_for('instructions') ? 'input-error' : '' ?>" id="instructions"
                              name="instructions" rows="4" maxlength="1000"
                              placeholder="e.g. Bring your student ID and a printed copy of the approval notification…"><?= e(old('instructions')) ?></textarea>
                    <span class="hint">Up to 1000 characters. These instructions appear on the claimant's status page.</span>
                    <?php if (error_for('instructions')): ?><span class="error-text"><?= e(error_for('instructions')) ?></span><?php endif; ?>
                </div>

                <div class="alert alert-info small">
                    <span>The claim moves to <strong>Collection Arranged</strong> and the found item is marked as reserved. A handover can be recorded after the claimant collects the item.</span>
                </div>

                <div class="form-actions">
                    <a class="btn btn-secondary" href="<?= e(url('/admin/claims/' . $claim->claim_reference)) ?>">Cancel</a>
                    <button type="submit" class="btn btn-primary" data-confirm="Arrange this collection and notify the claimant?">Arrange collection</button>
                </div>
            </form>
        </div>
    </section>

    <aside class="stack">
        <section class="card">
            <div class="card-header"><h3>Claim summary</h3></div>
            <div class="card-body">
                <dl class="detail-list compact">
                    <div><dt>Reference</dt><dd class="mono"><?= e($claim->claim_reference) ?></dd></div>
                    <div><dt>Item</dt><dd><?= e($claim->item_name) ?></dd></div>
                    <div><dt>Claimant</dt><dd><?= e($claim->claimant()?->name ?? '—') ?></dd></div>
                    <div><dt>Contact</dt><dd><?= e($claim->contact_phone) ?></dd></div>
                    <div><dt>Approved</dt><dd><?= e(format_datetime($claim->verified_at)) ?></dd></div>
                </dl>
                <?php if ($claim->decision_remarks): ?>
                    <h4 class="section-title">Approval remarks</h4>
                    <p class="small"><?= nl2br(e($claim->decision_remarks)) ?></p>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h3>Collection checklist</h3></div>
            <div class="card-body">
                <ul class="check-list">
                    <li>Confirm the claimant's contact details are current</li>
                    <li>Choose a time the office is staffed</li>
                    <li>Tell the claimant which ID to bring</li>
                    <li>Record the handover on the day of collection</li>
                </ul>
            </div>
        </section>
    </aside>
</div>
