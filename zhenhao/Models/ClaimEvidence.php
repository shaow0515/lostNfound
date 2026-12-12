<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Supporting evidence attached to an ownership claim.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Integration\Models\User;

class ClaimEvidence extends Model
{
    protected static string $table = 'claim_evidence';

    protected static array $fillable = [
        'claim_id',
        'original_name',
        'stored_name',
        'file_path',
        'mime_type',
        'file_size',
        'uploaded_by',
    ];

    protected static array $casts = [
        'id' => 'int',
        'claim_id' => 'int',
        'file_size' => 'int',
        'uploaded_by' => 'int',
    ];

    public function claim(): ?OwnershipClaim
    {
        return $this->belongsTo(OwnershipClaim::class, 'claim_id');
    }

    public function uploader(): ?User
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return in_array($this->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true);
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    public function humanSize(): string
    {
        $bytes = (int) $this->file_size;

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }
}
