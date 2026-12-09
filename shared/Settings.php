<?php

declare(strict_types=1);

namespace Shared;

use Dotenv\Dotenv;
use RuntimeException;

final class Settings
{
    private static ?array $file = null;

    public static function get(
        string $key,
        string $default = '',
    ): string {
        $value = getenv($key);
        if ($value !== false) {
            return $value;
        }
        self::$file ??= Dotenv::createArrayBacked(
            dirname(__DIR__),
        )->safeLoad();

        return (string) (self::$file[$key] ?? $default);
    }

    public static function enabled(): bool
    {
        return filter_var(
            self::get('SHARED_INTEGRATION'),
            FILTER_VALIDATE_BOOLEAN,
        );
    }

    public static function publicUrl(string $path = ''): string
    {
        return rtrim(
            self::get('APP_URL', 'http://localhost/lostNfound/public'),
            '/',
        ) . $path;
    }

    public static function teamUrl(
        string $route,
        array $params = [],
    ): string {
        return rtrim(
            self::get('SHARED_TEAM_URL', self::publicUrl('/team')),
            '/',
        ) .
            '/index.php?' .
            http_build_query(['route' => $route] + $params);
    }

    public static function claimUrl(string $path = '/claims'): string
    {
        return rtrim(
            self::get('SHARED_CLAIM_URL', self::publicUrl('/claim')),
            '/',
        ) . $path;
    }

    public static function adminDashboardUrl(mixed $source): ?string
    {
        return in_array($source, ['admin/dashboard', 'admin/overview'], true)
            ? self::teamUrl($source)
            : null;
    }

    public static function serviceKey(): string
    {
        $key = self::get('SHARED_API_KEY');
        if (strlen($key) < 32 || preg_match('/[\r\n]/', $key)) {
            throw new RuntimeException(
                'Set SHARED_API_KEY to a private value with at least 32 characters.',
            );
        }
        return $key;
    }
}
