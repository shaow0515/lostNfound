<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * 429 — too many requests.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
?>
<div class="error-hint">
    <p class="small text-muted">Too many attempts were made in a short period. Wait a few minutes before trying again.</p>
    <div class="error-actions">
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/login')) ?>">Return to sign in</a>
    </div>
</div>
