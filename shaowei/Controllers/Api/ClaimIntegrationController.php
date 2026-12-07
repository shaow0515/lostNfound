<?php

declare(strict_types=1);

namespace App\Integration;

use App\Services\FoundItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Shared\Database;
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
        $mapping = Database::pdo('claims')->prepare(
            'SELECT team_user_id FROM team_claim_identities WHERE claim_user_id = ?',
        );
        $mapping->execute([$data['recipientUserId']]);
        $recipient = $mapping->fetchColumn();
        abort_unless(
            is_string($recipient),
            404,
            'Claim account has no linked campus account.',
        );
        $payload = [
            'requestID' => $data['requestID'],
            'sourceEventId' => $data['requestID'],
            'recipientUserId' => $recipient,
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
