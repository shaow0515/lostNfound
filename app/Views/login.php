<?php // User Management login. ?>
<div class="login-grid">
  <section class="login-intro"><p class="eyebrow">A LITTLE HELP, A LOT OF RELIEF</p><h1>Lost something?<br>Start here.</h1><p class="lede">Tell the campus community what is missing. Keep your details in one place and track your report along the way.</p><div class="steps"><div><b>01</b><span>Describe your item</span></div><div><b>02</b><span>Add a location and date</span></div><div><b>03</b><span>Keep your report up to date</span></div></div></section>
  <section class="panel login-panel"><span class="mini-label">YOUR CAMPUS WORKSPACE</span>
  <h2>Sign in</h2><p class="muted">Use your TULFMS user ID or email address.</p>
  <?php if (!empty($errors['login'])): ?><div class="error-summary"><?= esc($errors['login']) ?></div><?php endif ?>
  <form action="<?= esc(url('login')) ?>" method="post"><?= csrf() ?>
    <label for="identifier">User ID or email</label><input id="identifier" name="identifier" value="<?= esc($identifier) ?>" autocomplete="username" required>
    <label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required>
    <button class="button full" type="submit">Sign in <span aria-hidden="true">→</span></button>
  </form>
  <p class="fineprint"><a class="inline-link" href="<?= esc(url('forgot-password')) ?>">Forgot password?</a></p>
  <p class="fineprint">New here? <a class="inline-link" href="<?= esc(url('register')) ?>">Create a Student account</a>.</p>
  <?php if (config('app.demo_mode')): ?>
    <details class="demo-login"><summary>Use a local demo account</summary><form action="<?= esc(url('login')) ?>" method="post"><?= csrf() ?>
      <label for="demo_user_id">Demo account</label><select id="demo_user_id" name="demo_user_id"><option value="DEMO001">Demo Student A · DEMO001</option><option value="DEMO002">Demo Student B · DEMO002</option></select>
      <button class="button secondary full" type="submit">Enter demo</button>
    </form></details>
  <?php endif ?>
  </section>
</div>
