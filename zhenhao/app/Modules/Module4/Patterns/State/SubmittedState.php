<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * State pattern: a newly submitted claim awaiting administrator review.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Patterns\State;

use App\Modules\Module4\Services\ClaimWorkflow;

class SubmittedState extends AbstractClaimState
{
    public function key(): string
    {
        return 'submitted';
    }

    public function label(): string
    {
        return 'Submitted';
    }

    public function allowedActions(): array
    {
        return ['begin_review', 'approve', 'reject'];
    }

    public function beginReview(ClaimWorkflow $workflow, ?string $remarks = null): void
    {
        $this->ensureReviewer($workflow);

        $workflow->transitionTo(
            'under_review',
            [],
            $remarks !== null && trim($remarks) !== '' ? trim($remarks) : 'Administrator started claim verification.',
            'Claim under review',
            'Your ownership claim is now being reviewed by an administrator.',
            null
        );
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
