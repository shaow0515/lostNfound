<?php
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Registration page.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
?>
<div class="auth-head">
    <span class="eyebrow">Get started</span>
    <h2>Create your account</h2>
    <p class="text-muted">Register to report lost items, submit ownership claims and track handovers.</p>
</div>

<form method="post" action="<?= e(url('/register')) ?>" class="form" novalidate>
    <?= csrf_field() ?>

    <div class="form-group">
        <label class="label" for="name">Full name</label>
        <input class="input <?= error_for('name') ? 'input-error' : '' ?>" type="text" id="name" name="name"
               value="<?= e(old('name')) ?>" autocomplete="name" required autofocus>
        <?php if (error_for('name')): ?><span class="error-text"><?= e(error_for('name')) ?></span><?php endif; ?>
    </div>

    <div class="form-group">
        <label class="label" for="email">Email address</label>
        <input class="input <?= error_for('email') ? 'input-error' : '' ?>" type="email" id="email" name="email"
               value="<?= e(old('email')) ?>" autocomplete="email" required>
        <?php if (error_for('email')): ?><span class="error-text"><?= e(error_for('email')) ?></span><?php endif; ?>
    </div>

    <div class="form-group">
        <label class="label" for="phone">Phone number <span class="label-optional">(optional)</span></label>
        <input class="input <?= error_for('phone') ? 'input-error' : '' ?>" type="tel" id="phone" name="phone"
               value="<?= e(old('phone')) ?>" autocomplete="tel" placeholder="+60 12-345 6789">
        <?php if (error_for('phone')): ?><span class="error-text"><?= e(error_for('phone')) ?></span><?php endif; ?>
    </div>

    <div class="form-group">
        <label class="label" for="password">Password</label>
        <input class="input <?= error_for('password') ? 'input-error' : '' ?>" type="password" id="password"
               name="password" autocomplete="new-password" required>
        <span class="hint">At least 8 characters with upper case, lower case and a number.</span>
        <?php if (error_for('password')): ?><span class="error-text"><?= e(error_for('password')) ?></span><?php endif; ?>
    </div>

    <div class="form-group">
        <label class="label" for="password_confirmation">Confirm password</label>
        <input class="input" type="password" id="password_confirmation" name="password_confirmation"
               autocomplete="new-password" required>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Create account</button>
</form>

<p class="auth-switch">Already registered? <a href="<?= e(url('/login')) ?>">Sign in</a></p>
