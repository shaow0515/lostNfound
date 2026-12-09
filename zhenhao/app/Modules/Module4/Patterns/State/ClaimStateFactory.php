<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * State pattern: maps persisted claim status to a state object.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Patterns\State;

use InvalidArgumentException;

class ClaimStateFactory
{
    public static function make(string $status): ClaimState
    {
        return match ($status) {
            'submitted' => new SubmittedState(),
            'under_review' => new UnderReviewState(),
            'approved' => new ApprovedState(),
            'rejected' => new RejectedState(),
            'collection_arranged' => new CollectionArrangedState(),
            'handed_over' => new HandedOverState(),
            default => throw new InvalidArgumentException('Unknown ownership claim status: ' . $status),
        };
    }

    /** @return array<int, string> */
    public static function statuses(): array
    {
        return [
            'submitted',
            'under_review',
            'approved',
            'rejected',
            'collection_arranged',
            'handed_over',
        ];
    }
}
