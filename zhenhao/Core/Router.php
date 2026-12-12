<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Lightweight router with route groups and middleware pipelines.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core;

use App\Core\Middleware\AdminMiddleware;
use App\Core\Middleware\ApiKeyMiddleware;
use App\Core\Middleware\AuthMiddleware;
use App\Core\Middleware\CsrfMiddleware;
use App\Core\Middleware\GuestMiddleware;
use RuntimeException;
use Throwable;

class Router
{
    /** @var array<int, array{method: string, path: string, regex: string, handler: mixed, middleware: array}> */
    private array $routes = [];

    private string $prefix = '';

    /** @var array<int, string> */
    private array $middleware = [];

    /** @var array<string, class-string> */
    private array $middlewareMap = [
        'auth' => AuthMiddleware::class,
        'admin' => AdminMiddleware::class,
        'guest' => GuestMiddleware::class,
        'csrf' => CsrfMiddleware::class,
        'api' => ApiKeyMiddleware::class,
    ];

    public function get(string $path, mixed $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, mixed $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, mixed $handler, array $middleware = []): void
    {
        $this->add('PUT', $path, $handler, $middleware);
    }

    public function patch(string $path, mixed $handler, array $middleware = []): void
    {
        $this->add('PATCH', $path, $handler, $middleware);
    }

    public function delete(string $path, mixed $handler, array $middleware = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware);
    }

    public function group(string $prefix, array $middleware, callable $callback): void
    {
        $previousPrefix = $this->prefix;
        $previousMiddleware = $this->middleware;

        $this->prefix = rtrim($this->prefix . '/' . trim($prefix, '/'), '/');
        $this->middleware = array_merge($this->middleware, $middleware);

        try {
            $callback($this);
        } finally {
            $this->prefix = $previousPrefix;
            $this->middleware = $previousMiddleware;
        }
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            $methodMatches = $route['method'] === $method
                || ($method === 'HEAD' && $route['method'] === 'GET');

            if (!$methodMatches) {
                continue;
            }

            if (preg_match($route['regex'], $path, $matches) !== 1) {
                continue;
            }

            $params = [];

            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }

            return $this->runPipeline($route, $request, $params);
        }

        throw HttpException::notFound();
    }

    private function add(string $method, string $path, mixed $handler, array $middleware): void
    {
        $fullPath = '/' . trim($this->prefix . '/' . trim($path, '/'), '/');

        if ($fullPath === '//') {
            $fullPath = '/';
        }

        $this->routes[] = [
            'method' => $method,
            'path' => $fullPath,
            'regex' => $this->compilePath($fullPath),
            'handler' => $handler,
            'middleware' => array_merge($this->middleware, $middleware),
        ];
    }

    private function compilePath(string $path): string
    {
        if ($path === '/') {
            return '#^/$#';
        }

        $segments = explode('/', trim($path, '/'));
        $parts = [];

        foreach ($segments as $segment) {
            if (preg_match('/^\{([A-Za-z_][A-Za-z0-9_]*)\}$/', $segment, $matches) === 1) {
                $parts[] = '(?P<' . $matches[1] . '>[^/]+)';
            } else {
                $parts[] = preg_quote($segment, '#');
            }
        }

        return '#^/' . implode('/', $parts) . '$#';
    }

    private function runPipeline(array $route, Request $request, array $params): Response
    {
        $core = function (Request $currentRequest) use ($route, $params): Response {
            return $this->invokeHandler($route['handler'], $currentRequest, $params);
        };

        foreach (array_reverse($route['middleware']) as $name) {
            $middleware = $this->resolveMiddleware($name);
            $next = $core;

            $core = static function (Request $currentRequest) use ($middleware, $next): Response {
                return $middleware->handle($currentRequest, $next);
            };
        }

        try {
            return $core($request);
        } catch (Throwable $e) {
            throw $e;
        }
    }

    private function invokeHandler(mixed $handler, Request $request, array $params): Response
    {
        if (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;

            if (!class_exists($class)) {
                throw new RuntimeException('Controller not found: ' . (string) $class);
            }

            $controller = new $class();

            if (!method_exists($controller, (string) $method)) {
                throw new RuntimeException('Controller action not found: ' . (string) $method);
            }

            $response = $controller->{$method}($request, ...array_values($params));
        } elseif (is_callable($handler)) {
            $response = $handler($request, ...array_values($params));
        } else {
            throw new RuntimeException('Invalid route handler.');
        }

        if (!$response instanceof Response) {
            throw new RuntimeException('Route handlers must return a Response.');
        }

        return $response;
    }

    private function resolveMiddleware(string $name): object
    {
        $class = $this->middlewareMap[$name] ?? $name;

        if (!class_exists($class)) {
            throw new RuntimeException('Middleware not found: ' . $name);
        }

        return new $class();
    }
}
