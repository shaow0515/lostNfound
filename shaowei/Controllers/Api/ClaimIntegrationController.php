<?php
// Module owner: Ng Shao Wei.

declare(strict_types=1);

namespace App\Integration;

use App\Services\FoundItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Shared\Settings;
use Shared\TeamApi;

class ClaimIntegrationController
{
    public function item(
        Request $request,
        string $id,
        FoundItemService $service,
    ): JsonResponse {
        $this->authorize($request);
        $item = $service->find($id);
        abort_if(!empty($item['withdrawn']) || $item['status'] === 'pending_intake', 404);
        if (!empty($item['private_match'])) {
            $actorId = (string) $request->header('X-Claimant-Id', '');
            $admin = false;
            if (ctype_digit($actorId)) {
                $query = \Shared\Database::connection()->prepare("SELECT role FROM users WHERE id=? AND is_active=1");
                $query->execute([$actorId]);
                $admin = $query->fetchColumn() === 'admin';
            }
            abort_unless($admin || ($actorId !== '' && $actorId === (string) ($item['linked_claimant_id'] ?? '')), 403);
        }
        return json([
            'status' => 'success',
            'data' => [
                'id' => (int) $item['id'],
                'itemName' => $item['name'],
                'description' => $item['description'],
                'category' => $item['category'],
                'foundLocation' => $item['location'],
                'foundDate' => $item['found_date'],
                'status' =>
                    $item['status'] === 'available'
                        ? 'unclaimed'
                        : $item['status'],
                'photoUrl' => null,
                'linkedReportId' => empty($item['linked_rejected']) ? ($item['lost_report_id'] ?? null) : null,
                'linkedClaimantId' => $item['linked_claimant_id'] ?? null,
            ],
        ]);
    }

    public function notify(Request $request): JsonResponse
    {
        $this->authorize($request);
        $data = $request->validate([
            'recipientUserId' => ['required', 'integer', 'min:1'],
            'requestID' => [
                'required',
                'string',
                'regex:/^[A-Za-z0-9_-]{1,64}$/D',
            ],
            'type' => [
                'required',
                'string',
                'regex:/^[a-z][a-z0-9_.-]{2,49}$/D',
            ],
            'title' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:1000'],
            'relatedReference' => [
                'nullable',
                'string',
                'regex:/^[A-Za-z0-9_-]{1,64}$/D',
            ],
        ]);
        $payload = [
            'requestID' => $data['requestID'],
            'sourceEventId' => $data['requestID'],
            'eventType' => $data['type'],
            'title' => $data['title'],
            'message' => $data['message'],
        ];
        if (!empty($data['relatedReference'])) {
            $payload['referenceType'] = 'ownership_claim';
            $payload['referenceId'] = $data['relatedReference'];
        }
        try {
            $result = (new TeamApi())->request(
                Settings::teamUrl('api/notifications'),
                $payload,
            );
            return json([
                'status' => 'success',
                'data' => $result['data'],
            ]);
        } catch (\RuntimeException $error) {
            return json(
                [
                    'status' => 'error',
                    'error' => ['message' => $error->getMessage()],
                ],
                502,
            );
        }
    }

    private function authorize(Request $request): void
    {
        abort_unless(Settings::enabled(), 404);
        $key = $request->header('X-API-Key');
        abort_unless(
            $request->header('X-Module') === 'module4' &&
                is_string($key) &&
                hash_equals(Settings::serviceKey(), $key),
            401,
        );
    }
}
