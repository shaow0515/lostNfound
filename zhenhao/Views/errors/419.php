<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * 419 — session expired or CSRF token mismatch.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
?>
<div class="error-hint">
    <p class="small text-muted">For your security, forms expire after a period of inactivity. Sign in again and resubmit the form.</p>
    <div class="error-actions">
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/login')) ?>">Sign in again</a>
    </div>
</div>
