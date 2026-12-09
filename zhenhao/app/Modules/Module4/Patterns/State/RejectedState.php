<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * State pattern: a rejected claim (terminal state).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Patterns\State;

class RejectedState extends AbstractClaimState
{
    public function key(): string
    {
        return 'rejected';
    }

    public function label(): string
    {
        return 'Rejected';
    }
}
