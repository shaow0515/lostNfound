<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Resolves the linked claim identity after the shared team login.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core;

use App\Integration\Models\User;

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
