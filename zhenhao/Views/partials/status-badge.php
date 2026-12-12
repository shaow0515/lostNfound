<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Status badge partial. Expects $status.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
?>
<span class="badge <?= e(status_badge_class($status ?? '')) ?>"><?= e(status_label($status ?? '')) ?></span>
