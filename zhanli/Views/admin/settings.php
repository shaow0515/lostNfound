<?php
$regEnabled = ($settings['registration_enabled'] ?? '1') === '1';
$maintEnabled = ($settings['maintenance_enabled'] ?? '0') === '1';
?>
<a class="tulfms-back-arrow" href="<?= esc(url('admin/dashboard')) ?>" aria-label="Back to Admin Dashboard"></a>
<section class="admin-glass-page admin-glass-settings">
  <header class="admin-glass-head">
    <div>
      <span class="bento-kicker">Administration · TAR UMT TULFMS</span>
      <h1>System settings</h1>
      <p class="admin-glass-sub">Manage application metadata, student registration access, and campus-wide maintenance notices.</p>
    </div>
  </header>

  <nav class="admin-glass-nav" aria-label="Administration">
    <a href="<?= esc(url('admin/overview')) ?>">Dashboard Overview</a>
    <a href="<?= esc(url('admin/users')) ?>">User Management</a>
    <a href="<?= esc(url('admin/notifications')) ?>">Notification Monitoring</a>
    <a href="<?= esc(url('admin/activity')) ?>">System Activity Logs</a>
    <a class="active" aria-current="page" href="<?= esc(url('admin/settings')) ?>">System Settings</a>
  </nav>

  <div class="settings-glass-grid">
    <article class="glass-panel settings-info-card tint-gold-soft" data-glass-reveal>
      <div class="settings-card-head">
        <h2>Application information</h2>
        <span class="bento-tag">System</span>
      </div>
      <dl class="settings-meta-list">
        <div>
          <dt>Platform</dt>
          <dd>TULFMS · TAR UMT Lost and Found Management System</dd>
        </div>
        <div>
          <dt>Timezone</dt>
          <dd><span class="mono-id"><?= esc(config('app.timezone')) ?></span></dd>
        </div>
        <div>
          <dt>Student registration</dt>
          <dd>
            <span class="status-pill <?= $regEnabled ? 'pill-mint' : 'pill-rose' ?>">
              <i class="status-dot"></i><?= $regEnabled ? 'Enabled' : 'Disabled' ?>
            </span>
          </dd>
        </div>
        <div>
          <dt>Maintenance notice</dt>
          <dd>
            <span class="status-pill <?= $maintEnabled ? 'pill-gold' : 'pill-muted' ?>">
              <i class="status-dot"></i><?= $maintEnabled ? 'Active' : 'Disabled' ?>
            </span>
          </dd>
        </div>
      </dl>
    </article>

    <form class="glass-panel settings-form-card tint-bronze-soft" method="post" action="<?= esc(url('admin/settings')) ?>" data-glass-reveal>
      <?= csrf() ?>
      <div class="settings-card-head">
        <h2>Access and notices</h2>
        <span class="bento-tag">Configuration</span>
      </div>

      <div class="settings-form-row">
        <div class="glass-field">
          <label for="registration_enabled">Student registration</label>
          <select class="glass-select" id="registration_enabled" name="registration_enabled">
            <option value="1" <?= $regEnabled ? 'selected' : '' ?>>Enabled</option>
            <option value="0" <?= !$regEnabled ? 'selected' : '' ?>>Disabled</option>
          </select>
        </div>
        <div class="glass-field">
          <label for="maintenance_enabled">Maintenance notice</label>
          <select class="glass-select" id="maintenance_enabled" name="maintenance_enabled">
            <option value="0" <?= !$maintEnabled ? 'selected' : '' ?>>Disabled</option>
            <option value="1" <?= $maintEnabled ? 'selected' : '' ?>>Enabled</option>
          </select>
        </div>
      </div>

      <div class="glass-field">
        <label for="maintenance_text">Notice text</label>
        <textarea class="glass-textarea" id="maintenance_text" name="maintenance_text" rows="5" maxlength="1000" placeholder="Enter a campus-wide maintenance notice when enabled..."><?= esc($settings['maintenance_text']) ?></textarea>
        <p class="glass-field-hint">Plain text; required when the notice is enabled. Enabling or changing an active notice sends an in-app notification to all active Students and Administrators.</p>
      </div>

      <div class="settings-form-actions">
        <button class="glass-btn glass-btn-gold" type="submit">Save settings</button>
      </div>
    </form>
  </div>
</section>