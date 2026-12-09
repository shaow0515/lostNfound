<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * State pattern: a successfully handed-over claim (terminal state).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Patterns\State;

class HandedOverState extends AbstractClaimState
{
    public function key(): string
    {
        return 'handed_over';
    }

    public function label(): string
    {
        return 'Handed Over';
    }
}
