<section class="admin-dashboard admin-monitoring">
  <div class="page-heading"><div><p class="eyebrow">ADMINISTRATION</p><h1>Notification monitoring</h1><p class="muted">Read-only operational metadata. Counts reflect the selected filters.</p></div></div>
  <nav class="admin-navigation" aria-label="Administration">
    <a href="<?= esc(url('admin/dashboard')) ?>">Dashboard Overview</a><a href="<?= esc(url('admin/users')) ?>">User Management</a><a class="active" aria-current="page" href="<?= esc(url('admin/notifications')) ?>">Notification Monitoring</a><a href="<?= esc(url('admin/activity')) ?>">System Activity Logs</a><a href="<?= esc(url('admin/settings')) ?>">System Settings</a>
  </nav>
  <form class="panel monitor-filters" method="get" action="index.php">
    <input type="hidden" name="route" value="admin/notifications">
    <div><label for="source">Source module</label><input id="source" name="source" maxlength="50" value="<?= esc($filters['source']) ?>"></div>
    <div><label for="event">Event type</label><input id="event" name="event" maxlength="64" value="<?= esc($filters['event']) ?>"></div>
    <div><label for="start">Start date</label><input id="start" type="date" name="start" value="<?= esc($filters['start']) ?>"></div>
    <div><label for="end">End date</label><input id="end" type="date" name="end" value="<?= esc($filters['end']) ?>"></div>
    <div><label for="search">Search module or event</label><input id="search" name="search" maxlength="100" value="<?= esc($filters['search']) ?>"></div>
    <div class="monitor-actions"><button class="button" type="submit">Apply filters</button><a class="button secondary" href="<?= esc(url('admin/notifications')) ?>">Reset filters</a></div>
  </form>
  <div class="admin-stat-grid monitor-stats">
    <div class="panel admin-stat"><span>Total</span><b><?= esc((int) $result['stats']->total) ?></b></div>
    <div class="panel admin-stat"><span>Read</span><b><?= esc((int) $result['stats']->read_count) ?></b></div>
    <div class="panel admin-stat"><span>Unread</span><b><?= esc((int) $result['stats']->unread) ?></b></div>
    <?php foreach ($result['statuses'] as $status): ?><div class="panel admin-stat"><span>Delivery: <?= esc($status->delivery_status) ?></span><b><?= esc((int) $status->total) ?></b></div><?php endforeach ?>
  </div>
  <div class="panel monitor-table-wrap">
    <?php if ($result['records']->isEmpty()): ?><div class="empty"><h2>No notifications found</h2><p class="muted">Try changing or resetting the filters.</p></div><?php else: ?>
    <table class="monitor-table"><thead><tr><th>Notification ID</th><th>Source module</th><th>Event type</th><th>Created</th><th>Delivery</th><th>Read status</th></tr></thead><tbody>
      <?php foreach ($result['records'] as $record): ?><tr><td><?= esc($record->id) ?></td><td><?= esc($record->source_module) ?></td><td><?= esc($record->event_type) ?></td><td><?= esc($record->created_at?->format('Y-m-d H:i:s') ?? '—') ?></td><td><?= esc($record->delivery_status) ?></td><td><?= $record->read_at === null ? 'Unread' : 'Read' ?></td></tr><?php endforeach ?>
    </tbody></table><?php endif ?>
  </div>
  <?php if ($result['pages'] > 1): ?><nav class="pagination" aria-label="Notification monitoring pages"><?php if ($result['page'] > 1): ?><a href="<?= esc(url('admin/notifications', array_merge($filters, ['page' => $result['page'] - 1]))) ?>">Previous</a><?php endif ?><span>Page <?= esc($result['page']) ?> of <?= esc($result['pages']) ?></span><?php if ($result['page'] < $result['pages'] && $result['page'] < 10000): ?><a href="<?= esc(url('admin/notifications', array_merge($filters, ['page' => $result['page'] + 1]))) ?>">Next</a><?php endif ?></nav><?php endif ?>
</section>
