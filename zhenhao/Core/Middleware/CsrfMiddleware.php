<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Verifies CSRF tokens on all state-changing web requests.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;

class CsrfMiddleware
{
    public function handle(Request $request, callable $next): Response
    {
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $token = $request->input('_token');
            $token = is_string($token) ? $token : $request->header('x-csrf-token');

            if (!Csrf::verify($token)) {
                Logger::security('CSRF token validation failed.', [
                    'path' => $request->path(),
                    'method' => $request->method(),
                ]);

                throw new HttpException(419, 'Your session has expired. Please refresh the page and try again.');
            }
        }

        return $next($request);
    }
}
