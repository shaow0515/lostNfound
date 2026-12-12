<?php
// Module owner: Liew Zheng Hao.
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Claim progress tracker partial. Expects $claim.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

$status = (string) $claim->status;
$steps = [
    ['submitted', 'Submitted'],
    ['under_review', 'Under Review'],
    ['approved', 'Approved'],
    ['collection_arranged', 'Collection'],
    ['handed_over', 'Handed Over'],
];
$current = match ($status) {
    'submitted' => 0,
    'under_review' => 1,
    'approved' => 2,
    'collection_arranged' => 3,
    'handed_over' => 4,
    default => -1,
};
?>
<?php if ($status === 'rejected'): ?>
    <div class="alert alert-error">
        <span><strong><?= e($claim->statusLabel()) ?>.</strong> <?= e($claim->decision_remarks ?? 'The administrator did not approve this claim.') ?></span>
    </div>
<?php else: ?>
    <ol class="progress-steps" aria-label="Claim progress">
        <?php foreach ($steps as $index => [$key, $label]): ?>
            <?php
            $class = 'step';
            if ($index < $current || $status === 'handed_over') {
                $class .= ' done';
            } elseif ($index === $current) {
                $class .= ' current';
            }
            ?>
            <li class="<?= e($class) ?>">
                <span class="step-dot"><?= $index < $current || $status === 'handed_over' ? '✓' : $index + 1 ?></span>
                <span class="step-label"><?= e($label) ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>
