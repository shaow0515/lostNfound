<?php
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
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8',
    );
}

function url(string $route = 'reports', array $params = []): string
{
    return 'index.php?' .
        http_build_query(['route' => $route] + $params);
}

function redirect(string $route = 'reports', array $params = []): never
{
    header('Location: ' . url($route, $params), true, 303);
    exit();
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
    return '<input type="hidden" name="csrf" value="' .
        esc($_SESSION['csrf']) .
        '">';
}

function verifyCsrf(): void
{
    if (
        !is_string($_POST['csrf'] ?? null) ||
        !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']) ||
        empty($_SESSION['csrf'])
    ) {
        throw new App\Core\HttpException(
            419,
            'Your form expired. Refresh the page and try again.',
        );
    }
}

function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function userId(): ?string
{
    $id = $_SESSION[config('app.user_session_key')] ?? null;
    return is_string($id) && preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $id)
        ? $id
        : null;
}

function currentUser(): ?App\Models\User
{
    $id = userId();
    if (
        !$id ||
        (config('app.demo_mode') &&
            in_array($id, ['DEMO001', 'DEMO002'], true))
    ) {
        return null;
    }
    $user = App\Models\User::find($id);
    return $user &&
        $user->isActive() &&
        sessionVersionMatches(
            $_SESSION['tulfms_session_version'] ?? null,
            $user->session_version,
        )
        ? $user
        : null;
}

function sessionVersionMatches(
    mixed $sessionVersion,
    mixed $userVersion,
): bool {
    if (
        (!is_int($sessionVersion) && !is_string($sessionVersion)) ||
        (!is_int($userVersion) && !is_string($userVersion))
    ) {
        return false;
    }
    $session = (string) $sessionVersion;
    $current = (string) $userVersion;
    return preg_match('/^[1-9][0-9]{0,9}$/D', $session) === 1 &&
        preg_match('/^[1-9][0-9]{0,9}$/D', $current) === 1 &&
        hash_equals($current, $session);
}

function establishUserSession(App\Models\User $user): void
{
    if (
        !sessionVersionMatches(
            $user->session_version,
            $user->session_version,
        )
    ) {
        throw new RuntimeException('Session version is unavailable.');
    }
    session_regenerate_id(true);
    $_SESSION[config('app.user_session_key')] = $user->user_id;
    $_SESSION['tulfms_user_role'] = $user->role;
    $_SESSION['tulfms_session_version'] =
        (string) $user->session_version;
    unset($_SESSION['password_reset_hash']);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function clearUserSession(): void
{
    unset(
        $_SESSION[config('app.user_session_key')],
        $_SESSION['tulfms_user_role'],
        $_SESSION['tulfms_session_version'],
        $_SESSION['tulfms_last_profile_route'],
        $_SESSION['password_reset_hash'],
    );
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function requireUser(): string
{
    if (
        config('app.demo_mode') &&
        !in_array(
            $_SERVER['REMOTE_ADDR'] ?? '',
            ['127.0.0.1', '::1'],
            true,
        )
    ) {
        throw new App\Core\HttpException(
            403,
            'Demo access is available only on this computer.',
        );
    }
    if ($id = userId()) {
        if (
            config('app.demo_mode') &&
            in_array($id, ['DEMO001', 'DEMO002'], true)
        ) {
            return $id;
        }
        if (currentUser()) {
            return $id;
        }
        $user = App\Models\User::find($id);
        if (
            $user &&
            $user->isActive() &&
            !sessionVersionMatches(
                $_SESSION['tulfms_session_version'] ?? null,
                $user->session_version,
            )
        ) {
            clearUserSession();
            flash('Your session has expired. Please sign in again.');
            redirect('login');
        }
        clearUserSession();
        throw new App\Core\HttpException(
            403,
            'This account is inactive or no longer available.',
        );
    }
    if (!config('app.demo_mode') && config('app.login_url')) {
        header('Location: ' . config('app.login_url'), true, 303);
        exit();
    }
    redirect('login');
}

function requireActiveUser(): App\Models\User
{
    requireUser();
    $user = currentUser();
    if (!$user) {
        throw new App\Core\HttpException(
            403,
            'This page is unavailable for demo accounts.',
        );
    }
    return $user;
}

function requireRole(string ...$roles): App\Models\User
{
    $user = requireActiveUser();
    if (!in_array($user->role, $roles, true)) {
        throw new App\Core\HttpException(
            403,
            'You are not authorised to access this page.',
        );
    }
    return $user;
}

function requestString(
    array $source,
    string $key,
    string $default = '',
): string {
    $value = $source[$key] ?? $default;
    if (!is_string($value)) {
        throw new App\Core\HttpException(
            422,
            'Invalid ' . $key . ' parameter.',
        );
    }
    return trim($value);
}

function logFailure(Throwable $error, string $reference): void
{
    $dir = ROOT . '/storage/logs';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $safeReference = preg_match('/^[a-f0-9]{12}$/D', $reference)
        ? $reference
        : 'unavailable';
    error_log(
        date(DATE_ATOM) .
            ' [' .
            $safeReference .
            '] Application error (' .
            get_class($error) .
            ').' .
            PHP_EOL,
        3,
        $dir . '/app.log',
    );
}
