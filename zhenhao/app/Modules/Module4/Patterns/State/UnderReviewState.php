<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * State pattern: a claim actively being verified by an administrator.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Patterns\State;

use App\Modules\Module4\Services\ClaimWorkflow;

class UnderReviewState extends AbstractClaimState
{
    public function key(): string
    {
        return 'under_review';
    }

    public function label(): string
    {
        return 'Under Review';
    }

    public function allowedActions(): array
    {
        return ['approve', 'reject'];
    }

    public function approve(ClaimWorkflow $workflow, string $remarks): void
    {
        $this->ensureReviewer($workflow);
        $remarks = trim($remarks);

        if ($remarks === '') {
            throw new InvalidClaimTransitionException('Verification remarks are required when approving a claim.');
        }

        $workflow->transitionTo(
            'approved',
            [
                'verified_by' => $workflow->actor()->id,
                'verified_at' => date('Y-m-d H:i:s'),
                'decision_remarks' => $remarks,
            ],
            $remarks,
            'Ownership claim approved',
            'Your ownership claim has been approved. Collection details will be arranged shortly.',
            'reserved'
        );
    }

    public function reject(ClaimWorkflow $workflow, string $remarks): void
    {
        $this->ensureReviewer($workflow);
        $remarks = trim($remarks);

        if ($remarks === '') {
            throw new InvalidClaimTransitionException('A rejection reason is required.');
        }

        $workflow->transitionTo(
            'rejected',
            [
                'verified_by' => $workflow->actor()->id,
                'verified_at' => date('Y-m-d H:i:s'),
                'decision_remarks' => $remarks,
            ],
            $remarks,
            'Ownership claim rejected',
            'Your ownership claim was not approved. Please review the administrator remarks.',
            null
        );
    }
}
