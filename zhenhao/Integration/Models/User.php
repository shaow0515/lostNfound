<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Claim-side identity projection. Account management belongs to zhanli.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Integration\Models;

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

}
