<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Immutable audit trail for claim status changes.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Integration\Models\User;

class ClaimStatusHistory extends Model
{
    protected static string $table = 'claim_status_history';

    protected static array $fillable = [
        'claim_id',
        'from_status',
        'to_status',
        'changed_by',
        'remarks',
    ];

    protected static array $casts = [
        'id' => 'int',
        'claim_id' => 'int',
        'changed_by' => 'int',
    ];

    public function claim(): ?OwnershipClaim
    {
        return $this->belongsTo(OwnershipClaim::class, 'claim_id');
    }

    public function changedBy(): ?User
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
