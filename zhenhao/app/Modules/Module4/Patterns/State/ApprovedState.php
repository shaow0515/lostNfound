<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * State pattern: an approved claim waiting for a collection appointment.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Patterns\State;

use App\Core\Database;
use App\Modules\Module4\Models\CollectionArrangement;
use App\Modules\Module4\Services\ClaimWorkflow;
use DomainException;

class ApprovedState extends AbstractClaimState
{
    public function key(): string
    {
        return 'approved';
    }

    public function label(): string
    {
        return 'Approved';
    }

    public function allowedActions(): array
    {
        return ['arrange_collection'];
    }

    public function arrangeCollection(ClaimWorkflow $workflow, array $data): CollectionArrangement
    {
        $this->ensureReviewer($workflow);

        $scheduledAt = trim((string) ($data['scheduled_at'] ?? ''));
        $location = trim((string) ($data['location'] ?? ''));
        $instructions = trim((string) ($data['instructions'] ?? ''));

        $timestamp = strtotime($scheduledAt);

        if ($timestamp === false) {
            throw new DomainException('Please provide a valid collection date and time.');
        }

        if ($timestamp <= time()) {
            throw new DomainException('The collection date and time must be in the future.');
        }

        if ($location === '' || mb_strlen($location) > 150) {
            throw new DomainException('A collection location of up to 150 characters is required.');
        }

        if (mb_strlen($instructions) > 1000) {
            throw new DomainException('Collection instructions may not exceed 1000 characters.');
        }

        if ($workflow->claim()->collection() !== null) {
            throw new DomainException('A collection appointment already exists for this claim.');
        }

        return Database::transaction(function () use ($workflow, $timestamp, $location, $instructions): CollectionArrangement {
            $collection = CollectionArrangement::create([
                'claim_id' => $workflow->claim()->id,
                'scheduled_at' => date('Y-m-d H:i:s', $timestamp),
                'location' => $location,
                'instructions' => $instructions !== '' ? $instructions : null,
                'status' => 'scheduled',
                'arranged_by' => $workflow->actor()->id,
            ]);

            $workflow->transitionTo(
                'collection_arranged',
                [],
                'Collection arranged for ' . date('d M Y, h:i A', $timestamp) . ' at ' . $location . '.',
                'Collection arranged',
                'Your item is ready for collection on ' . date('d M Y, h:i A', $timestamp) . ' at ' . $location . '.',
                'reserved'
            );

            return $collection;
        });
    }
}
