<?php

declare(strict_types=1);

namespace Shared;

use RuntimeException;

final class Identity
{
    public const COOKIE = 'TULFMS_SESSION';
    public const USER_KEY = 'tulfms_user_id';

    public static function start(): void
    {
        ini_set('session.use_strict_mode', '1');
        session_name(self::COOKIE);
        $base = parse_url(Settings::publicUrl(), PHP_URL_PATH) ?: '';
        session_set_cookie_params([
            'path' => rtrim($base, '/') . '/',
            'secure' =>
                parse_url(Settings::publicUrl(), PHP_URL_SCHEME) ===
                'https',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function read(): ?array
    {
        $id = $_COOKIE[self::COOKIE] ?? null;
        if (
            !is_string($id) ||
            !preg_match('/^[A-Za-z0-9,-]{16,128}$/D', $id)
        ) {
            return null;
        }
        session_name(self::COOKIE);
        session_id($id);
        session_start([
            'read_and_close' => true,
            'use_strict_mode' => true,
            'use_cookies' => false,
            'use_only_cookies' => true,
            'cache_limiter' => '',
        ]);
        return self::validate($_SESSION ?? []);
    }

    public static function validate(array $session): ?array
    {
        $id = $session[self::USER_KEY] ?? null;
        $version = $session['tulfms_session_version'] ?? null;
        if (
            !is_string($id) ||
            !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $id) ||
            !is_scalar($version)
        ) {
            return null;
        }
        $query = Database::pdo('team')->prepare(
            "SELECT user_id, full_name, email, phone, role, session_version FROM users WHERE user_id = ? AND status = 'Active'",
        );
        $query->execute([$id]);
        $user = $query->fetch();
        if (
            !$user ||
            !hash_equals(
                (string) $user['session_version'],
                (string) $version,
            )
        ) {
            return null;
        }
        return $user;
    }

    public static function registrationUser(string $username, string $email): ?array
    {
        $actor = self::validate($_SESSION);
        if (!$actor || $actor['role'] !== 'Administrator') { return null; }
        if ($username === '' || mb_strlen($username) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) { return null; }
        $query = Database::pdo('team')->prepare("SELECT user_id,full_name,email,phone,role FROM users WHERE (user_id=? OR full_name=?) AND email=? AND status='Active' AND role<>'Administrator' LIMIT 2");
        $query->execute([$username, $username, $email]);
        $users = $query->fetchAll();
        return count($users) === 1 ? $users[0] : null;
    }

    public static function role(array $user): string
    {
        return match ($user['role']) {
            'Administrator' => 'admin',
            'Student' => 'student',
            default => 'staff',
        };
    }

    public static function claimId(array $user): int
    {
        return Database::transaction(function () use ($user) {
            $pdo = Database::connection();
            $select = $pdo->prepare(
                'SELECT claim_user_id FROM team_claim_identities WHERE team_user_id = ? FOR UPDATE',
            );
            $select->execute([$user['user_id']]);
            $id = $select->fetchColumn();
            $fields = [
                $user['full_name'],
                $user['email'],
                self::role($user),
                $user['phone'],
            ];
            if (!$id) {
                // The legacy account holds a disabled password; the team login is authoritative.
                $insert = $pdo->prepare(
                    'INSERT INTO users (name,email,role,phone,password_hash,student_staff_id,is_active) VALUES (?,?,?,?,?,?,1)',
                );
                $insert->execute([
                    ...$fields,
                    '!',
                    mb_substr($user['user_id'], 0, 50),
                ]);
                $id = (int) $pdo->lastInsertId();
                if ($id < 1) {
                    throw new RuntimeException(
                        'Unable to link the claim account.',
                    );
                }
                $pdo->prepare(
                    'INSERT INTO team_claim_identities (team_user_id, claim_user_id) VALUES (?, ?)',
                )->execute([$user['user_id'], $id]);
            } else {
                $pdo->prepare(
                    'UPDATE users SET name=?,email=?,role=?,phone=?,is_active=1 WHERE id=?',
                )->execute([...$fields, $id]);
            }
            return (int) $id;
        });
    }
}
