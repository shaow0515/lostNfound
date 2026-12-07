<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Collection appointment arranged for an approved claim.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Models;

use App\Core\Model;
use App\Modules\Module1\Models\User;

class CollectionArrangement extends Model
{
    protected static string $table = 'collection_arrangements';

    protected static array $fillable = [
        'claim_id',
        'scheduled_at',
        'location',
        'instructions',
        'status',
        'arranged_by',
    ];

    protected static array $casts = [
        'id' => 'int',
        'claim_id' => 'int',
        'arranged_by' => 'int',
    ];

    public function claim(): ?OwnershipClaim
    {
        return $this->belongsTo(OwnershipClaim::class, 'claim_id');
    }

    public function arranger(): ?User
    {
        return $this->belongsTo(User::class, 'arranged_by');
    }

    public function isScheduled(): bool
    {
        return $this->status === 'scheduled';
    }
}
