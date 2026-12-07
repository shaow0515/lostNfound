<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Read-only found-item directory used to start an ownership claim.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module3\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Modules\Module3\Models\FoundItem;
use App\Modules\Module3\Services\MockFoundItemService;
use App\Modules\Module4\Models\OwnershipClaim;

class FoundItemController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('q'));
        $status = trim($request->string('status'));
        $allowedStatuses = ['unclaimed', 'reserved', 'claimed', 'archived'];

        if (!in_array($status, $allowedStatuses, true)) {
            $status = '';
        }

        $query = FoundItem::query();

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->whereAny(['item_name', 'description', 'category', 'found_location'], $search);
        }

        $pagination = $query
            ->orderBy('found_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(9, max(1, (int) $request->query('page', 1)));

        return $this->view('Module3.found-items/index', [
            'title' => 'Found items',
            'pagination' => $pagination,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $itemId = (int) $id;

        if ($itemId <= 0) {
            $this->flashError('The found item could not be found.');

            return $this->redirect('/found-items');
        }

        $item = FoundItem::find($itemId);

        if (!$item instanceof FoundItem) {
            $this->flashError('The found item could not be found.');

            return $this->redirect('/found-items');
        }

        $user = $this->currentUser();
        $existingClaim = OwnershipClaim::query()
            ->where('found_item_id', $itemId)
            ->where('claimant_id', $user->id)
            ->whereIn('status', ['submitted', 'under_review', 'approved', 'collection_arranged'])
            ->first();

        return $this->view('Module3.found-items/show', [
            'title' => $item->item_name,
            'item' => MockFoundItemService::toPayload($item),
            'existingClaim' => $existingClaim,
        ]);
    }
}
