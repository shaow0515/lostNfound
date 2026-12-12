<div class="tulfms-folio-grid">
  <?php require dirname(__DIR__) . '/users/_campus_pass.php'; ?>

  <section class="tulfms-dark-panel notification-page" data-notification-centre
    data-history-url="<?= esc(url('api/notifications/history')) ?>"
    data-unread-url="<?= esc(url('api/notifications/unread-count')) ?>"
    data-read-url="<?= esc(url('api/notifications/read')) ?>"
    data-read-all-url="<?= esc(url('api/notifications/read-all')) ?>">
    <?= csrf() ?>
    <div class="tulfms-profile-notification-head">
      <div>
        <div class="tulfms-dark-kicker">YOUR ACTIVITY</div>
        <h1 class="tulfms-dark-h1">Notifications</h1>
        <p class="tulfms-dark-sub">Updates from your TULFMS activity appear here.</p>
      </div>
      <button class="tulfms-btn-gold-inline" type="button" data-mark-all disabled>Mark all as read</button>
    </div>
    <div class="notification-feedback" data-notification-feedback role="alert" hidden></div>
    <div class="sr-only" data-notification-status role="status"></div>
    <div class="notification-list" data-notification-list aria-live="polite" aria-busy="true">
      <div class="notification-loading">Loading notifications…</div>
    </div>
    <nav class="notification-pagination" data-notification-pagination aria-label="Notification pages" hidden></nav>
  </section>
</div>
