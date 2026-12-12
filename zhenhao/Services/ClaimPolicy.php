<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Object-level authorization rules for claims and evidence.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\ClaimEvidence;
use App\Models\OwnershipClaim;
use App\Integration\Models\User;

class ClaimPolicy
{
    public static function view(User $user, OwnershipClaim $claim): bool
    {
        return $user->isAdmin() || (int) $claim->claimant_id === (int) $user->id;
    }

    public static function downloadEvidence(User $user, ClaimEvidence $evidence): bool
    {
        $claim = OwnershipClaim::find($evidence->claim_id);

        return $claim instanceof OwnershipClaim && self::view($user, $claim);
    }

    public static function review(User $user, OwnershipClaim $claim): bool
    {
        return $user->isAdmin() && (int) $claim->claimant_id !== (int) $user->id;
    }

    public static function arrangeCollection(User $user, OwnershipClaim $claim): bool
    {
        return self::review($user, $claim);
    }

    public static function recordHandover(User $user, OwnershipClaim $claim): bool
    {
        return self::review($user, $claim);
    }
}
