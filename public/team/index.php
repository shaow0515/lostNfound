<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2).'/shared/standalone-autoload.php';
require_once dirname(__DIR__, 2).'/shared/nav.php';

if (!Shared\Settings::enabled()) {
    http_response_code(503);
    exit('Shared integration is disabled. Configure the shared MySQL settings locally.');
}

$api = str_starts_with(is_string($_GET['route'] ?? null) ? $_GET['route'] : '', 'api/');
if (!$api && !in_array($_GET['route'] ?? '', ['reports/photo', 'reports/found-photo'], true)) {
    Shared\Navigation::startBuffer();
}

require dirname(__DIR__, 2).'/shared/team/public/index.php';
