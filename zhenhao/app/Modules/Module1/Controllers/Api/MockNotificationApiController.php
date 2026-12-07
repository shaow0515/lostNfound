<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Demo stand-in for Module 1's Notification API (IFA consumer contract).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module1\Controllers\Api;

use App\Core\Api\ApiController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Api\ApiRequestValidator;
use App\Core\Api\ApiResponse;
use App\Core\IntegrationException;
use App\Modules\Module1\Services\MockNotificationService;

class MockNotificationApiController extends ApiController
{
    private const ENDPOINT = '/api/mock/notifications';

    public function store(Request $request): Response
    {
        $payload = $request->json();
        $error = $this->validateMetadata($request, self::ENDPOINT, $payload);

        if ($error instanceof Response) {
            return $error;
        }

        $requestId = ApiRequestValidator::requestId($request, $payload);
        $recipientId = filter_var($payload['recipientUserId'] ?? null, FILTER_VALIDATE_INT);
        $title = trim((string) ($payload['title'] ?? ''));
        $message = trim((string) ($payload['message'] ?? ''));
        $type = trim((string) ($payload['type'] ?? 'claim'));
        $reference = trim((string) ($payload['relatedReference'] ?? ''));

        $details = [];

        if ($recipientId === false || $recipientId <= 0) {
            $details['recipientUserId'] = ['A valid recipient user ID is required.'];
        }

        if ($title === '' || mb_strlen($title) > 150) {
            $details['title'] = ['The title is required and may not exceed 150 characters.'];
        }

        if ($message === '' || mb_strlen($message) > 2000) {
            $details['message'] = ['The message is required and may not exceed 2000 characters.'];
        }

        if (mb_strlen($type) > 50) {
            $details['type'] = ['The type may not exceed 50 characters.'];
        }

        if (mb_strlen($reference) > 50) {
            $details['relatedReference'] = ['The related reference may not exceed 50 characters.'];
        }

        if ($details !== []) {
            $this->log($request, self::ENDPOINT, 422, 'error', $requestId);

            return ApiResponse::error($requestId, 'VALIDATION_ERROR', 'The notification request is invalid.', 422, $details);
        }

        $payload['recipientUserId'] = (int) $recipientId;
        $payload['title'] = $title;
        $payload['message'] = $message;
        $payload['type'] = $type !== '' ? $type : 'claim';
        $payload['relatedReference'] = $reference !== '' ? $reference : null;

        try {
            $result = MockNotificationService::send($payload);
        } catch (IntegrationException $e) {
            $this->log($request, self::ENDPOINT, 422, 'error', $requestId);

            return ApiResponse::error($requestId, 'NOTIFICATION_FAILED', $e->getMessage(), 422);
        }

        $this->log($request, self::ENDPOINT, 200, 'success', $requestId);

        return ApiResponse::success($requestId, $result);
    }
}
