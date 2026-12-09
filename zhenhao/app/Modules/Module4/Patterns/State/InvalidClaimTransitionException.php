<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Raised when an action is not permitted in the claim's current state.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Patterns\State;

use DomainException;

class InvalidClaimTransitionException extends DomainException
{
}
