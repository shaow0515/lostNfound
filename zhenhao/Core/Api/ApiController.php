<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Shared helpers for exposed and mock API controllers.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core\Api;

use App\Core\Request;
use App\Core\Response;
use App\Core\Api\ApiRequestLogger;
use App\Core\Api\ApiRequestValidator;

abstract class ApiController
{
    protected function validateMetadata(Request $request, string $endpoint, ?array $payload = null): ?Response
    {
        $error = ApiRequestValidator::validate($request, $payload);

        if ($error instanceof Response) {
            $this->log($request, $endpoint, 400, 'error', ApiRequestValidator::requestId($request, $payload));
        }

        return $error;
    }

    protected function log(
        Request $request,
        string $endpoint,
        int $httpStatus,
        string $responseStatus,
        ?string $requestId
    ): void {
        ApiRequestLogger::log($request, $endpoint, $httpStatus, $responseStatus, $requestId);
    }
}
