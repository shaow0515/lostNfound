<section class="admin-dashboard">
  <div class="page-heading"><div><p class="eyebrow">ADMINISTRATION</p><h1>Dashboard overview</h1><p class="muted">A summary of accounts and in-app notifications.</p></div></div>
  <nav class="admin-navigation" aria-label="Administration">
    <a class="active" aria-current="page" href="<?= esc(url('admin/dashboard')) ?>">Dashboard Overview</a>
    <a href="<?= esc(url('admin/users')) ?>">User Management</a>
    <a href="<?= esc(url('admin/notifications')) ?>">Notification Monitoring</a>
    <a href="<?= esc(url('admin/activity')) ?>">System Activity Logs</a>
    <a href="<?= esc(url('admin/settings')) ?>">System Settings</a>
  </nav>
  <h2>Users</h2>
  <div class="admin-stat-grid">
    <div class="panel admin-stat"><span>Total Users</span><b><?= esc((int) $users->total) ?></b></div>
    <div class="panel admin-stat"><span>Active Users</span><b><?= esc((int) $users->active) ?></b></div>
    <div class="panel admin-stat"><span>Suspended Users</span><b><?= esc((int) $users->suspended) ?></b></div>
    <div class="panel admin-stat"><span>Administrator Accounts</span><b><?= esc((int) $users->administrators) ?></b></div>
  </div>
  <h2>Notifications</h2>
  <div class="admin-stat-grid">
    <div class="panel admin-stat"><span>Total Notifications</span><b><?= esc((int) $notifications->total) ?></b></div>
    <div class="panel admin-stat"><span>Read Notifications</span><b><?= esc((int) $notifications->read_count) ?></b></div>
    <div class="panel admin-stat"><span>Unread Notifications</span><b><?= esc((int) $notifications->unread) ?></b></div>
  </div>
</section>
