<?php
// Module owner: Yang Ji Yuan.
$statusScope = $admin ? '0' : '1'; ?>
<?php if ($dashboardQuery): ?>
  <a class="tulfms-back-arrow" href="<?= esc(url($dashboardQuery['from_dashboard'])) ?>" aria-label="Back to Admin Dashboard"></a>
<?php endif; ?>

<div class="tulfms-lost-grid">
  <aside class="tulfms-lost-sidebar">
    <h2>Quick Filter &amp; Status</h2>
    <a class="tulfms-lost-filter-link <?= (!$mine && $status === '') ? 'active' : '' ?>" href="<?= esc(url('reports', $dashboardQuery)) ?>">
      <span>All Campus Reports</span><strong><?= esc($stats['all']) ?></strong>
    </a>
    <a class="tulfms-lost-filter-link <?= (($mine || $admin) && $status === 'Open') ? 'active' : '' ?>" href="<?= esc(url('reports', $dashboardQuery + ['mine' => $statusScope, 'status' => 'Open'])) ?>">
      <span>Open</span><strong><?= esc($stats['open']) ?></strong>
    </a>
    <a class="tulfms-lost-filter-link <?= ($mine && $status === '') ? 'active' : '' ?>" href="<?= esc(url('reports', ['mine' => '1'])) ?>">
      <span><?= $admin ? 'User reports' : 'My Reports' ?></span><strong><?= esc($stats['mine']) ?></strong>
    </a>
    <a class="tulfms-lost-filter-link <?= (($mine || $admin) && $status === 'Withdrawn') ? 'active' : '' ?>" href="<?= esc(url('reports', $dashboardQuery + ['mine' => $statusScope, 'status' => 'Withdrawn'])) ?>">
      <span>Withdrawn</span><strong><?= esc($stats['withdrawn']) ?></strong>
    </a>

    <?php foreach (['In progress', 'Recovered'] as $state): ?>
      <a class="tulfms-lost-filter-link <?= ($status === $state) ? 'active' : '' ?>" href="<?= esc(url('reports', $dashboardQuery + ['mine' => $statusScope, 'status' => $state])) ?>"><span><?= esc($state) ?></span><strong><?= esc($stats[$state]) ?></strong></a>
    <?php endforeach; ?>
    <div class="tulfms-lost-divider"></div>

    <form action="index.php" method="get" class="tulfms-lost-filter-form">
      <input type="hidden" name="route" value="reports">
      <?php if ($dashboardQuery): ?><input type="hidden" name="from_dashboard" value="<?= esc($dashboardQuery['from_dashboard']) ?>"><?php endif ?>
      <?php if ($mine): ?><input type="hidden" name="mine" value="1"><?php endif ?>
      <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= esc($status) ?>"><?php endif ?>
      <input aria-label="Search lost items" id="q" name="q" value="<?= esc($q) ?>" maxlength="100" placeholder="Search lost items..." class="tulfms-lost-input">
      <select aria-label="Category" id="category" name="category" class="tulfms-lost-input">
        <option value="">All categories</option>
        <?php foreach (App\Services\ReportValidator::CATEGORIES as $value): ?>
          <option <?= $category === $value ? 'selected' : '' ?> value="<?= esc($value) ?>"><?= esc($value) ?></option>
        <?php endforeach ?>
      </select>
      <button type="submit" class="tulfms-lost-apply-btn">Apply Filter</button>
    </form>

    <div class="tulfms-lost-divider"></div>
    <a class="tulfms-lost-submit" href="<?= esc(url('reports/create')) ?>">Submit Lost Report</a>
  </aside>

  <div class="tulfms-lost-stack">
    <?php if ($reports->isEmpty()): ?>
      <section class="tulfms-paper-card tulfms-lost-empty-card">
        <div class="tulfms-paper-inner tulfms-lost-empty-inner">
          <span class="tulfms-empty-kicker"><?= ($q !== '' || $category !== '' || $status !== '') ? 'NO MATCHING REPORTS' : 'LOST REPORTS · 0 RECORDS' ?></span>
          <div class="tulfms-empty-rule"></div>
          <h2 class="tulfms-empty-title"><?= ($q !== '' || $category !== '' || $status !== '') ? 'No reports match your filter.' : 'No lost reports filed yet.' ?></h2>
          <p class="tulfms-empty-desc"><?= ($q !== '' || $category !== '' || $status !== '') ? 'Try clearing your search keywords or category filter, or submit a new report for your missing item.' : 'Misplaced something on campus? Submit a lost-item report so found belongings can be matched back to you.' ?></p>
          <div class="tulfms-empty-actions">
            <a class="tulfms-lost-submit tulfms-btn-inline" href="<?= esc(url('reports/create')) ?>">Submit Lost Report</a>
            <?php if ($q !== '' || $category !== '' || $status !== ''): ?>
              <a class="tulfms-detail-btn" href="<?= esc(url('reports', $dashboardQuery + ($mine ? ['mine' => '1'] : []))) ?>">Reset filters</a>
            <?php endif ?>
          </div>
        </div>
      </section>
    <?php else: ?>
      <?php foreach ($reports as $report): ?>
        <?php $reportUrl = url('reports/show', ['id' => $report->id] + $dashboardQuery); ?>
        <article class="tulfms-paper-card">
          <div class="tulfms-paper-inner">
            <div>
              <a class="tulfms-paper-title" href="<?= esc($reportUrl) ?>"><?= esc($report->title) ?></a>
              <div class="tulfms-paper-tags">
                <span class="tulfms-status-pill <?= $report->status === 'Open' ? 'tulfms-status-open' : 'tulfms-status-withdrawn' ?>"><?= esc($report->status) ?></span>
                <span class="tulfms-loc-pill"><?= esc($report->location) ?></span>
                <span class="tulfms-loc-pill"><?= esc($report->category) ?></span>
              </div>
            </div>
            <div class="tulfms-paper-right">
              <span class="tulfms-paper-date"><?= esc($report->lost_date->format('M d, Y')) ?></span>
              <a class="tulfms-detail-btn" href="<?= esc($reportUrl) ?>"><?= !in_array($report->status, ['Withdrawn', 'Recovered'], true) && (currentUser()?->role === 'Administrator' || ($report->status === 'Open' && $report->user_id === userId() && \App\Services\ReportLifecycle::claimFor((int) $report->id) === null)) ? 'Manage / withdraw' : 'View details' ?></a>
            </div>
          </div>
        </article>
      <?php endforeach ?>
    <?php endif ?>

    <?php if ($total > 0): ?>
      <?php $filters = $dashboardQuery + ['mine' => $mine ? '1' : '0', 'q' => $q, 'category' => $category, 'status' => $status]; ?>
      <nav class="tulfms-lost-pagination" aria-label="Report pages">
        <span class="tulfms-lost-result-count">Showing <?= esc(($page - 1) * $perPage + 1) ?>–<?= esc(min($page * $perPage, $total)) ?> of <?= esc($total) ?> records</span>
        <div class="tulfms-lost-pagination-controls">
          <?php if ($page > 1): ?><a class="tulfms-detail-btn" href="<?= esc(url('reports', $filters + ['page' => $page - 1])) ?>">Previous</a><?php endif ?>
          <span class="tulfms-lost-page-num">Page <?= esc($page) ?> of <?= esc($pages) ?></span>
          <?php if ($page < $pages): ?><a class="tulfms-detail-btn" href="<?= esc(url('reports', $filters + ['page' => $page + 1])) ?>">Next</a><?php endif ?>
        </div>
      </nav>
    <?php endif ?>
  </div>
</div>
