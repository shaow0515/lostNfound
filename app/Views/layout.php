<?php // Generated educational scaffold. Contributor: ChatGPT; student author to review. ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TULFMS · Lost Item Reporting</title>
  <link rel="icon" href="assets/mark.svg" type="image/svg+xml">
  <link rel="stylesheet" href="assets/app.css">
  <script src="assets/app.js" defer></script>
</head>
<body>
<header class="topbar"><div class="shell top-inner">
  <a class="brand" href="<?= esc(url()) ?>"><img src="assets/mark.svg" alt="" width="36" height="36"><span>TULFMS<small>TAR UMT · Lost & Found</small></span></a>
  <?php if (userId()): ?>
  <nav aria-label="Main navigation"><a href="<?= esc(url()) ?>">Browse reports</a><a href="<?= esc(url('reports', ['mine' => '1'])) ?>">My reports</a></nav>
  <div class="account"><span><?= esc(userId()) ?></span><form method="post" action="<?= esc(url('logout')) ?>"><?= csrf() ?><button class="text-button" type="submit">Sign out</button></form></div>
  <?php else: ?><span class="nav-note">Lost Item Reporting Management</span><?php endif ?>
</div></header>
<?php if (config('app.demo_mode')): ?><div class="demo-strip">LOCAL DEMO <span>Sample users are enabled. Connect the team’s User Management service for integration.</span></div><?php endif ?>
<main class="shell main">
  <?php if (!empty($_SESSION['flash'])): ?><div class="notice" role="status"><?= esc($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif ?>
  <?= $content ?>
</main>
<footer class="shell footer"><span>TAR UMT Lost and Found Management System</span><span>Module 2 · Lost Item Reporting</span></footer>
</body></html>
