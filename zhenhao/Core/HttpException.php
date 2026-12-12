<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * HTTP exception carrying a status code for web and API error responses.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class HttpException extends RuntimeException
{
    public function __construct(
        public readonly int $statusCode,
        string $message = '',
        public readonly array $headers = []
    ) {
        parent::__construct($message);
    }

    public static function badRequest(string $message = 'The request is invalid.'): self
    {
        return new self(400, $message);
    }

    public static function unauthorized(string $message = 'Authentication is required.'): self
    {
        return new self(401, $message);
    }

    public static function forbidden(string $message = 'You are not allowed to perform this action.'): self
    {
        return new self(403, $message);
    }

    public static function notFound(string $message = 'The requested page could not be found.'): self
    {
        return new self(404, $message);
    }

    public static function unprocessable(string $message = 'The submitted data is invalid.'): self
    {
        return new self(422, $message);
    }

    public static function tooManyRequests(string $message = 'Too many attempts. Please try again later.'): self
    {
        return new self(429, $message);
    }
}
