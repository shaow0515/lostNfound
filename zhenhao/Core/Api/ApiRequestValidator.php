<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Validates mandatory IFA request metadata (requestID and timestamp).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core\Api;

use App\Core\Request;
use App\Core\Response;
use DateTimeImmutable;
use Throwable;

class ApiRequestValidator
{
    public static function validate(Request $request, ?array $payload = null): ?Response
    {
        $payload ??= $request->json();
        $requestId = self::requestId($request, $payload);
        $timestamp = self::timestamp($request, $payload);

        if ($requestId === null) {
            return ApiResponse::error(
                null,
                'INVALID_REQUEST',
                'The requestID parameter is required and must be 8-64 characters (letters, numbers, dot, colon, underscore or hyphen).',
                400
            );
        }

        if ($timestamp === null) {
            return ApiResponse::error(
                $requestId,
                'INVALID_REQUEST',
                'The timestamp parameter is required in ISO 8601 format, e.g. 2026-11-22T10:00:00+08:00.',
                400
            );
        }

        return null;
    }

    public static function requestId(Request $request, ?array $payload = null): ?string
    {
        $payload ??= $request->json();
        $value = $payload['requestID'] ?? $request->query('requestID');

        if (!is_string($value) || preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{7,63}$/', $value) !== 1) {
            return null;
        }

        return $value;
    }

    public static function timestamp(Request $request, ?array $payload = null): ?string
    {
        $payload ??= $request->json();
        $value = $payload['timestamp'] ?? $request->query('timestamp');

        if (!is_string($value) || !self::validTimestamp($value)) {
            return null;
        }

        return $value;
    }

    public static function validTimestamp(string $value): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/', $value) !== 1) {
            return false;
        }

        try {
            $date = new DateTimeImmutable($value);
        } catch (Throwable) {
            return false;
        }

        $timestamp = $date->getTimestamp();
        $now = time();

        return $timestamp >= $now - 86400 && $timestamp <= $now + 300;
    }
}
