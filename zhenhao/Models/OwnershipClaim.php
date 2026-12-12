<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Ownership claim entity and its object relationships.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Integration\Models\User;
use App\Integration\Models\FoundItem;

class OwnershipClaim extends Model
{
    protected static string $table = 'ownership_claims';

    protected static array $fillable = [
        'claim_reference',
        'found_item_id',
        'claimant_id',
        'status',
        'item_name',
        'item_description',
        'found_location',
        'found_date',
        'claimant_description',
        'proof_details',
        'lost_date',
        'lost_location',
        'contact_phone',
        'decision_remarks',
        'verified_by',
        'verified_at',
    ];

    protected static array $casts = [
        'id' => 'int',
        'found_item_id' => 'int',
        'claimant_id' => 'int',
        'verified_by' => 'int',
    ];

    public function claimant(): ?User
    {
        return $this->belongsTo(User::class, 'claimant_id');
    }

    public function foundItem(): ?FoundItem
    {
        return $this->belongsTo(FoundItem::class, 'found_item_id');
    }

    public function verifier(): ?User
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** @return array<int, ClaimEvidence> */
    public function evidence(): array
    {
        return ClaimEvidence::query()
            ->where('claim_id', $this->id)
            ->orderBy('id', 'asc')
            ->get();
    }

    /** @return array<int, ClaimStatusHistory> */
    public function statusHistory(): array
    {
        return ClaimStatusHistory::query()
            ->where('claim_id', $this->id)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();
    }

    public function collection(): ?CollectionArrangement
    {
        $collection = CollectionArrangement::query()
            ->where('claim_id', $this->id)
            ->first();

        return $collection instanceof CollectionArrangement ? $collection : null;
    }

    public function handover(): ?Handover
    {
        $handover = Handover::query()
            ->where('claim_id', $this->id)
            ->first();

        return $handover instanceof Handover ? $handover : null;
    }

    public function isDecided(): bool
    {
        return in_array($this->status, ['approved', 'rejected', 'collection_arranged', 'handed_over'], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, ['rejected', 'handed_over'], true);
    }

    public function decisionOutcome(): string
    {
        return match ($this->status) {
            'approved', 'collection_arranged', 'handed_over' => 'approved',
            'rejected' => 'rejected',
            default => 'pending',
        };
    }

    public function statusLabel(): string
    {
        if ($this->status === 'rejected' && str_starts_with((string) $this->decision_remarks, 'Approval cancelled: ')) {
            return 'Approval cancelled';
        }
        return status_label($this->status);
    }
}
