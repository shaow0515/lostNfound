<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * State pattern: common contract for every claim lifecycle state.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Patterns\State;

use App\Modules\Module4\Models\CollectionArrangement;
use App\Modules\Module4\Models\Handover;
use App\Modules\Module4\Services\ClaimWorkflow;

interface ClaimState
{
    public function key(): string;

    public function label(): string;

    /** @return array<int, string> */
    public function allowedActions(): array;

    public function beginReview(ClaimWorkflow $workflow, ?string $remarks = null): void;

    public function approve(ClaimWorkflow $workflow, string $remarks): void;

    public function reject(ClaimWorkflow $workflow, string $remarks): void;

    public function arrangeCollection(ClaimWorkflow $workflow, array $data): CollectionArrangement;

    public function confirmHandover(ClaimWorkflow $workflow, array $data): Handover;
}
