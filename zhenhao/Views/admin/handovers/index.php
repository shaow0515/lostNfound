<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Handover history and audit register.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

$handovers = $pagination['items'] ?? [];
?>
<a class="tulfms-back-arrow" href="<?= e(\Shared\Settings::teamUrl('admin/dashboard')) ?>" aria-label="Back to Admin Dashboard"></a>
<div class="admin-stage" data-admin-stage>
<div class="page-head admin-stage-item" style="--stage-delay: 0ms;">
    <div>
        <span class="eyebrow">Administration</span>
        <h2>Handover history</h2>
        <p class="text-muted">Every item successfully returned to a claimant.</p>
    </div>
    <nav class="admin-flow-tabs" aria-label="Claim administration views">
        <a class="admin-flow-tab" href="<?= e(url('/admin/claims')) ?>" data-admin-transition>Claim queue</a>
        <a class="admin-flow-tab" href="<?= e(url('/admin/collections')) ?>" data-admin-transition>Collections</a>
        <a class="admin-flow-tab active" aria-current="page" href="<?= e(url('/admin/handovers')) ?>" data-admin-transition>Handover history</a>
    </nav>
</div>

<form method="get" action="<?= e(url('/admin/handovers')) ?>" class="filter-bar admin-glass-teal admin-stage-item" style="--stage-delay: 65ms;">
    <div class="filter-search">
        <label class="sr-only" for="q">Search handovers</label>
        <input class="input" type="search" id="q" name="q" value="<?= e($search) ?>"
               placeholder="Search recipient, ID number or remarks…">
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
    <?php if ($search !== ''): ?>
        <a class="link small" href="<?= e(url('/admin/handovers')) ?>" data-admin-transition>Clear</a>
    <?php endif; ?>
</form>

<?php if (empty($handovers)): ?>
    <div class="card admin-glass-teal empty-state admin-stage-item" style="--stage-delay: 130ms;">
        <span class="empty-icon empty-icon-teal">⇄</span>
        <h4>No handovers recorded</h4>
        <p><?= $search !== '' ? 'No records match your search.' : 'Handovers appear here once an item is collected.' ?></p>
        <?php if ($search !== ''): ?>
            <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/handovers')) ?>" data-admin-transition>Clear search</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="card admin-glass-teal admin-stage-item" style="--stage-delay: 130ms;">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Handed over</th>
                        <th>Claim</th>
                        <th>Item</th>
                        <th>Received by</th>
                        <th>ID number</th>
                        <th>Officer</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($handovers as $handover): ?>
                        <?php $handoverClaim = $handover->claim(); ?>
                        <tr>
                            <td class="small"><?= e(format_datetime($handover->handover_at)) ?></td>
                            <td class="mono">
                                <?php if ($handoverClaim): ?>
                                    <a class="link" href="<?= e(url('/admin/claims/' . $handoverClaim->claim_reference)) ?>" data-admin-transition>
                                        <?= e($handoverClaim->claim_reference) ?>
                                    </a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= e($handoverClaim?->item_name ?? '—') ?></td>
                            <td>
                                <strong class="small"><?= e($handover->received_by_name) ?></strong>
                                <?php if ($handover->remarks): ?>
                                    <div class="small text-muted"><?= e(truncate($handover->remarks, 70)) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= e($handover->received_by_id_number ?: '—') ?></td>
                            <td class="small"><?= e($handover->officer()?->name ?? '—') ?></td>
                            <td class="text-right">
                                <?php if ($handoverClaim): ?>
                                    <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/claims/' . $handoverClaim->claim_reference)) ?>" data-admin-transition>View claim</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php require BASE_PATH . '/Views/partials/pagination.php'; ?>
<?php endif; ?>
</div>
<script src="<?= e(asset('js/admin-workflow.js')) ?>" defer></script>
