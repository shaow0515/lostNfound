<?php
declare(strict_types=1);

/**
 * Live MySQL checks for Notification Management.
 * This test always rolls back its outer transaction; it never changes users.
 */

require dirname(__DIR__) . '/bootstrap.php';

use App\Controllers\NotificationApiController;
use App\Core\HttpException;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\QueryException;

function check(bool $condition, string $message): void
{
    if (!$condition) { throw new RuntimeException($message); }
}

function expectsHttp(int $status, callable $callback, string $message): void
{
    try { $callback(); }
    catch (HttpException $error) {
        if ($error->status === $status) { return; }
        throw $error;
    }
    throw new RuntimeException($message);
}

$connection = DB::connection();
$pdo = $connection->getPdo();
$columns = $pdo->query('SHOW COLUMNS FROM notifications')->fetchAll(PDO::FETCH_ASSOC);
$indexes = $pdo->query('SHOW INDEX FROM notifications')->fetchAll(PDO::FETCH_ASSOC);
$foreignKeys = $pdo->query(
    "SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
       FROM information_schema.KEY_COLUMN_USAGE
      WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'notifications'
        AND REFERENCED_TABLE_NAME IS NOT NULL"
)->fetchAll(PDO::FETCH_ASSOC);

$columnNames = array_column($columns, 'Field');
sort($columnNames);
$expectedColumns = [
    'created_at', 'delivered_at', 'delivery_status', 'event_type', 'id', 'message',
    'read_at', 'reference_id', 'reference_type', 'source_event_id', 'source_module',
    'title', 'updated_at', 'user_id',
];
sort($expectedColumns);
check($columnNames === $expectedColumns, 'The live notifications columns do not match the migration.');

$indexNames = array_values(array_unique(array_column($indexes, 'Key_name')));
sort($indexNames);
$expectedIndexes = [
    'notifications_recipient_history', 'notifications_recipient_unread',
    'notifications_source_event_unique', 'PRIMARY',
];
sort($expectedIndexes);
check($indexNames === $expectedIndexes, 'The live notifications indexes do not match the migration.');
check(count($foreignKeys) === 1
    && $foreignKeys[0]['COLUMN_NAME'] === 'user_id'
    && $foreignKeys[0]['REFERENCED_TABLE_NAME'] === 'users'
    && $foreignKeys[0]['REFERENCED_COLUMN_NAME'] === 'user_id',
    'The live notifications foreign key does not match the migration.');

$recipient = User::query()->where('status', 'Active')->orderBy('user_id')->first();
check($recipient !== null, 'An existing active user is required for the notification database test.');
$otherUser = User::query()->where('status', 'Active')->where('user_id', '!=', $recipient->user_id)
    ->orderBy('user_id')->first();
$otherUserId = $otherUser?->user_id ?? 'notification-db-test-other';

$originalAuthorization = $_SERVER['HTTP_AUTHORIZATION'] ?? null;
$originalRedirectAuthorization = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
unset($_SERVER['HTTP_AUTHORIZATION'], $_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
expectsHttp(401, static function (): void {
    $method = new ReflectionMethod(NotificationApiController::class, 'sourceModule');
    $method->setAccessible(true);
    $method->invoke(new NotificationApiController());
}, 'An unauthenticated notification sender was accepted.');
if ($originalAuthorization !== null) { $_SERVER['HTTP_AUTHORIZATION'] = $originalAuthorization; }
if ($originalRedirectAuthorization !== null) { $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] = $originalRedirectAuthorization; }

$service = new NotificationService();
$run = bin2hex(random_bytes(12));
$sourceModule = 'notification_db_test';
$makePayload = static function (string $suffix) use ($recipient, $run): array {
    return [
        'request_id' => 'notification-db-' . $suffix,
        'user_id' => $recipient->user_id,
        'source_event_id' => 'database-test:' . $run . ':' . $suffix,
        'event_type' => 'notification.database_test',
        'title' => 'Temporary notification test',
        'message' => 'Created inside a transaction that is rolled back.',
        'reference_type' => 'notification_test',
        'reference_id' => $run . '-' . $suffix,
    ];
};

$connection->beginTransaction();
try {
    $firstPayload = $makePayload('one');
    [$first, $created] = $service->create($firstPayload, $sourceModule);
    check($created, 'Expected the first notification to be created.');
    check($service->unreadCount($recipient->user_id) >= 1, 'Unread count did not include the new notification.');

    $history = $service->paginated($recipient->user_id, ['page' => 1, 'limit' => 100, 'filter' => 'all']);
    check(in_array($first->id, array_column($history['data'], 'notificationId'), true),
        'The recipient could not retrieve the created notification.');

    [$duplicate, $duplicateCreated] = $service->create($firstPayload, $sourceModule);
    check(!$duplicateCreated && $duplicate->id === $first->id,
        'Service-level duplicate source-event prevention failed.');
    try {
        Notification::create([
            'user_id' => $recipient->user_id, 'source_module' => $sourceModule,
            'source_event_id' => $firstPayload['source_event_id'], 'event_type' => $firstPayload['event_type'],
            'title' => $firstPayload['title'], 'message' => $firstPayload['message'],
            'delivery_status' => 'Delivered', 'delivered_at' => date('Y-m-d H:i:s'),
        ]);
        throw new RuntimeException('Database unique source-event constraint was not enforced.');
    } catch (QueryException) {
        // Expected: the database rejects the duplicate.
    }

    $marked = $service->markRead($recipient->user_id, $first->id);
    check($marked->read_at !== null, 'Mark-one-as-read did not set read_at.');
    expectsHttp(404, static fn (): Notification => $service->markRead($otherUserId, $first->id),
        'A different recipient could mark this notification as read.');

    $secondPayload = $makePayload('two');
    [$second, $secondCreated] = $service->create($secondPayload, $sourceModule);
    check($secondCreated, 'Expected the second notification to be created.');
    check($service->markAllRead($recipient->user_id) >= 1, 'Mark-all-as-read did not update an unread notification.');
    check(Notification::query()->whereKey($second->id)->value('read_at') !== null,
        'Mark-all-as-read did not set read_at on the second notification.');

    $invalidPayload = $makePayload('invalid-recipient');
    $invalidPayload['user_id'] = 'notification-db-test-missing';
    expectsHttp(404, static fn (): array => $service->create($invalidPayload, $sourceModule),
        'An invalid notification recipient was accepted.');

    echo "Notification database checks passed; all test writes will be rolled back.\n";
} finally {
    $connection->rollBack();
}
