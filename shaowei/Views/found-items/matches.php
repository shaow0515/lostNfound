<?php
// Module owner: Ng Shao Wei.
$title = 'Potential matches';
$listQuery = foundListQuery();
$oldestFirst = request()->query('sort') === 'oldest';
if ($oldestFirst) {
    usort($matches, static fn(array $a, array $b): int => strcmp($a['report']['lost_date'], $b['report']['lost_date']));
}
?>

<div class="tulfms-detail-shell">
  <a class="tulfms-back-arrow" href="<?= escape(route('found.show', $item['id'], $listQuery)) ?>" aria-label="Back to item details"></a>

  <div class="tulfms-detail-head">
    <div>
      <h1 class="tulfms-detail-h1">Potential matches</h1>
      <p class="tulfms-detail-sub">Comparing <?= escape($item['name']) ?> against active lost-item reports.</p>
    </div>
    <form method="get" class="tulfms-match-form" data-match-filters>
      <?php foreach ($listQuery as $key => $value): ?>
        <input type="hidden" name="<?= escape($key) ?>" value="<?= escape($value) ?>">
      <?php endforeach; ?>
      <select aria-label="Matching rule" id="strategy" name="strategy" class="tulfms-glass-select">
        <option value="balanced" <?= $strategy === 'balanced' ? 'selected' : '' ?>>Attribute matching (Balanced)</option>
        <option value="strict" <?= $strategy === 'strict' ? 'selected' : '' ?>>Strict comparison</option>
      </select>
      <select aria-label="Sort matches" name="sort" class="tulfms-glass-select">
        <option value="score">Highest score first</option>
        <option value="oldest" <?= $oldestFirst ? 'selected' : '' ?>>Oldest reports first</option>
      </select>
      <button class="tulfms-btn-black" type="submit">Compare</button>
    </form>
  </div>

  <?php if ($error): ?>
    <div class="tulfms-glass-card" role="alert">
      <p style="color:#8f2218;margin-bottom:12px;"><?= escape($error) ?> Your found-item record has not changed.</p>
      <a class="tulfms-back-glass" href="<?= escape(request()->fullUrl()) ?>">Retry comparison</a>
    </div>
  <?php elseif ($item['status'] !== 'available'): ?>
    <div class="tulfms-glass-card" style="text-align:center;padding:42px 24px;">
      <h2 class="tulfms-card-h2">This item is not available for matching</h2>
      <p class="tulfms-card-muted">Claimed and archived records are kept for reference.</p>
    </div>
  <?php elseif (count($matches) === 0): ?>
    <div class="tulfms-glass-card" style="text-align:center;padding:46px 24px;">
      <span class="tulfms-small-kicker">MATCHING ARCHIVE · 0 RESULTS</span>
      <h2 class="tulfms-card-h2" style="margin-top:10px;">No potential matches yet</h2>
      <p class="tulfms-card-muted">Try the balanced rule or check again when more lost reports are available.</p>
    </div>
  <?php else: ?>
    <div class="tulfms-detail-col">
      <?php foreach ($matches as $match): ?>
        <article class="tulfms-glass-card tulfms-match-row">
          <div>
            <h2 class="tulfms-card-h2" style="margin-bottom:6px;"><?= escape($match['report']['name']) ?></h2>
            <p class="tulfms-card-muted" style="margin-bottom:10px;"><?= escape($match['report']['location']) ?> · Lost <?= escape(\Carbon\Carbon::parse($match['report']['lost_date'])->format('d M Y')) ?></p>
          </div>
          <span class="tulfms-score-pill"><?= escape($match['score']) ?>% match</span>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <p class="tulfms-match-note">Similarity scores help compare reports. Ownership is verified through a claim.</p>
</div>
