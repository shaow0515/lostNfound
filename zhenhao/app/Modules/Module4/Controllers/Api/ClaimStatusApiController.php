<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Exposed Claim Status API (IFA service 2).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Controllers\Api;

use App\Core\Api\ApiController;
use App\Core\Request;
use App\Core\Response;
use App\Modules\Module4\Models\OwnershipClaim;
use App\Core\Api\ApiRequestValidator;
use App\Core\Api\ApiResponse;

class ClaimStatusApiController extends ApiController
{
    private const ENDPOINT = '/api/v1/claims/{reference}/status';

    public function show(Request $request, string $reference): Response
    {
        $error = $this->validateMetadata($request, self::ENDPOINT);

        if ($error instanceof Response) {
            return $error;
        }

        $requestId = ApiRequestValidator::requestId($request);
        $claim = OwnershipClaim::query()->where('claim_reference', $reference)->first();

        if (!$claim instanceof OwnershipClaim) {
            $this->log($request, self::ENDPOINT, 404, 'error', $requestId);

            return ApiResponse::error(
                $requestId,
                'CLAIM_NOT_FOUND',
                'No ownership claim exists with reference ' . $reference . '.',
                404
            );
        }

        $history = [];

        foreach ($claim->statusHistory() as $entry) {
            $history[] = [
                'fromStatus' => $entry->from_status,
                'toStatus' => $entry->to_status,
                'statusLabel' => status_label($entry->to_status),
                'remarks' => $entry->remarks,
                'changedBy' => $entry->changedBy()?->name,
                'changedAt' => $entry->created_at,
            ];
        }

        $handover = $claim->handover();

        $data = [
            'claimReference' => (string) $claim->claim_reference,
            'currentStatus' => (string) $claim->status,
            'statusLabel' => status_label($claim->status),
            'lastUpdated' => $claim->updated_at,
            'history' => $history,
            'handover' => $handover !== null ? [
                'handedOverAt' => $handover->handover_at,
                'receivedByName' => $handover->received_by_name,
            ] : null,
        ];

        $this->log($request, self::ENDPOINT, 200, 'success', $requestId);

        return ApiResponse::success($requestId, $data);
    }
}
