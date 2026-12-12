<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Requires the administrator role.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;

class AdminMiddleware
{
    public function handle(Request $request, callable $next): Response
    {
        if (!Auth::check()) {
            return Response::redirect(url('/login'));
        }

        if (!Auth::isAdmin()) {
            Logger::security('Non-administrator attempted to access an admin route.', [
                'path' => $request->path(),
                'user_id' => Auth::id(),
            ]);

            throw HttpException::forbidden('Administrator access is required for this page.');
        }

        return $next($request);
    }
}
