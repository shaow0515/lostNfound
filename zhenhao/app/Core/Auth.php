<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Session-based authentication with password hashing.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core;

use App\Modules\Module1\Models\User;

class Auth
{
    private static ?User $cachedUser = null;
    private static bool $resolved = false;

    public static function user(): ?User
    {
        if (self::$resolved) {
            return self::$cachedUser;
        }

        self::$resolved = true;
        $id = $_SESSION['auth_user_id'] ?? null;

        if ($id === null) {
            return null;
        }

        $user = User::find((int) $id);

        if (!$user instanceof User || !$user->is_active) {
            self::logout();

            return null;
        }

        return self::$cachedUser = $user;
    }

    public static function attempt(string $email, string $password): bool
    {
        $user = User::query()->where('email', strtolower(trim($email)))->first();

        if (!$user instanceof User || !$user->is_active) {
            return false;
        }

        if (!password_verify($password, (string) $user->password_hash)) {
            return false;
        }

        self::login($user);

        return true;
    }

    public static function login(User $user): void
    {
        Session::regenerate();
        $_SESSION['auth_user_id'] = (int) $user->id;
        self::$cachedUser = $user;
        self::$resolved = true;
        Csrf::rotate();
    }

    public static function logout(): void
    {
        unset($_SESSION['auth_user_id']);
        self::$cachedUser = null;
        self::$resolved = true;

        if (session_status() === PHP_SESSION_ACTIVE) {
            Session::regenerate();
            Csrf::rotate();
        }
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function guest(): bool
    {
        return !self::check();
    }

    public static function id(): ?int
    {
        $user = self::user();

        return $user !== null ? (int) $user->id : null;
    }

    public static function isAdmin(): bool
    {
        return self::user()?->isAdmin() ?? false;
    }

    public static function flush(): void
    {
        self::$cachedUser = null;
        self::$resolved = false;
    }
}
