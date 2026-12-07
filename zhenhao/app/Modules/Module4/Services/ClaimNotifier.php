<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Sends claim notifications through Module 1's Notification API.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Services;

use App\Core\Logger;
use App\Modules\Module4\Models\OwnershipClaim;
use App\Modules\Module1\Models\User;
use Throwable;

class ClaimNotifier
{
    public function __construct(private ?NotificationApiClient $client = null)
    {
        $this->client ??= new NotificationApiClient();
    }

    public function notify(
        User $user,
        string $title,
        string $message,
        string $type,
        ?string $relatedReference = null
    ): void {
        try {
            $this->client->send([
                'recipientUserId' => (int) $user->id,
                'recipientEmail' => (string) $user->email,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'relatedReference' => $relatedReference,
            ]);
        } catch (Throwable $e) {
            Logger::error('Notification API call failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'title' => $title,
            ]);
        }
    }

    public function notifyAdmins(string $title, string $message, string $type, ?string $reference = null): void
    {
        $admins = User::query()
            ->where('role', 'admin')
            ->where('is_active', 1)
            ->get();

        foreach ($admins as $admin) {
            if ($admin instanceof User) {
                $this->notify($admin, $title, $message, $type, $reference);
            }
        }
    }

    public function notifyClaimant(
        OwnershipClaim $claim,
        string $title,
        string $message,
        string $type
    ): void {
        $claimant = $claim->claimant();

        if ($claimant instanceof User) {
            $this->notify($claimant, $title, $message, $type, (string) $claim->claim_reference);
        }
    }
}
