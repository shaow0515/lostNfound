<section class="notification-page" data-notification-centre
  data-history-url="<?= esc(url('api/notifications/history')) ?>"
  data-unread-url="<?= esc(url('api/notifications/unread-count')) ?>"
  data-read-url="<?= esc(url('api/notifications/read')) ?>"
  data-read-all-url="<?= esc(url('api/notifications/read-all')) ?>">
  <?= csrf() ?>
  <div class="page-heading notification-heading">
    <div><p class="eyebrow">YOUR ACTIVITY</p><h1>Notifications</h1><p class="muted">Updates from your TULFMS activity appear here.</p></div>
    <button class="button secondary" type="button" data-mark-all>Mark all as read</button>
  </div>
  <div class="notification-feedback" data-notification-feedback role="status" aria-live="polite" hidden></div>
  <div class="notification-list panel" data-notification-list aria-live="polite" aria-busy="true">
    <div class="notification-loading">Loading notifications…</div>
  </div>
  <nav class="notification-pagination" data-notification-pagination aria-label="Notification pages" hidden></nav>
</section>
