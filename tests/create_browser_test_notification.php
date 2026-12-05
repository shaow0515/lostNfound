<?php
declare(strict_types=1);

/**
 * Creates the one retained notification used for the browser smoke test.
 * Run locally with Laragon PHP; this script never deletes notification data.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\HttpException;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;

const TEST_SOURCE_MODULE = 'test';
const TEST_SOURCE_EVENT_ID = 'browser-test-001';

try {
    $existing = Notification::query()
        ->where('source_module', TEST_SOURCE_MODULE)
        ->where('source_event_id', TEST_SOURCE_EVENT_ID)
        ->first();
    if ($existing) {
        echo "Browser test notification already exists; nothing was created.\n";
        exit(0);
    }

    // Refuse to guess when the development database has multiple Administrators.
    $administrators = User::query()
        ->where('role', 'Administrator')
        ->where('status', 'Active')
        ->orderBy('user_id')
        ->take(2)
        ->get(['user_id']);
    if ($administrators->count() !== 1) {
        fwrite(STDERR, "Error: exactly one active Administrator account is required for this test. No notification was created.\n");
        exit(1);
    }

    [$notification, $created] = (new NotificationService())->create([
        'request_id' => 'browser-test-001',
        'user_id' => $administrators->first()->user_id,
        'source_event_id' => TEST_SOURCE_EVENT_ID,
        'event_type' => 'test_notification',
        'title' => 'Notification System Test',
        'message' => 'This is a temporary test notification.',
        'reference_type' => null,
        'reference_id' => null,
    ], TEST_SOURCE_MODULE);

    if (!$created) {
        echo "Browser test notification already exists; nothing was created.\n";
        exit(0);
    }

    echo "Browser test notification created successfully. It has been left in the database for browser testing.\n";
} catch (HttpException $error) {
    fwrite(STDERR, "Error: the test notification could not be created. " . $error->getMessage() . "\n");
    exit(1);
} catch (Throwable) {
    // Do not emit connection details, credentials, or stack traces in the terminal.
    fwrite(STDERR, "Error: the test notification could not be created. Check the local database connection and application log.\n");
    exit(1);
}
