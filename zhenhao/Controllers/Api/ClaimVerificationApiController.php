<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Exposed Ownership Claim Verification API (IFA service 1).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Api\ApiController;
use App\Core\Request;
use App\Core\Response;
use App\Models\OwnershipClaim;
use App\Core\Api\ApiRequestValidator;
use App\Core\Api\ApiResponse;

class ClaimVerificationApiController extends ApiController
{
    private const ENDPOINT = '/api/v1/claims/{reference}/verification';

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

        $claimant = $claim->claimant();
        $verifier = $claim->verifier();
        $collection = $claim->collection();
        $handover = $claim->handover();

        $data = [
            'claimReference' => (string) $claim->claim_reference,
            'claimStatus' => (string) $claim->status,
            'statusLabel' => status_label($claim->status),
            'decision' => $claim->decisionOutcome(),
            'foundItem' => [
                'id' => (int) $claim->found_item_id,
                'itemName' => (string) $claim->item_name,
                'foundLocation' => (string) $claim->found_location,
                'foundDate' => $claim->found_date,
            ],
            'claimant' => $claimant !== null ? [
                'id' => (int) $claimant->id,
                'name' => (string) $claimant->name,
                'email' => (string) $claimant->email,
                'studentStaffId' => $claimant->student_staff_id,
            ] : null,
            'verification' => [
                'verifiedBy' => $verifier?->name,
                'verifiedAt' => $claim->verified_at,
                'remarks' => $claim->decision_remarks,
                'evidenceCount' => count($claim->evidence()),
            ],
            'collection' => $collection !== null ? [
                'scheduledAt' => $collection->scheduled_at,
                'location' => $collection->location,
                'status' => $collection->status,
            ] : null,
            'handover' => $handover !== null ? [
                'handedOverAt' => $handover->handover_at,
                'receivedByName' => $handover->received_by_name,
                'handedOverBy' => $handover->officer()?->name,
            ] : null,
            'lastUpdated' => $claim->updated_at,
        ];

        $this->log($request, self::ENDPOINT, 200, 'success', $requestId);

        return ApiResponse::success($requestId, $data);
    }
}
