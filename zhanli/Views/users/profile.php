<div class="tulfms-folio-grid">
  <?php require __DIR__ . '/_campus_pass.php'; ?>

  <section class="tulfms-dark-panel">
    <div class="tulfms-dark-kicker">YOUR PROFILE</div>
    <h1 class="tulfms-dark-h1">Profile details</h1>
    <p class="tulfms-dark-sub">Keep your contact details current. Your user ID and role are managed separately.</p>

<?php $unmappedErrors = array_diff_key($errors, array_flip(['full_name', 'email', 'phone'])); ?>
<?php if ($unmappedErrors): ?><div class="error-summary" role="alert"><ul><?php foreach ($unmappedErrors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>

    <form method="post" action="<?= esc(url('profile')) ?>">
      <?= csrf() ?>
      <div class="tulfms-dark-2col">
        <div class="tulfms-dark-field"><label for="profile-user-id">User ID</label><input id="profile-user-id" value="<?= esc($user->user_id) ?>" disabled></div>
        <div class="tulfms-dark-field"><label for="profile-role">Role</label><input id="profile-role" value="<?= esc($user->role) ?>" disabled></div>
      </div>
      <div class="tulfms-dark-field">
        <label for="full_name">Full name</label>
<?php if (!empty($errors['full_name'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['full_name']) ?></span><?php endif ?>
        <input id="full_name" name="full_name" maxlength="100" value="<?= esc($data['full_name']) ?>" autocomplete="name" required>
      </div>
      <div class="tulfms-dark-2col">
        <div class="tulfms-dark-field">
          <label for="email">Email address</label>
<?php if (!empty($errors['email'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['email']) ?></span><?php endif ?>
          <input id="email" type="email" name="email" maxlength="254" value="<?= esc($data['email']) ?>" autocomplete="email" required>
        </div>
        <div class="tulfms-dark-field">
          <label for="phone">Phone number (optional)</label>
<?php if (!empty($errors['phone'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['phone']) ?></span><?php endif ?>
          <input id="phone" name="phone" maxlength="25" value="<?= esc($data['phone'] ?? '') ?>" autocomplete="tel">
        </div>
      </div>
      <button class="tulfms-btn-gold-inline" type="submit">Save profile</button>
    </form>
  </section>
</div>
