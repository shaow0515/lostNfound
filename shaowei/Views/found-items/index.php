<?php
// Module owner: Ng Shao Wei.
$title = $unclaimed ? 'Unclaimed tracking' : 'Found items';
$dashboardQuery = array_intersect_key(foundListQuery(), ['from_dashboard' => true]);
$dashboardBack = \Shared\Settings::adminDashboardUrl($dashboardQuery['from_dashboard'] ?? null);
$listQuery = $filters + $dashboardQuery;
if ($unclaimed) {
    $listQuery['from_list'] = 'unclaimed';
}
$activeCat = (string) ($filters['category'] ?? '');
$activeStatus = (string) ($filters['status'] ?? '');
?>

<?php if ($dashboardBack !== null): ?>
  <a class="tulfms-back-arrow" href="<?= escape($dashboardBack) ?>" aria-label="Back to Admin Dashboard"></a>
<?php endif; ?>

<div class="tulfms-found-head">
  <div>
    <h1 class="tulfms-found-h1"><?= escape($unclaimed ? 'Unclaimed tracking,' : 'Found belongings,') ?><br><?= escape($unclaimed ? 'monitored with care.' : 'catalogued with care.') ?></h1>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">

  </div>
</div>
<link rel="stylesheet" href="<?= escape(asset('css/found-design.css') . '?v=card-private-match-1') ?>">
<?php require __DIR__ . '/tabs.php'; ?>
<a class="found-register-float" href="<?= escape(route('found.create', [], $listQuery)) ?>" aria-label="Register found item">
  <span class="found-register-hint" aria-hidden="true">Register found item</span>
  <span class="found-register-plus" aria-hidden="true">+</span>
</a>

<form class="tulfms-found-toolbar" method="get" action="<?= escape($unclaimed ? route('unclaimed.index') : route('found.index')) ?>">
  <?php if ($dashboardBack !== null): ?>
    <input type="hidden" name="from_dashboard" value="<?= escape($dashboardQuery['from_dashboard']) ?>">
  <?php endif; ?>
  <input type="hidden" name="status" value="<?= escape($activeStatus) ?>">
  <input type="hidden" name="category" value="<?= escape($activeCat) ?>">
  <?php foreach (['location', 'from', 'to'] as $filterName): ?>
    <?php if (!empty($filters[$filterName])): ?>
      <input type="hidden" name="<?= escape($filterName) ?>" value="<?= escape($filters[$filterName]) ?>">
    <?php endif; ?>
  <?php endforeach; ?>
  <div class="tulfms-found-search-group">
    <input class="tulfms-found-search" id="search" name="q" placeholder="Search for lost belongings..." value="<?= escape($filters['q'] ?? '') ?>" maxlength="120" aria-label="Search found items">
    <button type="submit" class="tulfms-found-chip active">Search</button>
  </div>
  <a class="tulfms-found-chip <?= $activeCat === '' ? 'active' : '' ?>" href="<?= escape(request()->fullUrlWithQuery(['category' => '', 'page' => 1])) ?>">All</a>
  <?php if (in_array('Bags', config('found.categories'), true)): ?>
    <a class="tulfms-found-chip <?= $activeCat === 'Bags' ? 'active' : '' ?>" href="<?= escape(request()->fullUrlWithQuery(['category' => 'Bags', 'page' => 1])) ?>">Bags</a>
  <?php endif; ?>
  <details class="tulfms-found-categories" <?= $activeCat !== '' && $activeCat !== 'Bags' ? 'open' : '' ?>>
    <summary class="tulfms-found-chip" aria-label="More categories" title="More categories">&hellip;</summary>
    <div class="tulfms-found-extra-categories">
      <?php foreach (config('found.categories') as $category): ?>
        <?php if ($category === 'Bags') continue; ?>
        <a class="tulfms-found-chip <?= $activeCat === $category ? 'active' : '' ?>" href="<?= escape(request()->fullUrlWithQuery(['category' => $category, 'page' => 1])) ?>"><?= escape($category) ?></a>
      <?php endforeach; ?>
    </div>
  </details>
</form>

<?php
$statusOptions = $unclaimed
    ? ['' => 'All statuses', 'due-soon' => 'Due soon', 'overdue' => 'Overdue', 'reserved' => 'Reserved', 'archived' => 'Archived', 'claimed' => 'Claimed', 'withdrawn' => 'Withdrawn']
    : ['' => 'All statuses', 'due-soon' => 'Due soon', 'overdue' => 'Overdue', 'claimed' => 'My claimed', 'withdrawn' => 'My withdrawn'];
?>
  <nav class="retention-filters" aria-label="Filter by retention status" style="display:flex;flex-wrap:wrap;gap:10px;margin:0 0 22px;">
    <?php foreach ($statusOptions as $value => $label): ?>
      <a data-retention-status="<?= escape($value) ?>" class="tulfms-found-chip <?= $activeStatus === $value ? 'active' : '' ?>"
         href="<?= escape(request()->fullUrlWithQuery(['status' => $value, 'page' => 1])) ?>"
         <?= $activeStatus === $value ? 'aria-current="true"' : '' ?>><?= escape($label) ?></a>
    <?php endforeach; ?>
  </nav>

<?php if ($items->count()): ?>
  <div class="tulfms-found-grid">
    <?php foreach ($items as $item): ?>
      <article class="tulfms-found-card">
        <div class="tulfms-found-thumb">
          <?php if (count($item['photos'])): ?>
            <img src="<?= escape(route('found.photo', [$item['id'], $item['photos'][0]['id']])) ?>" alt="<?= escape($item['name']) ?>">
          <?php else: ?>
            <span class="tulfms-found-category"><?= escape($item['category']) ?></span>
          <?php endif; ?>
        </div>
        <a class="tulfms-found-name" title="<?= escape($item['name']) ?>" href="<?= escape(route('found.show', $item['id'], $listQuery)) ?>"><?= escape($item['name']) ?></a>
        <div class="tulfms-found-meta">Found: <?= escape(\Carbon\Carbon::parse($item['found_date'])->format('d M')) ?> · <?= escape($item['location']) ?></div>
        <div class="tulfms-found-card-badges">
          <?php if ($unclaimed && $item['status'] === 'available' && !empty($item['private_match'])): ?>
            <span class="tulfms-retention-pill private-match">Private report match</span>
          <?php endif; ?>
          <?php if ($item['status'] !== 'available' && ($unclaimed || $item['status'] !== 'reserved')): ?>
            <span class="tulfms-retention-pill<?= $item['status'] === 'archived' ? ' archived' : '' ?>"><?= escape(foundStatusLabel($item)) ?></span>
          <?php elseif ($item['overdue']): ?>
            <span class="tulfms-retention-pill overdue"><?= escape(abs($item['days_remaining'])) ?>d overdue</span>
          <?php else: ?>
            <span class="tulfms-retention-pill"><?= escape($item['days_remaining']) ?> days left</span>
          <?php endif; ?>
        </div>
        <a class="tulfms-claim-btn" href="<?= escape(route('found.show', $item['id'], $listQuery)) ?>">View details</a>
      </article>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <section class="tulfms-empty-stage">
    <div class="tulfms-empty-kicker"><?= escape($unclaimed ? 'UNCLAIMED ARCHIVE · 0 RECORDS' : 'FOUND ARCHIVE · 0 RECORDS') ?></div>
    <div class="tulfms-empty-rule"></div>
    <h2 class="tulfms-empty-title"><?= escape(($filters['q'] ?? '') !== '' || $activeCat !== '' || $activeStatus !== '' || !empty($filters['location']) || !empty($filters['from']) || !empty($filters['to']) ? 'No matching belongings found.' : 'No found belongings here yet.') ?></h2>
    <p class="tulfms-empty-desc">Nothing is currently listed under this view. Clear your filters to view all campus records, or register a newly found item.</p>
    <div class="tulfms-empty-actions">
      <a class="tulfms-empty-btn-primary" href="<?= escape(route('found.create', [], $listQuery)) ?>">Register Found Item</a>
      <a class="tulfms-empty-btn-secondary" href="<?= escape(route($unclaimed ? 'unclaimed.index' : 'found.index', [], $dashboardQuery)) ?>">Clear filters</a>
    </div>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/pagination.php'; ?>
