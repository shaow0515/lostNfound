<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/shared/load.php';
require dirname(__DIR__) . '/shared/NotificationPublisher.php';
require dirname(__DIR__) . '/shaowei/Support/http.php';

use App\Integration\MySqlFoundItemRepository;
use App\Integrations\LostItemApiClient;
use App\Services\FoundItemNotifications;
use Illuminate\Database\Capsule\Manager;
use Shared\Database;
use Shared\Settings;

if (!in_array('--run', $argv, true) || !Settings::enabled()) {
    fwrite(STDERR, "Usage: php scripts/scan_notification_events.php --run (shared integration required)\n");
    exit(2);
}

try {
    date_default_timezone_set('Asia/Kuala_Lumpur');
    $database = new Manager();
    $database->addConnection(Database::config('claims'), 'shared_claims');
    $database->bootEloquent();
    $database->setAsGlobal();
    $reports = null;
    try {
        $reports = (new LostItemApiClient())->getReports();
    } catch (Throwable) {
        fwrite(STDERR, "Lost report lookup failed. Checking overdue items only.\n");
    }

    $failed = 0;
    $checked = 0;
    foreach ((new MySqlFoundItemRepository())->all() as $item) {
        if ($item['status'] !== 'available') {
            continue;
        }
        $checked++;
        $overdueOk = FoundItemNotifications::checkOverdue($item);
        $matchingOk = $reports === null || FoundItemNotifications::checkMatches($item, $reports);
        if (!$overdueOk || !$matchingOk) {
            $failed++;
        }
    }
    echo "Available items checked: $checked. Items with failed delivery: $failed.\n";
    exit($failed === 0 && $reports !== null ? 0 : 1);
} catch (Throwable) {
    fwrite(STDERR, "Notification scan could not complete. Check configuration and service availability.\n");
    exit(1);
}
