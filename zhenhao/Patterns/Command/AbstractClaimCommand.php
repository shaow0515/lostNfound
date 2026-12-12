<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS - Module 4: shared status and authorization guards for commands.
 * Author: Liew Zheng Hao
 */

declare(strict_types=1);

namespace App\Patterns\Command;

use App\Services\ClaimWorkflow;
use App\Models\CollectionArrangement;
use App\Models\Handover;

abstract class AbstractClaimCommand implements ClaimCommand
{
    public function __construct(protected readonly ClaimWorkflow $workflow)
    {
    }

    final public function execute(): CollectionArrangement|Handover|null
    {
        return $this->workflow->executeAtomically(function (): CollectionArrangement|Handover|null {
            $this->assertExecutable();
            return $this->perform();
        });
    }

    abstract protected function perform(): CollectionArrangement|Handover|null;

    /** @return array<int, string> */
    abstract protected function allowedStatuses(): array;

    // Availability describes the lifecycle; execution also checks the actor.
    public function canExecute(): bool
    {
        return in_array((string) $this->workflow->claim()->status, $this->allowedStatuses(), true);
    }

    protected function assertExecutable(): void
    {
        if (!$this->canExecute()) {
            throw new InvalidClaimActionException(
                'Cannot perform "' . $this->name() . '" for a claim with status "'
                . $this->workflow->claim()->statusLabel() . '".'
            );
        }

        $this->workflow->assertAdmin();
        $this->workflow->assertNotClaimant();
    }
}
