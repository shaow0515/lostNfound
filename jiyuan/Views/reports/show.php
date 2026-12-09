<?php
use Shared\Settings;

$reportCode = 'REPORT #' . str_pad((string) $report->id, 4, '0', STR_PAD_LEFT);
$shortCode = '#' . str_pad((string) $report->id, 4, '0', STR_PAD_LEFT);
$isOpen = ($report->status ?? '') === 'Open';
$photoUrl = $report->photo_path ? url('reports/photo', ['id' => $report->id]) : null;

$lostRelative = '';
try {
    $today = new \DateTimeImmutable('today');
    $lostDay = \DateTimeImmutable::createFromInterface($report->lost_date)->setTime(0, 0);
    $diffDays = (int) $lostDay->diff($today)->format('%r%a');
    if ($diffDays === 0) {
        $lostRelative = 'Lost today';
    } elseif ($diffDays === 1) {
        $lostRelative = 'Lost 1 day ago';
    } elseif ($diffDays > 1) {
        $lostRelative = 'Lost ' . $diffDays . ' days ago';
    }
} catch (\Throwable) {
    $lostRelative = '';
}
?>
<div class="lrd-shell">
  <?php if ($saveMessage !== null): ?>
    <div class="notice" role="status" data-report-save-success><?= esc($saveMessage) ?></div>
  <?php endif ?>
  <div class="lrd-top-bar" data-lrd-reveal>
    <a class="tulfms-back-arrow" href="<?= esc(url('reports', $dashboardQuery + ($owner ? ['mine' => '1'] : []))) ?>" aria-label="Back to reports"></a>
    <?php if (!$isOpen): ?><span class="lrd-status-pill is-withdrawn"><i class="lrd-status-dot" aria-hidden="true"></i><?= esc($report->status) ?></span><?php endif ?>
  </div>

  <header class="lrd-header" data-lrd-reveal>
    <div class="lrd-header-copy">
      <div class="lrd-meta-row">
        <span class="lrd-code-chip"><?= esc($reportCode) ?></span>
        <button
          type="button"
          class="lrd-copy-pill"
          data-lrd-copy="<?= esc($reportCode) ?>"
          aria-label="Copy report reference <?= esc($shortCode) ?>"
        >
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
          <span data-lrd-copy-label>Copy <?= esc($shortCode) ?></span>
        </button>
        <span class="lrd-cat-chip"><?= esc($report->category) ?></span>
        <span class="lrd-submitted">Submitted <?= esc($report->created_at->format('d M Y, h:i A')) ?></span>
      </div>
      <h1><?= esc($report->title) ?></h1>
    </div>
  </header>

  <div class="lrd-grid">
    <!-- Left Main Showcase Card -->
    <article class="lrd-card lrd-main-card" data-lrd-reveal>
      <?php if ($photoUrl): ?>
        <div class="lrd-media-stage">
          <img class="lrd-media-ambient" src="<?= esc($photoUrl) ?>" alt="" aria-hidden="true">
          <img
            class="lrd-media-img"
            src="<?= esc($photoUrl) ?>"
            alt="Photograph of <?= esc($report->title) ?>"
          >
          <button
            type="button"
            class="lrd-zoom-btn"
            data-lrd-zoom="<?= esc($photoUrl) ?>"
            data-lrd-caption="<?= esc($report->title) ?>"
            aria-label="Inspect full photograph"
          >
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
            <span>View full photo</span>
          </button>
        </div>
      <?php else: ?>
        <div class="lrd-media-empty">
          <span class="lrd-empty-glyph" aria-hidden="true">◇</span>
          <strong>No photograph added</strong>
          <p>The reporter did not attach an image for this item.</p>
        </div>
      <?php endif ?>

      <div class="lrd-main-body">
        <div class="lrd-fact-grid">
          <div class="lrd-fact-tile tint-sage">
            <span class="lrd-fact-label">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
              LAST SEEN
            </span>
            <strong class="lrd-fact-val"><?= esc($report->location) ?></strong>
            <span class="lrd-fact-sub">Campus location</span>
          </div>
          <div class="lrd-fact-tile tint-sky">
            <span class="lrd-fact-label">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
              DATE LOST
            </span>
            <strong class="lrd-fact-val"><?= esc($report->lost_date->format('d M Y')) ?></strong>
            <?php if ($lostRelative !== ''): ?>
              <span class="lrd-fact-sub"><?= esc($lostRelative) ?></span>
            <?php endif ?>
          </div>
          <div class="lrd-fact-tile tint-warm">
            <span class="lrd-fact-label">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
              CATEGORY
            </span>
            <strong class="lrd-fact-val"><?= esc($report->category) ?></strong>
            <span class="lrd-fact-sub">Item classification</span>
          </div>
        </div>

        <section class="lrd-about" aria-labelledby="lrd-about-heading">
          <h2 id="lrd-about-heading">About the item</h2>
          <p class="lrd-desc preserve-lines"><?= esc($report->description) ?></p>
        </section>

        <?php if ($owner && $report->withdrawal_reason): ?>
          <section class="lrd-withdrawal-box" aria-label="Withdrawal reason">
            <span class="lrd-withdrawal-kicker">WITHDRAWAL REASON</span>
            <p class="preserve-lines"><?= esc($report->withdrawal_reason) ?></p>
          </section>
        <?php endif ?>
      </div>
    </article>

    <!-- Right Sticky Sidebar -->
    <aside class="lrd-sidebar">
      <?php if ($owner): ?>
        <section class="lrd-card lrd-side-card tint-navy-soft" data-lrd-reveal>
          <span class="lrd-side-kicker">YOUR REPORT</span>
          <h2>Manage this report</h2>

          <?php if ($report->state()->canEdit()): ?>
            <p class="lrd-side-sub">Update item details if you remember more clues, or withdraw once recovered.</p>
            <a class="lrd-btn lrd-btn-primary" href="<?= esc(url('reports/edit', ['id' => $report->id])) ?>">Edit report</a>

            <details class="lrd-withdraw-drawer">
              <summary>
                <span>Withdraw report</span>
                <span class="lrd-chevron" aria-hidden="true">▾</span>
              </summary>
              <div class="lrd-withdraw-body">
                <p class="lrd-withdraw-hint">It will stop appearing in campus searches and the matching API. Your record will remain here.</p>
                <form id="lrdWithdrawForm" method="post" action="<?= esc(url('reports/withdraw', ['id' => $report->id])) ?>">
                  <?= csrf() ?>
                  <label class="lrd-label" for="reason">Reason for withdrawal</label>
                  <textarea class="lrd-textarea" id="reason" name="reason" rows="3" minlength="5" maxlength="500" required placeholder="e.g. I found my item at home."></textarea>
                  <button type="submit" class="lrd-btn lrd-btn-danger">Confirm withdrawal</button>
                </form>
              </div>
            </details>
          <?php else: ?>
            <div class="lrd-closed-note">
              This report is withdrawn and can no longer be edited. It remains available in My Reports.
            </div>
          <?php endif ?>
        </section>

        <section class="lrd-card lrd-side-card tint-sage-soft" data-lrd-reveal>
          <span class="lrd-side-kicker">REPORT HISTORY</span>
          <h2>Activity timeline</h2>
          <ol class="lrd-timeline">
            <?php foreach ($report->events as $event): ?>
              <li>
                <span class="lrd-tl-dot" aria-hidden="true"></span>
                <div class="lrd-tl-content">
                  <div class="lrd-tl-head">
                    <strong><?= esc($event->action) ?></strong>
                    <time><?= esc($event->created_at->format('d M Y, h:i A')) ?></time>
                  </div>
                  <p><?= esc($event->message) ?></p>
                </div>
              </li>
            <?php endforeach ?>
          </ol>
        </section>
      <?php else: ?>
        <section class="lrd-card lrd-side-card tint-sage-soft" data-lrd-reveal>
          <span class="lrd-side-kicker">CAMPUS COMMUNITY</span>
          <h2>Recognise this item?</h2>
          <p class="lrd-side-sub">If you found this item on campus, register it as a found item so our matching and handover workflow can connect it safely back to the owner.</p>
          <a class="lrd-btn lrd-btn-primary" href="<?= esc(Settings::publicUrl('/found-items/create')) ?>">Register found item</a>
        </section>
      <?php endif ?>
    </aside>
  </div>
</div>

<!-- Frosted Glass Withdraw Confirmation Modal -->
<div class="lrd-modal" id="lrdConfirmModal" hidden role="dialog" aria-modal="true" aria-labelledby="lrdConfirmTitle">
  <div class="lrd-modal-backdrop" data-lrd-modal-cancel></div>
  <div class="lrd-modal-card">
    <span class="lrd-withdrawal-kicker">CONFIRM ACTION</span>
    <h3 id="lrdConfirmTitle">Withdraw this report?</h3>
    <p class="lrd-modal-desc">This action cannot be undone. Your report will no longer appear in campus searches or automated matching.</p>
    <div class="lrd-modal-preview">
      <span>Reason</span>
      <p id="lrdModalReasonText"></p>
    </div>
    <div class="lrd-modal-actions">
      <button type="button" class="lrd-btn lrd-btn-soft" data-lrd-modal-cancel>Cancel</button>
      <button type="button" class="lrd-btn lrd-btn-danger" id="lrdModalConfirmBtn">Yes, withdraw</button>
    </div>
  </div>
</div>

<?php if ($photoUrl): ?>
  <div class="lrd-lightbox" id="lrdLightbox" hidden role="dialog" aria-modal="true" aria-label="Full item photograph">
    <div class="lrd-lightbox-backdrop" data-lrd-close></div>
    <figure class="lrd-lightbox-frame">
      <button type="button" class="lrd-lightbox-close" data-lrd-close aria-label="Close photograph">✕</button>
      <img id="lrdLightboxImg" src="" alt="">
      <figcaption id="lrdLightboxCaption"></figcaption>
    </figure>
  </div>
<?php endif ?>

