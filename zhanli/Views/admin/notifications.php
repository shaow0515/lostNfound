<?php
$notifTotal = (int) ($result['stats']->total ?? 0);
$notifRead = (int) ($result['stats']->read_count ?? 0);
$notifUnread = (int) ($result['stats']->unread ?? 0);
$notifReadPct = $notifTotal > 0 ? (int) round(($notifRead / $notifTotal) * 100) : 0;
$notifUnreadPct = $notifTotal > 0 ? max(0, 100 - $notifReadPct) : 0;
?>
<a class="tulfms-back-arrow" href="<?= esc(url('admin/dashboard')) ?>" aria-label="Back to Admin Dashboard"></a>
<section class="admin-glass-page admin-glass-notifications">
  <header class="admin-glass-head">
    <div>
      <span class="bento-kicker">Administration · TAR UMT TULFMS</span>
      <h1>Notification monitoring</h1>
      <p class="admin-glass-sub">Read-only operational metadata. Counts reflect the selected filters.</p>
    </div>
  </header>

  <nav class="admin-glass-nav" aria-label="Administration">
    <a href="<?= esc(url('admin/overview')) ?>">Dashboard Overview</a>
    <a href="<?= esc(url('admin/users')) ?>">User Management</a>
    <a class="active" aria-current="page" href="<?= esc(url('admin/notifications')) ?>">Notification Monitoring</a>
    <a href="<?= esc(url('admin/activity')) ?>">System Activity Logs</a>
    <a href="<?= esc(url('admin/settings')) ?>">System Settings</a>
  </nav>

  <form class="glass-panel glass-filter-panel tint-rose-soft" method="get" action="index.php" data-glass-reveal>
    <input type="hidden" name="route" value="admin/notifications">
    <div class="glass-field">
      <label for="source">Source module</label>
      <input class="glass-input" id="source" name="source" maxlength="50" placeholder="e.g. ownership_claims" value="<?= esc($filters['source']) ?>">
    </div>
    <div class="glass-field">
      <label for="event">Event type</label>
      <input class="glass-input" id="event" name="event" maxlength="64" placeholder="e.g. admin_alert" value="<?= esc($filters['event']) ?>">
    </div>
    <div class="glass-field">
      <label for="start">Start date</label>
      <input class="glass-input" id="start" type="date" name="start" value="<?= esc($filters['start']) ?>">
    </div>
    <div class="glass-field">
      <label for="end">End date</label>
      <input class="glass-input" id="end" type="date" name="end" value="<?= esc($filters['end']) ?>">
    </div>
    <div class="glass-field">
      <label for="search">Search module or event</label>
      <input class="glass-input" id="search" name="search" maxlength="100" placeholder="Search keywords..." value="<?= esc($filters['search']) ?>">
    </div>
    <div class="glass-filter-actions">
      <button class="glass-btn glass-btn-gold" type="submit">Apply filters</button>
      <a class="glass-btn glass-btn-ghost" href="<?= esc(url('admin/notifications')) ?>">Reset filters</a>
    </div>
  </form>

  <div class="admin-kpi-grid admin-kpi-4">
    <article class="glass-stat-card tint-gold" data-glass-reveal>
      <span class="glass-stat-label">Total</span>
      <strong class="glass-stat-value" data-countup="<?= esc($notifTotal) ?>"><?= esc($notifTotal) ?></strong>
      <div class="glass-stat-bar"><i class="bar-gold" data-bar-width="100"></i></div>
    </article>
    <article class="glass-stat-card tint-teal" data-glass-reveal>
      <span class="glass-stat-label">Read</span>
      <strong class="glass-stat-value" data-countup="<?= esc($notifRead) ?>"><?= esc($notifRead) ?></strong>
      <div class="glass-stat-bar"><i class="bar-teal" data-bar-width="<?= esc($notifReadPct) ?>"></i></div>
    </article>
    <article class="glass-stat-card tint-rose" data-glass-reveal>
      <span class="glass-stat-label">Unread</span>
      <strong class="glass-stat-value" data-countup="<?= esc($notifUnread) ?>"><?= esc($notifUnread) ?></strong>
      <div class="glass-stat-bar"><i class="bar-rose" data-bar-width="<?= esc($notifUnreadPct) ?>"></i></div>
    </article>
    <?php foreach ($result['statuses'] as $status):
      $stTotal = (int) $status->total;
      $stPct = $notifTotal > 0 ? (int) round(($stTotal / $notifTotal) * 100) : 0;
    ?>
      <article class="glass-stat-card tint-blue" data-glass-reveal>
        <span class="glass-stat-label">Delivery: <?= esc($status->delivery_status) ?></span>
        <strong class="glass-stat-value" data-countup="<?= esc($stTotal) ?>"><?= esc($stTotal) ?></strong>
        <div class="glass-stat-bar"><i class="bar-blue" data-bar-width="<?= esc($stPct) ?>"></i></div>
      </article>
    <?php endforeach ?>
  </div>

  <div class="glass-panel glass-table-panel" data-glass-reveal>
    <?php if ($result['records']->isEmpty()): ?>
      <div class="glass-empty">
        <h2>No notifications found</h2>
        <p>Try changing or resetting the filters.</p>
      </div>
    <?php else: ?>
      <div class="glass-table-scroll">
        <table class="glass-table">
          <thead>
            <tr>
              <th>Notification ID</th>
              <th>Source module</th>
              <th>Event type</th>
              <th>Created</th>
              <th>Delivery</th>
              <th>Read status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($result['records'] as $record):
              $isUnread = $record->read_at === null;
              $deliveryLower = strtolower((string) $record->delivery_status);
              $deliveryClass = $deliveryLower === 'delivered' ? 'pill-mint' : ($deliveryLower === 'failed' ? 'pill-rose' : 'pill-gold');
            ?>
              <tr>
                <td><span class="mono-id">#<?= esc($record->id) ?></span></td>
                <td><span class="code-chip chip-blue"><?= esc($record->source_module) ?></span></td>
                <td><span class="code-chip chip-gold"><?= esc($record->event_type) ?></span></td>
                <td><span class="mono-time"><?= esc($record->created_at?->format('Y-m-d H:i:s') ?? '—') ?></span></td>
                <td><span class="status-pill <?= esc($deliveryClass) ?>"><?= esc($record->delivery_status) ?></span></td>
                <td>
                  <span class="status-pill <?= $isUnread ? 'pill-rose' : 'pill-mint' ?>">
                    <i class="status-dot <?= $isUnread ? 'dot-pulse' : '' ?>"></i>
                    <?= $isUnread ? 'Unread' : 'Read' ?>
                  </span>
                </td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
    <?php endif ?>
  </div>

  <?php if ($result['pages'] > 1): ?>
    <nav class="glass-pagination" aria-label="Notification monitoring pages">
      <?php if ($result['page'] > 1): ?>
        <a class="glass-btn glass-btn-ghost" href="<?= esc(url('admin/notifications', array_merge($filters, ['page' => $result['page'] - 1]))) ?>">Previous</a>
      <?php endif ?>
      <span class="glass-page-meta">Page <?= esc($result['page']) ?> of <?= esc($result['pages']) ?></span>
      <?php if ($result['page'] < $result['pages'] && $result['page'] < 10000): ?>
        <a class="glass-btn glass-btn-ghost" href="<?= esc(url('admin/notifications', array_merge($filters, ['page' => $result['page'] + 1]))) ?>">Next</a>
      <?php endif ?>
    </nav>
  <?php endif ?>
</section>