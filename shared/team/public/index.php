<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\AdminDashboardController;
use App\Controllers\AdminNotificationController;
use App\Controllers\AdminActivityController;
use App\Controllers\AdminSettingsController;
use App\Controllers\PasswordResetController;
use App\Controllers\LostApiController;
use App\Controllers\NotificationApiController;
use App\Controllers\NotificationController;
use App\Controllers\ReportController;
use App\Controllers\UserController;
use App\Controllers\UserApiController;
use App\Core\HttpException;

$api =
    is_string($_GET['route'] ?? null) &&
    str_starts_with($_GET['route'], 'api/');
try {
    require dirname(__DIR__) . '/bootstrap.php';
    $route = requestString($_GET, 'route', 'reports');
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'HEAD') {
        $method = 'GET';
    }
    $routes = [
        'login' => ['GET', 'POST'],
        'logout' => ['POST'],
        'register' => ['GET', 'POST'],
        'forgot-password' => ['GET', 'POST'],
        'reset-password' => ['GET', 'POST'],
        'reset-password/exchange' => ['POST'],
        'profile' => ['GET', 'POST'],
        'account' => ['GET', 'POST'],
        'admin/dashboard' => ['GET'],
        'admin/overview' => ['GET'],
        'admin/notifications' => ['GET'],
        'admin/activity' => ['GET'],
        'admin/settings' => ['GET', 'POST'],
        'admin/users' => ['GET'],
        'admin/users/update' => ['POST'],
        'reports' => ['GET'],
        'reports/show' => ['GET'],
        'reports/create' => ['GET', 'POST'],
        'reports/edit' => ['GET', 'POST'],
        'reports/withdraw' => ['POST'],
        'reports/photo' => ['GET'],
        'reports/found-photo' => ['GET'],
        'reports/dismiss-match' => ['POST'],
        'api/lost-reports' => ['GET'],
        'api/users' => ['GET'],
        'notifications' => ['GET'],
        'api/notifications' => ['GET', 'POST'],
        'api/notifications/history' => ['GET'],
        'api/notifications/unread-count' => ['GET'],
        'api/notifications/read' => ['POST'],
        'api/notifications/read-all' => ['POST'],
    ];
    if (!isset($routes[$route])) {
        throw new HttpException(404, 'Page not found.');
    }
    if (!in_array($method, $routes[$route], true)) {
        header('Allow: ' . implode(', ', $routes[$route]));
        throw new HttpException(
            405,
            'This request method is not supported.',
        );
    }
    match ($route) {
        'login' => (new UserController())->login(),
        'logout' => (new UserController())->logout(),
        'register' => (new UserController())->register(),
        'forgot-password' => (new PasswordResetController())->forgot(),
        'reset-password' => (new PasswordResetController())->reset(),
        'reset-password/exchange'
            => (new PasswordResetController())->exchange(),
        'profile' => (new UserController())->profile(),
        'account' => (new UserController())->account(),
        'admin/dashboard', 'admin/overview' => (new AdminDashboardController())->overview(),
        'admin/notifications'
            => (new AdminNotificationController())->index(),
        'admin/activity' => (new AdminActivityController())->index(),
        'admin/settings' => (new AdminSettingsController())->index(),
        'admin/users' => (new UserController())->users(),
        'admin/users/update' => (new UserController())->updateUser(),
        'reports' => (new ReportController())->index(),
        'reports/show' => (new ReportController())->show(),
        'reports/create' => (new ReportController())->form(false),
        'reports/edit' => (new ReportController())->form(true),
        'reports/withdraw' => (new ReportController())->withdraw(),
        'reports/photo' => (new ReportController())->photo(),
        'reports/found-photo' => (new ReportController())->foundPhoto(),
        'reports/dismiss-match' => (new ReportController())->dismissMatch(),
        'api/lost-reports' => (new LostApiController())->index(),
        'api/users' => (new UserApiController())->show(),
        'notifications' => (new NotificationController())->page(),
        'api/notifications' => $method === 'POST'
            ? (new NotificationApiController())->create()
            : (new NotificationController())->index(),
        'api/notifications/history'
            => (new NotificationController())->history(),
        'api/notifications/unread-count'
            => (new NotificationController())->unreadCount(),
        'api/notifications/read'
            => (new NotificationController())->markRead(),
        'api/notifications/read-all'
            => (new NotificationController())->markAllRead(),
    };
    if ($method === 'GET' && in_array($route, ['profile', 'account', 'notifications', 'admin/dashboard', 'admin/users'], true) && currentUser()) {
        $_SESSION['tulfms_last_profile_route'] = $route;
    }
} catch (Throwable $error) {
    $status = $error instanceof HttpException ? $error->status : 500;
    $reference = bin2hex(random_bytes(6));
    if ($status >= 500 && function_exists('logFailure')) {
        logFailure($error, $reference);
    }
    $message =
        $status >= 500 && !($error instanceof HttpException)
            ? 'The application could not complete this request. Check the setup and application log. Reference: ' .
                $reference
            : $error->getMessage();
    if (($_GET['route'] ?? null) === 'api/users' && class_exists(UserApiController::class)) {
        UserApiController::respond([
            'status' => $status >= 500 ? 'E' : 'F',
            'message' => $message,
        ], $status);
    }
    if ($api && class_exists(NotificationApiController::class)) {
        NotificationApiController::respond(
            [
                'status' => $status >= 500 ? 'E' : 'F',
                'message' => $message,
            ],
            $status,
        );
    }
    http_response_code($status);
    if (function_exists('view')) {
        view('error', compact('status', 'message'));
    } else {
        echo 'Application setup is incomplete. Run SETUP.bat.';
    }
}
