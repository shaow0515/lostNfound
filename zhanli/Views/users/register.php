<div class="tulfms-signin-split">
  <div>
    <h1 class="tulfms-signin-h1">Welcome back<br>to TULFMS.</h1>
    <p class="tulfms-signin-sub">Your portal for lost and found items at TAR UMT.</p>
  </div>

  <section class="tulfms-signin-card tulfms-account-card" aria-label="Register">
    <div class="tulfms-signin-brand tulfms-account-brand">
      <img src="../../front_end/images/tarumt-logo.png" alt="" width="48" height="48">
      <span>TAR<span class="tulfms-account-brand-umt">UMT</span></span>
    </div>

    <nav class="tulfms-signin-tabs" aria-label="Account">
      <a class="tulfms-signin-tab" href="<?= esc(url('login')) ?>">Sign In</a>
      <a class="tulfms-signin-tab active" href="<?= esc(url('register')) ?>" aria-current="page">Register</a>
    </nav>

<?php $unmappedErrors = array_diff_key($errors, array_flip(['full_name', 'user_id', 'email', 'phone', 'password', 'password_confirmation'])); ?>
<?php if ($unmappedErrors): ?><div class="error-summary" role="alert"><ul><?php foreach ($unmappedErrors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>

    <form method="post" action="<?= esc(url('register')) ?>">
      <?= csrf() ?>
      <label for="full_name">Full Name</label>
<?php if (!empty($errors['full_name'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['full_name']) ?></span><?php endif ?>
      <input id="full_name" name="full_name" maxlength="100" value="<?= esc($data['full_name']) ?>"
        autocomplete="name" placeholder="e.g. Alex Tan" required>


      <label for="user_id">Student / User ID</label>
<?php if (!empty($errors['user_id'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['user_id']) ?></span><?php endif ?>
      <input id="user_id" name="user_id" maxlength="64" value="<?= esc($data['user_id']) ?>"
        autocomplete="username" placeholder="e.g. 25WMR12405" required>

      <label for="email">TAR UMT Email</label>
<?php if (!empty($errors['email'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['email']) ?></span><?php endif ?>
      <input id="email" type="email" name="email" maxlength="254" value="<?= esc($data['email']) ?>"
        autocomplete="email" placeholder="example@student.tarc.edu.my" required>

      <label for="phone">Phone Number (optional)</label>
<?php if (!empty($errors['phone'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['phone']) ?></span><?php endif ?>
      <input id="phone" type="tel" name="phone" maxlength="25" value="<?= esc($data['phone'] ?? '') ?>"
        autocomplete="tel" placeholder="e.g. 012-3456789">

      <label for="password">Password</label>
<?php if (!empty($errors['password'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['password']) ?></span><?php endif ?>
      <input id="password" type="password" name="password" maxlength="255" autocomplete="new-password"
        placeholder="••••••••" required>

      <label for="password_confirmation">Confirm Password</label>
<?php if (!empty($errors['password_confirmation'])): ?><span class="tulfms-inline-validation" role="alert"><?= esc($errors['password_confirmation']) ?></span><?php endif ?>
      <input id="password_confirmation" type="password" name="password_confirmation"
        maxlength="255" autocomplete="new-password" placeholder="••••••••" required>



      <button class="tulfms-btn-gold" type="submit">Create Account</button>
    </form>

    <p class="tulfms-account-recovery">
      <a href="<?= esc(url('forgot-password')) ?>">Forgot password?</a>
    </p>
  </section>
</div>
