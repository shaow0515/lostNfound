<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Converts exceptions into consistent web or JSON error responses.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core;

use App\Core\Api\ApiResponse;
use Throwable;

class ErrorHandler
{
    public static function render(Throwable $e, Request $request): Response
    {
        $status = $e instanceof HttpException ? $e->statusCode : 500;
        $message = $e->getMessage();

        if ($status >= 500) {
            Logger::error('Unhandled exception: ' . $message, [
                'exception' => $e::class,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
        } elseif (in_array($status, [401, 403, 419, 429], true)) {
            Logger::security('HTTP ' . $status . ': ' . $message, ['path' => $request->path()]);
        }

        if ($request->isApi()) {
            $requestId = $request->query('requestID');
            $payload = $request->json();
            $requestId = is_string($requestId) ? $requestId : ($payload['requestID'] ?? null);
            $requestId = is_string($requestId) ? $requestId : null;

            $code = match ($status) {
                400 => 'INVALID_REQUEST',
                401 => 'UNAUTHORIZED',
                403 => 'FORBIDDEN',
                404 => 'NOT_FOUND',
                419 => 'SESSION_EXPIRED',
                422 => 'VALIDATION_ERROR',
                429 => 'TOO_MANY_REQUESTS',
                default => 'SERVER_ERROR',
            };

            if ($status >= 500 && !config('app.debug', false)) {
                $message = 'An unexpected server error occurred.';
            }

            return ApiResponse::error($requestId, $code, $message !== '' ? $message : 'Request failed.', $status);
        }

        $view = match ($status) {
            403 => 'errors/403',
            404 => 'errors/404',
            419 => 'errors/419',
            429 => 'errors/429',
            default => 'errors/500',
        };

        $title = match ($status) {
            403 => 'Access denied',
            404 => 'Page not found',
            419 => 'Session expired',
            429 => 'Too many requests',
            default => 'Something went wrong',
        };

        if ($status >= 500 && !config('app.debug', false)) {
            $message = 'An unexpected error occurred. Please try again or contact the administrator.';
        }

        try {
            $html = View::render($view, [
                'title' => $title,
                'message' => $message !== '' ? $message : $title,
                'exception' => config('app.debug', false) ? $e : null,
                'status' => $status,
            ], 'error');

            return Response::html($html, $status);
        } catch (Throwable) {
            $safeMessage = e($message !== '' ? $message : $title);
            $safeTitle = e($title);

            return Response::html(
                '<!doctype html><html lang="en"><head><meta charset="utf-8">'
                . '<meta name="viewport" content="width=device-width, initial-scale=1">'
                . '<title>' . $safeTitle . '</title></head><body style="font-family:system-ui;padding:3rem;max-width:40rem;margin:auto">'
                . '<h1>' . $status . ' — ' . $safeTitle . '</h1><p>' . $safeMessage . '</p>'
                . '<p><a href="' . e(url('/')) . '">Return to TULFMS</a></p></body></html>',
                $status
            );
        }
    }
}
