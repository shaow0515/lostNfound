<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * State pattern: base state rejects actions that are invalid for it.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Patterns\State;

use App\Modules\Module4\Models\CollectionArrangement;
use App\Modules\Module4\Models\Handover;
use App\Modules\Module4\Services\ClaimWorkflow;

abstract class AbstractClaimState implements ClaimState
{
    /** @return array<int, string> */
    public function allowedActions(): array
    {
        return [];
    }

    public function beginReview(ClaimWorkflow $workflow, ?string $remarks = null): void
    {
        $this->invalid('start a review of');
    }

    public function approve(ClaimWorkflow $workflow, string $remarks): void
    {
        $this->invalid('approve');
    }

    public function reject(ClaimWorkflow $workflow, string $remarks): void
    {
        $this->invalid('reject');
    }

    public function arrangeCollection(ClaimWorkflow $workflow, array $data): CollectionArrangement
    {
        $this->invalid('arrange collection for');
    }

    public function confirmHandover(ClaimWorkflow $workflow, array $data): Handover
    {
        $this->invalid('record a handover for');
    }

    protected function ensureReviewer(ClaimWorkflow $workflow): void
    {
        $workflow->assertAdmin();
        $workflow->assertNotClaimant();
    }

    protected function invalid(string $action): never
    {
        throw new InvalidClaimTransitionException(
            'Cannot ' . $action . ' a claim in the "' . $this->label() . '" state.'
        );
    }
}
