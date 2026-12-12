<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Error layout.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Error') ?> · TULFMS</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="error-body">
    <main class="error-card">
        <a class="brand" href="<?= e(url('/')) ?>">
            <span class="brand-mark">TF</span>
            <span><strong>TULFMS</strong><small>Lost &amp; Found</small></span>
        </a>
        <div class="error-code"><?= (int) ($status ?? 500) ?></div>
        <h1><?= e($title ?? 'Something went wrong') ?></h1>
        <p><?= e($message ?? 'An unexpected error occurred.') ?></p>
        <?= $content ?>
        <?php if (!empty($exception)): ?>
            <details class="error-details">
                <summary>Debug details</summary>
                <pre><?= e($exception::class . ': ' . $exception->getMessage()) ?>
<?= e($exception->getFile()) ?>:<?= (int) $exception->getLine() ?></pre>
            </details>
        <?php endif; ?>
        <a class="btn btn-primary" href="<?= e(url(is_admin() ? '/admin/claims' : '/claims')) ?>">Back to claims</a>
    </main>
</body>
</html>
