<?php

// PHP development server entry. Use Apache for concurrent same-origin API requests.
declare(strict_types=1);

$public = dirname(__DIR__) . '/public';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if (preg_match('~(?:^|/)\.~', rawurldecode($path))) {
    http_response_code(404);
    return true;
}
if (is_file($public . $path)) {
    return false;
}
if (in_array($path, ['/team', '/team/'], true)) {
    header('Location: /team/index.php', true, 303);
    return true;
}
if ($path === '/claim' || str_starts_with($path, '/claim/')) {
    require $public . '/claim/index.php';
    return true;
}
require $public . '/index.php';
