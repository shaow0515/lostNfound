<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);
namespace App\Services;

use App\Models\User;
use Illuminate\Database\Capsule\Manager as DB;

class MaintenanceAnnouncementService
{
    public function send(): void
    {
        if (DB::connection()->transactionLevel() < 1) { throw new \LogicException('A transaction is required.'); }
        $announcementId = bin2hex(random_bytes(16));
        $secret = random_bytes(32);
        $recipients = User::query()->where('status', 'Active')->whereIn('role', ['Student', 'Administrator'])
            ->orderBy('user_id')->lockForUpdate()->get(['user_id']);
        $validator = new NotificationValidator();
        $notifications = new NotificationService();
        foreach ($recipients as $recipient) {
            $eventId = $announcementId . ':' . hash_hmac('sha256', $recipient->user_id, $secret);
            $data = $validator->create([
                'requestID' => $announcementId, 'recipientUserId' => $recipient->user_id,
                'sourceEventId' => $eventId, 'eventType' => 'maintenance.announcement',
                'title' => 'Maintenance notice',
                'message' => 'A maintenance notice was published or updated.',
                'referenceType' => 'maintenance_announcement', 'referenceId' => $announcementId,
            ]);
            [, $created] = $notifications->createInTransaction($data, 'system_announcement');
            if (!$created) { throw new \RuntimeException('Duplicate announcement event.'); }
        }
    }
}
