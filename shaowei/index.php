<?php
// Module owner: Ng Shao Wei.

declare(strict_types=1);

use App\Repositories\JsonFoundItemRepository;
use App\Integration\MySqlFoundItemRepository;
use App\Services\FoundItemService;
use App\Support\InputError;
use App\Support\ModuleIdentity;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Shared\Database;
use Shared\Identity;
use Shared\Settings;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

require dirname(__DIR__).'/shared/load.php';
require_once dirname(__DIR__).'/shared/NotificationPublisher.php';
require dirname(__DIR__).'/shared/UserProfileApiClient.php';
require dirname(__DIR__).'/shaowei/Support/http.php';

date_default_timezone_set('Asia/Kuala_Lumpur');
Request::macro('validate', function (array $rules): array {
    return validateInput($this, $rules);
});

$request = Request::capture();
normalizeInput($request);
$base = rtrim(str_replace('/index.php', '', $request->getBaseUrl()), '/');
$path = '/'.trim($request->getPathInfo(), '/');
$GLOBALS['foundRequest'] = $request;
$GLOBALS['foundBase'] = $base;
$isApi = str_starts_with($path, '/api/');
$jsonError = $isApi || $request->expectsJson();

try {
    if (!$isApi) {
        if (Settings::enabled()) {
            Identity::start();
        } else {
            $sessions = storage_path('framework/sessions');
            if (!is_dir($sessions)) {
                mkdir($sessions, 0775, true);
            }
            session_name('LOSTNFOUND_SESSION');
            session_start([
                'use_strict_mode' => 1,
                'cookie_httponly' => true,
                'cookie_secure' => $request->isSecure(),
                'cookie_samesite' => 'Lax',
                'cookie_path' => $base.'/',
                'save_path' => $sessions,
                'cache_limiter' => '',
            ]);
        }

        $GLOBALS['foundFlash'] = $_SESSION['_foundFlash'] ?? [];
        unset($_SESSION['_foundFlash']);
        $_SESSION['_found']['token'] ??= bin2hex(random_bytes(32));
    }

    if (Settings::enabled()) {
        $database = new Manager();
        $database->addConnection(Database::config('claims'), 'shared_claims');
        $database->bootEloquent();
        $database->setAsGlobal();
        $repository = new MySqlFoundItemRepository();
    } else {
        $repository = new JsonFoundItemRepository(config('found.store'));
    }
    $service = new FoundItemService($repository);
    $routes = (require dirname(__DIR__).'/shaowei/routes.php')($service);
    $GLOBALS['foundRoutes'] = $routes;
    if (!$isApi && !in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
        $token = $request->input('_token') ?? $request->header('X-CSRF-TOKEN');
        abort_unless(is_string($token) && hash_equals($_SESSION['_found']['token'], $token), 419);
    }

    $method = $request->method() === 'HEAD' ? 'GET' : $request->method();
    $response = null;
    $allowed = [];
    foreach ($routes as $name => [$verb, $template, $handler]) {
        $pattern = str_replace('\:action', '(archive|restore|withdraw|receive|publish)', preg_quote($template, '~'));
        $pattern = preg_replace('/\\\\:[a-z]+/', '([^/]+)', $pattern);
        if (!preg_match('~^'.$pattern.'$~D', $path, $matches)) {
            continue;
        }
        if ($method !== $verb) {
            $allowed[] = $verb;
            continue;
        }

        $GLOBALS['foundRouteName'] = $name;
        if ($isApi) {
            $teamApi = str_starts_with($name, 'api.team.');
            if (!$teamApi) {
                $token = Settings::enabled() ? Settings::serviceKey() : config('found.api_token');
                abort_unless(
                    ModuleIdentity::demoEnabled() ||
                        ($token !== '' && hash_equals($token, (string) $request->bearerToken())),
                    401,
                    'A valid API bearer token is required.',
                );
            }
            // Authenticated workflow polling must not exhaust the catalogue/matching budget.
            $workflowApi = in_array($name, ['api.found.report.states', 'api.found.linked', 'api.found.linked.photo'], true);
            limitApi($request->ip() ?? '', $workflowApi ? 600 : ($teamApi ? 120 : 60));
        } else {
            $writeUsesProfile = in_array($name, ['found.store', 'found.report.store', 'found.update', 'found.lifecycle'], true);
            $request->attributes->set('module_actor', (new ModuleIdentity())->current($writeUsesProfile));
        }

        $response = $handler($request, ...array_map('rawurldecode', array_slice($matches, 1)));
        break;
    }
    if ($response === null) {
        throw new HttpException(
            $allowed ? 405 : 404,
            '',
            null,
            $allowed ? ['Allow' => implode(', ', array_unique($allowed))] : [],
        );
    }
} catch (ValidationException|InputError $error) {
    $errors = $error instanceof ValidationException ? $error->errors() : $error->errors;
    if ($jsonError) {
        $response = json(['message' => $error->getMessage(), 'errors' => $errors], 422);
    } else {
        $_SESSION['_foundFlash'] = [
            'errors' => $errors,
            'old' => $request->except(['_token', '_method', 'photos']),
        ];
        $fallback = match ($GLOBALS['foundRouteName'] ?? '') {
            'found.store' => route('found.create'),
            'found.update' => $base.$path.'/edit',
            'found.lifecycle' => $base.substr($path, 0, strrpos($path, '/')),
            default => $base.$path,
        };
        $query = http_build_query(foundListQuery(), '', '&', PHP_QUERY_RFC3986);
        if ($query !== '') {
            $fallback .= '?'.$query;
        }

        $from = parse_url((string) $request->headers->get('referer'));
        $response = new RedirectResponse(
            ($from['scheme'] ?? '') === $request->getScheme() &&
            ($from['host'] ?? '') === $request->getHost() &&
            ($from['port'] ?? ($request->isSecure() ? 443 : 80)) === $request->getPort()
                ? $request->headers->get('referer')
                : $fallback,
        );
    }
} catch (HttpException $error) {
    $code = $error->getStatusCode();
    $headings = [
        401 => 'Sign-in required', 403 => 'This action is restricted',
        404 => 'Record not found', 409 => 'This record needs a fresh review',
        419 => 'Your form session expired', 429 => 'Please slow down',
    ];
    if (!$isApi && $code === 401 && Settings::enabled()) {
        $response = new RedirectResponse(Settings::teamUrl('login'));
    } elseif ($jsonError) {
        $response = json(['message' => $error->getMessage() ?: (\Symfony\Component\HttpFoundation\Response::$statusTexts[$code] ?? 'Request failed')], $code);
    } elseif (isset($headings[$code], $GLOBALS['foundRoutes'])) {
        $response = view('errors.module', [
            'code' => $code,
            'heading' => $headings[$code],
            'detail' => $code === 419
                ? 'Reload the form, choose your photos again and resubmit.'
                : ($error->getMessage() ?: 'Return to the list and open the record again.'),
        ], $code);
    } else {
        $response = new \Symfony\Component\HttpFoundation\Response('Request failed.', $code);
    }
    $response->headers->add($error->getHeaders());
} catch (Throwable $error) {
    error_log((string) $error);
    $response = $jsonError
        ? json(['message' => 'Server error.'], 500)
        : new \Symfony\Component\HttpFoundation\Response('Server error.', 500);
}

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
$response->headers->add([
    'X-Content-Type-Options' => 'nosniff',
    'X-Frame-Options' => 'SAMEORIGIN',
    'Referrer-Policy' => 'same-origin',
    'Cache-Control' => 'private, no-store',
]);
return $response->prepare($request);

