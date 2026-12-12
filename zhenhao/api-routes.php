<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Machine-to-machine API routes (shared-key protected).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

use App\Controllers\Api\ClaimStatusApiController;
use App\Controllers\Api\ClaimVerificationApiController;
use App\Core\Router;

/** @var Router $router */

$router->group('/api', ['api'], static function (Router $router): void {
    $router->get('/internal/completed-claims', [ClaimStatusApiController::class, 'completedClaims']);
    $router->get('/internal/claimed-items', [ClaimStatusApiController::class, 'claimedItems']);
    $router->get('/internal/progress', [ClaimStatusApiController::class, 'progress']);
    // Services exposed by Module 4.
    $router->get('/v1/claims/{reference}/verification', [ClaimVerificationApiController::class, 'show']);
    $router->get('/v1/claims/{reference}/status', [ClaimStatusApiController::class, 'show']);

});
