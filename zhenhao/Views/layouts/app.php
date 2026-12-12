<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Main application layout.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

$path = current_path();
$isAdmin = $authUser?->isAdmin() ?? false;
$navClass = static fn (string $prefix, bool $exact = false): string => ($exact ? $path === $prefix : str_starts_with($path, $prefix)) ? 'active' : '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? 'Dashboard') ?> · TULFMS</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css') . '?v=claim-confirmation') ?>">
</head>
<body>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="<?= e(url('/dashboard')) ?>">
            <span class="brand-mark">TF</span>
            <span>
                <strong>TULFMS</strong>
                <small>Lost &amp; Found</small>
            </span>
        </a>

        <nav class="nav">
            <span class="nav-section">Workspace</span>
            <a class="nav-link <?= $navClass('/dashboard', true) ?>" href="<?= e(url('/dashboard')) ?>">
                <span class="nav-icon">▦</span> Dashboard
            </a>
            <a class="nav-link <?= $navClass('/found-items') ?>" href="<?= e(url('/found-items')) ?>">
                <span class="nav-icon">⌕</span> Found items
            </a>
            <a class="nav-link <?= $navClass('/claims') ?>" href="<?= e(url('/claims')) ?>">
                <span class="nav-icon">◈</span> My claims
            </a>
            <a class="nav-link <?= $navClass('/notifications') ?>" href="<?= e(url('/notifications')) ?>">
                <span class="nav-icon">◔</span> Notifications
                <?php if (($unreadCount ?? 0) > 0): ?>
                    <span class="nav-badge"><?= (int) $unreadCount ?></span>
                <?php endif; ?>
            </a>

            <?php if ($isAdmin): ?>
                <span class="nav-section">Administration</span>
                <a class="nav-link <?= $navClass('/admin/claims') ?>" href="<?= e(url('/admin/claims')) ?>">
                    <span class="nav-icon">☑</span> Claim queue
                </a>
                <a class="nav-link <?= $navClass('/admin/collections') ?>" href="<?= e(url('/admin/collections')) ?>">
                    <span class="nav-icon">▣</span> Collections
                </a>
                <a class="nav-link <?= $navClass('/admin/handovers') ?>" href="<?= e(url('/admin/handovers')) ?>">
                    <span class="nav-icon">⇄</span> Handovers
                </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <?php if ($authUser !== null): ?>
                <div class="user-card">
                    <span class="avatar"><?= e(initials($authUser->name)) ?></span>
                    <span class="user-meta">
                        <strong><?= e($authUser->name) ?></strong>
                        <small><?= e($authUser->roleLabel()) ?></small>
                    </span>
                </div>
                <form method="post" action="<?= e(url('/logout')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm btn-block">Sign out</button>
                </form>
            <?php endif; ?>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" type="button" aria-label="Open navigation" aria-controls="sidebar" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
            <div class="topbar-title">
                <span class="eyebrow"><?= $isAdmin ? 'Administrator workspace' : 'Student workspace' ?></span>
                <h1><?= e($title ?? 'Dashboard') ?></h1>
            </div>
            <div class="topbar-actions">
                <a class="icon-link" href="<?= e(url('/notifications')) ?>" aria-label="Notifications">
                    ◔<?php if (($unreadCount ?? 0) > 0): ?><span class="ping"><?= (int) $unreadCount ?></span><?php endif; ?>
                </a>
            </div>
        </header>

        <main class="content">
            <?php require BASE_PATH . '/Views/partials/flash.php'; ?>
            <?= $content ?>
        </main>

    </div>
</div>

<dialog id="claim-confirmation" class="claim-confirm-dialog" aria-labelledby="claim-confirmation-title"
        aria-describedby="claim-confirmation-message">
    <h2 id="claim-confirmation-title">Confirm action</h2>
    <p id="claim-confirmation-message"></p>
    <form method="dialog" class="claim-confirm-actions">
        <button type="submit" value="cancel" class="btn btn-secondary" autofocus>Cancel</button>
        <button type="submit" value="confirm" class="btn btn-primary">Confirm</button>
    </form>
</dialog>

<script src="<?= e(asset('js/app.js') . '?v=claim-file-contrast') ?>"></script>
</body>
</html>
