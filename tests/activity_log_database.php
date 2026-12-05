<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';
use App\Services\ActivityLogService;
use Illuminate\Database\Capsule\Manager as DB;
$db = DB::connection();
$actor = 'audit_test_' . bin2hex(random_bytes(8));
$service = new ActivityLogService();
$db->beginTransaction();
try {
    foreach (ActivityLogService::ACTIONS as $action => $description) { $service->record($actor, $action, $actor); }
    $rows = $db->table('activity_logs')->where('actor_user_id', $actor)->get();
    if ($rows->count() !== count(ActivityLogService::ACTIONS)) { throw new RuntimeException('Event count mismatch.'); }
    foreach ($rows as $row) {
        if ($row->target_id !== $actor || $row->target_type !== 'user' || $row->description !== ActivityLogService::ACTIONS[$row->action_type]) { throw new RuntimeException('Audit attribution or description mismatch.'); }
    }
    $result = $service->results($service->validate(['action' => 'user.login', 'search' => $actor]));
    if ($result['total'] !== 1 || $result['records']->count() !== 1) { throw new RuntimeException('Audit filters failed.'); }
    echo "Activity log database checks passed; test writes will be rolled back.\n";
} finally { $db->rollBack(); }
