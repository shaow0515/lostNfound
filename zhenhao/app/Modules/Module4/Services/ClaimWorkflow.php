<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * State pattern context: delegates claim actions to the current state.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Modules\Module4\Models\ClaimStatusHistory;
use App\Modules\Module4\Models\CollectionArrangement;
use App\Modules\Module3\Models\FoundItem;
use App\Modules\Module4\Models\Handover;
use App\Modules\Module4\Models\OwnershipClaim;
use App\Modules\Module1\Models\User;
use App\Modules\Module4\Patterns\State\ClaimState;
use App\Modules\Module4\Patterns\State\ClaimStateFactory;

class ClaimWorkflow
{
    private ClaimState $state;
    private ?ClaimNotifier $notifier = null;
    private ?array $deferredNotification = null;

    public function __construct(
        private readonly OwnershipClaim $claim,
        private readonly User $actor
    ) {
        $this->state = ClaimStateFactory::make((string) $claim->status);
    }

    public function claim(): OwnershipClaim
    {
        return $this->claim;
    }

    public function actor(): User
    {
        return $this->actor;
    }

    public function state(): ClaimState
    {
        return $this->state;
    }

    /** @return array<int, string> */
    public function allowedActions(): array
    {
        return $this->state->allowedActions();
    }

    public function can(string $action): bool
    {
        return in_array($action, $this->allowedActions(), true);
    }

    public function beginReview(?string $remarks = null): void
    {
        $this->state->beginReview($this, $remarks);
    }

    public function approve(string $remarks): void
    {
        $this->state->approve($this, $remarks);
    }

    public function reject(string $remarks): void
    {
        $this->state->reject($this, $remarks);
    }

    public function arrangeCollection(array $data): CollectionArrangement
    {
        $result = $this->state->arrangeCollection($this, $data);
        $this->sendDeferredNotification();
        return $result;
    }

    public function confirmHandover(array $data): Handover
    {
        $result = $this->state->confirmHandover($this, $data);
        $this->sendDeferredNotification();
        return $result;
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
     * Persist a state transition, write the audit trail and update the local
     * found-item mirror. States call this; controllers must not call it directly.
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

        $this->state = ClaimStateFactory::make($status);

        if ($notificationTitle !== '') {
            $notification = [$notificationTitle, $notificationMessage, $status];
            if (in_array($status, ['collection_arranged', 'handed_over'], true)) {
                $this->deferredNotification = $notification;
            } else {
                $this->notifyClaimant(...$notification);
            }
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
