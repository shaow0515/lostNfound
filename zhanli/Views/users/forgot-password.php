<section class="auth-page"><div class="panel auth-panel"><p class="eyebrow">ACCOUNT SECURITY</p><h1>Forgot password?</h1>
<?php if ($retryAfter !== null): ?>
    <?php $minutes = (int) ceil($retryAfter / 60); ?>
    <div class="error-summary" role="alert">
        Too many reset requests. Try again in <?= $minutes ?> <?= $minutes === 1 ? 'minute' : 'minutes' ?>.
        If you already requested a link, check your inbox and spam for the latest email.
    </div>
<?php elseif ($submitted): ?>
    <div class="notice" role="status">
        If an eligible account exists, reset instructions will be sent to the email address on that account.
        Check your inbox and spam for the latest email.
    </div>
<?php endif ?>
<?php if (!$deliveryAvailable): ?><p class="muted">Password reset email is temporarily unavailable. Please try again later or contact the administrator.</p><?php endif ?>
<form method="post" action="<?= esc(url('forgot-password')) ?>"><?= csrf() ?><label for="email">Email address</label><input id="email" name="email" type="email" maxlength="254" autocomplete="email" required><div class="form-actions"><a class="button secondary" href="<?= esc(url('login')) ?>">Back to sign in</a><button class="button" type="submit">Request reset</button></div></form></div></section>
