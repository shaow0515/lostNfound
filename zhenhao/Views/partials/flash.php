<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Flash message partial.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

$flashSuccess = flash('success');
$flashError = flash('error');
$flashInfo = flash('info');
?>
<?php if ($flashSuccess): ?>
    <div class="alert alert-success" role="status" data-flash>
        <span><?= e($flashSuccess) ?></span>
        <button type="button" class="alert-close" data-dismiss aria-label="Dismiss">×</button>
    </div>
<?php endif; ?>
<?php if ($flashError): ?>
    <div class="alert alert-error" role="alert" data-flash>
        <span><?= e($flashError) ?></span>
        <button type="button" class="alert-close" data-dismiss aria-label="Dismiss">×</button>
    </div>
<?php endif; ?>
<?php if ($flashInfo): ?>
    <div class="alert alert-info" role="status" data-flash>
        <span><?= e($flashInfo) ?></span>
        <button type="button" class="alert-close" data-dismiss aria-label="Dismiss">×</button>
    </div>
<?php endif; ?>
