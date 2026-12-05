<?php
declare(strict_types=1);
// Dedicated disposable test database only; no application configuration is loaded.
if (PHP_SAPI !== 'cli' || getenv('TULFMS_RESET_TEST_DB') !== 'tulfms_password_reset_test' || getenv('TULFMS_RESET_TEST_HOST') !== '127.0.0.1') { fwrite(STDERR, "Refusing: explicit isolated reset-test database required.\n"); exit(1); }
$username = getenv('TULFMS_RESET_TEST_USER'); $password = getenv('TULFMS_RESET_TEST_PASSWORD'); $port = getenv('TULFMS_RESET_TEST_PORT');
if (!is_string($username) || $username === '' || !is_string($password) || !is_string($port) || !ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) { fwrite(STDERR, "Refusing: explicit test credentials required.\n"); exit(1); }
require dirname(__DIR__) . '/vendor/autoload.php';
date_default_timezone_set('Asia/Kuala_Lumpur');
$capsule = new Illuminate\Database\Capsule\Manager();
$capsule->addConnection(['driver'=>'mysql','host'=>'127.0.0.1','port'=>(int)$port,'database'=>'tulfms_password_reset_test','username'=>$username,'password'=>$password,'charset'=>'utf8mb4','collation'=>'utf8mb4_unicode_ci','prefix'=>'']);
$capsule->setAsGlobal(); $capsule->bootEloquent();
$db = Illuminate\Database\Capsule\Manager::connection();
if (($db->selectOne('SELECT DATABASE() AS name')->name ?? null) !== 'tulfms_password_reset_test') { throw new RuntimeException('Wrong database.'); }
$tables = $db->select("SELECT TABLE_TYPE, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','password_reset_tokens','password_reset_throttles','activity_logs')");
if (count($tables) !== 4) { throw new RuntimeException('Required test tables missing.'); }
foreach ($tables as $table) { if ($table->TABLE_TYPE !== 'BASE TABLE' || strtoupper((string)$table->ENGINE) !== 'INNODB') { throw new RuntimeException('Test tables must be InnoDB base tables.'); } }
if ((int)$db->selectOne('SELECT COUNT(*) AS n FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()')->n !== 0) { throw new RuntimeException('Triggers are not permitted.'); }
$cross = $db->selectOne('SELECT COUNT(*) AS n FROM information_schema.KEY_COLUMN_USAGE WHERE REFERENCED_TABLE_SCHEMA IS NOT NULL AND ((TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_SCHEMA<>DATABASE()) OR (REFERENCED_TABLE_SCHEMA=DATABASE() AND TABLE_SCHEMA<>DATABASE()))');
if ((int)$cross->n !== 0) { throw new RuntimeException('Cross-database foreign keys are not permitted.'); }
$db->beginTransaction();
try {
    if (App\Models\User::query()->lockForUpdate()->exists()) { throw new RuntimeException('Test database must have no users.'); }
    $id = 'reset_' . bin2hex(random_bytes(6)); $email = $id . '@example.invalid'; $registeredEmail = strtoupper($id) . '@Example.invalid';
    $user = App\Models\User::create(['user_id'=>$id,'full_name'=>'Test User','email'=>$registeredEmail,'password_hash'=>password_hash('initial-password-test', PASSWORD_DEFAULT),'role'=>'Student','status'=>'Active']);
    $service = new App\Services\PasswordResetService(); $capture = new App\Services\LocalPasswordResetCapture();
    $service->request($email, '127.0.0.1', str_repeat('s', 40), [$capture, 'capture']);
    $messages = $capture->messages();
    if (count($messages) !== 1) { throw new RuntimeException('Token not issued.'); }
    if ($messages[0]['email'] !== $registeredEmail) { throw new RuntimeException('Reset delivery did not use the registered email address.'); }
    $token = $messages[0]['token'];
    try {
        $service->request($email, '127.0.0.1', str_repeat('s', 40), static function (): void { throw new RuntimeException('Delivery failed.'); });
        throw new RuntimeException('Delivery failure was ignored.');
    } catch (RuntimeException $error) { if ($error->getMessage() !== 'Delivery failed.') { throw $error; } }
    if (!$db->table('password_reset_tokens')->where('token_hash', hash('sha256', $token))->whereNull('used_at')->exists()) { throw new RuntimeException('Delivery failure invalidated the previous token.'); }
    if (!$service->redeem($token, password_hash('replacement-password-test', PASSWORD_DEFAULT))) { throw new RuntimeException('Valid reset rejected.'); }
    if ($service->redeem($token, password_hash('another-password-test', PASSWORD_DEFAULT))) { throw new RuntimeException('Reused token accepted.'); }
    if (!password_verify('replacement-password-test', $user->fresh()->getRawOriginal('password_hash'))) { throw new RuntimeException('Password hash mismatch.'); }
    $service->request($email, '127.0.0.1', str_repeat('s', 40), [$capture, 'capture']);
    $expired = $capture->messages()[1]['token'];
    $db->table('password_reset_tokens')->where('token_hash', hash('sha256', $expired))->update(['expires_at' => date('Y-m-d H:i:s', time() - 1)]);
    if ($service->redeem($expired, password_hash('another-password-test', PASSWORD_DEFAULT))) { throw new RuntimeException('Expired token accepted.'); }
    for ($i = 0; $i < 5; $i++) { $service->request($email, '127.0.0.1', str_repeat('s', 40), [$capture, 'capture']); }
    if (count($capture->messages()) !== 4) { throw new RuntimeException('Rate limit did not reject excess requests.'); }
    $service->request('missing@example.invalid', '127.0.0.2', str_repeat('s', 40), [$capture, 'capture']);
    if (count($capture->messages()) !== 4) { throw new RuntimeException('Unknown account issued a token.'); }
} finally { $db->rollBack(); }
echo "Password reset database checks passed; test writes rolled back.\n";
