<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Authorized evidence streaming; files are never publicly addressable.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Modules\Module4\Models\ClaimEvidence;
use App\Modules\Module4\Services\ClaimPolicy;
use App\Modules\Module4\Services\FileUploadService;

class EvidenceController extends Controller
{
    public function download(Request $request, string $id): Response
    {
        $user = $this->currentUser();
        $evidence = ClaimEvidence::find((int) $id);

        if (!$evidence instanceof ClaimEvidence) {
            throw HttpException::notFound('The evidence file could not be found.');
        }

        $this->authorize(
            ClaimPolicy::downloadEvidence($user, $evidence),
            'You do not have access to this evidence file.',
            ['evidence_id' => $evidence->id]
        );

        $path = (new FileUploadService())->resolvePath($evidence);

        if ($path === null) {
            throw HttpException::notFound('The evidence file is no longer available.');
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        $mime = in_array($evidence->mime_type, $allowedMimes, true)
            ? $evidence->mime_type
            : 'application/octet-stream';
        $inline = $request->query('inline') === '1' && $evidence->isImage();

        return Response::file($path, (string) $evidence->original_name, $mime, $inline);
    }
}
