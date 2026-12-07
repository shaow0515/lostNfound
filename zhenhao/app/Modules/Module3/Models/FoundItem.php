<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Found item entity (owned by Module 3; local mirror used for the demo API).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module3\Models;

use App\Core\Model;
use App\Modules\Module1\Models\User;

class FoundItem extends Model
{
    protected static string $table = 'found_items';

    protected static array $fillable = [
        'item_name',
        'description',
        'category',
        'found_location',
        'found_date',
        'photo_path',
        'status',
        'registered_by',
    ];

    protected static array $casts = [
        'id' => 'int',
        'registered_by' => 'int',
    ];

    public function isClaimable(): bool
    {
        return $this->status === 'unclaimed';
    }

    public function registrar(): ?User
    {
        return $this->belongsTo(User::class, 'registered_by');
    }
}
