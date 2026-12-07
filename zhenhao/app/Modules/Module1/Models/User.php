<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * User entity (shared with Module 1).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module1\Models;

use App\Core\Model;

class User extends Model
{
    protected static string $table = 'users';

    protected static array $fillable = [
        'name',
        'email',
        'password_hash',
        'role',
        'phone',
        'student_staff_id',
        'is_active',
    ];

    protected static array $hidden = ['password_hash'];

    protected static array $casts = [
        'id' => 'int',
        'is_active' => 'bool',
    ];

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['staff', 'admin'], true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'admin' => 'Administrator',
            'staff' => 'Staff',
            default => 'Student',
        };
    }

    /** @return array<int, Notification> */
    public function notifications(): array
    {
        return Notification::query()
            ->where('user_id', $this->id)
            ->orderBy('created_at', 'desc')
            ->get();
    }
}
