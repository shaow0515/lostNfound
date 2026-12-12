<?php
// Module owner: Ng Shao Wei.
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
$list = $listQuery['from_list'] ?? '';
if ($list === 'mine' || $list === 'intake') {
    $backUrl = route($list === 'mine' ? 'found.mine' : 'found.intake', [], $backFilters);
    $backLabel = $list === 'mine' ? 'Back to my registered items' : 'Back to campus intake';
}
if (!empty($item['lost_report_id']) && ($list === 'report' || (!empty($linkedOwner) && ($listQuery['status'] ?? '') !== 'claimed'))) {
    $backUrl = \Shared\Settings::teamUrl('reports/show', ['id' => $item['lost_report_id']]);
    $backLabel = $actor['role'] === 'admin' ? 'Back to lost report' : 'Back to my lost report';
}
$claimOriginQuery = '?from=' . ($list === 'report' ? 'found-report' : (($listQuery['status'] ?? '') === 'claimed' ? 'claimed' : 'found-item'));
$withdrawn = !empty($item['withdrawn']);
$pending = $item['status'] === 'pending_intake';
$restore = $actor['role'] === 'admin' && $item['status'] === 'archived';
$canWithdraw = $canAmend && ($pending || $item['status'] === 'available');
$canArchive = $actor['role'] === 'admin' && $item['overdue'];
$canClaim = \Shared\Settings::enabled()
    && $actor['role'] !== 'admin'
    && $item['status'] === 'available'
    && (string) $item['owner_id'] !== (string) $actor['id'];
?>

<link rel="stylesheet" href="<?= escape(asset('css/found-design.css') . '?v=detail-actions-2') ?>">
<div class="tulfms-detail-shell">
  <a class="tulfms-back-arrow" href="<?= escape($backUrl) ?>" aria-label="<?= escape($backLabel) ?>"></a>

  <div class="tulfms-detail-head">
    <div>
      <div class="tulfms-detail-badges">
        <?php if ($item['status'] !== 'reserved' || $canManage): ?>
          <span class="tulfms-badge-status <?= escape($item['status']) ?>"><?= escape(foundStatusLabel($item)) ?></span>
        <?php endif; ?>
        <span class="tulfms-badge-cat"><?= escape($item['category']) ?></span>
      </div>
      <h1 class="tulfms-detail-h1"><?= escape($item['name']) ?></h1>
      <p class="tulfms-detail-sub">Found <?= escape(\Carbon\Carbon::parse($item['found_date'])->format('d M Y')) ?> at <?= escape($item['location']) ?></p>
    </div>
    <div class="tulfms-detail-actions">
      <?php if ($canAmend && ($pending || $item['status'] === 'available')): ?>
        <a class="tulfms-back-glass" href="<?= escape(route('found.edit', $item['id'], $listQuery)) ?>">Edit item</a>
      <?php endif; ?>
      <?php if ($item['status'] === 'available' && empty($linkedOwner) && $ownClaim === null): ?>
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
          <div class="tulfms-kv-row"><dt><?= $pending ? 'Planned drop-off' : 'Stored at' ?></dt><dd><?= escape($item['storage_location']) ?></dd></div>
          <?php if ($canManage): ?>
            <div class="tulfms-kv-row"><dt>Record number</dt><dd>#<?= escape($item['id']) ?></dd></div>
            <?php if (!empty($item['lost_report_id'])): ?>
              <div class="tulfms-kv-row"><dt>Linked lost report</dt><dd><a href="<?= escape(\Shared\Settings::teamUrl('reports/show', ['id' => $item['lost_report_id']])) ?>">Report #<?= escape($item['lost_report_id']) ?></a></dd></div>
            <?php endif; ?>
          <?php endif; ?>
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
          <?php if ($canAmend && ($pending || $item['status'] === 'available')): ?>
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
      <?php if ($pending): ?>
        <section class="tulfms-glass-card">
          <h2 class="tulfms-card-h2" id="campus-receipt">Awaiting drop-off</h2>
          <p class="tulfms-card-muted"><?= $actor['role'] === 'admin'
              ? 'Confirm receipt once the item is physically in campus custody.'
              : 'Bring the item to ' . escape($item['storage_location']) . ' with record #' . escape($item['id']) . '.' ?></p>
          <?php if ($actor['role'] === 'admin'): ?>
            <form method="post" action="<?= escape(route('found.lifecycle', [$item['id'], 'receive'], $listQuery)) ?>" class="found-receipt-form" data-save-form>
              <?= csrfField() ?>
              <input type="hidden" name="version" value="<?= escape($item['version']) ?>">
              <label for="receipt-location">Campus storage location</label>
              <input id="receipt-location" name="storage_location" maxlength="160" required value="<?= escape(old('storage_location', '')) ?>" placeholder="e.g. Student Affairs counter">
              <button class="tulfms-btn-black" type="submit" data-save-button>Confirm campus receipt</button>
              <span class="save-status" aria-live="polite"></span>
            </form>
          <?php endif; ?>
        </section>
      <?php else: ?>
      <section class="tulfms-glass-card">
        <h2 class="tulfms-card-h2">Custody &amp; retention</h2>
        <?php if (!empty($item['received_at'])): ?>
          <p class="tulfms-card-muted">Campus receipt confirmed <?= escape(\Carbon\Carbon::parse($item['received_at'])->format('d M Y, g:i a')) ?>.</p>
        <?php endif; ?>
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
          <div class="tulfms-retention-banner"><?= $withdrawn ? 'Withdrawn' : 'Archived' ?> <?= $item['archived_at'] ? escape(\Carbon\Carbon::parse($item['archived_at'])->format('d M Y')) : '' ?>. <?= escape($item['archive_reason']) ?></div>
        <?php endif; ?>
        <p class="tulfms-card-footnote"><?= escape(config('found.retention_days')) ?>-day demonstration retention setting. Actual university policy applies on deployment.</p>
      </section>

      <?php endif; ?>

      <?php if ($actor['role'] === 'admin' && !empty($item['private_match']) && $item['status'] === 'available'): ?>
        <section class="tulfms-glass-card">
          <h2 class="tulfms-card-h2">Private report match</h2>
          <p class="tulfms-card-muted">This item is awaiting the report owner's response. You can open it to other campus users after review.</p>
          <form method="post" action="<?= escape(route('found.lifecycle', [$item['id'], 'publish'], $listQuery)) ?>" data-save-form>
            <?= csrfField() ?>
            <input type="hidden" name="version" value="<?= escape($item['version']) ?>">
            <label for="publish-reason">Reason for publication</label>
            <textarea id="publish-reason" name="reason" required minlength="10" maxlength="500" rows="3"></textarea>
            <button class="tulfms-btn-black" type="submit" data-save-button>Open to campus</button>
          </form>
        </section>
      <?php endif; ?>
      <?php if ($restore || $canWithdraw): ?>
        <section class="tulfms-glass-card"<?= $canWithdraw ? ' id="withdraw-item" tabindex="-1" aria-labelledby="withdraw-item-heading"' : '' ?>>
          <h2 class="tulfms-card-h2" id="withdraw-item-heading"><?= escape($restore ? 'Restore for review' : 'Withdraw this found item') ?></h2>
          <p class="tulfms-card-muted"><?= escape(match (true) {
              $restore && !empty($item['campus_receipt_pending']) => 'Return the registration to the campus intake queue.',
              $restore => 'Return the item to available status. Its original deadline is preserved.',
              $pending => 'Cancel this registration. Its record and photos stay on file.',
              default => 'Withdraw the item from the catalogue and matching. The record and photos stay on file.',
          }) ?></p>
          <form method="post" action="<?= escape(route('found.lifecycle', [$item['id'], $restore ? 'restore' : 'withdraw'], $listQuery)) ?>" data-save-form style="margin-top:12px;">
            <?= csrfField() ?>
            <input type="hidden" name="version" value="<?= escape($item['version']) ?>">
            <label for="reason" style="display:block;font-size:12px;font-weight:600;margin-bottom:6px;">Reason for <?= escape($restore ? 'restoration' : 'withdrawal') ?></label>
            <textarea id="reason" name="reason" required minlength="10" maxlength="500" rows="3" style="width:100%;padding:10px 12px;border-radius:10px;border:1px solid rgba(19,37,54,0.2);background:rgba(255,255,255,0.68);margin-bottom:10px;"><?= escape(old('reason')) ?></textarea>
            <button type="submit" class="tulfms-btn-black" style="width:100%;justify-content:center;" data-save-button><?= escape($restore ? 'Restore record' : 'Withdraw item') ?></button>
            <?php if ($canArchive): ?>
              <button type="submit" class="tulfms-back-glass" style="margin-top:10px;"
                      formaction="<?= escape(route('found.lifecycle', [$item['id'], 'archive'], $listQuery)) ?>">Archive overdue record</button>
            <?php endif; ?>
            <span class="save-status" aria-live="polite"></span>
          </form>
        </section>
      <?php endif; ?>

      <?php if ($actor['role'] === 'admin' && $completedClaim !== null): ?>
        <section class="tulfms-glass-card">
          <h2 class="tulfms-card-h2">Ownership claim</h2>
          <p class="tulfms-card-muted">This item has been returned to its owner. View its claim and handover details.</p>
          <a class="tulfms-btn-black" href="<?= escape(\Shared\Settings::claimUrl('/admin/claims/' . rawurlencode($completedClaim['reference'])) . $claimOriginQuery) ?>">Check status</a>
        </section>
      <?php elseif ($actor['role'] !== 'admin' && $ownClaim !== null): ?>
        <section class="tulfms-glass-card">
          <h2 class="tulfms-card-h2">Your ownership claim</h2>
          <p class="tulfms-card-muted">Your claim has been submitted. Follow its verification and collection progress.</p>
          <a class="tulfms-btn-black" href="<?= escape(\Shared\Settings::claimUrl('/claims/' . rawurlencode($ownClaim['reference']) . '/status') . $claimOriginQuery) ?>">Check status</a>
        </section>
      <?php elseif ($actor['role'] !== 'admin' && !empty($linkedOwner) && !empty($item['lost_report_id'])): ?>
        <section class="tulfms-glass-card">
          <h2 class="tulfms-card-h2">Is this your item?</h2>
          <p class="tulfms-card-muted">Review the finder's details and photographs. Your original Lost Report will be used for administrator verification.</p>
          <?php if ($canClaim): ?>
            <?php $_SESSION['_csrf_token'] ??= bin2hex(random_bytes(32)); ?>
            <form method="post" action="<?= escape(\Shared\Settings::claimUrl('/claims/from-report/' . $item['id'])) ?>" data-save-form>
              <input type="hidden" name="_token" value="<?= escape($_SESSION['_csrf_token']) ?>">
              <button class="tulfms-btn-black" type="submit" data-save-button>Claim this item</button>
            </form>
          <?php elseif ($pending): ?>
            <p class="tulfms-card-muted">You can claim this item after campus staff confirm receipt.</p>
          <?php endif; ?>
          <?php if ($item['status'] === 'available' || $pending): ?>
            <?php $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); ?>
            <form method="post" action="<?= escape(\Shared\Settings::teamUrl('reports/dismiss-match', ['id' => $item['lost_report_id']])) ?>">
              <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
              <input type="hidden" name="found_item_id" value="<?= escape($item['id']) ?>">
              <button class="tulfms-back-glass" type="submit">Not my item</button>
            </form>
          <?php endif; ?>
        </section>
      <?php elseif ($canClaim): ?>
        <section class="tulfms-glass-card">
          <h2 class="tulfms-card-h2">Is this your item?</h2>
          <a class="tulfms-magnetic-btn" data-magnetic-btn href="<?= escape(\Shared\Settings::claimUrl('/claims/create/' . $item['id'])) ?>">Submit an ownership claim</a>
        </section>
      <?php endif; ?>
    </aside>
  </div>
</div>
