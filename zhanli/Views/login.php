<div class="tulfms-signin-split">
  <div>
    <h1 class="tulfms-signin-h1">Welcome back<br>to TULFMS.</h1>
    <p class="tulfms-signin-sub">Your portal for lost and found items at TAR UMT.</p>
  </div>

  <section class="tulfms-signin-card tulfms-account-card tulfms-login-card" aria-label="Sign In">
    <div class="tulfms-signin-brand tulfms-account-brand">
      <img src="../../front_end/images/tarumt-logo.png" alt="" width="48" height="48">
      <span>TAR<span class="tulfms-account-brand-umt">UMT</span></span>
    </div>

    <nav class="tulfms-signin-tabs" aria-label="Account">
      <a class="tulfms-signin-tab active" href="<?= esc(url('login')) ?>" aria-current="page">Sign In</a>
      <a class="tulfms-signin-tab" href="<?= esc(url('register')) ?>">Register</a>
    </nav>

    <?php if (!empty($errors['login'])): ?>
      <div class="error-summary" style="background:rgba(220,38,38,0.22);border:1px solid rgba(248,113,113,0.45);color:#fecaca;border-radius:9px;padding:10px 12px;margin-bottom:12px;font-size:13px;"><?= esc($errors['login']) ?></div>
    <?php endif ?>

    <form action="<?= esc(url('login')) ?>" method="post">
      <?= csrf() ?>
      <label for="identifier">Email or Username</label>
      <input id="identifier" name="identifier" value="<?= esc($identifier) ?>" autocomplete="username"
        placeholder="example@student.tarc.edu.my" title="You can also sign in with your User ID" required>

      <label for="password">Password</label>
      <input id="password" type="password" name="password" autocomplete="current-password"
        placeholder="••••••••" required>

      <label for="signin_role_view">Account Type <span class="account-type-guide">Click to switch</span></label>
      <button type="button" id="signin_role_view" class="account-type-button"
        aria-label="Account Type" aria-pressed="false" aria-describedby="account-type-value">
        <span id="account-type-value">Student</span>
      </button>

      <button class="tulfms-btn-gold" type="submit">Sign In</button>
    </form>

    <p class="tulfms-account-recovery">
      <a href="<?= esc(url('forgot-password')) ?>">Forgot password?</a>
    </p>

    <?php if (config('app.demo_mode')): ?>
      <details style="margin-top:14px;border-top:1px solid rgba(255,255,255,0.16);padding-top:12px;">
        <summary style="cursor:pointer;font-size:12.5px;color:#f6e1ad;">Use a local demo account</summary>
        <form action="<?= esc(url('login')) ?>" method="post" style="margin-top:10px;">
          <?= csrf() ?>
          <label for="demo_user_id">Demo account</label>
          <select id="demo_user_id" name="demo_user_id">
            <option value="DEMO001">Demo Student A · DEMO001</option>
            <option value="DEMO002">Demo Student B · DEMO002</option>
          </select>
          <button class="tulfms-btn-gold" type="submit" style="margin-top:10px;">Enter demo</button>
        </form>
      </details>
    <?php endif ?>
  </section>
</div>
