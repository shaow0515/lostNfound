<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Local stand-in for Module 1's Notification API (used in demo/local mode).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module1\Services;

use App\Core\IntegrationException;
use App\Modules\Module1\Models\Notification;
use App\Modules\Module1\Models\User;
use PDOException;

class MockNotificationService
{
    /** @return array<string, mixed> */
    public static function send(array $payload): array
    {
        $requestId = trim((string) ($payload['requestID'] ?? ''));
        $recipientId = (int) ($payload['recipientUserId'] ?? 0);
        $title = trim((string) ($payload['title'] ?? ''));
        $message = trim((string) ($payload['message'] ?? ''));
        $type = trim((string) ($payload['type'] ?? 'claim'));
        $reference = isset($payload['relatedReference'])
            ? trim((string) $payload['relatedReference'])
            : null;

        if ($requestId !== '') {
            $existing = Notification::query()->where('request_id', $requestId)->first();

            if ($existing instanceof Notification) {
                return [
                    'notificationId' => (int) $existing->id,
                    'delivered' => true,
                    'duplicate' => true,
                ];
            }
        }

        $user = User::find($recipientId);

        if (!$user instanceof User) {
            throw new IntegrationException('Notification recipient was not found.');
        }

        if ($title === '' || $message === '') {
            throw new IntegrationException('Notification title and message are required.');
        }

        try {
            $notification = Notification::create([
                'user_id' => $recipientId,
                'request_id' => $requestId !== '' ? $requestId : null,
                'title' => mb_substr($title, 0, 150),
                'message' => mb_substr($message, 0, 2000),
                'type' => mb_substr($type, 0, 50),
                'related_reference' => $reference !== null && $reference !== '' ? mb_substr($reference, 0, 50) : null,
                'is_read' => 0,
            ]);
        } catch (PDOException $e) {
            if ($requestId !== '' && (string) $e->getCode() === '23000') {
                $existing = Notification::query()->where('request_id', $requestId)->first();

                if ($existing instanceof Notification) {
                    return [
                        'notificationId' => (int) $existing->id,
                        'delivered' => true,
                        'duplicate' => true,
                    ];
                }
            }

            throw $e;
        }

        return [
            'notificationId' => (int) $notification->id,
            'delivered' => true,
            'duplicate' => false,
        ];
    }
}
