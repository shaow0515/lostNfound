<?php
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Found item details and claim entry point.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
?>
<div class="breadcrumb">
    <a href="<?= e(url('/found-items')) ?>">Found items</a>
    <span>/</span>
    <span><?= e($item['itemName'] ?? 'Item') ?></span>
</div>

<div class="page-head">
    <div>
        <span class="eyebrow"><?= e($item['category'] ?? 'Found item') ?></span>
        <h2><?= e($item['itemName'] ?? 'Found item') ?></h2>
        <p class="text-muted">Registered found item details from the Module 3 local mirror.</p>
    </div>
    <div class="page-actions">
        <?php $status = $item['status'] ?? 'unclaimed'; require BASE_PATH . '/app/Views/partials/status-badge.php'; ?>
    </div>
</div>

<div class="grid grid-2-1">
    <section class="card">
        <div class="card-header"><h3>Item information</h3></div>
        <div class="card-body">
            <dl class="detail-list">
                <div><dt>Item name</dt><dd><?= e($item['itemName'] ?? '—') ?></dd></div>
                <div><dt>Category</dt><dd><?= e($item['category'] ?? '—') ?></dd></div>
                <div><dt>Found location</dt><dd><?= e($item['foundLocation'] ?? '—') ?></dd></div>
                <div><dt>Found date</dt><dd><?= e(format_date($item['foundDate'] ?? null)) ?></dd></div>
                <div><dt>Registered by</dt><dd><?= e($item['registeredBy'] ?? 'Module 3') ?></dd></div>
                <div><dt>Current status</dt><dd><?= e(status_label($status)) ?></dd></div>
            </dl>

            <h4 class="section-title">Description</h4>
            <p><?= nl2br(e($item['description'] ?? 'No description was provided.')) ?></p>
        </div>
    </section>

    <aside class="stack">
        <section class="card">
            <div class="card-header"><h3>Is this yours?</h3></div>
            <div class="card-body">
                <?php if ($existingClaim): ?>
                    <div class="callout callout-amber">
                        <strong>You already have an active claim</strong>
                        <p class="small">Reference <?= e($existingClaim->claim_reference) ?> is currently <?= e(status_label($existingClaim->status)) ?>.</p>
                    </div>
                    <a class="btn btn-primary btn-block" href="<?= e(url('/claims/' . $existingClaim->claim_reference)) ?>">View my claim</a>
                <?php elseif ($status === 'unclaimed'): ?>
                    <p class="small text-muted">Submit an ownership claim describing the item and attach evidence such as a receipt, photo, or serial number record.</p>
                    <a class="btn btn-primary btn-block" href="<?= e(url('/claims/create/' . (int) ($item['id'] ?? 0))) ?>">Submit ownership claim</a>
                <?php else: ?>
                    <div class="callout">
                        <strong>Not available for claims</strong>
                        <p class="small">This item is currently marked as <?= e(status_label($status)) ?>.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h3>What you will need</h3></div>
            <div class="card-body">
                <ul class="check-list">
                    <li>A detailed description of the item</li>
                    <li>Proof of ownership (receipt, photo, serial number)</li>
                    <li>A contact phone number</li>
                    <li>Up to 3 evidence files (JPG, PNG, WebP or PDF; 5 MB each)</li>
                </ul>
            </div>
        </section>
    </aside>
</div>
