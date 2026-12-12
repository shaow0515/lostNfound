<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Writes an audit record for every API request.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core\Api;

use App\Core\Database;
use App\Core\Logger;
use App\Core\Request;
use Throwable;

class ApiRequestLogger
{
    public static function log(
        Request $request,
        string $endpoint,
        int $httpStatus,
        string $responseStatus,
        ?string $requestId = null
    ): void {
        $module = (string) $request->header('x-module', 'postman');

        try {
            $statement = Database::connection()->prepare(
                'INSERT INTO api_request_logs
                 (request_id, endpoint, method, source_module, http_status, response_status, ip_address, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );

            $statement->execute([
                $requestId !== null ? mb_substr($requestId, 0, 64) : null,
                mb_substr($endpoint, 0, 150),
                mb_substr($request->method(), 0, 10),
                mb_substr($module, 0, 50),
                $httpStatus,
                mb_substr($responseStatus, 0, 20),
                mb_substr($request->ip(), 0, 45),
                date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            Logger::error('Could not write API request log: ' . $e->getMessage());
        }

        Logger::api($request->method() . ' ' . $endpoint . ' -> ' . $httpStatus, [
            'requestID' => $requestId,
            'module' => $module,
        ]);
    }
}
