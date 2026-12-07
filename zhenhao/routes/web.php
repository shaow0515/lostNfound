<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Web routes.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

use App\Modules\Module4\Controllers\AdminClaimController;
use App\Modules\Module1\Controllers\AuthController;
use App\Modules\Module4\Controllers\ClaimController;
use App\Modules\Module4\Controllers\DashboardController;
use App\Modules\Module4\Controllers\EvidenceController;
use App\Modules\Module3\Controllers\FoundItemController;
use App\Modules\Module1\Controllers\NotificationController;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

/** @var Router $router */

$router->get('/', static function (Request $request): Response {
    return Response::redirect(url(Auth::check() ? '/dashboard' : '/login'));
});

$router->group('', ['guest', 'csrf'], static function (Router $router): void {
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/register', [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register']);
});

$router->group('', ['auth', 'csrf'], static function (Router $router): void {
    $router->get('/dashboard', [DashboardController::class, 'index']);
    $router->post('/logout', [AuthController::class, 'logout']);

    $router->get('/found-items', [FoundItemController::class, 'index']);
    $router->get('/found-items/{id}', [FoundItemController::class, 'show']);

    $router->get('/claims', [ClaimController::class, 'index']);
    $router->get('/claims/create/{foundItemId}', [ClaimController::class, 'create']);
    $router->post('/claims', [ClaimController::class, 'store']);
    $router->get('/claims/{reference}/status', [ClaimController::class, 'status']);
    $router->get('/claims/{reference}', [ClaimController::class, 'show']);

    $router->get('/evidence/{id}', [EvidenceController::class, 'download']);

    $router->get('/notifications', [NotificationController::class, 'index']);
    $router->post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    $router->post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
});

$router->group('/admin', ['auth', 'admin', 'csrf'], static function (Router $router): void {
    $router->get('', [DashboardController::class, 'index']);
    $router->get('/claims', [AdminClaimController::class, 'index']);
    $router->get('/claims/{reference}', [AdminClaimController::class, 'show']);
    $router->post('/claims/{reference}/review', [AdminClaimController::class, 'beginReview']);
    $router->post('/claims/{reference}/decision', [AdminClaimController::class, 'decide']);
    $router->get('/claims/{reference}/collection', [AdminClaimController::class, 'collectionForm']);
    $router->post('/claims/{reference}/collection', [AdminClaimController::class, 'arrangeCollection']);
    $router->get('/claims/{reference}/handover', [AdminClaimController::class, 'handoverForm']);
    $router->post('/claims/{reference}/handover', [AdminClaimController::class, 'handover']);
    $router->get('/collections', [AdminClaimController::class, 'collections']);
    $router->get('/handovers', [AdminClaimController::class, 'handovers']);
});
