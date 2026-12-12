<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Authenticates machine-to-machine API calls with a shared key and module header.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Api\ApiResponse;

class ApiKeyMiddleware
{
    public function handle(Request $request, callable $next): Response
    {
        $provided = $request->header('x-api-key') ?? $request->bearerToken();
        $expected = (string) config('integrations.api_key', '');

        if (!is_string($provided) || $provided === '' || !hash_equals($expected, $provided)) {
            Logger::security('API authentication failed.', [
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            return ApiResponse::error(
                $this->requestId($request),
                'UNAUTHORIZED',
                'A valid API key is required. Send it in the X-API-Key header.',
                401
            );
        }

        $module = strtolower(trim((string) $request->header('x-module', 'postman')));
        $allowed = config('integrations.allowed_modules', []);

        if (!in_array($module, $allowed, true)) {
            Logger::security('API request from an unregistered source module.', [
                'module' => $module,
                'path' => $request->path(),
            ]);

            return ApiResponse::error(
                $this->requestId($request),
                'FORBIDDEN_MODULE',
                'The X-Module header is not on the allowed module list.',
                403
            );
        }

        return $next($request);
    }

    private function requestId(Request $request): ?string
    {
        $requestId = $request->query('requestID');
        $payload = $request->json();

        if (!is_string($requestId) && isset($payload['requestID']) && is_string($payload['requestID'])) {
            $requestId = $payload['requestID'];
        }

        return is_string($requestId) ? $requestId : null;
    }
}
