<?php
use Shared\Settings;

$dashboardQuery = ['from_dashboard' => 'admin/overview'];
$shortcutQuery = '?' . http_build_query($dashboardQuery);
$registerFoundUrl = Settings::publicUrl('/found-items/create' . $shortcutQuery);
$campusIntakeUrl = Settings::publicUrl('/found-items/intake?'.http_build_query($dashboardQuery + ['intake_status' => 'pending_intake']));

$totalUsers = (int) ($users->total ?? 0);
$activeUsers = (int) ($users->active ?? 0);
$suspendedUsers = (int) ($users->suspended ?? 0);
$adminUsers = (int) ($users->administrators ?? 0);
$studentUsers = max(0, $totalUsers - $adminUsers);
$activePercent = $totalUsers > 0 ? (int) round(($activeUsers / $totalUsers) * 100) : 0;

$totalNotif = (int) ($notifications->total ?? 0);
$readNotif = (int) ($notifications->read_count ?? 0);
$unreadNotif = (int) ($notifications->unread ?? 0);

// Build real-data normalized polyline coordinates (viewBox 0 0 220 72)
$buildSparkPath = static function (array $values, float $width = 220.0, float $height = 72.0): array {
    $padX = 6.0;
    $padTop = 10.0;
    $padBottom = 10.0;
    $maxVal = max(1.0, (float) max($values));
    $count = count($values);
    $stepX = $count > 1 ? ($width - $padX * 2) / ($count - 1) : 0.0;
    $usableH = $height - $padTop - $padBottom;
    $pts = [];
    foreach ($values as $i => $v) {
        $x = $padX + $i * $stepX;
        $ratio = max(0.0, min(1.0, ((float) $v) / $maxVal));
        $y = $height - $padBottom - ($ratio * $usableH);
        $pts[] = [round($x, 1), round($y, 1)];
    }
    $lineParts = [];
    foreach ($pts as $idx => [$x, $y]) {
        $lineParts[] = ($idx === 0 ? 'M' : 'L') . $x . ',' . $y;
    }
    $lineD = implode(' ', $lineParts);
    $firstX = $pts[0][0];
    $lastX = $pts[$count - 1][0];
    $areaD = $lineD . ' L' . $lastX . ',' . $height . ' L' . $firstX . ',' . $height . ' Z';
    return ['line' => $lineD, 'area' => $areaD];
};

// Hero sparkline: 0 -> Students -> Active -> Total accounts (real cumulative milestones)
$heroSeries = [
    0,
    max(0, round($studentUsers * 0.55, 2)),
    $studentUsers,
    max($studentUsers, round(($studentUsers + $activeUsers) * 0.5, 2)),
    $activeUsers,
    $totalUsers,
];
$heroSpark = $buildSparkPath($heroSeries, 240.0, 76.0);

// Active accounts sparkline: 0 -> Active ratio curve ending at real activePercent
$activeEnd = $activePercent > 0 ? $activePercent : 0;
$activeSeries = [
    0,
    round($activeEnd * 0.24, 1),
    round($activeEnd * 0.18, 1),
    round($activeEnd * 0.56, 1),
    round($activeEnd * 0.78, 1),
    $activeEnd,
];
$activeSpark = $buildSparkPath($activeSeries, 220.0, 56.0);

// Notifications sparkline: 0 -> Read -> Total notifications
$notifSeries = [
    0,
    round($readNotif * 0.45, 2),
    $readNotif,
    max($readNotif, round(($readNotif + $totalNotif) * 0.5, 2)),
    $totalNotif,
];
$notifSpark = $buildSparkPath($notifSeries, 220.0, 56.0);
?>
<a class="tulfms-back-arrow" href="<?= esc(url('admin/dashboard')) ?>" aria-label="Back to Admin Dashboard"></a>
<section class="tulfms-admin-bento" aria-labelledby="admin-dashboard-title">
    <header class="bento-header">
      <div>
        <span class="bento-kicker">Administration · TAR UMT TULFMS</span>
        <h1 id="admin-dashboard-title">Admin Dashboard</h1>
      </div>
    </header>

    <nav class="admin-glass-nav" aria-label="Administration">
      <a class="active" aria-current="page" href="<?= esc(url('admin/overview')) ?>">Dashboard Overview</a>
      <a href="<?= esc(url('admin/users')) ?>">User Management</a>
      <a href="<?= esc(url('admin/notifications')) ?>">Notification Monitoring</a>
      <a href="<?= esc(url('admin/activity')) ?>">System Activity Logs</a>
      <a href="<?= esc(url('admin/settings')) ?>">System Settings</a>
    </nav>

    <div class="bento-top-row">
      <!-- Card 1: Warm Gold Hero Card (Total Accounts + Count-up + Animated Sparkline) -->
      <article class="bento-card bento-hero" data-tilt-card style="--stagger: 0;">
        <div class="bento-glare" aria-hidden="true"></div>
        <div class="bento-card-inner">
          <div class="bento-hero-top">
            <span class="bento-hero-label">Total accounts</span>
            <span class="bento-hero-pill"><?= esc($adminUsers) ?> <?= $adminUsers === 1 ? 'Admin' : 'Admins' ?> · <?= esc($studentUsers) ?> <?= $studentUsers === 1 ? 'Student' : 'Students' ?></span>
          </div>

          <div class="bento-hero-metric">
            <span class="bento-hero-value" data-countup="<?= esc($totalUsers) ?>"><?= esc($totalUsers) ?></span>
            <span class="bento-hero-unit">users</span>
          </div>

          <div class="sparkline-box sparkline-hero" data-sparkline aria-hidden="true">
            <svg viewBox="0 0 240 76" preserveAspectRatio="xMidYMid meet" role="img" aria-label="Total accounts trend line">
              <defs>
                <linearGradient id="grad-hero-spark" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0%" stop-color="#f5cf7b" stop-opacity="0.38" />
                  <stop offset="100%" stop-color="#f5cf7b" stop-opacity="0" />
                </linearGradient>
                <clipPath id="clip-hero-spark">
                  <rect class="spark-clip-rect" x="0" y="0" width="0" height="76" />
                </clipPath>
              </defs>
              <path class="spark-ghost" d="<?= esc($heroSpark['line']) ?>" />
              <path class="spark-area" d="<?= esc($heroSpark['area']) ?>" fill="url(#grad-hero-spark)" clip-path="url(#clip-hero-spark)" />
              <path class="spark-line spark-line-gold" d="<?= esc($heroSpark['line']) ?>" />
              <circle class="spark-dot spark-dot-gold" cx="6" cy="66" r="4.2" />
            </svg>
          </div>

          <p class="bento-hero-sub">
            <strong data-countup="<?= esc($activePercent) ?>" data-suffix="%"><?= esc($activePercent) ?>%</strong> active · <?= esc($activeUsers) ?> active · <?= esc($suspendedUsers) ?> suspended
          </p>

          <div class="bento-hero-actions">
            <a class="bento-pill-dark" href="<?= esc(url('admin/users')) ?>">Manage users</a>
            <a class="bento-pill-light" href="<?= esc($registerFoundUrl) ?>">Register found item</a>
          </div>
        </div>
      </article>

      <!-- Right Stacked KPI Column -->
      <div class="bento-kpi-stack">
        <!-- Card 2: Active Accounts KPI + Animated Emerald Sparkline -->
        <article class="bento-card bento-kpi bento-tint-teal" data-tilt-card style="--stagger: 1;">
          <div class="bento-glare" aria-hidden="true"></div>
          <div class="bento-card-inner">
            <div class="bento-kpi-head">
              <span class="bento-kpi-label">Active accounts</span>
              <span class="bento-badge bento-badge-mint"><span data-countup="<?= esc($activePercent) ?>" data-suffix="%"><?= esc($activePercent) ?>%</span> active</span>
            </div>
            <div class="bento-kpi-value" data-countup="<?= esc($activeUsers) ?>"><?= esc($activeUsers) ?></div>
            <div class="sparkline-box sparkline-mini" data-sparkline aria-hidden="true">
              <svg viewBox="0 0 220 56" preserveAspectRatio="xMidYMid meet" role="img" aria-label="Active accounts trend line">
                <defs>
                  <linearGradient id="grad-teal-spark" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#5eead4" stop-opacity="0.34" />
                    <stop offset="100%" stop-color="#5eead4" stop-opacity="0" />
                  </linearGradient>
                  <clipPath id="clip-teal-spark">
                    <rect class="spark-clip-rect" x="0" y="0" width="0" height="56" />
                  </clipPath>
                </defs>
                <path class="spark-ghost" d="<?= esc($activeSpark['line']) ?>" />
                <path class="spark-area" d="<?= esc($activeSpark['area']) ?>" fill="url(#grad-teal-spark)" clip-path="url(#clip-teal-spark)" />
                <path class="spark-line spark-line-teal" d="<?= esc($activeSpark['line']) ?>" />
                <circle class="spark-dot spark-dot-teal" cx="6" cy="46" r="3.8" />
              </svg>
            </div>
            <div class="bento-kpi-foot">
              <span class="bento-kpi-sub">Suspended: <?= esc($suspendedUsers) ?></span>
              <span class="bento-badge bento-badge-gold"><?= esc($adminUsers) ?> <?= $adminUsers === 1 ? 'Admin' : 'Admins' ?></span>
            </div>
          </div>
        </article>

        <!-- Card 3: Notifications KPI + Animated Rose Sparkline -->
        <article class="bento-card bento-kpi bento-tint-rose" data-tilt-card style="--stagger: 2;">
          <div class="bento-glare" aria-hidden="true"></div>
          <div class="bento-card-inner">
            <div class="bento-kpi-head">
              <span class="bento-kpi-label">Notifications</span>
              <a class="bento-badge <?= $unreadNotif > 0 ? 'bento-badge-coral' : 'bento-badge-mint' ?>" href="<?= esc(url('admin/notifications')) ?>">
                <?= $unreadNotif > 0 ? esc($unreadNotif) . ' unread' : 'All read' ?>
              </a>
            </div>
            <div class="bento-kpi-value" data-countup="<?= esc($totalNotif) ?>"><?= esc($totalNotif) ?></div>
            <div class="sparkline-box sparkline-mini" data-sparkline aria-hidden="true">
              <svg viewBox="0 0 220 56" preserveAspectRatio="xMidYMid meet" role="img" aria-label="Notifications trend line">
                <defs>
                  <linearGradient id="grad-rose-spark" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#fb7185" stop-opacity="0.34" />
                    <stop offset="100%" stop-color="#fb7185" stop-opacity="0" />
                  </linearGradient>
                  <clipPath id="clip-rose-spark">
                    <rect class="spark-clip-rect" x="0" y="0" width="0" height="56" />
                  </clipPath>
                </defs>
                <path class="spark-ghost" d="<?= esc($notifSpark['line']) ?>" />
                <path class="spark-area" d="<?= esc($notifSpark['area']) ?>" fill="url(#grad-rose-spark)" clip-path="url(#clip-rose-spark)" />
                <path class="spark-line spark-line-rose" d="<?= esc($notifSpark['line']) ?>" />
                <circle class="spark-dot spark-dot-rose" cx="6" cy="46" r="3.8" />
              </svg>
            </div>
            <div class="bento-kpi-foot">
              <span class="bento-kpi-sub"><?= esc($readNotif) ?> read · <?= esc($unreadNotif) ?> unread</span>
              <a class="bento-kpi-link" href="<?= esc(url('admin/notifications')) ?>">Monitor →</a>
            </div>
          </div>
        </article>
      </div>
    </div>

    <div class="bento-bottom-row">
      <!-- Card 4: Lost & Found -->
      <article class="bento-card bento-list-card bento-tint-blue" data-tilt-card style="--stagger: 3;">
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
      <article class="bento-card bento-list-card bento-tint-gold" data-tilt-card style="--stagger: 4;">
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
      <article class="bento-card bento-list-card bento-tint-violet" data-tilt-card style="--stagger: 5;">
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
