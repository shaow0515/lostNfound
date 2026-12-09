<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager;
use Shared\Database;
use Shared\Identity;
use Shared\Settings;

define('ROOT', __DIR__);
require_once dirname(__DIR__) . '/standalone-autoload.php';
require_once dirname(__DIR__) . '/UserProfileApiClient.php';

$project = dirname(__DIR__, 2);
require_once $project . '/shared/NotificationPublisher.php';
spl_autoload_register(static function (string $class) use (
    $project,
): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, 4)) . '.php';
    foreach (['zhanli', 'jiyuan', 'shared/team/app'] as $module) {
        $path = $project . '/' . $module . '/' . $relative;
        if (is_file($path)) {
            require $path;
            return;
        }
    }
}, prepend: true);

require ROOT . '/app/helpers.php';
require_once $project .
    '/vendor/illuminate/support/helpers.php';
$config = require ROOT . '/config/example.php';
$config['database'] = Database::config('team');
$config['app']['demo_mode'] = false;
$config['app']['session_name'] = Identity::COOKIE;
$config['app']['user_session_key'] = Identity::USER_KEY;
$key = Settings::serviceKey();
$config['password_reset']['throttle_secret'] = hash_hmac(
    'sha256',
    'password-reset-throttle',
    $key,
);
$config['services']['lost_api_key'] = $key;
$config['services']['user_api_url'] = \Shared\UserProfileApiClient::configuredUrl();
$config['services']['user_api_key'] = Settings::get('SHARED_USER_API_KEY');
foreach (\Shared\NotificationPublisher::SOURCES as $source) {
    $config['services']['notification_api_keys'][$source] = \Shared\NotificationPublisher::key($source);
}
// Retain the existing Claim bridge's sender credential for older integrations.
$config['services']['notification_api_keys']['legacy_claim_bridge'] = $key;
$resetConfig = dirname(__DIR__, 2) . '/config/team.local.php';
if (is_file($resetConfig)) {
    $local = require $resetConfig;
    if (is_array($local['password_reset'] ?? null)) {
        $config['password_reset'] = array_replace_recursive(
            $config['password_reset'],
            $local['password_reset'],
        );
    }
}
$GLOBALS['config'] = $config;
date_default_timezone_set($config['app']['timezone']);
$capsule = new Manager();
$capsule->addConnection($config['database']);
$capsule->setAsGlobal();
$capsule->bootEloquent();

if (PHP_SAPI !== 'cli') {
    $requestedRoute = is_string($_GET['route'] ?? null)
        ? $_GET['route']
        : '';
    $machineRequest =
        in_array($requestedRoute, ['api/lost-reports', 'api/users'], true) ||
        ($requestedRoute === 'api/notifications' &&
            ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST');
    if (!$machineRequest) {
        Identity::start();
    }
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header(
        "Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self'; script-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'",
    );
    header('Cache-Control: no-store');
}
