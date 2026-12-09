<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Machine-to-machine API routes (shared-key protected).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

use App\Modules\Module4\Controllers\Api\ClaimStatusApiController;
use App\Modules\Module4\Controllers\Api\ClaimVerificationApiController;
use App\Modules\Module3\Controllers\Api\MockFoundItemApiController;
use App\Modules\Module1\Controllers\Api\MockNotificationApiController;
use App\Core\Router;

/** @var Router $router */

$router->group('/api', ['api'], static function (Router $router): void {
    // Services exposed by Module 4.
    $router->get('/v1/claims/{reference}/verification', [ClaimVerificationApiController::class, 'show']);
    $router->get('/v1/claims/{reference}/status', [ClaimStatusApiController::class, 'show']);

    // Demo stand-ins for the services Module 4 consumes.
    $router->get('/mock/found-items', [MockFoundItemApiController::class, 'index']);
    $router->get('/mock/found-items/{id}', [MockFoundItemApiController::class, 'show']);
    $router->post('/mock/notifications', [MockNotificationApiController::class, 'store']);
});
