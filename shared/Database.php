<?php

declare(strict_types=1);

namespace Shared;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class Database
{
    private static array $connections = [];
    private static int $level = 0;

    public static function config(string $module): array
    {
        if (!in_array($module, ['team', 'claims'], true)) {
            throw new InvalidArgumentException(
                'Invalid database module.',
            );
        }
        $host = Settings::get('SHARED_DB_HOST', '127.0.0.1');
        $name = Settings::get(
            $module === 'team' ? 'SHARED_TEAM_DB' : 'SHARED_CLAIM_DB',
        );
        $username = Settings::get('SHARED_DB_USER');
        $port = (int) Settings::get('SHARED_DB_PORT', '3306');
        if (
            !preg_match('/^[a-z0-9.-]+$/iD', $host) ||
            !preg_match('/^[a-z0-9_]{1,64}$/iD', $name) ||
            $username === '' ||
            $port < 1 ||
            $port > 65535
        ) {
            throw new RuntimeException(
                'Set the shared database host, port, schema names and username locally.',
            );
        }
        if (
            Settings::get('SHARED_TEAM_DB') ===
            Settings::get('SHARED_CLAIM_DB')
        ) {
            throw new RuntimeException(
                'Choose separate schemas on the same MySQL server for team accounts and claims.',
            );
        }
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if (
            !in_array(
                strtolower($host),
                ['localhost', '127.0.0.1'],
                true,
            )
        ) {
            $ca = Settings::get('SHARED_DB_SSL_CA');
            if ($ca === '' || !is_readable($ca)) {
                throw new RuntimeException(
                    'Set SHARED_DB_SSL_CA to the database provider CA certificate.',
                );
            }
            $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        return [
            'driver' => 'mysql',
            'host' => $host,
            'port' => $port,
            'database' => $name,
            'username' => $username,
            'password' => Settings::get('SHARED_DB_PASSWORD'),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'timezone' => '+08:00',
            'strict' => true,
            'options' => $options,
        ];
    }

    public static function pdo(string $module): PDO
    {
        if (!isset(self::$connections[$module])) {
            $config = self::config($module);
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $config['host'],
                $config['port'],
                $config['database'],
            );
            $pdo = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $config['options'],
            );
            $pdo->exec("SET time_zone = '+08:00'");
            self::$connections[$module] = $pdo;
        }
        return self::$connections[$module];
    }

    // Entry points used by the original claim module.
    public static function connection(): PDO
    {
        return self::pdo('claims');
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $depth = self::$level++;
        $savepoint = 'claim_transaction_' . $depth;
        try {
            if ($depth === 0) {
                $pdo->beginTransaction();
            } else {
                $pdo->exec('SAVEPOINT ' . $savepoint);
            }
            $result = $callback();
            if ($depth === 0) {
                $pdo->commit();
            } else {
                $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            }
            return $result;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                if ($depth === 0) {
                    $pdo->rollBack();
                } else {
                    $pdo->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
                }
            }
            throw $exception;
        } finally {
            self::$level--;
        }
    }

    public static function disconnect(): void
    {
        unset(self::$connections['claims']);
        self::$level = 0;
    }
}
