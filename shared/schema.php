<?php

declare(strict_types=1);

use Shared\Database;
use Shared\Settings;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/load.php';
if (!in_array('--apply', $argv, true)) {
    fwrite(
        STDERR,
        "Usage: php shared/schema.php --apply\nSet both schema names and database credentials in the local environment first.\n",
    );
    exit(2);
}

function installTables(PDO $pdo, string $file): void
{
    $sql = preg_replace('/^\h*--.*$/m', '', file_get_contents($file));
    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement);
        if (preg_match('/^CREATE TABLE\b/i', $statement)) {
            $statement = preg_replace(
                '/^CREATE TABLE\s+(?:IF NOT EXISTS\s+)?/i',
                'CREATE TABLE IF NOT EXISTS ',
                $statement,
            );
            $pdo->exec($statement);
        } elseif (
            preg_match(
                '/^INSERT IGNORE INTO system_settings\b/i',
                $statement,
            )
        ) {
            $pdo->exec($statement);
        }
    }
}

try {
    $root = dirname(__DIR__);
    $team = Database::pdo('team');
    $claims = Database::pdo('claims');

    // Refuse an existing schema that belongs to the other module.
    $teamUsers = $team
        ->query(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users'",
        )
        ->fetchAll(PDO::FETCH_COLUMN);
    $claimUsers = $claims
        ->query(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users'",
        )
        ->fetchAll(PDO::FETCH_COLUMN);
    if (
        ($teamUsers && !in_array('user_id', $teamUsers, true)) ||
        ($claimUsers && !in_array('id', $claimUsers, true))
    ) {
        throw new RuntimeException(
            'Existing users table does not match the selected module schema.',
        );
    }

    installTables($team, $root . '/jiyuan/database/schema.sql');
    $migrations = $root . '/zhanli/database/migrations/';
    installTables($team, $migrations . '20261205_create_users.sql');
    $hasVersion = $team
        ->query(
            "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='session_version'",
        )
        ->fetchColumn();
    if (!(int) $hasVersion) {
        $team->exec(
            'ALTER TABLE users ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 1',
        );
    }
    foreach (glob($migrations . '*_create_*.sql') as $file) {
        if (!str_ends_with($file, '_create_users.sql')) {
            installTables($team, $file);
        }
    }

    // Claim identities own the users referenced by found items and claims.
    installTables($claims, __DIR__ . '/claim-identities.sql');
    installTables($claims, $root . '/shaowei/database/schema.sql');
    installTables($claims, $root . '/zhenhao/database/schema.sql');

    echo "Account/reporting and claim/found-item schemas are ready.\n";
} catch (Throwable $error) {
    fwrite(
        STDERR,
        'Schema setup failed: ' . $error->getMessage() . "\n",
    );
    exit(1);
}
