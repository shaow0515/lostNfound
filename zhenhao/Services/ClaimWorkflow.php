<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Command client and receiver: creates action requests and persists their results.
 *
 * Author: Liew Zheng Hao
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Models\ClaimStatusHistory;
use App\Models\CollectionArrangement;
use App\Integration\Models\FoundItem;
use App\Models\Handover;
use App\Models\OwnershipClaim;
use App\Integration\Models\User;
use App\Patterns\Command\ApproveClaimCommand;
use App\Patterns\Command\ArrangeCollectionCommand;
use App\Patterns\Command\BeginReviewCommand;
use App\Patterns\Command\ClaimCommand;
use App\Patterns\Command\ClaimCommandInvoker;
use App\Patterns\Command\ConfirmHandoverCommand;
use App\Patterns\Command\RejectClaimCommand;
use App\Patterns\Command\CancelApprovalCommand;
use InvalidArgumentException;
use DomainException;
use Throwable;

class ClaimWorkflow
{
    private readonly ClaimCommandInvoker $invoker;
    private ?array $deferredNotification = null;
    private ?FoundItem $lockedItem = null;

    public function __construct(
        private readonly OwnershipClaim $claim,
        private readonly User $actor,
        private ?ClaimNotifier $notifier = null
    ) {
        if (!in_array((string) $claim->status, [
            'submitted', 'under_review', 'approved', 'rejected', 'collection_arranged', 'handed_over',
        ], true)) {
            throw new InvalidArgumentException('Unknown ownership claim status: ' . $claim->status);
        }

        $this->invoker = new ClaimCommandInvoker();
    }

    public function claim(): OwnershipClaim
    {
        return $this->claim;
    }

    public function actor(): User
    {
        return $this->actor;
    }

    /** @return array<int, ClaimCommand> */
    private function commands(): array
    {
        // These requests expose status availability without executing or storing anything.
        return [
            new CancelApprovalCommand($this, ''),
            new BeginReviewCommand($this),
            new ApproveClaimCommand($this, ''),
            new RejectClaimCommand($this, ''),
            new ArrangeCollectionCommand($this, []),
            new ConfirmHandoverCommand($this, []),
        ];
    }

    /** @return array<int, string> */
    public function allowedActions(): array
    {
        return array_values(array_map(
            static fn (ClaimCommand $command): string => $command->name(),
            array_filter($this->commands(), static fn (ClaimCommand $command): bool => $command->canExecute())
        ));
    }

    public function can(string $action): bool
    {
        return in_array($action, $this->allowedActions(), true);
    }

    public function cancelApproval(string $reason): void
    {
        $this->invoker->execute(new CancelApprovalCommand($this, $reason));
    }

    public function beginReview(?string $remarks = null): void
    {
        $this->invoker->execute(new BeginReviewCommand($this, $remarks));
    }

    public function approve(string $remarks): void
    {
        $this->invoker->execute(new ApproveClaimCommand($this, $remarks));
    }

    public function reject(string $remarks): void
    {
        $this->invoker->execute(new RejectClaimCommand($this, $remarks));
    }

    public function arrangeCollection(array $data): CollectionArrangement
    {
        return $this->invoker->execute(new ArrangeCollectionCommand($this, $data));
    }

    public function confirmHandover(array $data): Handover
    {
        return $this->invoker->execute(new ConfirmHandoverCommand($this, $data));
    }

    /** @internal Command execution coordinator; validates fresh data under item/claim locks. */
    public function executeAtomically(callable $operation): CollectionArrangement|Handover|null
    {
        $this->deferredNotification = null;
        try {
            $result = Database::transaction(function () use ($operation): CollectionArrangement|Handover|null {
                // Lock the item first for every command, including competing claims.
                $this->lockedItem = ClaimRecordLock::foundItem((int) $this->claim->found_item_id);
                ClaimRecordLock::refreshClaim($this->claim);
                return $operation();
            });
            $this->sendDeferredNotification();
            return $result;
        } catch (Throwable $error) {
            // A rolled-back save must not leave this workflow with an advanced in-memory status.
            try { $this->claim->refresh(); } catch (Throwable) { }
            throw $error;
        } finally {
            $this->deferredNotification = null;
            $this->lockedItem = null;
        }
    }

    public function assertItemAvailableForApproval(): void
    {
        if ($this->lockedItem?->status !== 'unclaimed' || $this->hasCompetingApprovedClaim()) {
            throw new DomainException('This item is already reserved, returned, or unavailable. Another ownership claim cannot be approved.');
        }
    }

    public function assertReservedItem(): void
    {
        if ($this->lockedItem?->status !== 'reserved' || $this->hasCompetingApprovedClaim()) {
            throw new DomainException('The item must be reserved for this claim before collection or handover.');
        }
    }

    private function hasCompetingApprovedClaim(): bool
    {
        return OwnershipClaim::query()->where('found_item_id', $this->claim->found_item_id)
            ->where('id', '!=', $this->claim->id)
            ->whereIn('status', ['approved', 'collection_arranged', 'handed_over'])->count() > 0;
    }

    public function assertAdmin(): void
    {
        if (!$this->actor->isAdmin()) {
            throw HttpException::forbidden('Only administrators can perform claim verification actions.');
        }
    }

    public function assertNotClaimant(): void
    {
        if ((int) $this->claim->claimant_id === (int) $this->actor->id) {
            throw HttpException::forbidden('You cannot review or decide on your own ownership claim.');
        }
    }

    /**
     * Command receiver operation: persist status, audit history and the local
     * found-item mirror. Commands call this; controllers must not call it directly.
     *
     * @internal
     */
    public function transitionTo(
        string $status,
        array $attributes = [],
        ?string $remarks = null,
        string $notificationTitle = '',
        string $notificationMessage = '',
        ?string $foundItemStatus = null
    ): void {
        $from = (string) $this->claim->status;

        Database::transaction(function () use (
            $from,
            $status,
            $attributes,
            $remarks,
            $foundItemStatus
        ): void {
            $this->claim->fill($attributes);
            $this->claim->status = $status;
            $this->claim->save();

            ClaimStatusHistory::create([
                'claim_id' => $this->claim->id,
                'from_status' => $from,
                'to_status' => $status,
                'changed_by' => $this->actor->id,
                'remarks' => $remarks !== null && trim($remarks) !== ''
                    ? trim($remarks)
                    : 'Status changed from ' . status_label($from) . ' to ' . status_label($status) . '.',
            ]);

            if ($foundItemStatus !== null) {
                $item = FoundItem::find($this->claim->found_item_id);

                if ($item instanceof FoundItem) {
                    $item->status = $foundItemStatus;
                    $item->save();
                }
            }
        });

        if ($notificationTitle !== '') {
            $notification = [$notificationTitle, $notificationMessage, $status];
            $this->deferredNotification = $notification;
        }
    }

    private function sendDeferredNotification(): void
    {
        $pending = $this->deferredNotification;
        $this->deferredNotification = null;
        if ($pending !== null) {
            $this->notifyClaimant(...$pending);
        }
    }

    private function notifyClaimant(string $title, string $message, string $status): void
    {
        $claimant = $this->claim->claimant();

        if (!$claimant instanceof User) {
            return;
        }

        $this->notifier ??= new ClaimNotifier();

        $this->notifier->notify(
            $claimant,
            $title,
            $message,
            'claim_status',
            (string) $this->claim->claim_reference,
            $status
        );
    }
}
