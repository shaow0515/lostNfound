<?php
// Module owner: Ng Shao Wei
$title = $item ? 'Edit found item' : 'Register found item';
$listQuery = foundListQuery();
$fromUnclaimed = ($listQuery['from_list'] ?? '') === 'unclaimed';
$dashboardBack = \Shared\Settings::adminDashboardUrl($listQuery['from_dashboard'] ?? null);
if ($item) {
    $backUrl = route('found.show', $item['id'], $listQuery);
    $backLabel = 'Back to item details';
} elseif ($dashboardBack !== null && !$fromUnclaimed) {
    $backUrl = $dashboardBack;
    $backLabel = 'Back to Admin Dashboard';
} else {
    $backUrl = route($fromUnclaimed ? 'unclaimed.index' : 'found.index', [], array_diff_key($listQuery, ['from_list' => true]));
    $backLabel = $fromUnclaimed ? 'Back to unclaimed tracking' : 'Back to found items';
}
?>

    <link rel="stylesheet" href="<?= escape(asset('css/found-design.css') . '?v=3') ?>">
    <script src="<?= escape(asset('js/found-design.js') . '?v=3') ?>" defer></script>
    <a
        class="tulfms-back-arrow"
        href="<?= escape($backUrl) ?>"
        aria-label="<?= escape($backLabel) ?>"
    ></a>
    <div class="page-heading">
        <div>
            <h1><?= escape($item ? 'Edit found item' : 'Register found item') ?></h1>
            <p>Describe what was found and where it is safely stored.</p>
        </div>
    </div>
    <form
        class="editor-grid found-register-form"
        method="post"
        action="<?= escape($item ? route('found.update', $item['id'], $listQuery) : route('found.store', [], $listQuery)) ?>"
        enctype="multipart/form-data"
        data-save-form
    >
        <?= csrfField() ?>
        <?php if ($item): ?>
            <input type="hidden" name="_method" value="<?= escape('PUT') ?>">
            <input
                type="hidden"
                name="version"
                value="<?= escape(old('version', $item['version'])) ?>"
            >
        <?php endif; ?>
        <div class="panel form-panel">
            <h2>Item details</h2>
            <p class="muted">All fields are required unless marked optional.</p>
            <div class="form-grid">
                <?php foreach ([
                    'name' => [
                        'Item name',
                        'e.g. Navy folding umbrella',
                        120,
                    ],
                    'colour' => [
                        'Colour (optional)',
                        'e.g. Navy blue',
                        40,
                    ],
                ] as $field => $settings): ?>
                    <div class="<?= escape($field === 'name' ? 'full' : '') ?>">
                        <label for="<?= escape($field) ?>"><?= escape($settings[0]) ?></label>
                        <input
                            id="<?= escape($field) ?>"
                            name="<?= escape($field) ?>"
                            value="<?= escape(old($field, $item[$field] ?? '')) ?>"
                            placeholder="<?= escape($settings[1]) ?>"
                            maxlength="<?= escape($settings[2]) ?>"
                            <?= ($field === 'name') ? 'required' : '' ?>
                            <?php if ($field === 'name'): ?> minlength="3" <?php endif; ?>
                            <?php if ($message = $errors->first($field)): ?>
                                aria-invalid="true"
                                aria-describedby="<?= escape($field) ?>-error"
                            <?php endif; ?>
                        >
                        <?php if ($message = $errors->first($field)): ?>
                            <span
                                class="field-error"
                                id="<?= escape($field) ?>-error"
                            ><?= escape($message) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <div>
                    <label for="category">Category</label>
                    <select
                        id="category"
                        name="category"
                        required
                    >
                        <option value="">Select a category</option>
                        <?php foreach (config('found.categories') as $category): ?>
                            <option <?= (old('category', $item['category'] ?? '') === $category) ? 'selected' : '' ?>><?= escape($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($message = $errors->first('category')): ?>
                        <span class="field-error"><?= escape($message) ?></span>
                    <?php endif; ?>
                </div>
                <div class="full">
                    <label for="description">Description</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        required
                        minlength="10"
                        maxlength="2000"
                        placeholder="Describe the appearance and distinguishing features. Keep private identifying contents out of the public description."
                    ><?= escape(old('description', $item['description'] ?? '')) ?></textarea>
                    <?php if ($message = $errors->first('description')): ?>
                        <span class="field-error"><?= escape($message) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-section">
                <h2>Discovery &amp; storage</h2>
                <div class="form-grid">
                    <div>
                        <label for="found_date">Date found</label>
                        <input
                            id="found_date"
                            type="date"
                            name="found_date"
                            value="<?= escape(old('found_date', $item['found_date'] ?? now()->toDateString())) ?>"
                            max="<?= escape(now()->toDateString()) ?>"
                            required
                        >
                        <?php if ($message = $errors->first('found_date')): ?>
                            <span class="field-error"><?= escape($message) ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label for="location">Campus location</label>
<?php if ($message = $errors->first('location')): ?><span class="field-error" role="alert"><?= escape($message) ?></span><?php endif; ?>
                        <select
                            id="location"
                            name="location"
                            required
                        >
                            <option value="">Select a location</option>
                            <?php foreach (config('found.locations') as $location): ?>
                                <option <?= (old('location', $item['location'] ?? '') === $location) ? 'selected' : '' ?>><?= escape($location) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="location_detail">Exact found location</label>
<?php if ($message = $errors->first('location_detail')): ?><span class="field-error" role="alert"><?= escape($message) ?></span><?php endif; ?>
                        <input
                            id="location_detail"
                            name="location_detail"
                            required
                            maxlength="200"
                            placeholder="e.g. Library, Level 2, beside the reading desks"
                            value="<?= escape(old('location_detail', $item['location_detail'] ?? '')) ?>"
                        >
                    </div>
                    <div>
                        <label for="storage_location">Current storage location</label>
<?php if ($message = $errors->first('storage_location')): ?><span class="field-error" role="alert"><?= escape($message) ?></span><?php endif; ?>
                        <input
                            id="storage_location"
                            name="storage_location"
                            required
                            maxlength="160"
                            placeholder="e.g. Service desk, Cabinet A"
                            value="<?= escape(old('storage_location', $item['storage_location'] ?? '')) ?>"
                        >
                        <span class="field-help">For internal custody tracking. Excluded from the integration API.</span>
                    </div>
                </div>
            </div>
            <div class="form-actions">
                <button
                    class="button primary"
                    type="submit"
                    data-save-button
                ><?= escape($item ? 'Save changes' : 'Register item') ?></button>
                <a
                    class="button secondary"
                    href="<?= escape($backUrl) ?>"
                >Cancel</a>
                <span
                    class="save-status"
                    aria-live="polite"
                >
                </span>
            </div>
        </div>
        <aside>
            <section class="panel form-panel">
                <h2>Item photographs</h2>
                <p class="muted">Optional. Up to 5 photos, 4 MB each. JPG, PNG or WebP. Maximum 6000 × 6000 pixels.</p>
                <?php if ($item && count($item['photos'])): ?>
                    <div class="existing-photos">
                        <?php foreach ($item['photos'] as $photo): ?>
                            <div>
                                <div class="tulfms-upload-image-wrap tulfms-existing-image">
                                  <img
                                    src="<?= escape(route('found.photo', [$item['id'], $photo['id']])) ?>"
                                    alt="Current item photo"
                                  >
                                  <button type="button" class="tulfms-upload-remove" aria-label="Mark saved photo for removal" aria-pressed="false">×</button>
                                </div>
                                <label class="checkbox-label">
                                    <input
                                        type="checkbox"
                                        name="remove_photos[]"
                                        value="<?= escape($photo['id']) ?>"
                                        <?= (in_array($photo['id'], old('remove_photos', []))) ? 'checked' : '' ?>
                                    > Remove photo</label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="upload-area">
                    <strong>Drop item photos here</strong>
                    <span class="field-help">Avoid faces and personal documents</span>
                    <label for="photos" class="found-choose-files">Choose files</label>
<?php if ($message = $errors->first('photos') ?: $errors->first('photos.*')): ?><span class="field-error" role="alert"><?= escape($message) ?></span><?php endif; ?>
                    <input
                        id="photos"
                        type="file"
                        name="photos[]"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                        aria-describedby="upload-help"
                    >
                    <span
                        id="upload-help"
                        class="field-help"
                    >Photograph the item only. Avoid faces and personal documents.</span>
                </div>
                <div
                    id="photo-preview"
                    class="photo-preview"
                    aria-live="polite"
                >
                </div>
                <p class="field-help">If validation fails, choose new files again before resubmitting.</p>
            </section>
            <div class="aside-note">
                <h3>Retention policy</h3>
                <p>This demo uses <?= escape(config('found.retention_days')) ?> days from the found date. Administrators review
                    overdue items before archiving.</p>
            </div>
        </aside>
    </form>

