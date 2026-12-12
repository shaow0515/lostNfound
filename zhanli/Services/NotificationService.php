<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\QueryException;

class NotificationService
{
    public function create(array $data, string $sourceModule): array
    {
        try {
            return DB::connection()->transaction(fn (): array => $this->createInTransaction($data, $sourceModule));
        } catch (QueryException $error) {
            $existing = Notification::where('source_module', $sourceModule)
                ->where('source_event_id', $data['source_event_id'])->first();
            if ($existing) { return [$existing, false]; }
            throw $error;
        }
    }

    /** Caller owns the transaction; failures must abort the whole operation. */
    public function createInTransaction(array $data, string $sourceModule): array
    {
        if (DB::connection()->transactionLevel() < 1) { throw new \LogicException('A transaction is required.'); }
        $recipient = User::where('user_id', $data['user_id'])->lockForUpdate()->first();
        if (!$recipient || !$recipient->isActive()) { throw new HttpException(404, 'Active notification recipient not found.'); }
        $existing = Notification::where('source_module', $sourceModule)->where('source_event_id', $data['source_event_id'])->first();
        if ($existing) { return [$existing, false]; }
        $notification = Notification::create([
            'user_id' => $recipient->user_id, 'source_module' => $sourceModule,
            'source_event_id' => $data['source_event_id'], 'event_type' => $data['event_type'],
            'title' => $data['title'], 'message' => $data['message'],
            'reference_type' => $data['reference_type'], 'reference_id' => $data['reference_id'],
            'delivery_status' => 'Delivered', 'delivered_at' => date('Y-m-d H:i:s'),
        ]);
        return [$notification, true];
    }

    public function broadcast(array $data, string $source, ?string $occurrence, bool $legacy): array
    {
        return DB::connection()->transaction(function () use ($data, $source, $occurrence, $legacy): array {
            $recipients = User::query()->where('status', 'Active')
                ->whereIn('role', ['Student', 'Administrator'])
                ->orderBy('user_id')->lockForUpdate()->pluck('user_id');
            $counts = ['created' => 0, 'duplicates' => 0];
            foreach ($recipients as $recipient) {
                $eventId = hash('sha256', $data['source_event_id'] . ':' . $recipient);
                // Retries of previously targeted events should preserve the old row and its read state.
                $priorId = $legacy ? $data['source_event_id'] : ($occurrence === null ? null : hash(
                    'sha256',
                    implode("\n", [$data['event_type'], $data['reference_type'], $data['reference_id'], $occurrence, $recipient]),
                ));
                if ($priorId !== null && Notification::where('source_module', $source)
                    ->where('source_event_id', $priorId)->where('user_id', $recipient)->exists()) {
                    $counts['duplicates']++;
                    continue;
                }
                [, $created] = $this->createInTransaction(array_replace($data, [
                    'user_id' => $recipient,
                    'source_event_id' => $eventId,
                ]), $source);
                $counts[$created ? 'created' : 'duplicates']++;
            }
            return $counts;
        }, 3);
    }

    public function notifyReportOwner(array $data, string $source): array
    {
        return DB::connection()->transaction(function () use ($data, $source): array {
            $owner = \App\Controllers\LostApiController::activeReportOwner((string) $data['reference_id']);
            if ($owner === null) {
                return ['created' => 0, 'duplicates' => 0];
            }
            [, $created] = $this->createInTransaction(array_replace($data, ['user_id' => $owner]), $source);
            return ['created' => $created ? 1 : 0, 'duplicates' => $created ? 0 : 1];
        }, 3);
    }

    public function paginated(string $userId, array $filters): array
    {
        $query = Notification::where('user_id', $userId);
        if ($filters['filter'] === 'unread') { $query->whereNull('read_at'); }
        if ($filters['filter'] === 'read') { $query->whereNotNull('read_at'); }
        $total = (clone $query)->count();
        $records = $query->orderByDesc('created_at')->orderByDesc('id')
            ->skip(($filters['page'] - 1) * $filters['limit'])->take($filters['limit'])->get();
        return [
            'data' => $records->map(fn (Notification $notification) => $notification->publicData())->all(),
            'pagination' => [
                'page' => $filters['page'], 'limit' => $filters['limit'], 'total' => $total,
                'pages' => (int) ceil($total / $filters['limit']),
            ],
        ];
    }

    public function unreadCount(string $userId): int
    {
        return Notification::where('user_id', $userId)->whereNull('read_at')->count();
    }

    public function markRead(string $userId, int $notificationId): Notification
    {
        $notification = Notification::where('user_id', $userId)->find($notificationId);
        if (!$notification) { throw new HttpException(404, 'Notification not found.'); }
        if ($notification->read_at === null) {
            $notification->read_at = date('Y-m-d H:i:s');
            $notification->save();
        }
        return $notification;
    }

    public function markAllRead(string $userId): int
    {
        return Notification::where('user_id', $userId)->whereNull('read_at')
            ->update(['read_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
    }
}
