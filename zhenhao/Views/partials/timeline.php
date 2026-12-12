<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Claim status timeline partial. Expects $history.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
?>
<?php if (empty($history)): ?>
    <p class="text-muted small">No status history is available yet.</p>
<?php else: ?>
    <ol class="timeline">
        <?php foreach ($history as $entry): ?>
            <li class="timeline-item">
                <span class="timeline-dot"></span>
                <div class="timeline-content">
                    <div class="flex between wrap gap-sm">
                        <strong><?= e(status_label($entry->to_status)) ?></strong>
                        <span class="small text-muted"><?= e(format_datetime($entry->created_at)) ?></span>
                    </div>
                    <?php if (!empty($entry->remarks)): ?>
                        <p class="small"><?= nl2br(e($entry->remarks)) ?></p>
                    <?php endif; ?>
                    <span class="small text-muted">By <?= e($entry->changedBy()?->name ?? 'System') ?></span>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>
