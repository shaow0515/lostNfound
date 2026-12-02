<?php
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
// Built-in server router: serve only explicit static assets and the front controller.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (is_string($path) && preg_match('~^/assets/[a-z0-9.-]+\.(css|js|svg)$~D', $path) && is_file(__DIR__ . $path)) {
    return false;
}
if ($path === '/' || $path === '/index.php') {
    require __DIR__ . '/index.php';
    return true;
}
http_response_code(404);
echo 'Not found.';
return true;
