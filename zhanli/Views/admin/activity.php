<?php
$actTotal = (int) ($result['total'] ?? 0);
$countPalette = ['tint-teal', 'tint-violet', 'tint-blue', 'tint-rose'];
$barPalette = ['bar-teal', 'bar-violet', 'bar-blue', 'bar-rose'];
?>
<a class="tulfms-back-arrow" href="<?= esc(url('admin/dashboard')) ?>" aria-label="Back to Admin Dashboard"></a>
<section class="admin-glass-page admin-glass-activity">
  <header class="admin-glass-head">
    <div>
      <span class="bento-kicker">Administration · TAR UMT TULFMS</span>
      <h1>System activity logs</h1>
      <p class="admin-glass-sub">Read-only activity. Counts reflect the selected filters.</p>
    </div>
  </header>

  <nav class="admin-glass-nav" aria-label="Administration">
    <a href="<?= esc(url('admin/overview')) ?>">Dashboard Overview</a>
    <a href="<?= esc(url('admin/users')) ?>">User Management</a>
    <a href="<?= esc(url('admin/notifications')) ?>">Notification Monitoring</a>
    <a class="active" aria-current="page" href="<?= esc(url('admin/activity')) ?>">System Activity Logs</a>
    <a href="<?= esc(url('admin/settings')) ?>">System Settings</a>
  </nav>

  <form class="glass-panel glass-filter-panel tint-blue-soft" method="get" action="index.php" data-glass-reveal>
    <input type="hidden" name="route" value="admin/activity">
    <div class="glass-field">
      <label for="action">Action type</label>
      <select class="glass-select" id="action" name="action">
        <option value="">All actions</option>
        <?php foreach (App\Services\ActivityLogService::ACTIONS as $action => $description): ?>
          <option value="<?= esc($action) ?>" <?= $filters['action'] === $action ? 'selected' : '' ?>><?= esc($action) ?></option>
        <?php endforeach ?>
      </select>
    </div>
    <div class="glass-field">
      <label for="start">Start date</label>
      <input class="glass-input" type="date" id="start" name="start" value="<?= esc($filters['start']) ?>">
    </div>
    <div class="glass-field">
      <label for="end">End date</label>
      <input class="glass-input" type="date" id="end" name="end" value="<?= esc($filters['end']) ?>">
    </div>
    <div class="glass-field">
      <label for="search">Search action or user ID</label>
      <input class="glass-input" id="search" name="search" maxlength="64" placeholder="e.g. admin or user.login" value="<?= esc($filters['search']) ?>">
    </div>
    <div class="glass-filter-actions">
      <button class="glass-btn glass-btn-gold" type="submit">Apply filters</button>
      <a class="glass-btn glass-btn-ghost" href="<?= esc(url('admin/activity')) ?>">Reset filters</a>
    </div>
  </form>

  <div class="admin-kpi-grid admin-kpi-auto">
    <article class="glass-stat-card tint-gold" data-glass-reveal>
      <span class="glass-stat-label">Total activities</span>
      <strong class="glass-stat-value" data-countup="<?= esc($actTotal) ?>"><?= esc($actTotal) ?></strong>
      <div class="glass-stat-bar"><i class="bar-gold" data-bar-width="100"></i></div>
    </article>
    <?php $cIdx = 0; foreach ($result['counts'] as $count):
      $cVal = (int) $count->total;
      $cPct = $actTotal > 0 ? (int) round(($cVal / $actTotal) * 100) : 0;
      $tintCls = $countPalette[$cIdx % count($countPalette)];
      $barCls = $barPalette[$cIdx % count($barPalette)];
      $cIdx++;
    ?>
      <article class="glass-stat-card <?= esc($tintCls) ?>" data-glass-reveal>
        <span class="glass-stat-label"><?= esc($count->action_type) ?></span>
        <strong class="glass-stat-value" data-countup="<?= esc($cVal) ?>"><?= esc($cVal) ?></strong>
        <div class="glass-stat-bar"><i class="<?= esc($barCls) ?>" data-bar-width="<?= esc($cPct) ?>"></i></div>
        <span class="glass-stat-foot"><?= esc($cPct) ?>% of logged events</span>
      </article>
    <?php endforeach ?>
  </div>

  <div class="glass-panel glass-table-panel" data-glass-reveal>
    <?php if ($result['records']->isEmpty()): ?>
      <div class="glass-empty">
        <h2>No activity found</h2>
        <p>Try changing or resetting the filters.</p>
      </div>
    <?php else: ?>
      <div class="glass-table-scroll">
        <table class="glass-table">
          <thead>
            <tr>
              <th>Time</th>
              <th>Action</th>
              <th>Actor ID</th>
              <th>Target</th>
              <th>Description</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($result['records'] as $record):
              $actType = (string) $record->action_type;
              $actChip = str_contains($actType, 'login') ? 'chip-teal' : (str_contains($actType, 'logout') ? 'chip-violet' : 'chip-blue');
            ?>
              <tr>
                <td><span class="mono-time"><?= esc($record->created_at?->format('Y-m-d H:i:s') ?? '—') ?></span></td>
                <td><span class="code-chip <?= esc($actChip) ?>"><?= esc($actType) ?></span></td>
                <td><span class="mono-id"><?= esc($record->actor_user_id) ?></span></td>
                <td><span class="mono-muted"><?= esc($record->target_id ?? '—') ?></span></td>
                <td><?= esc($record->description) ?></td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
    <?php endif ?>
  </div>

  <?php if ($result['pages'] > 1): ?>
    <nav class="glass-pagination" aria-label="Activity pages">
      <?php if ($result['page'] > 1): ?>
        <a class="glass-btn glass-btn-ghost" href="<?= esc(url('admin/activity', array_merge($filters, ['page' => $result['page'] - 1]))) ?>">Previous</a>
      <?php endif ?>
      <span class="glass-page-meta">Page <?= esc($result['page']) ?> of <?= esc($result['pages']) ?></span>
      <?php if ($result['page'] < $result['pages'] && $result['page'] < 10000): ?>
        <a class="glass-btn glass-btn-ghost" href="<?= esc(url('admin/activity', array_merge($filters, ['page' => $result['page'] + 1]))) ?>">Next</a>
      <?php endif ?>
    </nav>
  <?php endif ?>
</section>