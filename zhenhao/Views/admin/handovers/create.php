<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Record a successful item handover.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

$claimant = $claim->claimant();
?>
<a class="tulfms-back-arrow" href="<?= e(url('/admin/claims/' . $claim->claim_reference)) ?>" aria-label="Back to claim details"></a>

<div class="page-head">
    <div>
        <span class="eyebrow">Handover</span>
        <h2>Record item handover</h2>
        <p class="text-muted"><?= e($claim->claim_reference) ?> · <?= e($claim->item_name) ?></p>
    </div>
    <div class="page-actions">
        <?php $status = $claim->status; require BASE_PATH . '/Views/partials/status-badge.php'; ?>
    </div>
</div>

<div class="alert alert-warning">
    <span>Only record a handover after the item has physically been given to the claimant. This completes the claim and marks the found item as claimed.</span>
</div>

<div class="grid grid-2-1">
    <section class="card">
        <div class="card-header"><h3>Handover record</h3></div>
        <div class="card-body">
            <form method="post" action="<?= e(url('/admin/claims/' . $claim->claim_reference . '/handover')) ?>" class="form" novalidate data-inline-validation data-confirm-form>
                <?= csrf_field() ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="label" for="received_by_name">Received by <span class="required">*</span></label>
                        <input class="input <?= error_for('received_by_name') ? 'input-error' : '' ?>" type="text"
                               id="received_by_name" name="received_by_name" maxlength="150"
                               value="<?= e(old('received_by_name', $claimant?->name ?? '')) ?>" required>
                        <span class="hint">The person collecting the item. This may differ from the account holder if they sent a representative.</span>
                        <?php if (error_for('received_by_name')): ?><span class="error-text"><?= e(error_for('received_by_name')) ?></span><?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="label" for="received_by_id_number">ID number presented <span class="label-optional">(optional)</span></label>
                        <input class="input <?= error_for('received_by_id_number') ? 'input-error' : '' ?>" type="text"
                               id="received_by_id_number" name="received_by_id_number" maxlength="50"
                               value="<?= e(old('received_by_id_number', $claimant?->student_staff_id ?? '')) ?>"
                               placeholder="Student or staff ID">
                        <?php if (error_for('received_by_id_number')): ?><span class="error-text"><?= e(error_for('received_by_id_number')) ?></span><?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="label" for="handover_at">Handover date and time <span class="required">*</span></label>
                    <input class="input <?= error_for('handover_at') ? 'input-error' : '' ?>" type="datetime-local"
                           id="handover_at" name="handover_at"
                           value="<?= e(old('handover_at', date('Y-m-d\TH:i'))) ?>"
                           min="<?= e(\Shared\DateWindow::earliest()->format('Y-m-d\TH:i')) ?>"
                           max="<?= e(date('Y-m-d\TH:i')) ?>" aria-describedby="handover-date-hint" required>
                    <span class="hint" id="handover-date-hint">Choose a date and time within the last <?= \Shared\DateWindow::DAYS ?> days.</span>
                    <?php if (error_for('handover_at')): ?><span class="error-text"><?= e(error_for('handover_at')) ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="label" for="remarks">Handover remarks <span class="label-optional">(optional)</span></label>
                    <textarea class="textarea <?= error_for('remarks') ? 'input-error' : '' ?>" id="remarks" name="remarks"
                              rows="3" maxlength="1000"
                              placeholder="e.g. Item inspected and handed over in good condition. Student ID verified."><?= e(old('remarks')) ?></textarea>
                    <?php if (error_for('remarks')): ?><span class="error-text"><?= e(error_for('remarks')) ?></span><?php endif; ?>
                </div>

                <div class="form-actions">
                    <a class="btn btn-secondary" href="<?= e(url('/admin/claims/' . $claim->claim_reference)) ?>">Cancel</a>
                    <button type="submit" class="btn btn-success" data-confirm="Confirm that the item has been handed over? This completes the claim.">Confirm handover</button>
                </div>
            </form>
        </div>
    </section>

    <aside class="stack">
        <section class="card">
            <div class="card-header"><h3>Collection appointment</h3></div>
            <div class="card-body">
                <dl class="detail-list compact">
                    <div><dt>Scheduled</dt><dd><?= e(format_datetime($collection->scheduled_at)) ?></dd></div>
                    <div><dt>Location</dt><dd><?= e($collection->location) ?></dd></div>
                    <div><dt>Arranged by</dt><dd><?= e($collection->arranger()?->name ?? '—') ?></dd></div>
                </dl>
                <?php if ($collection->instructions): ?>
                    <h4 class="section-title">Instructions</h4>
                    <p class="small"><?= nl2br(e($collection->instructions)) ?></p>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h3>Before you confirm</h3></div>
            <div class="card-body">
                <ul class="check-list">
                    <li>Verify the recipient's identity</li>
                    <li>Ask them to describe the item</li>
                    <li>Inspect the item condition together</li>
                    <li>Record the ID number presented</li>
                    <li>Give the recipient a copy of this record</li>
                </ul>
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
                        <div><dt>ID number</dt><dd><?= e($claimant->student_staff_id ?: '—') ?></dd></div>
                    </dl>
                <?php else: ?>
                    <p class="text-muted small">Claimant account is unavailable.</p>
                <?php endif; ?>
            </div>
        </section>
    </aside>
</div>
