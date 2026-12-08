<?php
// Module owner: Ng Shao Wei
$title = $item['name'];
$listQuery = foundListQuery();
$fromUnclaimed = ($listQuery['from_list'] ?? '') === 'unclaimed';
$backRoute = $fromUnclaimed ? 'unclaimed.index' : 'found.index';
$backFilters = array_diff_key($listQuery, ['from_list' => true]);
$backUrl = route($backRoute, [], $backFilters);
$backLabel = $fromUnclaimed ? 'Back to unclaimed tracking' : 'Back to found items';
$dashboardBack = \Shared\Settings::adminDashboardUrl($listQuery['from_dashboard'] ?? null);
if (($listQuery['from_list'] ?? '') === 'showcase') {
    $publicBase = \Shared\Settings::publicUrl();
    $homeBase = preg_replace('#/public$#', '', $publicBase) ?: $publicBase;
    $progress = filter_var($listQuery['showcase_progress'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 48, 'max_range' => 86],
    ]);
    $backUrl = $homeBase.'/front_end/home.html?'.http_build_query([
        'showcase' => $item['id'],
        'mode' => ($listQuery['showcase_mode'] ?? '') === 'orbital' ? 'orbital' : 'coverflow',
        'progress' => $progress ?: 65,
    ], '', '&', PHP_QUERY_RFC3986);
    $backLabel = 'Back to found items showcase';
} elseif (!$fromUnclaimed && $dashboardBack !== null) {
    $backUrl = $dashboardBack;
    $backLabel = 'Back to Admin Dashboard';
}
$canClaim = \Shared\Settings::enabled()
    && $item['status'] === 'available'
    && (string) $item['owner_id'] !== (string) $actor['id'];
?>

<div class="tulfms-detail-shell">
  <a class="tulfms-back-arrow" href="<?= escape($backUrl) ?>" aria-label="<?= escape($backLabel) ?>"></a>

  <div class="tulfms-detail-head">
    <div>
      <div class="tulfms-detail-badges">
        <span class="tulfms-badge-status <?= escape($item['status']) ?>"><?= escape(ucfirst($item['status'])) ?></span>
        <span class="tulfms-badge-cat"><?= escape($item['category']) ?></span>
      </div>
      <h1 class="tulfms-detail-h1"><?= escape($item['name']) ?></h1>
      <p class="tulfms-detail-sub">Found <?= escape(\Carbon\Carbon::parse($item['found_date'])->format('d M Y')) ?> at <?= escape($item['location']) ?></p>
    </div>
    <div class="tulfms-detail-actions">
      <?php if ($canManage && $item['status'] === 'available'): ?>
        <a class="tulfms-back-glass" href="<?= escape(route('found.edit', $item['id'], $listQuery)) ?>">Edit item</a>
      <?php endif; ?>
      <?php if ($item['status'] === 'available'): ?>
        <a class="tulfms-btn-black" href="<?= escape(route('found.matches', $item['id'], $listQuery)) ?>">Find potential matches</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="tulfms-detail-grid">
    <div class="tulfms-detail-col">
      <section class="tulfms-glass-card">
        <h2 class="tulfms-card-h2">Item record</h2>
        <p class="tulfms-card-lead"><?= escape($item['description']) ?></p>
        <dl class="tulfms-kv-list">
          <div class="tulfms-kv-row"><dt>Colour</dt><dd><?= escape($item['colour'] ?: 'Not specified') ?></dd></div>
          <div class="tulfms-kv-row"><dt>Found location</dt><dd><?= escape($item['location_detail']) ?></dd></div>
          <div class="tulfms-kv-row"><dt>Stored at</dt><dd><?= escape($item['storage_location']) ?></dd></div>
        </dl>
      </section>

      <section class="tulfms-glass-card">
        <h2 class="tulfms-card-h2">Photographs</h2>
        <?php if (count($item['photos'])): ?>
          <div class="tulfms-photo-grid">
            <?php foreach ($item['photos'] as $photo): ?>
                <img src="<?= escape(route('found.photo', [$item['id'], $photo['id']])) ?>" alt="Photograph of <?= escape($item['name']) ?>" loading="lazy">
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="tulfms-card-muted">No photographs attached for this record.</p>
          <?php if ($canManage && $item['status'] === 'available'): ?>
            <a class="tulfms-back-glass" style="margin-top:12px;" href="<?= escape(route('found.edit', $item['id'], $listQuery)) ?>">Add a photograph</a>
          <?php endif; ?>
        <?php endif; ?>
      </section>

      <?php if ($item['history']): ?>
      <section class="tulfms-glass-card">
        <h2 class="tulfms-card-h2">Record activity</h2>
        <ol class="tulfms-activity-list">
          <?php foreach (array_reverse($item['history']) as $event): ?>
            <li>
              <strong><?= escape($event['action']) ?></strong>
              <span><?= escape($event['by']) ?> · <?= escape(\Carbon\Carbon::parse($event['at'])->format('d M Y, H:i')) ?></span>
            </li>
          <?php endforeach; ?>
        </ol>
      </section>
      <?php endif; ?>
    </div>

    <aside class="tulfms-detail-col">
      <section class="tulfms-glass-card">
        <h2 class="tulfms-card-h2">Custody &amp; retention</h2>
        <dl class="tulfms-kv-list">
          <div class="tulfms-kv-row"><dt>Held since discovery</dt><dd><?= escape($item['days_held']) ?> days</dd></div>
          <div class="tulfms-kv-row"><dt>Review deadline</dt><dd><?= escape(\Carbon\Carbon::parse($item['retain_until'])->format('d M Y')) ?></dd></div>
        </dl>
        <?php if ($item['overdue']): ?>
          <div class="tulfms-retention-banner warning"><?= escape(abs($item['days_remaining'])) ?> days past retention. Administrator review is needed.</div>
        <?php elseif ($item['status'] === 'available'): ?>
          <div class="tulfms-retention-banner ok"><?= escape($item['days_remaining']) ?> days remaining before retention deadline.</div>
        <?php endif; ?>
        <?php if ($item['status'] === 'archived'): ?>
          <div class="tulfms-retention-banner">Archived <?= $item['archived_at'] ? escape(\Carbon\Carbon::parse($item['archived_at'])->format('d M Y')) : '' ?>. <?= escape($item['archive_reason']) ?></div>
        <?php endif; ?>
        <p class="tulfms-card-footnote"><?= escape(config('found.retention_days')) ?>-day demonstration retention setting. Actual university policy applies on deployment.</p>
      </section>

      <?php if ($actor['role'] === 'admin' && ($item['overdue'] || $item['status'] === 'archived')): ?>
        <section class="tulfms-glass-card">
          <h2 class="tulfms-card-h2"><?= escape($item['status'] === 'archived' ? 'Restore for review' : 'Archive this record') ?></h2>
          <p class="tulfms-card-muted"><?= escape($item['status'] === 'archived' ? 'Return the item to available status. Its original deadline is preserved.' : 'Archiving retains this record and its photos. It does not record disposal or handover.') ?></p>
          <form method="post" action="<?= escape(route('found.lifecycle', [$item['id'], $item['status'] === 'archived' ? 'restore' : 'archive'], $listQuery)) ?>" data-save-form style="margin-top:12px;">
            <?= csrfField() ?>
            <input type="hidden" name="version" value="<?= escape($item['version']) ?>">
            <label for="reason" style="display:block;font-size:12px;font-weight:600;margin-bottom:6px;">Reason for <?= escape($item['status'] === 'archived' ? 'restoration' : 'archiving') ?></label>
            <textarea id="reason" name="reason" required minlength="10" maxlength="500" rows="3" style="width:100%;padding:10px 12px;border-radius:10px;border:1px solid rgba(19,37,54,0.2);background:rgba(255,255,255,0.68);margin-bottom:10px;"><?= escape(old('reason')) ?></textarea>
            <button type="submit" class="tulfms-btn-black" style="width:100%;justify-content:center;" data-save-button><?= escape($item['status'] === 'archived' ? 'Restore record' : 'Confirm archive') ?></button>
            <span class="save-status" aria-live="polite"></span>
          </form>
        </section>
      <?php endif; ?>

      <section class="tulfms-glass-card">
        <h2 class="tulfms-card-h2">Claims &amp; handovers</h2>
        <p class="tulfms-card-muted">Submit a claim if you believe this item belongs to you. Checking potential matches does not alter this item's status.</p>
        <?php if ($canClaim): ?>
          <div style="margin-top:18px;">
            <a class="tulfms-magnetic-btn" data-magnetic-btn href="<?= escape(\Shared\Settings::claimUrl('/claims/create/' . $item['id'])) ?>">Submit an ownership claim</a>
          </div>
        <?php endif; ?>
      </section>
    </aside>
  </div>
</div>
