<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * File-based logging for application, security and API events.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core;

class Logger
{
    public static function info(string $message, array $context = []): void
    {
        self::write('app', 'INFO', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('app', 'ERROR', $message, $context);
    }

    public static function security(string $message, array $context = []): void
    {
        self::write('security', 'SECURITY', $message, $context);
    }

    public static function api(string $message, array $context = []): void
    {
        self::write('api', 'API', $message, $context);
    }

    private static function write(string $channel, string $level, string $message, array $context): void
    {
        try {
            $directory = storage_path('logs');

            if (!is_dir($directory)) {
                @mkdir($directory, 0775, true);
            }

            $userId = '-';

            try {
                $userId = (string) (Auth::id() ?? '-');
            } catch (Throwable) {
                // Logging must never break the request.
            }

            $line = sprintf(
                '[%s] %s %s | ip=%s user=%s',
                date('Y-m-d H:i:s'),
                $level,
                $message,
                $_SERVER['REMOTE_ADDR'] ?? 'cli',
                $userId
            );

            if ($context !== []) {
                $line .= ' | ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            }

            @file_put_contents(
                $directory . '/' . $channel . '.log',
                $line . PHP_EOL,
                FILE_APPEND | LOCK_EX
            );
        } catch (Throwable) {
            // Swallow logging failures.
        }
    }
}
