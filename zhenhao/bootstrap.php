<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Application bootstrap: autoloading, environment, configuration and routes.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

use App\Core\Autoloader;
use App\Core\Config;
use App\Core\Env;
use App\Core\Router;
use App\Core\Session;

require BASE_PATH . '/Core/Autoloader.php';
Autoloader::register();

require BASE_PATH . '/Core/helpers.php';

Env::load(dirname(BASE_PATH) . '/.env');
Config::load(BASE_PATH . '/config');

date_default_timezone_set((string) config('app.timezone', 'Asia/Kuala_Lumpur'));

if (PHP_SAPI !== 'cli') {
    Session::start();
}

$router = new Router();

require BASE_PATH . '/routes.php';
require BASE_PATH . '/api-routes.php';

return $router;
