<?php
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Login page.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
?>
<div class="auth-head">
    <span class="eyebrow">Welcome back</span>
    <h2>Sign in to TULFMS</h2>
    <p class="text-muted">Use your student or staff account to manage ownership claims.</p>
</div>

<form method="post" action="<?= e(url('/login')) ?>" class="form" novalidate>
    <?= csrf_field() ?>

    <div class="form-group">
        <label class="label" for="email">Email address</label>
        <input class="input <?= error_for('email') ? 'input-error' : '' ?>" type="email" id="email" name="email"
               value="<?= e(old('email')) ?>" autocomplete="email" required autofocus>
        <?php if (error_for('email')): ?><span class="error-text"><?= e(error_for('email')) ?></span><?php endif; ?>
    </div>

    <div class="form-group">
        <label class="label" for="password">Password</label>
        <input class="input" type="password" id="password" name="password" autocomplete="current-password" required>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Sign in</button>
</form>

<p class="auth-switch">New to TULFMS? <a href="<?= e(url('/register')) ?>">Create an account</a></p>

<?php if (config('app.env') === 'local'): ?>
    <div class="demo-box">
        <strong>Demo accounts</strong>
        <span>Administrator: <code>admin@tulfms.test</code> / <code>Admin@12345</code></span>
        <span>Student: <code>aisyah@tulfms.test</code> / <code>Student@12345</code></span>
    </div>
<?php endif; ?>
