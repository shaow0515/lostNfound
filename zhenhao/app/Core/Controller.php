<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Shared controller helpers for views, redirects and authorization.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core;

use App\Modules\Module4\Models\OwnershipClaim;
use App\Modules\Module1\Models\User;

abstract class Controller
{
    protected function view(string $view, array $data = [], string $layout = 'app', int $status = 200): Response
    {
        return Response::html(View::render($view, $data, $layout), $status);
    }

    protected function redirect(string $path): Response
    {
        return Response::redirect(url($path));
    }

    protected function validationRedirect(
        string $path,
        array $errors,
        array $old,
        string $message = 'Please correct the highlighted fields and try again.'
    ): Response {
        Session::flash('_errors', $errors);
        Session::flash('_old', $old);
        $inlineFields = ['claimant_description', 'proof_details', 'lost_date', 'lost_location', 'contact_phone', 'evidence', 'remarks', 'scheduled_at', 'location', 'instructions', 'received_by_name', 'received_by_id_number', 'handover_at'];
        if (array_diff(array_keys($errors), $inlineFields)) {
            Session::flash('error', $message);
        }

        return $this->redirect($path);
    }

    protected function flashSuccess(string $message): void
    {
        Session::flash('success', $message);
    }

    protected function flashError(string $message): void
    {
        $inlineFields = ['claimant_description', 'proof_details', 'lost_date', 'lost_location', 'contact_phone', 'evidence', 'remarks', 'scheduled_at', 'location', 'instructions', 'received_by_name', 'received_by_id_number', 'handover_at'];
        if (array_diff(array_keys($errors), $inlineFields)) {
            Session::flash('error', $message);
        }
    }

    protected function currentUser(): User
    {
        $user = Auth::user();

        if (!$user instanceof User) {
            throw HttpException::unauthorized();
        }

        return $user;
    }

    protected function authorize(bool $allowed, string $message, array $context = []): void
    {
        if ($allowed) {
            return;
        }

        Logger::security('Authorization denied: ' . $message, $context + [
            'user_id' => Auth::id(),
            'path' => current_path(),
        ]);

        throw HttpException::forbidden($message);
    }

    protected function findClaimOrFail(string $reference): OwnershipClaim
    {
        $claim = OwnershipClaim::query()
            ->where('claim_reference', $reference)
            ->first();

        if (!$claim instanceof OwnershipClaim) {
            throw HttpException::notFound('The ownership claim could not be found.');
        }

        return $claim;
    }
}
