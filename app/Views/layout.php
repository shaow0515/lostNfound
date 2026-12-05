<?php // Generated educational scaffold. Contributor: ChatGPT; student author to review. ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TULFMS · Lost Item Reporting</title>
  <link rel="icon" href="assets/mark.svg" type="image/svg+xml">
  <link rel="stylesheet" href="assets/app.css">
  <link rel="stylesheet" href="assets/user-management.css">
  <link rel="stylesheet" href="assets/notification-management.css">
  <link rel="stylesheet" href="assets/admin-dashboard.css">
  <script src="assets/app.js" defer></script>
  <script src="assets/notification-centre.js" defer></script>
</head>
<body>
<header class="topbar"><div class="shell top-inner">
  <a class="brand" href="<?= esc(url()) ?>"><img src="assets/mark.svg" alt="" width="36" height="36"><span>TULFMS<small>TAR UMT · Lost & Found</small></span></a>
  <?php if (userId()): $signedInUser = currentUser(); ?>
  <nav aria-label="Main navigation"><a href="<?= esc(url()) ?>">Browse reports</a><a href="<?= esc(url('reports', ['mine' => '1'])) ?>">My reports</a><?php if ($signedInUser): ?><a href="<?= esc(url('notifications')) ?>" class="notification-bell" data-notification-bell data-unread-url="<?= esc(url('api/notifications/unread-count')) ?>" aria-label="Notifications"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 10a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 22h4"/></svg><span class="notification-count" data-notification-count hidden>0</span><span class="sr-only">Notifications</span></a><a href="<?= esc(url('profile')) ?>">Profile</a><?php if ($signedInUser->role === 'Administrator'): ?><a href="<?= esc(url('admin/dashboard')) ?>">Dashboard</a><a href="<?= esc(url('admin/users')) ?>">Users</a><?php endif ?><?php endif ?></nav>
  <div class="account"><span><?= esc($signedInUser?->full_name ?? userId()) ?></span><form method="post" action="<?= esc(url('logout')) ?>"><?= csrf() ?><button class="text-button" type="submit">Sign out</button></form></div>
  <?php else: ?><span class="nav-note">Lost Item Reporting Management</span><?php endif ?>
</div></header>
<?php if (config('app.demo_mode')): ?><div class="demo-strip">LOCAL DEMO <span>Sample users are enabled. Connect the team’s User Management service for integration.</span></div><?php endif ?>
<?php try { $noticeSettings = (new App\Services\SystemSettingsService())->get(); } catch (Throwable) { $noticeSettings = null; } ?>
<?php if ($noticeSettings && $noticeSettings['maintenance_enabled'] === '1'): ?><div class="maintenance-notice" role="status"><?= esc($noticeSettings['maintenance_text']) ?></div><?php endif ?>
<main class="shell main">
  <?php if (!empty($_SESSION['flash'])): ?><div class="notice" role="status"><?= esc($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif ?>
  <?= $content ?>
</main>
<footer class="shell footer"><span>TAR UMT Lost and Found Management System</span><span>Module 2 · Lost Item Reporting</span></footer>
</body></html>
