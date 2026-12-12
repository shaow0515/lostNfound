<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Services\NotificationService;
use App\Services\NotificationValidator;

class NotificationApiController
{
    public static function respond(array $payload, int $http = 200): never
    {
        // Apache needs an explicit status line for the nonstandard 419 code.
        if ($http === 419) {
            header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . ' 419 Page Expired', true, 419);
        } else {
            http_response_code($http);
        }
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload + ['timeStamp' => date('Y-m-d H:i:s')], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        exit;
    }

    public function create(): never
    {
        $sourceModule = $this->sourceModule();
        $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($length < 1 || $length > 65536) { throw new HttpException(422, 'Invalid notification request body.'); }
        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        if (!str_starts_with($contentType, 'application/json')) {
            throw new HttpException(415, 'Notification requests must use application/json.');
        }
        try { $payload = json_decode((string) file_get_contents('php://input'), true, 16, JSON_THROW_ON_ERROR); }
        catch (\JsonException) { throw new HttpException(422, 'Invalid notification JSON.'); }
        if (!is_array($payload)) { throw new HttpException(422, 'Invalid notification JSON.'); }
        $legacy = $sourceModule === 'legacy_claim_bridge';
        if ($legacy) {
            $sourceModule = 'ownership_claims';
            $payload['eventType'] = match ($payload['eventType'] ?? null) {
                'claim_submitted' => 'claim.claim_submitted',
                'admin_alert' => 'claim.admin_alert',
                'claim_status' => 'claim.status_updated',
                default => $payload['eventType'] ?? null,
            };
        }
        $event = $payload['eventType'] ?? null;
        $referenceType = $payload['referenceType'] ?? null;
        $copy = $this->broadcastCopy($sourceModule, $event, $referenceType);
        $data = (new NotificationValidator())->create(array_replace($payload, [
            'recipientUserId' => 'broadcast',
            'title' => $copy,
            'message' => $copy . '.',
        ]));
        if ($data['reference_id'] === null) {
            throw new HttpException(422, 'A notification record reference is required.');
        }
        $occurrence = $payload['eventOccurrence'] ?? null;
        if ($occurrence !== null && (!is_string($occurrence)
            || !preg_match('/^[A-Za-z0-9 ._:-]{1,100}$/D', $occurrence))) {
            throw new HttpException(422, 'Invalid notification occurrence.');
        }
        if (in_array($event, ['matching.finder_submitted', 'matching.item_received'], true)) {
            if ($occurrence === null || !ctype_digit($occurrence)) {
                throw new HttpException(422, 'A found item reference is required.');
            }
            $counts = (new NotificationService())->notifyReportOwner($data, $sourceModule);
        } else {
            $counts = (new NotificationService())->broadcast($data, $sourceModule, $occurrence, $legacy);
        }
        self::respond([
            'status' => 'S', 'requestID' => $data['request_id'],
            'duplicate' => $counts['created'] === 0 && $counts['duplicates'] > 0, 'data' => $counts,
        ], $counts['created'] > 0 ? 201 : 200);
    }

    private function broadcastCopy(string $source, mixed $event, mixed $referenceType): string
    {
        $events = match ([$source, $referenceType]) {
            ['lost_reporting', 'lost_report'] => [
                'lost.submitted' => 'A lost report was submitted',
                'lost.updated' => 'A lost report was updated',
                'lost.withdrawn' => 'A lost report was withdrawn',
            ],
            ['found_items', 'found_item'] => [
                'found.registered' => 'A found item was registered',
                'found.updated' => 'A found item record was updated',
            ],
            ['matching', 'lost_report'] => [
                'matching.potential_match' => 'A potential item match was identified',
                'matching.finder_submitted' => 'Someone reported finding an item related to your report',
                'matching.item_received' => 'Campus received an item related to your report',
            ],
            ['unclaimed_items', 'found_item'] => [
                'unclaimed.retention_due' => 'A found item reached its retention deadline',
                'unclaimed.archived' => 'An unclaimed item was archived',
                'unclaimed.restored' => 'An unclaimed item was restored',
            ],
            ['ownership_claims', 'ownership_claim'] => [
                'claim.claim_submitted' => 'An ownership claim was submitted',
                'claim.admin_alert' => 'An ownership claim is ready for review',
                'claim.under_review' => 'An ownership claim entered review',
                'claim.approved' => 'An ownership claim was approved',
                'claim.rejected' => 'An ownership claim was rejected',
                'claim.collection_arranged' => 'A collection was arranged',
                'claim.handed_over' => 'An item handover was completed',
                'claim.status_updated' => 'An ownership claim status changed',
            ],
            default => [],
        };
        if (!is_string($event) || !isset($events[$event])) {
            throw new HttpException(422, 'Invalid notification event or reference.');
        }
        return $events[$event];
    }

    private function sourceModule(): string
    {
        $keys = config('services.notification_api_keys');
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!is_array($keys) || !is_string($header)) {
            throw new HttpException(401, 'A valid notification Bearer API key is required.');
        }
        foreach ($keys as $module => $key) {
            if (is_string($module) && preg_match('/^[a-z][a-z0-9_-]{1,49}$/D', $module)
                && is_string($key) && strlen($key) >= 32 && hash_equals('Bearer ' . $key, $header)) {
                return $module;
            }
        }
        throw new HttpException(401, 'A valid notification Bearer API key is required.');
    }
}
