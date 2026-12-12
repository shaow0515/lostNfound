<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS - Module 4: request to arrange collection for an approved claim.
 * Author: Liew Zheng Hao
 */

declare(strict_types=1);

namespace App\Patterns\Command;

use App\Core\Database;
use App\Models\CollectionArrangement;
use App\Services\ClaimWorkflow;
use DomainException;

class ArrangeCollectionCommand extends AbstractClaimCommand
{
    public function __construct(ClaimWorkflow $workflow, private readonly array $data)
    {
        parent::__construct($workflow);
    }

    public function name(): string
    {
        return 'arrange_collection';
    }

    protected function allowedStatuses(): array
    {
        return ['approved'];
    }

    protected function perform(): CollectionArrangement
    {

        $this->workflow->assertReservedItem();

        $scheduledAt = trim((string) ($this->data['scheduled_at'] ?? ''));
        $location = trim((string) ($this->data['location'] ?? ''));
        $instructions = trim((string) ($this->data['instructions'] ?? ''));
        $timestamp = strtotime($scheduledAt);

        if ($timestamp === false) {
            throw new DomainException('Please provide a valid collection date and time.');
        }

        if ($timestamp <= time() || $timestamp > \Shared\DateWindow::latestAppointment()->getTimestamp()) {
            throw new DomainException('Choose a future collection date within the next ' . \Shared\DateWindow::DAYS . ' days.');
        }

        if ($location === '' || mb_strlen($location) > 150) {
            throw new DomainException('A collection location of up to 150 characters is required.');
        }

        if (mb_strlen($instructions) > 1000) {
            throw new DomainException('Collection instructions may not exceed 1000 characters.');
        }

        if ($this->workflow->claim()->collection() !== null) {
            throw new DomainException('A collection appointment already exists for this claim.');
        }

        return Database::transaction(function () use ($timestamp, $location, $instructions): CollectionArrangement {
            $collection = CollectionArrangement::create([
                'claim_id' => $this->workflow->claim()->id,
                'scheduled_at' => date('Y-m-d H:i:s', $timestamp),
                'location' => $location,
                'instructions' => $instructions !== '' ? $instructions : null,
                'status' => 'scheduled',
                'arranged_by' => $this->workflow->actor()->id,
            ]);

            $this->workflow->transitionTo(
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
