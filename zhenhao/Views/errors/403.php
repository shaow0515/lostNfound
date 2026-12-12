<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * 403 — access denied.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
?>
<div class="error-hint">
    <p class="small text-muted">This area is restricted to the account or role that owns the record. If you believe you should have access, contact the lost-and-found administrator.</p>
    <div class="error-actions">
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/found-items')) ?>">Browse found items</a>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/claims')) ?>">My claims</a>
    </div>
</div>
