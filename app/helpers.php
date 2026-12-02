<?php
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);

function config(string $key): mixed
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        $value = $value[$part] ?? null;
    }
    return $value;
}

function esc(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $route = 'reports', array $params = []): string
{
    return 'index.php?' . http_build_query(['route' => $route] + $params);
}

function redirect(string $route = 'reports', array $params = []): never
{
    header('Location: ' . url($route, $params), true, 303);
    exit;
}

function view(string $name, array $variables = []): void
{
    extract($variables, EXTR_SKIP);
    ob_start();
    require ROOT . '/app/Views/' . $name . '.php';
    $content = ob_get_clean();
    require ROOT . '/app/Views/layout.php';
}

function csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . esc($_SESSION['csrf']) . '">';
}

function verifyCsrf(): void
{
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']) || empty($_SESSION['csrf'])) {
        throw new App\Core\HttpException(419, 'Your form expired. Refresh the page and try again.');
    }
}

function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function userId(): ?string
{
    $id = $_SESSION[config('app.user_session_key')] ?? null;
    return is_string($id) && preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $id) ? $id : null;
}

function requireUser(): string
{
    if (config('app.demo_mode') && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
        throw new App\Core\HttpException(403, 'Demo access is available only on this computer.');
    }
    if ($id = userId()) {
        return $id;
    }
    if (!config('app.demo_mode') && config('app.login_url')) {
        header('Location: ' . config('app.login_url'), true, 303);
        exit;
    }
    redirect('login');
}

function requestString(array $source, string $key, string $default = ''): string
{
    $value = $source[$key] ?? $default;
    if (!is_string($value)) {
        throw new App\Core\HttpException(422, 'Invalid ' . $key . ' parameter.');
    }
    return trim($value);
}

function logFailure(Throwable $error, string $reference): void
{
    $dir = ROOT . '/storage/logs';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    error_log(date(DATE_ATOM) . ' [' . $reference . '] ' . get_class($error) . ': ' . $error->getMessage() . PHP_EOL, 3, $dir . '/app.log');
}
