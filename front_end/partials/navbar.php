<div class="tulfms-bg-layer" aria-hidden="true"></div>
<link rel="stylesheet" href="<?= $escape($sharedCssUrl) ?>">
<div class="tulfms-header-wrap">
  <div class="tulfms-top-strip">TAR UMT · Campus Lost &amp; Found Management System (TULFMS)</div>
  <header class="tulfms-navbar">
    <a class="tulfms-brand" href="<?= $escape($homeUrl) ?>">
      <span class="tulfms-brand-logo"><img src="<?= $escape($logoUrl) ?>" alt="TAR UMT Logo"></span>
      <span class="tulfms-brand-text">
        <span class="tulfms-brand-sub">TAR UMT</span>
        <span class="tulfms-brand-name">TULFMS</span>
      </span>
    </a>
    <nav class="tulfms-nav-links" aria-label="Module navigation">
      <?php foreach ($links as $key => $item): ?>
        <?php $attributes = match ($key) {
            'signin' => 'data-account-link hidden',
            'claims' => 'data-claims-nav hidden',
            'found' => 'data-admin-unclaimed-label="Unclaimed"',
            default => '',
        }; ?>
        <a <?= $attributes ?> class="<?= $active === $key ? 'tulfms-nav-btn active' : 'tulfms-nav-btn' ?>" href="<?= $escape($item['url']) ?>"><?= $escape($item['label']) ?></a>
      <?php endforeach; ?>
      <noscript>
        <a class="tulfms-nav-btn" href="<?= $escape($links['signin']['url']) ?>">Sign in</a>
      </noscript>
    </nav>
    <span class="tulfms-nav-cta"><?= $escape($pageName) ?></span>
  </header>
</div>
<script src="<?= $escape($bgJsUrl) ?>" defer></script>

<?php if ($active === 'lost'): ?>
<script src="<?= $escape($rootBase . '/front_end/js/lost-report-filter.js?v=1') ?>" defer></script>
<?php endif; ?>

<script src="<?= $escape($rootBase . '/front_end/js/account-nav.js?v=admin-unclaimed-nav') ?>" defer></script>
<script src="<?= $escape($rootBase . '/front_end/js/subpages-ui.js?v=lost-submit-once') ?>" defer></script>

<link rel="stylesheet" href="<?= $escape($publicBase . '/team/assets/unified-select.css?v=4') ?>">
<script src="<?= $escape($publicBase . '/team/assets/unified-select.js?v=5') ?>" defer></script>

<link rel="stylesheet" href="<?= $escape($publicBase . '/team/assets/inline-validation.css?v=1') ?>">
<script src="<?= $escape($publicBase . '/team/assets/inline-validation.js?v=password-field-wrap') ?>" defer></script>


<link rel="stylesheet" href="<?= $escape($publicBase . '/team/assets/photo-crop.css?v=2') ?>">
<script src="<?= $escape($publicBase . '/team/assets/photo-crop.js?v=photo-decode-state') ?>" defer></script>

<link rel="stylesheet" href="<?= $escape($publicBase . '/team/assets/upload-remove.css?v=1') ?>">
