<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS - Module 4: request to start ownership verification.
 * Author: Liew Zheng Hao
 */

declare(strict_types=1);

namespace App\Patterns\Command;

use App\Services\ClaimWorkflow;

class BeginReviewCommand extends AbstractClaimCommand
{
    public function __construct(ClaimWorkflow $workflow, private readonly ?string $remarks = null)
    {
        parent::__construct($workflow);
    }

    public function name(): string
    {
        return 'begin_review';
    }

    protected function allowedStatuses(): array
    {
        return ['submitted'];
    }

    protected function perform(): null
    {

        $this->workflow->transitionTo(
            'under_review',
            [],
            $this->remarks !== null && trim($this->remarks) !== ''
                ? trim($this->remarks)
                : 'Administrator started claim verification.',
            'Claim under review',
            'Your ownership claim is now being reviewed by an administrator.'
        );

        return null;
    }
}
