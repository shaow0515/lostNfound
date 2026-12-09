<?php
declare(strict_types=1);

namespace Shared;

use RuntimeException;
use Throwable;

require_once __DIR__ . '/TeamApi.php';

final class NotificationPublisher
{
    public const SOURCES = ['lost_reporting', 'found_items', 'matching', 'unclaimed_items', 'ownership_claims'];

    public static function key(string $source): string
    {
        if (!in_array($source, self::SOURCES, true)) {
            throw new \InvalidArgumentException('Unknown notification source.');
        }
        return hash_hmac('sha256', 'notification:' . $source, Settings::serviceKey());
    }

    public static function send(
        string $source,
        string $event,
        string $referenceType,
        string $reference,
        string $occurrence,
    ): bool {
        if (!Settings::enabled()) {
            return true;
        }
        try {
            $requestId = bin2hex(random_bytes(16));
            // Preserve the event seeds already used for the two previous audiences.
            $previousAudience = match ($event) {
                'matching.potential_match' => 'lost_report_owner',
                'claim.admin_alert', 'unclaimed.retention_due' => 'administrators',
                default => null,
            };
            $identity = [$event, $referenceType, $reference, $occurrence];
            $eventId = hash('sha256', implode("\n", $previousAudience === null
                ? $identity : [...$identity, $previousAudience]));
            $result = (new TeamApi())->request(Settings::teamUrl('api/notifications'), [
                'requestID' => $requestId,
                'sourceEventId' => $eventId,
                'eventType' => $event,
                'eventOccurrence' => $occurrence,
                'referenceType' => $referenceType,
                'referenceId' => $reference,
            ], self::key($source));
            if (($result['requestID'] ?? null) !== $requestId
                || !is_bool($result['duplicate'] ?? null)
                || !is_string($result['timeStamp'] ?? null)
            ) {
                throw new RuntimeException('Invalid notification acknowledgement.');
            }
            return true;
        } catch (Throwable) {
            error_log('TULFMS notification delivery failed: ' . $source . '/' . $event);
            return false;
        }
    }
}
