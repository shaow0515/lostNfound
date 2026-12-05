<?php
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);

define('ROOT', __DIR__);
if (!is_file(ROOT . '/vendor/autoload.php')) {
    http_response_code(503);
    exit('Dependencies missing. Run SETUP.bat from the Laragon Terminal.');
}
require ROOT . '/vendor/autoload.php';

// Load local environment settings.
$envFile = ROOT . '/.env.local';

if (is_file($envFile)) {
    $envValues = parse_ini_file($envFile, false, INI_SCANNER_RAW);

    if ($envValues === false) {
        throw new RuntimeException('Unable to load .env.local');
    }

    foreach ($envValues as $key => $value) {
        if (!is_string($value) || !preg_match('/^[A-Z][A-Z0-9_]*$/', (string) $key)) {
            continue;
        }

        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

require ROOT . '/app/helpers.php';
$GLOBALS['config'] = require ROOT . '/config/example.php';
if (is_file(ROOT . '/config/local.php')) {
    $GLOBALS['config'] = array_replace_recursive($GLOBALS['config'], require ROOT . '/config/local.php');
}
date_default_timezone_set(config('app.timezone'));

// Only public/ is served by START.bat. Apache also blocks private directories.
$capsule = new Illuminate\Database\Capsule\Manager();
$capsule->addConnection(config('database'));
$capsule->setAsGlobal();
$capsule->bootEloquent();

if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('session.use_strict_mode', '1');
    session_name(config('app.session_name'));
    session_set_cookie_params([
        'httponly' => true, 'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax', 'path' => '/',
    ]);
    session_start();
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self'; script-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");
    header('Cache-Control: no-store');
}
