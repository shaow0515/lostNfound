<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Consistent IFA response envelope for every exposed API endpoint.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core\Api;

use App\Core\Response;

class ApiResponse
{
    public static function success(?string $requestId, array $data, int $status = 200): Response
    {
        return Response::json([
            'status' => 'success',
            'timestamp' => gmdate('c'),
            'requestID' => $requestId,
            'data' => $data,
        ], $status);
    }

    public static function error(
        ?string $requestId,
        string $code,
        string $message,
        int $status = 400,
        array $details = []
    ): Response {
        $error = [
            'code' => $code,
            'message' => $message,
        ];

        if ($details !== []) {
            $error['details'] = $details;
        }

        return Response::json([
            'status' => 'error',
            'timestamp' => gmdate('c'),
            'requestID' => $requestId,
            'error' => $error,
        ], $status);
    }
}
