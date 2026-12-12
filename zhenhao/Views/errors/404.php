<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * 404 — page not found.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
?>
<div class="error-hint">
    <p class="small text-muted">The page may have moved, or the link may be incomplete. Check the address and try again.</p>
    <div class="error-actions">
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/found-items')) ?>">Found item directory</a>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/claims')) ?>">My claims</a>
    </div>
</div>
