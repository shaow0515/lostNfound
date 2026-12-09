<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Demo stand-in for Module 3's Found Item API (IFA consumer contract).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module3\Controllers\Api;

use App\Core\Api\ApiController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Api\ApiRequestValidator;
use App\Core\Api\ApiResponse;
use App\Core\IntegrationException;
use App\Modules\Module3\Services\MockFoundItemService;

class MockFoundItemApiController extends ApiController
{
    private const INDEX_ENDPOINT = '/api/mock/found-items';
    private const SHOW_ENDPOINT = '/api/mock/found-items/{id}';

    public function index(Request $request): Response
    {
        $error = $this->validateMetadata($request, self::INDEX_ENDPOINT);

        if ($error instanceof Response) {
            return $error;
        }

        $requestId = ApiRequestValidator::requestId($request);
        $status = trim($request->string('status'));
        $search = trim($request->string('q'));
        $items = MockFoundItemService::all($status !== '' ? $status : null, $search !== '' ? $search : null);

        $this->log($request, self::INDEX_ENDPOINT, 200, 'success', $requestId);

        return ApiResponse::success($requestId, [
            'items' => $items,
            'count' => count($items),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $error = $this->validateMetadata($request, self::SHOW_ENDPOINT);

        if ($error instanceof Response) {
            return $error;
        }

        $requestId = ApiRequestValidator::requestId($request);

        try {
            $item = MockFoundItemService::get((int) $id);
        } catch (IntegrationException $e) {
            $this->log($request, self::SHOW_ENDPOINT, 404, 'error', $requestId);

            return ApiResponse::error($requestId, 'FOUND_ITEM_NOT_FOUND', $e->getMessage(), 404);
        }

        $this->log($request, self::SHOW_ENDPOINT, 200, 'success', $requestId);

        return ApiResponse::success($requestId, $item);
    }
}
