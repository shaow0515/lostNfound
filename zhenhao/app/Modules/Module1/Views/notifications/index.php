<?php
/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Notification inbox for the signed-in user.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

$notifications = $pagination['items'] ?? [];
?>
<div class="page-head">
    <div>
        <span class="eyebrow">Inbox</span>
        <h2>Notifications</h2>
        <p class="text-muted">Updates about your ownership claims, decisions and collection appointments.</p>
    </div>
    <div class="page-actions">
        <?php if (($unreadCount ?? 0) > 0): ?>
            <form method="post" action="<?= e(url('/notifications/read-all')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-secondary">Mark all as read</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if (empty($notifications)): ?>
    <div class="card empty-state">
        <span class="empty-icon">◔</span>
        <h4>Your inbox is empty</h4>
        <p>You will be notified here when a claim is submitted, reviewed, approved or ready for collection.</p>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/found-items')) ?>">Browse found items</a>
    </div>
<?php else: ?>
    <div class="notification-list">
        <?php foreach ($notifications as $notification): ?>
            <article class="notification-item <?= $notification->is_read ? '' : 'unread' ?>">
                <span class="notification-dot <?= $notification->is_read ? 'dot-muted' : 'dot-teal' ?>"></span>
                <div class="notification-body">
                    <div class="flex between wrap gap-sm">
                        <strong><?= e($notification->title) ?></strong>
                        <span class="small text-muted"><?= e(format_datetime($notification->created_at)) ?></span>
                    </div>
                    <p class="small"><?= nl2br(e($notification->message)) ?></p>
                    <div class="notification-meta">
                        <span class="badge badge-grey"><?= e(ucwords(str_replace('_', ' ', (string) $notification->type))) ?></span>
                        <?php if ($notification->related_reference): ?>
                            <a class="link small mono" href="<?= e(url('/claims/' . $notification->related_reference)) ?>">
                                <?= e($notification->related_reference) ?>
                            </a>
                        <?php endif; ?>
                        <?php if (!$notification->is_read): ?>
                            <form method="post" action="<?= e(url('/notifications/' . $notification->id . '/read')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="link small">Mark as read</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php require BASE_PATH . '/app/Views/partials/pagination.php'; ?>
<?php endif; ?>
