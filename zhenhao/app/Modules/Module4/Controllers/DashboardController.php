<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Role-aware dashboards for claimants and administrators.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Modules\Module4\Models\CollectionArrangement;
use App\Modules\Module4\Models\Handover;
use App\Modules\Module1\Models\Notification;
use App\Modules\Module4\Models\OwnershipClaim;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->currentUser();

        if ($user->isAdmin()) {
            return $this->adminDashboard();
        }

        return $this->userDashboard((int) $user->id);
    }

    private function adminDashboard(): Response
    {
        $counts = [];

        foreach (['submitted', 'under_review', 'approved', 'rejected', 'collection_arranged', 'handed_over'] as $status) {
            $counts[$status] = OwnershipClaim::query()->where('status', $status)->count();
        }

        $upcomingCollections = CollectionArrangement::query()
            ->where('status', 'scheduled')
            ->where('scheduled_at', '>=', date('Y-m-d H:i:s'))
            ->orderBy('scheduled_at', 'asc')
            ->limit(5)
            ->get();

        $recentClaims = OwnershipClaim::query()
            ->orderBy('created_at', 'desc')
            ->limit(6)
            ->get();

        $handoversThisMonth = Handover::query()
            ->where('handover_at', '>=', date('Y-m-01 00:00:00'))
            ->count();

        return $this->view('Module4.dashboard/admin', [
            'title' => 'Administrator dashboard',
            'counts' => $counts,
            'pendingCount' => $counts['submitted'] + $counts['under_review'],
            'totalClaims' => array_sum($counts),
            'upcomingCollections' => $upcomingCollections,
            'recentClaims' => $recentClaims,
            'handoversThisMonth' => $handoversThisMonth,
        ]);
    }

    private function userDashboard(int $userId): Response
    {
        $counts = [];

        foreach (['submitted', 'under_review', 'approved', 'rejected', 'collection_arranged', 'handed_over'] as $status) {
            $counts[$status] = OwnershipClaim::query()
                ->where('claimant_id', $userId)
                ->where('status', $status)
                ->count();
        }

        $recentClaims = OwnershipClaim::query()
            ->where('claimant_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $claimIds = OwnershipClaim::query()
            ->where('claimant_id', $userId)
            ->whereIn('status', ['approved', 'collection_arranged'])
            ->pluck('id');

        $upcomingCollection = null;

        if ($claimIds !== []) {
            $upcomingCollection = CollectionArrangement::query()
                ->whereIn('claim_id', $claimIds)
                ->where('status', 'scheduled')
                ->where('scheduled_at', '>=', date('Y-m-d H:i:s'))
                ->orderBy('scheduled_at', 'asc')
                ->first();
        }

        $recentNotifications = Notification::query()
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return $this->view('Module4.dashboard/user', [
            'title' => 'My dashboard',
            'counts' => $counts,
            'recentClaims' => $recentClaims,
            'upcomingCollection' => $upcomingCollection,
            'recentNotifications' => $recentNotifications,
            'totalClaims' => array_sum($counts),
        ]);
    }
}
