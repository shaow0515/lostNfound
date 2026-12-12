<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * PDO connection factory with nested transaction (savepoint) support.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;

class Database
{
    private static ?PDO $connection = null;
    private static int $transactionLevel = 0;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $config = config('database', []);
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'] ?? '127.0.0.1',
            (int) ($config['port'] ?? 3306),
            $config['database'] ?? 'tulfms_db',
            $config['charset'] ?? 'utf8mb4'
        );

        self::$connection = new PDO(
            $dsn,
            (string) ($config['username'] ?? 'root'),
            (string) ($config['password'] ?? ''),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]
        );

        return self::$connection;
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $level = self::$transactionLevel;

        try {
            if ($level === 0) {
                $pdo->beginTransaction();
            } else {
                $pdo->exec('SAVEPOINT trans_' . $level);
            }

            self::$transactionLevel++;

            try {
                $result = $callback();
            } finally {
                self::$transactionLevel--;
            }

            if ($level === 0) {
                $pdo->commit();
            } else {
                $pdo->exec('RELEASE SAVEPOINT trans_' . $level);
            }

            return $result;
        } catch (Throwable $e) {
            if ($level === 0) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            } else {
                $pdo->exec('ROLLBACK TO SAVEPOINT trans_' . $level);
                $pdo->exec('RELEASE SAVEPOINT trans_' . $level);
            }

            throw $e;
        }
    }

    public static function disconnect(): void
    {
        self::$connection = null;
        self::$transactionLevel = 0;
    }
}
