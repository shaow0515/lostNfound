<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS - Module 4: request to reject a claim with a recorded reason.
 * Author: Liew Zheng Hao
 */

declare(strict_types=1);

namespace App\Patterns\Command;

use App\Services\ClaimWorkflow;

class RejectClaimCommand extends AbstractClaimCommand
{
    public function __construct(ClaimWorkflow $workflow, private readonly string $remarks)
    {
        parent::__construct($workflow);
    }

    public function name(): string
    {
        return 'reject';
    }

    protected function allowedStatuses(): array
    {
        return ['submitted', 'under_review'];
    }

    protected function perform(): null
    {
        $remarks = trim($this->remarks);

        if ($remarks === '') {
            throw new InvalidClaimActionException('A rejection reason is required.');
        }

        $this->workflow->transitionTo(
            'rejected',
            [
                'verified_by' => $this->workflow->actor()->id,
                'verified_at' => date('Y-m-d H:i:s'),
                'decision_remarks' => $remarks,
            ],
            $remarks,
            'Ownership claim rejected',
            'Your ownership claim was not approved. Please review the administrator remarks.'
        );

        return null;
    }
}
