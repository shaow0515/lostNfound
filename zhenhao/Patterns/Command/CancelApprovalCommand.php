<?php
// Module owner: Liew Zheng Hao.
declare(strict_types=1);
namespace App\Patterns\Command;

use App\Services\ClaimWorkflow;

class CancelApprovalCommand extends AbstractClaimCommand
{
    public function __construct(ClaimWorkflow $workflow, private readonly string $reason)
    {
        parent::__construct($workflow);
    }

    public function name(): string { return 'cancel_approval'; }
    protected function allowedStatuses(): array { return ['approved', 'collection_arranged']; }

    protected function perform(): null
    {
        $reason = trim($this->reason);
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 1000) {
            throw new InvalidClaimActionException('Provide a cancellation reason of 5–1000 characters.');
        }
        $this->workflow->assertReservedItem();
        $collection = $this->workflow->claim()->collection();
        if ($collection !== null) {
            if ($collection->status !== 'scheduled') {
                throw new InvalidClaimActionException('Only a scheduled collection can be cancelled.');
            }
            $collection->status = 'cancelled';
            $collection->save();
        }
        $this->workflow->transitionTo('rejected', ['decision_remarks' => 'Approval cancelled: ' . $reason],
            'Approval cancelled: ' . $reason, 'Claim approval cancelled',
            'The approval was cancelled. Please review the administrator remarks.', 'unclaimed');
        return null;
    }
}
