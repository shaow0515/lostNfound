<?php
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\GmailPasswordResetDelivery;
use App\Services\PasswordResetDeliveryFactory;
use App\Services\PasswordResetSmtpTransport;

final class FakeResetSmtpTransport implements PasswordResetSmtpTransport
{
    public array $calls = [];
    public function send(string $host, int $port, bool $startTls, string $username, string $password, string $recipient, string $message): void
    {
        $this->calls[] = compact('host', 'port', 'startTls', 'username', 'password', 'recipient', 'message');
    }
}

function envValue(string $key, ?string $value): void
{
    if ($value === null) { putenv($key); unset($_ENV[$key], $_SERVER[$key]); return; }
    putenv($key . '=' . $value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

foreach (['TULFMS_PASSWORD_RESET_DELIVERY','TULFMS_GMAIL_ADDRESS','TULFMS_GMAIL_APP_PASSWORD','TULFMS_PASSWORD_RESET_BASE_URL','TULFMS_MAILPIT_ENABLED','TULFMS_MAILPIT_BASE_URL'] as $key) { envValue($key, null); }
if (PasswordResetDeliveryFactory::fromEnvironment('127.0.0.1') !== null) { throw new RuntimeException('Mailpit default must remain disabled until opted in.'); }
if (GmailPasswordResetDelivery::fromEnvironment(new FakeResetSmtpTransport()) !== null) { throw new RuntimeException('Gmail activated without explicit selection.'); }
envValue('TULFMS_PASSWORD_RESET_DELIVERY', 'gmail');
if (GmailPasswordResetDelivery::fromEnvironment(new FakeResetSmtpTransport()) !== null) { throw new RuntimeException('Incomplete Gmail configuration must fail closed.'); }
envValue('TULFMS_GMAIL_ADDRESS', 'tulfms-test@gmail.com');
envValue('TULFMS_GMAIL_APP_PASSWORD', 'abcd efgh ijkl mnop');
envValue('TULFMS_PASSWORD_RESET_BASE_URL', 'https://tulfms.example.edu');
if (!GmailPasswordResetDelivery::validBaseUrl('https://tulfms.example.edu')
    || !GmailPasswordResetDelivery::validBaseUrl('http://127.0.0.1:8000')
    || GmailPasswordResetDelivery::validBaseUrl('http://example.edu')
    || GmailPasswordResetDelivery::validBaseUrl('https://user:pass@example.edu')
    || GmailPasswordResetDelivery::validBaseUrl('https://example.edu/?token=x')) {
    throw new RuntimeException('Reset base URL validation failed.');
}
$fake = new FakeResetSmtpTransport();
$delivery = GmailPasswordResetDelivery::fromEnvironment($fake);
if (!$delivery) { throw new RuntimeException('Valid Gmail configuration was rejected.'); }
$token = str_repeat('a', 64);
$delivery('Student.Test@Example.edu', $token);
if (count($fake->calls) !== 1) { throw new RuntimeException('Expected one mocked SMTP send.'); }
$call = $fake->calls[0];
if ($call['host'] !== 'smtp.gmail.com' || $call['port'] !== 587 || $call['startTls'] !== true
    || $call['username'] !== 'tulfms-test@gmail.com' || $call['password'] !== 'abcdefghijklmnop'
    || $call['recipient'] !== 'Student.Test@Example.edu'
    || !str_contains($call['message'], 'https://tulfms.example.edu/index.php?route=reset-password#' . $token)
    || !str_contains($call['message'], 'To: <Student.Test@Example.edu>')) {
    throw new RuntimeException('Gmail transport contract or recipient is incorrect.');
}
try { $delivery('tulfms-reset-test@example.invalid', $token); throw new RuntimeException('Gmail accepted a reserved .invalid recipient.'); }
catch (RuntimeException $error) { if ($error->getMessage() === 'Gmail accepted a reserved .invalid recipient.') { throw $error; } }
if (count($fake->calls) !== 1) { throw new RuntimeException('Invalid recipient reached SMTP transport.'); }
envValue('TULFMS_PASSWORD_RESET_DELIVERY', 'unknown');
if (PasswordResetDeliveryFactory::fromEnvironment('127.0.0.1') !== null) { throw new RuntimeException('Unknown transport did not fail closed.'); }
echo "Password reset delivery configuration and mocked Gmail adapter checks passed.\n";
