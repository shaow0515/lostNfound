<?php
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\LostApiController;
use App\Controllers\ReportController;
use App\Core\HttpException;

$api = isset($_GET['route']) && $_GET['route'] === 'api/lost-reports';
try {
    require dirname(__DIR__) . '/bootstrap.php';
    $route = requestString($_GET, 'route', 'reports');
    $method = $_SERVER['REQUEST_METHOD'];
    $routes = [
        'login' => ['GET', 'POST'], 'logout' => ['POST'], 'reports' => ['GET'],
        'reports/show' => ['GET'], 'reports/create' => ['GET', 'POST'],
        'reports/edit' => ['GET', 'POST'], 'reports/withdraw' => ['POST'],
        'reports/photo' => ['GET'], 'api/lost-reports' => ['GET'],
    ];
    if (!isset($routes[$route])) { throw new HttpException(404, 'Page not found.'); }
    if (!in_array($method, $routes[$route], true)) {
        header('Allow: ' . implode(', ', $routes[$route]));
        throw new HttpException(405, 'This request method is not supported.');
    }
    match ($route) {
        'login' => (new AuthController())->login(),
        'logout' => (new AuthController())->logout(),
        'reports' => (new ReportController())->index(),
        'reports/show' => (new ReportController())->show(),
        'reports/create' => (new ReportController())->form(false),
        'reports/edit' => (new ReportController())->form(true),
        'reports/withdraw' => (new ReportController())->withdraw(),
        'reports/photo' => (new ReportController())->photo(),
        'api/lost-reports' => (new LostApiController())->index(),
    };
} catch (Throwable $error) {
    $status = $error instanceof HttpException ? $error->status : 500;
    $reference = bin2hex(random_bytes(6));
    if ($status >= 500 && function_exists('logFailure')) { logFailure($error, $reference); }
    $message = $status >= 500 && !$error instanceof HttpException
        ? 'The application could not complete this request. Check the setup and application log. Reference: ' . $reference
        : $error->getMessage();
    if ($api && class_exists(LostApiController::class)) {
        LostApiController::respond(['status' => $status >= 500 ? 'E' : 'F', 'message' => $message], $status);
    }
    http_response_code($status);
    if (function_exists('view')) { view('error', compact('status', 'message')); }
    else { echo 'Application setup is incomplete. Run SETUP.bat.'; }
}
