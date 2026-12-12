<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/shared/standalone-autoload.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $user = Shared\Settings::enabled() ? Shared\Identity::read() : null;
} catch (Throwable $error) {
    $user = null;
}

$signedIn = $user !== null;
$isAdmin = ($user['role'] ?? '') === 'Administrator';
$allowedRoutes = $isAdmin
    ? ['profile', 'account', 'notifications', 'admin/dashboard', 'admin/users']
    : ['profile', 'account', 'notifications'];
$lastRoute = $_SESSION['tulfms_last_profile_route'] ?? 'profile';
if (!$signedIn || !is_string($lastRoute) || !in_array($lastRoute, $allowedRoutes, true)) {
    $lastRoute = 'profile';
}
echo json_encode(['signedIn' => $signedIn, 'profileRoute' => $lastRoute, 'isAdmin' => $isAdmin]);
