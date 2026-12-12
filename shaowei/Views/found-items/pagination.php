<?php
// Module owner: Ng Shao Wei.
if ($items->total()): ?>
  <div class="found-pagination">
    <span>Showing <?= escape($items->firstItem() ?? 0) ?>–<?= escape($items->lastItem() ?? 0) ?> of <?= escape($items->total()) ?> records</span>
    <nav aria-label="Result pages">
      <?php if ($items->previousPageUrl()): ?>
        <a class="tulfms-found-chip" href="<?= escape($items->previousPageUrl()) ?>">Previous</a>
      <?php endif; ?>
      <strong>Page <?= escape($items->currentPage()) ?> of <?= escape($items->lastPage()) ?></strong>
      <?php if ($items->hasMorePages()): ?>
        <a class="tulfms-found-chip" href="<?= escape($items->nextPageUrl()) ?>">Next</a>
      <?php endif; ?>
    </nav>
  </div>
<?php endif; ?>
