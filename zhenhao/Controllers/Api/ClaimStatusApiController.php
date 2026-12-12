<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Exposed Claim Status API (IFA service 2).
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

class ClaimStatusApiController extends ApiController
{
    private const ENDPOINT = '/api/v1/claims/{reference}/status';

    public function claimedItems(Request $request): Response
    {
        $error = $this->validateMetadata($request, '/api/internal/claimed-items');
        if ($error instanceof Response) { return $error; }
        $query = \App\Core\Database::connection()->query("SELECT DISTINCT found_item_id FROM ownership_claims WHERE status='handed_over' ORDER BY found_item_id");
        return Response::json(['status' => 'S', 'data' => array_map('strval', $query->fetchAll(\PDO::FETCH_COLUMN))]);
    }

    public function completedClaims(Request $request): Response
    {
        $error = $this->validateMetadata($request, '/api/internal/completed-claims');
        if ($error instanceof Response) { return $error; }
        $query = \App\Core\Database::connection()->query("SELECT found_item_id, claim_reference, status FROM ownership_claims WHERE status='handed_over' ORDER BY id DESC");
        $claims = [];
        foreach ($query->fetchAll(\PDO::FETCH_ASSOC) as $claim) {
            $claims[(string) $claim['found_item_id']] ??= [
                'reference' => $claim['claim_reference'], 'status' => $claim['status'],
            ];
        }
        return Response::json(['status' => 'S', 'data' => $claims]);
    }

    public function progress(Request $request): Response
    {
        $error = $this->validateMetadata($request, '/api/internal/progress');
        if ($error instanceof Response) { return $error; }
        $claimant = $request->query('claimantId');
        if (!is_string($claimant) || !preg_match('/^[1-9][0-9]{0,18}$/D', $claimant)) {
            return Response::json(['status' => 'F', 'message' => 'Invalid claimant.'], 422);
        }
        $query = \App\Core\Database::connection()->prepare("SELECT found_item_id, claim_reference, status FROM ownership_claims WHERE claimant_id=? AND status IN ('submitted','under_review','approved','collection_arranged','handed_over') ORDER BY id DESC");
        $query->execute([$claimant]);
        $progress = [];
        foreach ($query->fetchAll(\PDO::FETCH_ASSOC) as $claim) {
            $progress[(string) $claim['found_item_id']] ??= [
                'reference' => $claim['claim_reference'], 'status' => $claim['status'],
            ];
        }
        return Response::json(['status' => 'S', 'data' => $progress]);
    }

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
