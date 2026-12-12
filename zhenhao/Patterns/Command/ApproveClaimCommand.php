<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS - Module 4: request to approve a claim and reserve the item.
 * Author: Liew Zheng Hao
 */

declare(strict_types=1);

namespace App\Patterns\Command;

use App\Services\ClaimWorkflow;

class ApproveClaimCommand extends AbstractClaimCommand
{
    public function __construct(ClaimWorkflow $workflow, private readonly string $remarks)
    {
        parent::__construct($workflow);
    }

    public function name(): string
    {
        return 'approve';
    }

    protected function allowedStatuses(): array
    {
        return ['submitted', 'under_review'];
    }

    protected function perform(): null
    {
        $remarks = trim($this->remarks);

        if ($remarks === '') {
            throw new InvalidClaimActionException('Verification remarks are required when approving a claim.');
        }

        $this->workflow->assertItemAvailableForApproval();

        $this->workflow->transitionTo(
            'approved',
            [
                'verified_by' => $this->workflow->actor()->id,
                'verified_at' => date('Y-m-d H:i:s'),
                'decision_remarks' => $remarks,
            ],
            $remarks,
            'Ownership claim approved',
            'Your ownership claim has been approved. Collection details will be arranged shortly.',
            'reserved'
        );

        return null;
    }
}
