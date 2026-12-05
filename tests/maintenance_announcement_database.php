<?php
declare(strict_types=1);
// Dedicated connection only; never read bootstrap.php or config/local.php.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$database = getenv('TULFMS_TEST_DB_NAME');
if (!is_string($database) || strtolower($database) === 'tulfms' || str_starts_with(strtolower($database), 'simts_') || $database !== 'tulfms_announcement_test') {
    fwrite(STDERR, "Refusing: TULFMS_TEST_DB_NAME must be exactly tulfms_announcement_test.\n"); exit(1);
}
$host = getenv('TULFMS_TEST_DB_HOST');
$port = getenv('TULFMS_TEST_DB_PORT');
$username = getenv('TULFMS_TEST_DB_USER');
$password = getenv('TULFMS_TEST_DB_PASSWORD');
if ($host !== '127.0.0.1' || !is_string($port) || !ctype_digit($port) || (int) $port < 1 || (int) $port > 65535 || !is_string($username) || $username === '' || !is_string($password)) {
    fwrite(STDERR, "Refusing: set explicit test-only host (127.0.0.1), port, user and password environment variables.\n"); exit(1);
}
require dirname(__DIR__) . '/vendor/autoload.php';
date_default_timezone_set('Asia/Kuala_Lumpur');
use App\Models\Notification;
use App\Models\User;
use App\Services\SystemSettingsService;
use Illuminate\Database\Capsule\Manager as DB;

$capsule = new DB();
$capsule->addConnection(['driver' => 'mysql', 'host' => $host, 'port' => (int) $port, 'database' => $database, 'username' => $username, 'password' => $password, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '']);
$capsule->setAsGlobal();
$capsule->bootEloquent();
$db = DB::connection();
try {
    $connected = $db->selectOne('SELECT DATABASE() AS db_name')->db_name ?? null;
    if ($connected !== 'tulfms_announcement_test' || strtolower((string) $connected) === 'tulfms' || str_starts_with(strtolower((string) $connected), 'simts_')) { throw new RuntimeException('Unexpected connected database.'); }
    $tables = $db->select("SELECT TABLE_NAME, TABLE_TYPE, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('users', 'notifications', 'activity_logs', 'system_settings')");
    if (count($tables) !== 4) { throw new RuntimeException('Required test tables are missing.'); }
    foreach ($tables as $table) { if ($table->TABLE_TYPE !== 'BASE TABLE' || strtoupper((string) $table->ENGINE) !== 'INNODB') { throw new RuntimeException('Test tables must be InnoDB base tables.'); } }
    $triggers = $db->selectOne('SELECT COUNT(*) AS total FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()');
    if ((int) $triggers->total !== 0) { throw new RuntimeException('Test database must have no triggers.'); }
    $crossSchema = $db->selectOne('SELECT COUNT(*) AS total FROM information_schema.KEY_COLUMN_USAGE WHERE REFERENCED_TABLE_SCHEMA IS NOT NULL AND ((TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_SCHEMA <> DATABASE()) OR (REFERENCED_TABLE_SCHEMA = DATABASE() AND TABLE_SCHEMA <> DATABASE()))');
    if ((int) $crossSchema->total !== 0) { throw new RuntimeException('Cross-database foreign keys are not allowed.'); }
} catch (Throwable $error) {
    fwrite(STDERR, "Refusing: test database safety verification failed. Check the isolated test connection and schema.\n"); exit(1);
}
$prefix = 'at_' . bin2hex(random_bytes(6));
$service = new SystemSettingsService();
$ids = [];
function assertAnnouncement(bool $condition, string $message): void { if (!$condition) { throw new RuntimeException($message); } }
$db->beginTransaction();
try {
    // The announcement service broadcasts to every eligible account, so a
    // disposable database must not contain any pre-existing users at all.
    if (User::query()->lockForUpdate()->exists()) { throw new RuntimeException('The isolated test users table must be empty.'); }
    foreach ([['Student', 'Active'], ['Administrator', 'Active'], ['Student', 'Suspended'], ['Company Representative', 'Active']] as $i => [$role, $status]) {
        $id = $prefix . '_' . $i;
        $ids[] = $id;
        User::create(['user_id' => $id, 'full_name' => 'Test', 'email' => $id . '@example.invalid', 'password_hash' => 'unused', 'role' => $role, 'status' => $status]);
    }
    $before = $service->get(true);
    $disabled = ['registration_enabled' => $before['registration_enabled'], 'maintenance_enabled' => '0', 'maintenance_text' => 'Temporary test'];
    $service->update($disabled, $ids[1]);
    $enabled = $disabled; $enabled['maintenance_enabled'] = '1';
    $service->update($enabled, $ids[1]);
    $query = static fn () => Notification::where('source_module', 'system_announcement')->whereIn('user_id', $ids);
    assertAnnouncement($query()->count() === 2, 'Eligible recipients did not receive exactly one.');
    assertAnnouncement($query()->whereIn('user_id', [$ids[2], $ids[3]])->count() === 0, 'Ineligible recipient received a notification.');
    foreach ($query()->get() as $item) { assertAnnouncement(!str_contains($item->source_event_id, $item->user_id), 'Event identifier exposes a recipient.'); }
    $service->update($enabled, $ids[1]);
    $registration = $enabled; $registration['registration_enabled'] = $enabled['registration_enabled'] === '1' ? '0' : '1';
    $service->update($registration, $ids[1]);
    assertAnnouncement($query()->count() === 2, 'Unchanged announcement was duplicated.');
    $edited = $registration; $edited['maintenance_text'] = 'Updated temporary test';
    $service->update($edited, $ids[1]);
    assertAnnouncement($query()->count() === 4, 'Edited notice was not sent.');
    $edited['maintenance_enabled'] = '0'; $service->update($edited, $ids[1]);
    assertAnnouncement($query()->count() === 4, 'Disabling changed notification history.');
    $edited['maintenance_enabled'] = '1'; $service->update($edited, $ids[1]);
    assertAnnouncement($query()->count() === 6, 'Re-enabled notice was not sent.');
    assertAnnouncement((new App\Services\NotificationService())->paginated($ids[2], ['page' => 1, 'limit' => 20, 'filter' => 'all'])['pagination']['total'] === 0, 'Recipient isolation failed.');
} finally { $db->rollBack(); }
if (User::query()->whereIn('user_id', $ids)->exists() || Notification::query()->whereIn('user_id', $ids)->exists()) { throw new RuntimeException('Rollback verification failed.'); }
echo "Maintenance announcement database checks passed; test writes were rolled back.\n";
