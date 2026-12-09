<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * State pattern: an approved claim with a scheduled collection.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Patterns\State;

use App\Core\Database;
use App\Modules\Module4\Models\Handover;
use App\Modules\Module4\Services\ClaimWorkflow;
use DomainException;

class CollectionArrangedState extends AbstractClaimState
{
    public function key(): string
    {
        return 'collection_arranged';
    }

    public function label(): string
    {
        return 'Collection Arranged';
    }

    public function allowedActions(): array
    {
        return ['confirm_handover'];
    }

    public function confirmHandover(ClaimWorkflow $workflow, array $data): Handover
    {
        $this->ensureReviewer($workflow);

        $receivedBy = trim((string) ($data['received_by_name'] ?? ''));
        $idNumber = trim((string) ($data['received_by_id_number'] ?? ''));
        $handoverAt = trim((string) ($data['handover_at'] ?? ''));
        $remarks = trim((string) ($data['remarks'] ?? ''));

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

        if (mb_strlen($remarks) > 1000) {
            throw new DomainException('Handover remarks may not exceed 1000 characters.');
        }

        $collection = $workflow->claim()->collection();

        if ($collection === null) {
            throw new DomainException('A collection appointment must be arranged before recording a handover.');
        }

        return Database::transaction(function () use (
            $workflow,
            $collection,
            $receivedBy,
            $idNumber,
            $timestamp,
            $remarks
        ): Handover {
            $handover = Handover::create([
                'claim_id' => $workflow->claim()->id,
                'collection_arrangement_id' => $collection->id,
                'handed_over_by' => $workflow->actor()->id,
                'received_by_name' => $receivedBy,
                'received_by_id_number' => $idNumber !== '' ? $idNumber : null,
                'handover_at' => date('Y-m-d H:i:s', $timestamp),
                'remarks' => $remarks !== '' ? $remarks : null,
            ]);

            $collection->status = 'completed';
            $collection->save();

            $workflow->transitionTo(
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
