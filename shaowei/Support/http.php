<?php
// Module owner: Ng Shao Wei

use App\Http\Requests\StoreFoundItemRequest;
use App\Support\InputError;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Validation\Factory;
use Illuminate\Support\MessageBag;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

function storage_path(string $path): string
{
    return dirname(__DIR__, 2).'/storage/'.$path;
}

function config(string $key): mixed
{
    static $settings;
    $settings ??= ['found' => require dirname(__DIR__).'/config.php'];

    return data_get($settings, $key);
}

function now(): Carbon
{
    return Carbon::now();
}

function request(): Request
{
    return $GLOBALS['foundRequest'];
}

function abort(int $code, string $message = ''): never
{
    throw new HttpException($code, $message);
}

function abort_unless(mixed $condition, int $code, string $message = ''): void
{
    if (!$condition) {
        abort($code, $message);
    }
}

function abort_if(mixed $condition, int $code, string $message = ''): void
{
    abort_unless(!$condition, $code, $message);
}

function validateInput(Request $request, array $rules, array $attributes = []): array
{
    static $validator;
    $validator ??= new Factory(new Translator(
        new FileLoader(new Filesystem(), dirname(__DIR__, 2).'/vendor/illuminate/translation/lang'),
        'en',
    ));
    return $validator->make($request->all(), $rules, [], $attributes)->validate();
}

function validateItem(Request $request, StoreFoundItemRequest $form): array
{
    return validateInput($request, $form->rules(), $form->attributes());
}

function escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function session(string $key, mixed $default = null): mixed
{
    return $GLOBALS['foundFlash'][$key] ?? $_SESSION['_found'][$key] ?? $default;
}

function old(string $key, mixed $default = null): mixed
{
    $value = session('old', [])[$key] ?? $default;
    return (is_array($default) ? is_array($value) : is_scalar($value)) ? $value : $default;
}

function csrfField(): string
{
    return '<input type="hidden" name="_token" value="'.escape($_SESSION['_found']['token']).'">';
}

function asset(string $path): string
{
    return $GLOBALS['foundBase'].'/'.ltrim($path, '/');
}

function foundListQuery(): array
{
    $keys = [
        'from_list', 'q', 'category', 'location',
        'status', 'from', 'to', 'page',
    ];
    $query = request()->query();
    if ((request()->attributes->get('module_actor')['role'] ?? '') === 'admin'
        && \Shared\Settings::adminDashboardUrl($query['from_dashboard'] ?? null) !== null) {
        $keys[] = 'from_dashboard';
    }
    if (($query['from_list'] ?? '') === 'showcase') {
        $keys[] = 'showcase_mode';
        $keys[] = 'showcase_progress';
    }
    return array_filter(array_intersect_key($query, array_flip($keys)), 'is_scalar');
}

function route(string $name, array|string $values = [], array $query = []): string
{
    $path = $GLOBALS['foundRoutes'][$name][1];
    foreach ((array) $values as $value) {
        $path = preg_replace('/:[a-z]+/', rawurlencode((string) $value), $path, 1);
    }
    $suffix = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return $GLOBALS['foundBase'].$path.($suffix === '' ? '' : '?'.$suffix);
}

function routeIs(string $pattern): bool
{
    return fnmatch($pattern, $GLOBALS['foundRouteName'] ?? '');
}

function validateFoundApiTrace(Request $request, bool $requiresRequestId = false): ?string
{
    // The lost reports API uses timeStamp, while the Claims client sends timestamp.
    $dateFormat = 'date_format:Y-m-d H:i:s,Y-m-d\TH:i:sP,Y-m-d\TH:i:s\Z';
    $trace = $request->validate([
        'requestID' => [
            $requiresRequestId ? 'required' : 'required_without_all:timeStamp,timestamp',
            'nullable',
            'string',
            'regex:/^[A-Za-z0-9_-]{1,64}$/D',
        ],
        'timeStamp' => ['nullable', 'string', $dateFormat],
        'timestamp' => ['nullable', 'string', $dateFormat],
    ]);

    $requestId = $trace['requestID'] ?? null;
    $request->attributes->set('found_api_request_id', $requestId);
    return $requestId;
}

function json(array $data, int $code = 200): JsonResponse
{
    if (request()->attributes->get('found_api_response', false)) {
        $data += [
            'status' => match (true) {
                $code >= 500 => 'error',
                $code >= 400 => 'fail',
                default => 'success',
            },
            'timeStamp' => now()->format('Y-m-d H:i:s'),
        ];

        $requestId = request()->attributes->get('found_api_request_id');
        if ($requestId !== null) {
            $data['requestID'] = $requestId;
        }
    }

    return new JsonResponse($data, $code);
}

function redirectTo(string $name, array|string $values = [], array $query = []): RedirectResponse
{
    return new class(route($name, $values, $query)) extends RedirectResponse {
        public function with(string $key, mixed $value): static
        {
            $_SESSION['_foundFlash'][$key] = $value;
            return $this;
        }
    };
}

function view(string $name, array $data = [], int $code = 200): Response
{
    $root = dirname(__DIR__).'/Views/';
    $actor = request()->attributes->get('module_actor', []);
    $errors = new MessageBag(session('errors', []));
    extract($data, EXTR_SKIP);
    $level = ob_get_level();
    ob_start();
    try {
        require $root.str_replace('.', '/', $name).'.php';
        $content = ob_get_clean();
        if (str_starts_with($name, 'found-items.')) {
            ob_start();
            require $root.'layouts/app.php';
            $page = ob_get_clean();
            require_once dirname(__DIR__, 2).'/shared/nav.php';
            $content = \Shared\Navigation::decorate($page);
        }
        return new Response($content, $code);
    } finally {
        while (ob_get_level() > $level) {
            ob_end_clean();
        }
    }
}

function icon(string $name): string
{
    ob_start();
    require dirname(__DIR__).'/Views/components/icon.php';
    return ob_get_clean();
}


function limitApi(string $ip, int $limit): void
{
    $path = storage_path('framework/cache/found-api-limit.json');
    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }

    $file = fopen($path, 'c+');
    if ($file === false) {
        throw new RuntimeException('Unable to open the API request counter.');
    }

    try {
        if (!flock($file, LOCK_EX)) {
            throw new RuntimeException('Unable to lock the API request counter.');
        }
        $window = intdiv(time(), 60);
        $state = json_decode(stream_get_contents($file), true);
        $counts = ($state['window'] ?? null) === $window ? $state['counts'] : [];
        $key = hash('sha256', $limit.':'.$ip);
        $counts[$key] = ($counts[$key] ?? 0) + 1;
        abort_if($counts[$key] > $limit, 429, 'Too Many Attempts.');
        rewind($file);
        ftruncate($file, 0);
        fwrite($file, json_encode(['window' => $window, 'counts' => $counts], JSON_THROW_ON_ERROR));
    } finally {
        fclose($file);
    }
}

function normalizeInput(Request $request): void
{
    $normalize = static function (array $values) use (&$normalize): array {
        foreach ($values as &$value) {
            if (is_array($value)) {
                $value = $normalize($value);
            } elseif (is_string($value)) {
                $value = trim($value);
                $value = $value === '' ? null : $value;
            }
        }
        return $values;
    };

    $body = $request->isJson() ? $request->json() : $request->request;
    $body->replace($normalize($body->all()));
    $request->query->replace($normalize($request->query->all()));
}

function newRecordId(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}
