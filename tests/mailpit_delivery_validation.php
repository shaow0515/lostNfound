<?php
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';
use App\Services\MailpitPasswordResetDelivery;
use App\Services\PasswordResetConfiguration;
use App\Services\PasswordResetDeliveryFactory;

putenv('TULFMS_PASSWORD_RESET_DELIVERY');

foreach ([
    'http://127.0.0.1:8000' => true,
    'http://127.0.0.1:8000/tulfms/public/' => true,
    'http://localhost:8000' => false,
    'https://127.0.0.1:8000' => false,
    'http://127.0.0.1:8000.evil.example' => false,
    'http://127.0.0.1:8000/../admin' => false,
    'http://127.0.0.1:8000/?token=secret' => false,
    'http://127.0.0.1:0' => false,
] as $url => $expected) {
    if (MailpitPasswordResetDelivery::validBaseUrl($url) !== $expected) { throw new RuntimeException('Base URL validation failed.'); }
}
putenv('TULFMS_MAILPIT_ENABLED=1');
putenv('TULFMS_MAILPIT_BASE_URL=http://127.0.0.1:8000');
if (PasswordResetConfiguration::deliveryMode() !== 'mailpit'
    || MailpitPasswordResetDelivery::fromEnvironment('192.0.2.1') !== null
    || MailpitPasswordResetDelivery::fromEnvironment('127.0.0.1') === null
    || PasswordResetDeliveryFactory::fromEnvironment('127.0.0.1') === null) { throw new RuntimeException('Local-only default transport failed.'); }
putenv('TULFMS_MAILPIT_ENABLED');
if (MailpitPasswordResetDelivery::fromEnvironment('127.0.0.1') !== null) { throw new RuntimeException('Disabled-by-default check failed.'); }
putenv('TULFMS_MAILPIT_BASE_URL');
echo "Mailpit local configuration checks passed.\n";
