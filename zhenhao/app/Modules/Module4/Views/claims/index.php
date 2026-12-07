<?php
$claims = $pagination['items'] ?? [];
$stepOrder = [
    'submitted' => 1,
    'under_review' => 2,
    'approved' => 3,
    'collection_arranged' => 4,
    'handed_over' => 5,
];
$stepLabels = ['Submitted', 'Under Review', 'Approved', 'Collection Arranged', 'Handed Over'];
?>

<div class="tulfms-claims-head">
  <h1 class="tulfms-claims-h1">Track every step to handover.</h1>

</div>

<div class="tulfms-claims-grid">
  <div class="tulfms-pipeline-panel">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
      <strong style="font-size:16.5px;">Claims Pipeline</strong>
      <form class="tulfms-claims-filter" method="get" action="<?= e(url('/claims')) ?>" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <input type="search" id="q" name="q" value="<?= e($search) ?>" placeholder="Search..." style="padding:8px 12px;border-radius:9px;border:1px solid rgba(190,205,228,0.24);background:rgba(8,14,24,0.68);color:#fff;font-size:12.5px;">
        <select id="status" name="status" style="padding:8px 10px;border-radius:9px;border:1px solid rgba(190,205,228,0.24);background:rgba(8,14,24,0.68);color:#fff;font-size:12.5px;">
          <option value="">All statuses</option>
          <?php foreach (['submitted', 'under_review', 'approved', 'rejected', 'collection_arranged', 'handed_over'] as $option): ?>
            <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e(status_label($option)) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" style="padding:8px 14px;border-radius:9px;border:1px solid rgba(240,192,102,0.45);background:rgba(240,192,102,0.16);color:#f4d38a;font-size:12.5px;cursor:pointer;">Filter</button>
      </form>
    </div>

    <?php if (empty($claims)): ?>
      <section class="tulfms-empty-stage-dark">
        <div class="tulfms-empty-kicker">CLAIMS PIPELINE · 0 CLAIMS</div>
        <div class="tulfms-empty-rule"></div>
        <h2 class="tulfms-empty-title"><?= $search !== '' || $status !== '' ? 'No matching claims found.' : 'You have no ownership claims yet.' ?></h2>
        <p class="tulfms-empty-desc"><?= $search !== '' || $status !== '' ? 'Try clearing your search or status filter to view all submitted claims.' : 'Browse found items to submit your first ownership claim.' ?></p>
        <div class="tulfms-empty-actions">
          <a class="tulfms-empty-btn-gold" href="<?= e(url('/found-items')) ?>">Browse Found Items</a>
          <?php if ($search !== '' || $status !== ''): ?>
            <a class="tulfms-empty-btn-dark" href="<?= e(url('/claims')) ?>">Clear filters</a>
          <?php endif; ?>
        </div>
      </section>
    <?php else: ?>
      <?php foreach ($claims as $claim): ?>
        <?php $currentStep = $stepOrder[$claim->status] ?? 1; ?>
        <article class="tulfms-claim-card">
          <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <div>
              <div style="font-size:15.5px;font-weight:600;color:#f4f6f9;margin-bottom:6px;">Claim #<?= e($claim->claim_reference) ?> - <?= e($claim->item_name) ?></div>
              <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <span style="padding:4px 12px;border-radius:999px;background:rgba(45,134,89,0.24);border:1px solid rgba(82,201,138,0.45);color:#93ebb8;font-size:12px;"><?= e(status_label($claim->status)) ?></span>
                <span style="font-size:12px;color:rgba(216,224,234,0.72);">📍 <?= e($claim->found_location) ?> · <?= e(format_datetime($claim->created_at)) ?></span>
              </div>
            </div>
          </div>

          <div class="tulfms-stepper">
            <?php foreach ($stepLabels as $idx => $lbl): ?>
              <?php
                $n = $idx + 1;
                $done = $n <= $currentStep;
                $curr = $n === $currentStep;
              ?>
              <div class="tulfms-step <?= $done ? 'done' : '' ?> <?= $curr ? 'current' : '' ?>">
                <span class="tulfms-step-dot"><?= $done ? '✓' : '' ?></span>
                <span class="tulfms-step-lbl"><?= e($lbl) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </article>
      <?php endforeach; ?>

      <?php require BASE_PATH . '/app/Views/partials/pagination.php'; ?>
    <?php endif; ?>
  </div>

  <aside class="tulfms-pickup-panel">
    <strong style="font-size:16.5px;">Pickup Appointment Card</strong>
    <div class="tulfms-pickup-inner">
      <div style="font-size:17px;font-weight:600;color:#f5efe2;margin-bottom:10px;">Pickup Appointment</div>


      <div style="background:#ffffff;border-radius:9px;padding:10px 12px;margin-bottom:14px;">
        <svg width="100%" height="42" viewBox="0 0 260 42" preserveAspectRatio="none">
          <rect x="6" y="2" width="4" height="38" fill="#111"/><rect x="14" y="2" width="2" height="38" fill="#111"/><rect x="20" y="2" width="6" height="38" fill="#111"/><rect x="30" y="2" width="3" height="38" fill="#111"/><rect x="38" y="2" width="5" height="38" fill="#111"/><rect x="48" y="2" width="2" height="38" fill="#111"/><rect x="54" y="2" width="7" height="38" fill="#111"/><rect x="66" y="2" width="3" height="38" fill="#111"/><rect x="74" y="2" width="5" height="38" fill="#111"/><rect x="84" y="2" width="2" height="38" fill="#111"/><rect x="90" y="2" width="6" height="38" fill="#111"/><rect x="102" y="2" width="4" height="38" fill="#111"/><rect x="110" y="2" width="2" height="38" fill="#111"/><rect x="116" y="2" width="7" height="38" fill="#111"/><rect x="128" y="2" width="3" height="38" fill="#111"/><rect x="136" y="2" width="5" height="38" fill="#111"/><rect x="146" y="2" width="2" height="38" fill="#111"/><rect x="152" y="2" width="6" height="38" fill="#111"/><rect x="164" y="2" width="4" height="38" fill="#111"/><rect x="172" y="2" width="2" height="38" fill="#111"/><rect x="178" y="2" width="6" height="38" fill="#111"/><rect x="190" y="2" width="3" height="38" fill="#111"/><rect x="198" y="2" width="5" height="38" fill="#111"/><rect x="208" y="2" width="2" height="38" fill="#111"/><rect x="214" y="2" width="7" height="38" fill="#111"/><rect x="226" y="2" width="4" height="38" fill="#111"/><rect x="234" y="2" width="3" height="38" fill="#111"/><rect x="242" y="2" width="6" height="38" fill="#111"/>
        </svg>
      </div>
      <a href="<?= e(url('/found-items')) ?>" style="display:block;text-align:center;padding:10px 16px;border-radius:999px;background:linear-gradient(90deg,#e8c475,#f5dc9f);color:#132230;text-decoration:none;font-weight:600;font-size:13.5px;">Submit New Claim</a>
    </div>
  </aside>
</div>
