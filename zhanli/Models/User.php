<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    public const ROLES = ['Student', 'Company Representative', 'Academic Supervisor', 'Administrator'];
    public const STATUSES = ['Active', 'Suspended'];

    protected $table = 'users';
    protected $primaryKey = 'user_id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['user_id', 'full_name', 'email', 'phone', 'password_hash', 'role', 'status'];
    protected $hidden = ['password_hash'];

    public static function findByIdentifier(string $identifier): ?self
    {
        return self::query()
            ->where('user_id', $identifier)
            ->orWhere('email', mb_strtolower($identifier))
            ->first();
    }

    public function isActive(): bool
    {
        return $this->status === 'Active';
    }
}
