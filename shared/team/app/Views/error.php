<?php
$errorTitle = match ($status) {
    403 => 'Access denied',
    404 => 'Page not found',
    419 => 'Session expired',
    429 => 'Too many requests',
    default => 'We couldn’t complete your request',
};
?>
<section class="panel error-page" aria-labelledby="request-error-title">
    <h1 id="request-error-title"><?= esc($errorTitle) ?> (<?= esc($status) ?>)</h1>
    <p class="muted"><?= esc($message) ?></p>
    <a class="button" href="<?= esc(url('reports')) ?>">Back to reports</a>
</section>
