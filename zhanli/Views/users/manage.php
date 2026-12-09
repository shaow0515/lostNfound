<?php
$totalCount = is_countable($users) ? count($users) : 0;
$activeCount = 0;
$adminCount = 0;
$studentCount = 0;
foreach ($users as $u) {
    if (($u->status ?? '') === 'Active') {
        $activeCount++;
    }
    if (($u->role ?? '') === 'Administrator') {
        $adminCount++;
    } else {
        $studentCount++;
    }
}
?>
<a class="tulfms-back-arrow" href="<?= esc(url('admin/dashboard')) ?>" aria-label="Back to Admin Dashboard"></a>
<section class="admin-glass-page admin-glass-users">
  <header class="admin-glass-head">
    <div>
      <span class="bento-kicker">Administration · TAR UMT TULFMS</span>
      <h1>User accounts</h1>
      <p class="admin-glass-sub">Assign roles and control account access. Changes take effect on the user’s next request.</p>
    </div>
  </header>

  <nav class="admin-glass-nav" aria-label="Administration">
    <a href="<?= esc(url('admin/overview')) ?>">Dashboard Overview</a>
    <a class="active" aria-current="page" href="<?= esc(url('admin/users')) ?>">User Management</a>
    <a href="<?= esc(url('admin/notifications')) ?>">Notification Monitoring</a>
    <a href="<?= esc(url('admin/activity')) ?>">System Activity Logs</a>
    <a href="<?= esc(url('admin/settings')) ?>">System Settings</a>
  </nav>

  <div class="admin-kpi-grid admin-kpi-4">
    <article class="glass-stat-card tint-gold" data-glass-reveal>
      <span class="glass-stat-label">Total accounts</span>
      <strong class="glass-stat-value" data-countup="<?= esc($totalCount) ?>"><?= esc($totalCount) ?></strong>
      <span class="glass-stat-foot">Registered directory</span>
    </article>
    <article class="glass-stat-card tint-teal" data-glass-reveal>
      <span class="glass-stat-label">Active accounts</span>
      <strong class="glass-stat-value" data-countup="<?= esc($activeCount) ?>"><?= esc($activeCount) ?></strong>
      <span class="glass-stat-foot"><?= esc($totalCount > 0 ? (int) round(($activeCount / $totalCount) * 100) : 0) ?>% active rate</span>
    </article>
    <article class="glass-stat-card tint-violet" data-glass-reveal>
      <span class="glass-stat-label">Administrators</span>
      <strong class="glass-stat-value" data-countup="<?= esc($adminCount) ?>"><?= esc($adminCount) ?></strong>
      <span class="glass-stat-foot">Elevated access</span>
    </article>
    <article class="glass-stat-card tint-blue" data-glass-reveal>
      <span class="glass-stat-label">Students</span>
      <strong class="glass-stat-value" data-countup="<?= esc($studentCount) ?>"><?= esc($studentCount) ?></strong>
      <span class="glass-stat-foot">Campus members</span>
    </article>
  </div>

  <div class="glass-panel glass-table-panel tint-teal-soft" data-glass-reveal>
    <div class="glass-table-scroll">
      <table class="glass-table glass-user-table">
        <thead>
          <tr>
            <th>User</th>
            <th>Contact</th>
            <th>Role</th>
            <th>Status</th>
            <th class="col-action">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $managed):
            $nameStr = trim((string) ($managed->full_name ?? $managed->user_id));
            $initial = strtoupper(substr($nameStr !== '' ? $nameStr : 'U', 0, 1));
            $isAdminRole = ($managed->role ?? '') === 'Administrator';
            $isSelf = $managed->user_id === userId();
          ?>
            <tr>
              <td>
                <div class="user-identity">
                  <span class="user-avatar <?= $isAdminRole ? 'avatar-gold' : 'avatar-sky' ?>" aria-hidden="true"><?= esc($initial) ?></span>
                  <div>
                    <strong class="user-name"><?= esc($managed->full_name) ?></strong>
                    <span class="mono-id"><?= esc($managed->user_id) ?></span>
                  </div>
                </div>
              </td>
              <td>
                <div class="user-contact">
                  <span><?= esc($managed->email) ?></span>
                  <small><?= esc($managed->phone ?? '—') ?></small>
                </div>
              </td>
              <td colspan="3">
                <form class="glass-user-form" method="post" action="<?= esc(url('admin/users/update')) ?>">
                  <?= csrf() ?>
                  <input type="hidden" name="user_id" value="<?= esc($managed->user_id) ?>">
                  <select class="glass-select" name="role" aria-label="Role for <?= esc($managed->full_name) ?>">
                    <?php foreach (array_values(array_unique(array_merge(['Student', 'Administrator'], in_array($managed->role, ['Student', 'Administrator'], true) ? [] : [$managed->role]))) as $role): ?>
                      <option value="<?= esc($role) ?>" <?= $role === $managed->role ? 'selected' : '' ?>><?= esc($role) ?></option>
                    <?php endforeach ?>
                  </select>
                  <select class="glass-select" name="status" aria-label="Status for <?= esc($managed->full_name) ?>">
                    <?php foreach (App\Models\User::STATUSES as $status): ?>
                      <option value="<?= esc($status) ?>" <?= $status === $managed->status ? 'selected' : '' ?>><?= esc($status) ?></option>
                    <?php endforeach ?>
                  </select>
                  <button
                    class="glass-btn <?= $isSelf ? 'glass-btn-disabled' : 'glass-btn-gold' ?>"
                    type="submit"
                    <?= $isSelf ? 'disabled title="You cannot change your own role or account status."' : '' ?>
                  >Save</button>
                </form>
              </td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
  </div>
</section>