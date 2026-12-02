<?php // Generated educational scaffold. Contributor: ChatGPT; student author to review. ?>
<div class="login-grid">
  <section class="login-intro"><p class="eyebrow">A LITTLE HELP, A LOT OF RELIEF</p><h1>Lost something?<br>Start here.</h1><p class="lede">Tell the campus community what is missing. Keep your details in one place and track your report along the way.</p><div class="steps"><div><b>01</b><span>Describe your item</span></div><div><b>02</b><span>Add a location and date</span></div><div><b>03</b><span>Keep your report up to date</span></div></div></section>
  <section class="panel login-panel"><span class="mini-label">YOUR CAMPUS WORKSPACE</span>
  <?php if (config('app.demo_mode')): ?>
    <h2>Open the local demo</h2><p class="muted">Choose a sample account to test reports and ownership permissions. These are demonstration accounts.</p>
    <form action="<?= esc(url('login')) ?>" method="post"><?= csrf() ?>
      <label for="user_id">Demo account</label><select id="user_id" name="user_id"><option value="DEMO001">Demo Student A · DEMO001</option><option value="DEMO002">Demo Student B · DEMO002</option></select>
      <button class="button full" type="submit">Enter demo <span aria-hidden="true">→</span></button>
    </form><p class="fineprint">Switch accounts to verify that another student cannot edit or withdraw your reports.</p>
  <?php else: ?>
    <h2>Sign in through your campus account</h2><p class="muted">This module uses the shared User Management login.</p>
    <?php if (config('app.login_url')): ?><a class="button" href="<?= esc(config('app.login_url')) ?>">Go to sign in</a><?php else: ?><p class="notice">Your team must configure the shared login URL and session before using this mode.</p><?php endif ?>
  <?php endif ?>
  </section>
</div>
