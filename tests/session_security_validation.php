<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/helpers.php';
require dirname(__DIR__) . '/app/Services/UserValidator.php';

foreach ([[1, 1, true], ['3', 3, true], ['2', '3', false], [null, 1, false], ['01', 1, false], [1, null, false]] as [$session, $current, $expected]) {
    if (sessionVersionMatches($session, $current) !== $expected) { throw new RuntimeException('Session version comparison failed.'); }
}
$handler = new class implements SessionHandlerInterface {
    private array $sessions = [];
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string { return $this->sessions[$id] ?? ''; }
    public function write(string $id, string $data): bool { $this->sessions[$id] = $data; return true; }
    public function destroy(string $id): bool { unset($this->sessions[$id]); return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
};
session_set_save_handler($handler, true);
if (!session_start()) { throw new RuntimeException('Could not start the test session.'); }
$GLOBALS['config'] = ['app' => ['user_session_key' => 'tulfms_user_id']];
$_SESSION['tulfms_user_id'] = 'TEST';
$_SESSION['tulfms_user_role'] = 'Student';
$_SESSION['tulfms_session_version'] = '1';
$_SESSION['password_reset_hash'] = str_repeat('a', 64);
$previousSessionId = session_id();
clearUserSession();
if (session_id() === $previousSessionId || session_status() !== PHP_SESSION_ACTIVE) { throw new RuntimeException('Logout did not regenerate the session ID.'); }
foreach (['tulfms_user_id', 'tulfms_user_role', 'tulfms_session_version', 'password_reset_hash'] as $key) {
    if (isset($_SESSION[$key])) { throw new RuntimeException('Logout did not clear session state.'); }
}
if (empty($_SESSION['csrf'])) { throw new RuntimeException('Logout did not renew CSRF token.'); }
session_write_close();

$validator = new App\Services\UserValidator();
foreach ([[str_repeat('a', 11), false], [str_repeat('a', 12), true], [str_repeat('a', 72), true], [str_repeat('a', 73), PASSWORD_DEFAULT !== PASSWORD_BCRYPT], [str_repeat('é', 36), true], [str_repeat('é', 37), PASSWORD_DEFAULT !== PASSWORD_BCRYPT]] as [$password, $expected]) {
    $errors = []; $data = [];
    $validator->password(['password' => $password, 'password_confirmation' => $password], $errors, $data, false);
    if ((!$errors) !== $expected) { throw new RuntimeException('Password byte boundary failed.'); }
    if ($expected && !password_verify($password, $data['password_hash'])) { throw new RuntimeException('Password verification failed.'); }
}
echo "Session cleanup and password byte-boundary checks passed.\n";
