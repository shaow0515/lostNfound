<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * User-facing error raised when an uploaded file fails validation.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Services;

use DomainException;

class UploadException extends DomainException
{
}
