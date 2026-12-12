<?php
// Module owner: Ng Shao Wei.
$title = $adminQueue ? 'Campus intake' : 'My registered items';
$list = $adminQueue ? 'intake' : 'mine';
$listRoute = $adminQueue ? 'found.intake' : 'found.mine';
$listQuery = foundListQuery();
$dashboardBack = \Shared\Settings::adminDashboardUrl($listQuery['from_dashboard'] ?? null);
$activeStatus = $filters['intake_status'] ?? '';
$statuses = [
    '' => 'All statuses', 'pending_intake' => 'Awaiting drop-off', 'received' => 'Received by campus', 'available' => 'Available',
    'reserved' => 'Reserved', 'claimed' => 'Returned to owner', 'archived' => 'Archived', 'withdrawn' => 'Withdrawn',
];
if (!$adminQueue) { unset($statuses['archived']); }
?>
<link rel="stylesheet" href="<?= escape(asset('css/found-design.css') . '?v=registered-design-8') ?>">
<a class="tulfms-back-arrow" href="<?= escape($dashboardBack ?? route($adminQueue ? 'unclaimed.index' : 'found.index')) ?>" aria-label="<?= $dashboardBack ? 'Back to Admin Dashboard' : 'Back to found items' ?>"></a>
<div class="tulfms-found-head my-status-head">
  <div>
    <h1 class="tulfms-found-h1"><?= escape($title) ?></h1>
    <p class="found-workflow-description"><?= $adminQueue
        ? 'Confirm when a finder physically hands in an item and record where it is stored.'
        : 'Find your record number and check whether campus staff have received your item.' ?></p>
  </div>
  <?php require __DIR__ . '/tabs.php'; ?>
</div>
<section class="my-item-summary" aria-label="Registration summary">
<div><span><?= $adminQueue ? 'Total registrations' : 'Total registered' ?></span><strong><?= count($myRecords) ?></strong></div>
<div><span>Received by campus</span><strong><?= count(array_filter($myRecords, static fn($record) => !empty($record['received_at']))) ?></strong></div>
<div><span>Awaiting drop-off</span><strong><?= count(array_filter($myRecords, static fn($record) => $record['status'] === 'pending_intake' && empty($record['withdrawn']))) ?></strong></div>
</section>

<form class="tulfms-found-toolbar found-tracking-filters my-status-toolbar" method="get" action="<?= escape(route($listRoute)) ?>">
  <?php if ($dashboardBack !== null): ?>
    <input type="hidden" name="from_dashboard" value="<?= escape($listQuery['from_dashboard']) ?>">
  <?php endif; ?>
  <div class="tulfms-found-search-group">
    <input class="tulfms-found-search" type="search" name="q" aria-label="Search registrations"
           placeholder="Search by item or record number" value="<?= escape($filters['q'] ?? '') ?>" maxlength="120">
    <button type="submit" class="tulfms-found-chip active"<?= ' name="intake_status" value="' . escape($activeStatus) . '"' ?>>Search</button>
  </div>

    <div class="my-status-filters" aria-label="Filter by status">
      <?php foreach ($statuses as $value => $label): ?>
        <button type="submit" name="intake_status" value="<?= escape($value) ?>"
          class="my-status-chip<?= $activeStatus === $value ? ' active' : '' ?>"
          aria-pressed="<?= $activeStatus === $value ? 'true' : 'false' ?>"><?= escape($label) ?></button>
      <?php endforeach; ?>
    </div>
  <?php if ($adminQueue): ?>
    <select name="source" aria-label="Registration source">
      <option value="">All sources</option>
      <option value="community"<?= ($filters['source'] ?? '') === 'community' ? ' selected' : '' ?>>User-registered</option>
    </select>
  <?php endif; ?>
</form>

<?php if ($items->count()): ?>
  <ul class="found-tracking-list">
    <?php foreach ($items as $item): ?>
      <?php
      $pending = $item['status'] === 'pending_intake';
      $detailUrl = route('found.show', $item['id'], ['from_list' => $list] + $listQuery);
      ?>
      <li class="found-tracking-row my-item-card<?= $adminQueue ? ' intake-item-card' : '' ?>">
<div class="my-item-thumb">
<?php if (!empty($item['photos'])): ?><img src="<?= escape(route('found.photo', [$item['id'], $item['photos'][0]['id']])) ?>" alt="<?= escape($item['name']) ?>">
<?php else: ?><span><?= escape($item['category']) ?></span><?php endif; ?></div>
        <div class="found-tracking-item">
          <small>Record #<?= escape($item['id']) ?> · <?= escape($item['category']) ?> · <?= escape(\Carbon\Carbon::parse($item['found_date'])->format('d M Y')) ?></small>
          <strong><?= escape($item['name']) ?></strong>
        </div>
        <div class="found-tracking-place">
          <small><?= $pending ? 'Planned drop-off' : 'Found at' ?></small>
          <span><?= escape($pending ? $item['storage_location'] : $item['location']) ?></span>
        </div>
        <?php if (!$adminQueue): ?>
          <?php
          $progressState = match (true) {
              !empty($item['withdrawn']) => 'withdrawn',
              $pending => 'pending',
              $item['status'] === 'claimed' => 'returned',
              $item['status'] === 'archived' => 'archived',
              $item['status'] === 'reserved' => 'reserved',
              default => 'received',
          };
          $progressLabel = match ($progressState) {
              'withdrawn' => 'Withdrawn',
              'pending' => 'Awaiting drop-off',
              'returned' => 'Handed over',
              'archived' => 'Archived',
              'reserved' => 'Reserved',
              default => !empty($item['received_at']) ? 'Staff received' : 'Campus registered',
          };
          ?>
          <div class="my-item-progress progress-<?= escape($progressState) ?>">
            <small>Campus custody progress</small>
            <div>
              <span class="my-progress-step is-logged">Logged</span>
              <span class="my-item-progress-line" aria-hidden="true"></span>
              <span class="my-progress-step is-current" title="<?= escape($progressLabel) ?>"><?= escape($progressLabel) ?></span>
            </div>
          </div>
        <?php endif; ?>
        <span class="found-tracking-badge<?= $pending ? ' is-pending' : '' ?>"><?= escape(foundStatusLabel($item)) ?></span>
        <a class="tulfms-claim-btn" href="<?= escape($detailUrl . ($pending && $adminQueue ? '#campus-receipt' : '')) ?>">
          <?= $pending && $adminQueue ? 'Review for receipt' : 'View details' ?>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php require __DIR__ . '/pagination.php'; ?>
<?php else: ?>
  <section class="tulfms-empty-stage">
    <h2 class="tulfms-empty-title"><?= $adminQueue && $activeStatus === 'pending_intake' ? 'No items awaiting drop-off' : 'No registrations to show' ?></h2>
    <p class="tulfms-empty-desc"><?= $adminQueue || $activeStatus !== '' || !empty($filters['q'])
        ? 'Change the filters to view other registrations.'
        : 'When you register something you found, its drop-off status will appear here.' ?></p>
  </section>
<?php endif; ?>
