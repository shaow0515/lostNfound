<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS - Module 4: request to record a successful item handover.
 * Author: Liew Zheng Hao
 */

declare(strict_types=1);

namespace App\Patterns\Command;

use App\Core\Database;
use App\Models\Handover;
use App\Services\ClaimWorkflow;
use DomainException;

class ConfirmHandoverCommand extends AbstractClaimCommand
{
    public function __construct(ClaimWorkflow $workflow, private readonly array $data)
    {
        parent::__construct($workflow);
    }

    public function name(): string
    {
        return 'confirm_handover';
    }

    protected function allowedStatuses(): array
    {
        return ['collection_arranged'];
    }

    protected function perform(): Handover
    {

        $this->workflow->assertReservedItem();

        $receivedBy = trim((string) ($this->data['received_by_name'] ?? ''));
        $idNumber = trim((string) ($this->data['received_by_id_number'] ?? ''));
        $handoverAt = trim((string) ($this->data['handover_at'] ?? ''));
        $remarks = trim((string) ($this->data['remarks'] ?? ''));

        if ($receivedBy === '' || mb_strlen($receivedBy) > 150) {
            throw new DomainException('The name of the person receiving the item is required (maximum 150 characters).');
        }

        if (mb_strlen($idNumber) > 50) {
            throw new DomainException('The recipient ID number may not exceed 50 characters.');
        }

        $timestamp = strtotime($handoverAt);

        if ($timestamp === false) {
            throw new DomainException('Please provide a valid handover date and time.');
        }

        if ($timestamp > time() + 60) {
            throw new DomainException('The handover date and time cannot be in the future.');
        }

        if ($timestamp < \Shared\DateWindow::earliest()->getTimestamp()) {
            throw new DomainException('Choose a handover date within the last ' . \Shared\DateWindow::DAYS . ' days.');
        }

        if (mb_strlen($remarks) > 1000) {
            throw new DomainException('Handover remarks may not exceed 1000 characters.');
        }

        $collection = $this->workflow->claim()->collection();

        if ($collection === null) {
            throw new DomainException('A collection appointment must be arranged before recording a handover.');
        }

        if ($collection->status !== 'scheduled') {
            throw new DomainException('Only a scheduled collection can be handed over.');
        }

        return Database::transaction(function () use (
            $collection,
            $receivedBy,
            $idNumber,
            $timestamp,
            $remarks
        ): Handover {
            $handover = Handover::create([
                'claim_id' => $this->workflow->claim()->id,
                'collection_arrangement_id' => $collection->id,
                'handed_over_by' => $this->workflow->actor()->id,
                'received_by_name' => $receivedBy,
                'received_by_id_number' => $idNumber !== '' ? $idNumber : null,
                'handover_at' => date('Y-m-d H:i:s', $timestamp),
                'remarks' => $remarks !== '' ? $remarks : null,
            ]);

            $collection->status = 'completed';
            $collection->save();

            $this->workflow->transitionTo(
                'handed_over',
                [],
                $remarks !== '' ? $remarks : 'Item handed over to ' . $receivedBy . '.',
                'Item handed over',
                'Your item has been recorded as handed over. Thank you for using TULFMS.',
                'claimed'
            );

            return $handover;
        });
    }
}
