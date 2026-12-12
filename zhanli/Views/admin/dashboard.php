<?php
use Shared\Settings;

$dashboardQuery = ['from_dashboard' => 'admin/dashboard'];
$shortcutQuery = '?' . http_build_query($dashboardQuery);
$registerFoundUrl = Settings::publicUrl('/found-items/create' . $shortcutQuery);
$campusIntakeUrl = Settings::publicUrl('/found-items/intake?'.http_build_query($dashboardQuery + ['intake_status' => 'pending_intake']));

$totalUsers = (int) ($users->total ?? 0);
$activeUsers = (int) ($users->active ?? 0);
$suspendedUsers = (int) ($users->suspended ?? 0);
$adminUsers = (int) ($users->administrators ?? 0);
$activePercent = $totalUsers > 0 ? (int) round(($activeUsers / $totalUsers) * 100) : 0;

$totalNotif = (int) ($notifications->total ?? 0);
$readNotif = (int) ($notifications->read_count ?? 0);
$unreadNotif = (int) ($notifications->unread ?? 0);
?>
<div class="tulfms-folio-grid">
  <?php require __DIR__ . '/../users/_campus_pass.php'; ?>

  <section class="tulfms-admin-bento" aria-labelledby="admin-dashboard-title">
    <header class="bento-header">
      <div>
        <span class="bento-kicker">Administration · TAR UMT TULFMS</span>
        <h1 id="admin-dashboard-title">Admin Dashboard</h1>
      </div>
      <a class="glass-btn glass-btn-ghost" href="<?= esc(url('admin/overview')) ?>">Dashboard Overview →</a>
    </header>

    <div class="bento-top-row">
      <!-- Card 1: Warm Gold Hero Card (Accounts Overview) -->
      <article class="bento-card bento-hero" data-tilt-card>
        <div class="bento-glare" aria-hidden="true"></div>
        <div class="bento-card-inner">
          <div class="bento-hero-top">
            <span class="bento-hero-label">Total accounts</span>
            <span class="bento-hero-pill"><?= esc($adminUsers) ?> <?= $adminUsers === 1 ? 'Admin' : 'Admins' ?></span>
          </div>

          <div class="bento-hero-metric">
            <span class="bento-hero-value"><?= esc($totalUsers) ?></span>
            <span class="bento-hero-unit">users</span>
          </div>

          <div class="bento-hero-meter" aria-hidden="true">
            <span data-active-percent="<?= esc($activePercent) ?>"></span>
          </div>
          <p class="bento-hero-sub">
            <?= esc($activePercent) ?>% active · <?= esc($activeUsers) ?> active · <?= esc($suspendedUsers) ?> suspended
          </p>

          <div class="bento-hero-actions">
            <a class="bento-pill-dark" href="<?= esc(url('admin/users')) ?>">Manage users</a>
            <a class="bento-pill-light" href="<?= esc($registerFoundUrl) ?>">Register found item</a>
          </div>
        </div>
      </article>

      <!-- Right Stacked KPI Column -->
      <div class="bento-kpi-stack">
        <!-- Card 2: Active Accounts KPI -->
        <article class="bento-card bento-kpi bento-tint-teal" data-tilt-card>
          <div class="bento-glare" aria-hidden="true"></div>
          <div class="bento-card-inner">
            <span class="bento-kpi-label">Active accounts</span>
            <div class="bento-kpi-value"><?= esc($activeUsers) ?></div>
            <div class="bento-kpi-foot">
              <span class="bento-kpi-sub">Suspended: <?= esc($suspendedUsers) ?></span>
              <span class="bento-badge bento-badge-gold"><?= esc($adminUsers) ?> <?= $adminUsers === 1 ? 'Admin' : 'Admins' ?></span>
            </div>
          </div>
        </article>

        <!-- Card 3: Notifications KPI -->
        <article class="bento-card bento-kpi bento-tint-rose" data-tilt-card>
          <div class="bento-glare" aria-hidden="true"></div>
          <div class="bento-card-inner">
            <span class="bento-kpi-label">Notifications</span>
            <div class="bento-kpi-value"><?= esc($totalNotif) ?></div>
            <div class="bento-kpi-foot">
              <span class="bento-kpi-sub"><?= esc($readNotif) ?> read · <?= esc($unreadNotif) ?> unread</span>
              <a class="bento-badge <?= $unreadNotif > 0 ? 'bento-badge-coral' : 'bento-badge-mint' ?>" href="<?= esc(url('admin/notifications')) ?>">
                <?= $unreadNotif > 0 ? esc($unreadNotif) . ' unread' : 'All read' ?>
              </a>
            </div>
          </div>
        </article>
      </div>
    </div>

    <div class="bento-bottom-row">
      <!-- Card 4: Lost & Found -->
      <article class="bento-card bento-list-card bento-tint-blue" data-tilt-card>
        <div class="bento-glare" aria-hidden="true"></div>
        <div class="bento-card-inner">
          <div class="bento-list-head">
            <h2>Lost &amp; found</h2>
            <span class="bento-tag">Operations</span>
          </div>
          <ul class="bento-action-list">
            <li>
              <a href="<?= esc(url('reports', $dashboardQuery)) ?>">
                <span>Campus lost reports</span>
                <span class="bento-arrow" aria-hidden="true">→</span>
              </a>
            </li>
            <li>
              <a href="<?= esc(Settings::publicUrl('/unclaimed-items' . $shortcutQuery)) ?>">
                <span>Unclaimed tracking</span>
                <span class="bento-arrow" aria-hidden="true">→</span>
              </a>
            </li>
            <li>
              <a href="<?= esc($campusIntakeUrl) ?>">
                <span>Campus intake</span>
                <span aria-hidden="true">→</span>
              </a>


            </li>
          </ul>
        </div>
      </article>

      <!-- Card 5: Ownership Claims -->
      <article class="bento-card bento-list-card bento-tint-gold" data-tilt-card>
        <div class="bento-glare" aria-hidden="true"></div>
        <div class="bento-card-inner">
          <div class="bento-list-head">
            <h2>Ownership claims</h2>
            <span class="bento-tag">Verification</span>
          </div>
          <ul class="bento-action-list">
            <li>
              <a href="<?= esc(Settings::claimUrl('/admin/claims')) ?>">
                <span>Review claim queue</span>
                <span class="bento-arrow" aria-hidden="true">→</span>
              </a>
            </li>
            <li>
              <a href="<?= esc(Settings::claimUrl('/admin/collections')) ?>">
                <span>Collection appointments</span>
                <span class="bento-arrow" aria-hidden="true">→</span>
              </a>
            </li>
            <li>
              <a href="<?= esc(Settings::claimUrl('/admin/handovers')) ?>">
                <span>Handover history</span>
                <span class="bento-arrow" aria-hidden="true">→</span>
              </a>
            </li>
          </ul>
        </div>
      </article>

      <!-- Card 6: System Administration -->
      <article class="bento-card bento-list-card bento-tint-violet" data-tilt-card>
        <div class="bento-glare" aria-hidden="true"></div>
        <div class="bento-card-inner">
          <div class="bento-list-head">
            <h2>System &amp; alerts</h2>
            <span class="bento-tag">Admin</span>
          </div>
          <ul class="bento-action-list">
            <li>
              <a href="<?= esc(url('admin/notifications')) ?>">
                <span>Notification monitoring</span>
                <span class="bento-arrow" aria-hidden="true">→</span>
              </a>
            </li>
            <li>
              <a href="<?= esc(url('admin/activity')) ?>">
                <span>System activity logs</span>
                <span class="bento-arrow" aria-hidden="true">→</span>
              </a>
            </li>
            <li>
              <a href="<?= esc(url('admin/settings')) ?>">
                <span>System settings</span>
                <span class="bento-arrow" aria-hidden="true">→</span>
              </a>
            </li>
          </ul>
        </div>
      </article>
    </div>
  </section>
</div>
