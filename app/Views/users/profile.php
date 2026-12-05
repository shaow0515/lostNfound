<section class="account-page"><div class="page-heading"><div><p class="eyebrow">YOUR PROFILE</p><h1>Profile details</h1><p class="muted">Keep your contact details current. Your user ID and role are managed separately.</p></div><a class="button secondary" href="<?= esc(url('account')) ?>">Account security</a></div>
<div class="panel form-panel narrow-panel"><?php if ($errors): ?><div class="error-summary"><ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
<form method="post" action="<?= esc(url('profile')) ?>"><?= csrf() ?>
  <div class="two-col"><div><label>User ID</label><input value="<?= esc($user->user_id) ?>" disabled></div><div><label>Role</label><input value="<?= esc($user->role) ?>" disabled></div></div>
  <label for="full_name">Full name</label><input id="full_name" name="full_name" maxlength="100" value="<?= esc($data['full_name']) ?>" autocomplete="name" required>
  <div class="two-col"><div><label for="email">Email address</label><input id="email" type="email" name="email" maxlength="254" value="<?= esc($data['email']) ?>" autocomplete="email" required></div><div><label for="phone">Phone number <span class="muted">(optional)</span></label><input id="phone" name="phone" maxlength="25" value="<?= esc($data['phone'] ?? '') ?>" autocomplete="tel"></div></div>
  <div class="form-actions"><button class="button" type="submit">Save profile</button></div>
</form></div></section>
