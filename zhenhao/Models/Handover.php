<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Record of a successful item handover.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Integration\Models\User;

class Handover extends Model
{
    protected static string $table = 'handovers';

    protected static array $fillable = [
        'claim_id',
        'collection_arrangement_id',
        'handed_over_by',
        'received_by_name',
        'received_by_id_number',
        'handover_at',
        'remarks',
    ];

    protected static array $casts = [
        'id' => 'int',
        'claim_id' => 'int',
        'collection_arrangement_id' => 'int',
        'handed_over_by' => 'int',
    ];

    public function claim(): ?OwnershipClaim
    {
        return $this->belongsTo(OwnershipClaim::class, 'claim_id');
    }

    public function collection(): ?CollectionArrangement
    {
        return $this->belongsTo(CollectionArrangement::class, 'collection_arrangement_id');
    }

    public function officer(): ?User
    {
        return $this->belongsTo(User::class, 'handed_over_by');
    }
}
