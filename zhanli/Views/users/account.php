<div class="tulfms-folio-grid">
  <?php require __DIR__ . '/_campus_pass.php'; ?>

  <section class="tulfms-dark-panel">
    <div class="tulfms-dark-kicker">ACCOUNT MANAGEMENT</div>
    <h1 class="tulfms-dark-h1">Account security</h1>
    <p class="tulfms-dark-sub">Role: <?= esc($user->role) ?> · Account status: <?= esc($user->status) ?></p>

<?php $unmappedErrors = array_diff_key($errors, array_flip(['current_password', 'password', 'password_confirmation'])); ?>
<?php if ($unmappedErrors): ?><div class="error-summary" role="alert"><ul><?php foreach ($unmappedErrors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>

    <form method="post" action="<?= esc(url('account')) ?>">
      <?= csrf() ?>
      <div class="tulfms-dark-field">
        <label for="current_password">Current password</label>
<?php if (!empty($errors['current_password'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['current_password']) ?></span><?php endif ?>
        <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
      </div>
      <div class="tulfms-dark-2col">
        <div class="tulfms-dark-field">
          <label for="password">New password</label>
<?php if (!empty($errors['password'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['password']) ?></span><?php endif ?>
          <input id="password" type="password" name="password" maxlength="255" autocomplete="new-password" required>
          <span class="tulfms-dark-hint">Use 12–<?= PASSWORD_DEFAULT === PASSWORD_BCRYPT ? '72' : '255' ?> bytes; non-ASCII characters can use multiple bytes.</span>
        </div>
        <div class="tulfms-dark-field">
          <label for="password_confirmation">Confirm new password</label>
<?php if (!empty($errors['password_confirmation'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['password_confirmation']) ?></span><?php endif ?>
          <input id="password_confirmation" type="password" name="password_confirmation" maxlength="255" autocomplete="new-password" required>
        </div>
      </div>
      <button class="tulfms-btn-gold-inline" type="submit">Update password</button>
    </form>
  </section>
</div>
