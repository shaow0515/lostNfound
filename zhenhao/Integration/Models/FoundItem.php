<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Claim-side found-item projection. Found-item management belongs to shaowei.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Integration\Models;

use App\Core\Model;
use App\Integration\Models\User;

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
