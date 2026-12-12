<?php
// Module owner: Yang Ji Yuan.
$earliestLostDate = \Shared\DateWindow::earliest()->format('Y-m-d');
$savedLostDate = $report?->lost_date->format('Y-m-d');
$hasOlderLostDate = $savedLostDate !== null && $savedLostDate < $earliestLostDate;
$lostDateValue = $data['lost_date'] ?? '';
if ($hasOlderLostDate && $lostDateValue === $savedLostDate) {
    $lostDateValue = '';
}
?>
<div class="tulfms-lost-form-shell tulfms-slide-in" data-report-preview>
  <div class="tulfms-lost-form-head">
    <a class="tulfms-back-arrow" href="<?= esc($report ? url('reports/show', ['id' => $report->id]) : url()) ?>"
       aria-label="<?= $report ? 'Back to report details' : 'Back to reports' ?>"></a>
    <span class="tulfms-empty-kicker">LOST ITEM REPORTING</span>
    <h1 class="tulfms-lost-form-h1"><?= $edit ? 'Update your report.' : 'Tell us what is missing.' ?></h1>
    <p class="tulfms-lost-form-sub">Clear details help others recognise your item. All fields except the photograph are required.</p>
  </div>

  <div class="tulfms-lost-form-grid">
    <section class="tulfms-paper-card tulfms-report-panel">
      <div class="tulfms-lost-form-inner">
        <?php $unmappedErrors = array_diff_key($errors, array_flip(['title', 'category', 'description', 'location', 'lost_date', 'photo', 'user_name', 'user_email'])); ?>
        <?php if ($unmappedErrors): ?><div class="tulfms-lost-errors" role="alert"><?php foreach ($unmappedErrors as $error): ?><p><?= esc($error) ?></p><?php endforeach ?></div><?php endif ?>

        <form action="<?= esc(url($edit ? 'reports/edit' : 'reports/create', $report ? ['id' => $report->id] : [])) ?>" method="post" enctype="multipart/form-data" class="tulfms-lost-form">
          <?= csrf() ?>
          <?php if (!$edit): ?><input type="hidden" name="submission_key" value="<?= esc($submissionKey) ?>"><?php endif ?>
          <input type="hidden" name="MAX_FILE_SIZE" value="2097152">
          <?php if (!$edit && currentUser()?->role === 'Administrator'): ?>
            <div class="tulfms-lost-two-col">
              <?php foreach (['user_name' => 'Username', 'user_email' => 'Email'] as $field => $label): ?>
                <div class="tulfms-lost-field">
                  <label for="<?= esc($field) ?>"><?= esc($label) ?></label>
                  <input id="<?= esc($field) ?>" name="<?= esc($field) ?>" type="<?= $field === 'user_email' ? 'email' : 'text' ?>" required maxlength="<?= $field === 'user_email' ? 150 : 100 ?>" value="<?= esc($data[$field] ?? '') ?>" placeholder="<?= $field === 'user_email' ? 'Registered account email' : 'User ID or full name' ?>" <?= !empty($errors[$field]) ? 'aria-invalid="true" aria-describedby="' . esc($field) . '-account-error"' : '' ?>>
                  <?php if (!empty($errors[$field])): ?><span id="<?= esc($field) ?>-account-error" class="tulfms-inline-validation" data-account-error role="alert"><?= esc($errors[$field]) ?></span><?php endif ?>
                </div>
              <?php endforeach ?>
            </div>
          <?php endif ?>

          <div class="tulfms-lost-two-col">
            <div class="tulfms-lost-field">
              <label for="title">Item name</label>
              <?php if (!empty($errors['title'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['title']) ?></span><?php endif ?>
              <input id="title" name="title" required minlength="3" maxlength="120" value="<?= esc($data['title'] ?? '') ?>" placeholder="e.g. Black laptop sleeve">
            </div>

            <div class="tulfms-lost-field">
              <label for="category">Category</label>
              <?php if (!empty($errors['category'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['category']) ?></span><?php endif ?>
              <select id="category" name="category" required>
                <option value="">Choose a category</option>
                <?php foreach (App\Services\ReportValidator::CATEGORIES as $value): ?>
                  <option value="<?= esc($value) ?>" <?= ($data['category'] ?? '') === $value ? 'selected' : '' ?>><?= esc($value) ?></option>
                <?php endforeach ?>
              </select>
            </div>
          </div>

          <div class="tulfms-lost-field">
            <div class="tulfms-preview-heading">
              <label for="description">Description</label>
              <?php if (!empty($errors['description'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['description']) ?></span><?php endif ?>
              <span id="report-description-count">0 / 2000</span>
            </div>
            <textarea id="description" name="description" rows="5" required minlength="10" maxlength="2000" placeholder="Colour, brand, size and any identifying features"><?= esc($data['description'] ?? '') ?></textarea>
            <p class="tulfms-lost-hint">10–2000 characters. Keep private ownership evidence for the claim verification process.</p>
          </div>

          <div class="tulfms-lost-two-col">
            <div class="tulfms-lost-field">
              <label for="location">Last seen location</label>
              <?php if (!empty($errors['location'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['location']) ?></span><?php endif ?>
              <input id="location" name="location" required minlength="3" maxlength="160" value="<?= esc($data['location'] ?? '') ?>" placeholder="e.g. Main library, level 2">
            </div>
            <div class="tulfms-lost-field">
              <label for="lost_date">Date lost</label>
              <?php if (!empty($errors['lost_date'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['lost_date']) ?></span><?php endif ?>
              <input id="lost_date" name="lost_date" type="date" min="<?= esc($earliestLostDate) ?>" max="<?= esc(date('Y-m-d')) ?>" value="<?= esc($lostDateValue) ?>" aria-describedby="lost-date-hint" <?= $hasOlderLostDate ? '' : 'required' ?>>
              <p class="tulfms-lost-hint" id="lost-date-hint">
                <?php if ($hasOlderLostDate): ?>
                  Saved date: <?= esc($savedLostDate) ?>. Leave blank to keep it.
                <?php else: ?>
                  Choose a date within the last <?= \Shared\DateWindow::DAYS ?> days.
                <?php endif; ?>
              </p>
            </div>
          </div>

          <div class="tulfms-lost-field">
            <label for="photo">Item photograph <span class="tulfms-opt-tag">(optional)</span></label>
              <?php if (!empty($errors['photo'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['photo']) ?></span><?php endif ?>
            <div class="tulfms-upload-zone">
              <label class="tulfms-upload-prompt" for="photo" id="report-photo-label">Click to upload or drop a photograph</label>
              <input class="tulfms-file-input" id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="lost-photo-hint">
              <p class="tulfms-lost-hint" id="lost-photo-hint">JPG, PNG or WebP · maximum 2 MB · one photograph</p>
              <div class="tulfms-selected-photo" id="selected-photo" hidden>
                <img class="upload-preview tulfms-upload-preview" id="photo-preview" alt="Selected photograph preview" hidden>
                <button type="button" class="tulfms-remove-photo" id="remove-selected-photo" aria-label="Remove selected photo">×</button>
              </div>
            </div>
          </div>

          <?php if ($report?->photo_path): ?>
            <div class="tulfms-existing-photo">
              <img src="<?= esc(url('reports/photo', ['id' => $report->id])) ?>" alt="Current item photograph">
              <label class="tulfms-remove-check">
                <input type="checkbox" name="remove_photo" value="1" <?= ($_POST['remove_photo'] ?? '') === '1' ? 'checked' : '' ?>>
                <span>Remove current photograph</span>
              </label>
              <p class="tulfms-lost-hint">Uploading a new photograph replaces the current one.</p>
            </div>
          <?php endif ?>

          <div class="tulfms-lost-form-actions">
            <a class="tulfms-detail-btn" href="<?= esc($report ? url('reports/show', ['id' => $report->id]) : url()) ?>">Cancel</a>
            <button class="tulfms-lost-submit tulfms-btn-inline" type="submit"><?= $edit ? 'Save changes' : 'Submit lost-item report' ?></button>
          </div>
        </form>
      </div>
    </section>

    <aside class="tulfms-report-aside">
      <section aria-labelledby="report-preview-heading">
        <h2 class="tulfms-empty-kicker" id="report-preview-heading">Live report card preview</h2>
        <div class="tulfms-lost-tips-card">
          <div class="tulfms-preview-heading">
            <h3 class="tulfms-tips-title" id="report-preview-title">Black laptop sleeve</h3>
            <span id="report-preview-date"></span>
          </div>
          <p class="tulfms-lost-hint" id="report-preview-description">Colour, brand, size and any identifying features will appear on the details page.</p>
          <div class="tulfms-paper-tags">
            <span class="tulfms-status-pill tulfms-status-open">Open</span>
            <span class="tulfms-loc-pill" id="report-preview-location">Main library, level 2</span>
            <span class="tulfms-loc-pill" id="report-preview-category">Choose a category</span>
          </div>
        </div>
      </section>
      <section class="tulfms-lost-tips-card">
        <span class="tulfms-empty-kicker">A BETTER REPORT</span>
        <h2 class="tulfms-tips-title">Make it easy to recognise.</h2>
        <ul class="tulfms-tips-list">
          <li>Use a short, specific item name.</li>
          <li>Describe visible features and unique marks.</li>
          <li>Be precise about where and when you last saw it.</li>
          <li>Leave passwords, identity numbers and contact details out.</li>
        </ul>
        <p class="tulfms-tips-note">You can edit an open report later. If it is no longer needed, withdraw it from its details page.</p>
      </section>
    </aside>
  </div>
</div>
