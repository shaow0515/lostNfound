<?php
$passUser = $user ?? currentUser();
$passName = (string) ($passUser?->full_name ?? userId() ?? 'TULFMS Member');
$passEmail = (string) ($passUser?->email ?? '');
$passUid = (string) ($passUser?->user_id ?? userId() ?? '');
$passRole = (string) ($passUser?->role ?? 'Student');
$passStatus = strtoupper((string) ($passUser?->status ?? 'ACTIVE'));
$words = preg_split('/\s+/', trim($passName)) ?: [];
$initials = '';
foreach (array_slice($words, -2) as $w) {
    $initials .= mb_strtoupper(mb_substr($w, 0, 1));
}
if ($initials === '') {
    $initials = 'TU';
}
$activeSub = (string) ($_GET['route'] ?? 'profile');
?>
<div>
  <div class="tulfms-pass-wrap">
    <div class="tulfms-campus-pass" id="tiltPass">
      <div class="tulfms-pass-top">
        <span>TAR UMT · TULFMS PASS</span>
        <span class="tulfms-pass-status"><?= esc($passStatus) ?></span>
      </div>
      <div class="tulfms-pass-monogram"><?= esc($initials) ?></div>
      <div class="tulfms-pass-name"><?= esc($passName) ?></div>
      <?php if ($passEmail !== ''): ?>
        <div class="tulfms-pass-email"><?= esc($passEmail) ?></div>
      <?php endif ?>
      <div class="tulfms-pass-meta">
        <div><span class="tulfms-pass-meta-lbl">User ID</span><span class="tulfms-pass-meta-val"><?= esc($passUid) ?></span></div>
        <div><span class="tulfms-pass-meta-lbl">Role</span><span class="tulfms-pass-meta-val"><?= esc($passRole) ?></span></div>
      </div>
    </div>
  </div>

  <nav class="tulfms-pass-subnav" aria-label="Account navigation">
    <a class="tulfms-pass-link <?= $activeSub === 'profile' ? 'active' : '' ?>" href="<?= esc(url('profile')) ?>"><span>Profile details</span></a>
    <a class="tulfms-pass-link <?= $activeSub === 'account' ? 'active' : '' ?>" href="<?= esc(url('account')) ?>"><span>Account security</span></a>
    <a class="tulfms-pass-link <?= $activeSub === 'notifications' ? 'active' : '' ?>"
      href="<?= esc(url('notifications')) ?>"
      data-notification-bell
      data-unread-url="<?= esc(url('api/notifications/unread-count')) ?>">
      <span>Notifications</span>
      <span class="tulfms-pass-unread" data-notification-count hidden></span>
    </a>
    <?php if ($passRole !== 'Administrator'): ?>
      <a class="tulfms-pass-link" href="<?= esc(url('reports', ['mine' => '1'])) ?>"><span>My reports</span></a>
      <a class="tulfms-pass-link" href="<?= esc(\Shared\Settings::claimUrl('/claims')) ?>"><span>My claims</span></a>
    <?php endif ?>
    <?php if ($passRole === 'Administrator'): ?>
      <div class="tulfms-pass-divider"></div>
      <a class="tulfms-pass-link<?= $activeSub === 'admin/dashboard' ? ' active' : '' ?>"
        <?= $activeSub === 'admin/dashboard' ? 'aria-current="page"' : '' ?>
        href="<?= esc(url('admin/dashboard')) ?>"><span>Admin Dashboard</span></a>
      <a class="tulfms-pass-link" href="<?= esc(url('admin/users')) ?>"><span>Manage Users</span></a>
    <?php endif ?>
    <div class="tulfms-pass-divider"></div>
    <form method="post" action="<?= esc(url('logout')) ?>">
      <?= csrf() ?>
      <button type="submit" class="tulfms-pass-link tulfms-pass-signout"><span>Sign out</span></button>
    </form>
  </nav>
</div>
