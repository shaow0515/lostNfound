<?php // Generated educational scaffold. Contributor: ChatGPT; student author to review. ?>
<section class="panel error-page"><p class="eyebrow">REQUEST <?= esc($status) ?></p><h1><?= $status === 404 ? 'We couldn’t find that.' : 'This request needs attention.' ?></h1><p class="muted"><?= esc($message) ?></p><a class="button" href="<?= esc(url()) ?>">Back to reports</a></section>
