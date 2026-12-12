<?php // Module owner: Liew Zheng Hao. ?>
<div class="tulfms-claim-create-shell">
  <a class="tulfms-back-arrow" href="<?= e(\Shared\Settings::publicUrl('/found-items/' . (int) ($item['id'] ?? 0))) ?>" aria-label="Back to item details"></a>

  <div class="tulfms-claim-create-head">
    <span class="tulfms-gold-kicker">OWNERSHIP CLAIM</span>
    <h1 class="tulfms-gold-h1">Claim “<?= e($item['itemName'] ?? 'found item') ?>”</h1>
    <p class="tulfms-dark-lead">Describe the item and provide proof that it belongs to you.</p>
  </div>

  <div class="tulfms-claim-create-grid">
    <section class="tulfms-dark-glass-card">
      <div class="tulfms-dark-card-head">
        <h2 class="tulfms-gold-h2">Claim details</h2>
        <span class="tulfms-step-pill">Step 1 of 1</span>
      </div>

      <form method="post" action="<?= e(url('/claims')) ?>" class="tulfms-claim-form" enctype="multipart/form-data" novalidate data-inline-validation>
        <?= csrf_field() ?>
        <input type="hidden" name="found_item_id" value="<?= (int) ($item['id'] ?? 0) ?>">

        <div class="tulfms-dark-field">
          <label for="claimant_description">Describe the item <span class="tulfms-req">*</span></label>
          <textarea class="<?= error_for('claimant_description') ? 'is-error' : '' ?>" id="claimant_description" name="claimant_description" rows="4" minlength="10" maxlength="2000" required placeholder="Include colour, brand, marks, contents and any unique details..."><?= e(old('claimant_description')) ?></textarea>
          <span class="tulfms-dark-hint">10–2000 characters. Be specific so the administrator can verify your claim.</span>
          <?php if (error_for('claimant_description')): ?><span class="tulfms-dark-err"><?= e(error_for('claimant_description')) ?></span><?php endif; ?>
        </div>

        <div class="tulfms-dark-field">
          <label for="proof_details">Proof of ownership <span class="tulfms-req">*</span></label>
          <textarea class="<?= error_for('proof_details') ? 'is-error' : '' ?>" id="proof_details" name="proof_details" rows="5" minlength="10" maxlength="3000" required placeholder="Explain how you can prove ownership: receipt details, serial number, notes inside..."><?= e(old('proof_details')) ?></textarea>
          <span class="tulfms-dark-hint">10–3000 characters.</span>
          <?php if (error_for('proof_details')): ?><span class="tulfms-dark-err"><?= e(error_for('proof_details')) ?></span><?php endif; ?>
        </div>

        <div class="tulfms-dark-two-col">
          <div class="tulfms-dark-field">
            <label for="lost_date">Date you lost the item</label>
            <input class="<?= error_for('lost_date') ? 'is-error' : '' ?>" type="date" id="lost_date" name="lost_date" value="<?= e(old('lost_date')) ?>" min="<?= e(\Shared\DateWindow::earliest()->format('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" aria-describedby="claim-lost-date-hint">
            <span class="tulfms-dark-hint" id="claim-lost-date-hint">Optional. Choose a date within the last <?= \Shared\DateWindow::DAYS ?> days.</span>
            <?php if (error_for('lost_date')): ?><span class="tulfms-dark-err"><?= e(error_for('lost_date')) ?></span><?php endif; ?>
          </div>

          <div class="tulfms-dark-field">
            <label for="lost_location">Where you lost it</label>
            <input class="<?= error_for('lost_location') ? 'is-error' : '' ?>" type="text" id="lost_location" name="lost_location" value="<?= e(old('lost_location')) ?>" maxlength="150" placeholder="e.g. Block C cafeteria">
            <?php if (error_for('lost_location')): ?><span class="tulfms-dark-err"><?= e(error_for('lost_location')) ?></span><?php endif; ?>
          </div>
        </div>

        <div class="tulfms-dark-field">
          <label for="contact_phone">Contact phone <span class="tulfms-req">*</span></label>
          <input class="<?= error_for('contact_phone') ? 'is-error' : '' ?>" type="tel" id="contact_phone" name="contact_phone" value="<?= e(old('contact_phone')) ?>" maxlength="30" required placeholder="+60 12-345 6789">
          <?php if (error_for('contact_phone')): ?><span class="tulfms-dark-err"><?= e(error_for('contact_phone')) ?></span><?php endif; ?>
        </div>

        <div class="tulfms-dark-field">
          <label for="evidence">Supporting evidence <span class="tulfms-req">*</span></label>
          <div class="tulfms-dark-upload">
            <label class="tulfms-upload-prompt" for="evidence">Click to upload supporting evidence</label>
            <input class="tulfms-file-input" type="file" aria-describedby="claim-evidence-hint" id="evidence" name="evidence[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" data-upload data-crop-evidence data-max-files="<?= (int) config('app.upload.max_files', 3) ?>" data-max-bytes="<?= (int) config('app.upload.max_bytes', 5242880) ?>" required>
            <span class="tulfms-dark-hint" id="claim-evidence-hint">Up to 3 files. JPG, PNG, WebP or PDF. Maximum 5 MB each. Files are visible to you and administrators.</span>
            <span class="file-list" id="fileList" aria-live="polite"></span>
          </div>
          <?php if (error_for('evidence')): ?><span class="tulfms-dark-err"><?= e(error_for('evidence')) ?></span><?php endif; ?>
        </div>

        <div class="tulfms-dark-notice">By submitting this claim you confirm that the information is accurate. False ownership claims may result in disciplinary action.</div>

        <div class="tulfms-dark-actions">
          <a class="tulfms-back-dark" href="<?= e(\Shared\Settings::publicUrl('/found-items/' . (int) ($item['id'] ?? 0))) ?>">Cancel</a>
          <button type="submit" class="tulfms-btn-gold-pill">Submit Ownership Claim</button>
        </div>
      </form>
    </section>

    <aside class="tulfms-claim-side">
      <section class="tulfms-dark-glass-card">
        <h2 class="tulfms-gold-h2" style="margin-bottom:16px;">Item snapshot</h2>
        <dl class="tulfms-dark-kv">
          <div><dt>ITEM</dt><dd><?= e($item['itemName'] ?? '—') ?></dd></div>
          <div><dt>CATEGORY</dt><dd><?= e($item['category'] ?? '—') ?></dd></div>
          <div><dt>FOUND AT</dt><dd><?= e($item['foundLocation'] ?? '—') ?></dd></div>
          <div><dt>FOUND ON</dt><dd><?= e(format_date($item['foundDate'] ?? null)) ?></dd></div>
        </dl>
        <p class="tulfms-dark-hint" style="margin-top:14px;"><?= e(truncate($item['description'] ?? '', 220)) ?></p>
      </section>

      <section class="tulfms-dark-glass-card">
        <h2 class="tulfms-gold-h2" style="margin-bottom:16px;">What happens next?</h2>
        <ol class="tulfms-next-steps">
          <li><span>01</span><p>An administrator reviews your claim and evidence.</p></li>
          <li><span>02</span><p>You receive a notification when a decision is made.</p></li>
          <li><span>03</span><p>If approved, a collection appointment is arranged.</p></li>
          <li><span>04</span><p>Bring your student or staff ID when collecting the item.</p></li>
        </ol>
      </section>
    </aside>
  </div>
</div>
