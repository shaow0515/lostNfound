<?php
// Module owner: Liew Zheng Hao.

declare(strict_types=1);

use App\Core\Config;
use App\Core\Csrf;
use App\Core\ErrorHandler;
use App\Core\Request;
use App\Core\Response;
use Shared\Database;
use Shared\Identity;
use Shared\Navigation;
use Shared\Settings;

require_once dirname(__DIR__).'/shared/standalone-autoload.php';
require_once dirname(__DIR__).'/shared/nav.php';

if (!Settings::enabled()) {
    http_response_code(503);
    exit('Shared integration is disabled. Configure the shared MySQL settings locally.');
}

define('BASE_PATH', __DIR__);
class_alias(Database::class, 'App\Core\Database');

try {
    $key = Settings::serviceKey();
    $claimUrl = rtrim(Settings::claimUrl(''), '/');
    $claimPath = rtrim((string) parse_url($claimUrl, PHP_URL_PATH), '/');
    $_SERVER['SCRIPT_NAME'] = $claimPath.'/index.php';

    Identity::start();
    $router = require BASE_PATH.'/bootstrap.php';
    $_ENV['APP_URL'] = $claimUrl;
    Config::set('app.url', $claimUrl);
    Config::set('app.debug', false);
    Config::set('integrations.mode', 'http');
    Config::set('integrations.api_key', $key);
    Config::set('integrations.found_item.base_url', Settings::publicUrl());
    Config::set('integrations.found_item.path', '/api/team/found-items/{id}');
    Config::set('integrations.notification.base_url', Settings::publicUrl());
    Config::set('integrations.notification.path', '/api/team/notifications');
    $request = Request::capture();
    $path = $request->path();

    if (str_starts_with($path, '/api/mock/')) {
        http_response_code(404);
        exit;
    }
    if ($request->isApi()) {
        // API calls have their own middleware and must not retain the browser session lock.
        session_write_close();
        $router->dispatch($request)->send();
        exit;
    }

    $user = Identity::validate($_SESSION);
    if (!$user || in_array($path, ['/login', '/register'], true)) {
        Response::redirect(Settings::teamUrl('login'))->send();
        exit;
    }
    $_SESSION['auth_user_id'] = Identity::claimId($user);
    if ($path === '/logout' && $request->isPost()) {
        if (!Csrf::verify($request->string('_token'))) {
            Response::html('Session expired. Refresh the page and try again.', 419)->send();
            exit;
        }
        $_SESSION = [];
        session_regenerate_id(true);
        Response::redirect(Settings::teamUrl('login'))->send();
        exit;
    }
    if ($path === '/found-items' || preg_match('~^/found-items/[0-9]+$~D', $path)) {
        Response::redirect(Settings::publicUrl($path))->send();
        exit;
    }
    if ($path === '/notifications') {
        Response::redirect(Settings::teamUrl('notifications'))->send();
        exit;
    }
    if (!str_starts_with($path, '/evidence/')) {
        Navigation::startBuffer();
    }
    $router->dispatch($request)->send();
} catch (Throwable $exception) {
    if (isset($request)) {
        ErrorHandler::render($exception, $request)->send();
    } else {
        error_log('Claim integration unavailable: '.get_class($exception));
        http_response_code(503);
        echo 'Claim workspace is unavailable. Check the shared database configuration.';
    }
}
