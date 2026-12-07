<?php
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Authentication layout.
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
    <title><?= e($title ?? 'Sign in') ?> · TULFMS</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-body">
    <main class="auth-shell">
        <section class="auth-aside">
            <a class="brand brand-light" href="<?= e(url('/')) ?>">
                <span class="brand-mark">TF</span>
                <span>
                    <strong>TULFMS</strong>
                    <small>TAR UMT Lost &amp; Found</small>
                </span>
            </a>
            <div class="auth-aside-copy">
                <span class="eyebrow eyebrow-light">Ownership claims &amp; handover</span>
                <h1>Return lost belongings to the right people.</h1>
                <p>Submit an ownership claim, attach supporting evidence, and track verification through to collection.</p>
                <ul class="auth-points">
                    <li>Secure evidence upload</li>
                    <li>Administrator verification workflow</li>
                    <li>Collection and handover records</li>
                </ul>
            </div>
            <p class="auth-aside-foot">BMIT3173 Integrative Programming · Group 4</p>
        </section>

        <section class="auth-panel">
            <div class="auth-card">
                <?php require BASE_PATH . '/app/Views/partials/flash.php'; ?>
                <?= $content ?>
            </div>
        </section>
    </main>
</body>
</html>
