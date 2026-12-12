<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Web routes.
 *
 * Author: Liew Zheng Hao
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

use App\Controllers\AdminClaimController;
use App\Controllers\ClaimController;
use App\Controllers\DashboardController;
use App\Controllers\EvidenceController;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

/** @var Router $router */

$router->get('/', static function (Request $request): Response {
    return Response::redirect(url(Auth::check() ? '/dashboard' : '/login'));
});

$router->group('', ['auth', 'csrf'], static function (Router $router): void {
    $router->get('/dashboard', [DashboardController::class, 'index']);

    $router->get('/claims', [ClaimController::class, 'index']);
    $router->get('/claims/create/{foundItemId}', [ClaimController::class, 'create']);
    $router->post('/claims', [ClaimController::class, 'store']);
    $router->post('/claims/from-report/{foundItemId}', [ClaimController::class, 'fromReport']);
    $router->get('/claims/{reference}/status', [ClaimController::class, 'status']);
    $router->get('/claims/{reference}', [ClaimController::class, 'show']);

    $router->get('/evidence/{id}', [EvidenceController::class, 'download']);

});

$router->group('/admin', ['auth', 'admin', 'csrf'], static function (Router $router): void {
    $router->get('', [DashboardController::class, 'index']);
    $router->get('/claims', [AdminClaimController::class, 'index']);
    $router->get('/claims/{reference}', [AdminClaimController::class, 'show']);
    $router->post('/claims/{reference}/cancel-approval', [AdminClaimController::class, 'cancelApproval']);
    $router->post('/claims/{reference}/review', [AdminClaimController::class, 'beginReview']);
    $router->post('/claims/{reference}/decision', [AdminClaimController::class, 'decide']);
    $router->get('/claims/{reference}/collection', [AdminClaimController::class, 'collectionForm']);
    $router->post('/claims/{reference}/collection', [AdminClaimController::class, 'arrangeCollection']);
    $router->get('/claims/{reference}/handover', [AdminClaimController::class, 'handoverForm']);
    $router->post('/claims/{reference}/handover', [AdminClaimController::class, 'handover']);
    $router->get('/collections', [AdminClaimController::class, 'collections']);
    $router->get('/handovers', [AdminClaimController::class, 'handovers']);
});
