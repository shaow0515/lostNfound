<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Claimant-facing claim submission, listing and status pages.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\OwnershipClaim;
use App\Models\CollectionArrangement;
use App\Services\ClaimPolicy;
use App\Services\ClaimService;
use App\Services\ClaimWorkflow;
use App\Services\FoundItemApiClient;
use App\Core\IntegrationException;
use DomainException;

class ClaimController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->currentUser();
        $status = trim($request->string('status'));
        $search = trim($request->string('q'));
        $allowed = ['submitted', 'under_review', 'approved', 'rejected', 'collection_arranged', 'handed_over'];

        if (!in_array($status, $allowed, true)) {
            $status = '';
        }

        $query = OwnershipClaim::query()->where('claimant_id', $user->id);

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->whereAny(['claim_reference', 'item_name', 'found_location'], $search);
        }

        $pagination = $query
            ->orderBy('created_at', 'desc')
            ->paginate(8, max(1, (int) $request->query('page', 1)));

        $counts = [];

        foreach ($allowed as $value) {
            $counts[$value] = OwnershipClaim::query()
                ->where('claimant_id', $user->id)
                ->where('status', $value)
                ->count();
        }

        $collectableClaimIds = OwnershipClaim::query()
            ->where('claimant_id', $user->id)
            ->where('status', 'collection_arranged')->pluck('id');
        $upcomingCollection = $collectableClaimIds === [] ? null : CollectionArrangement::query()
            ->whereIn('claim_id', $collectableClaimIds)->where('status', 'scheduled')
            ->where('scheduled_at', '>=', date('Y-m-d H:i:s'))
            ->orderBy('scheduled_at', 'asc')->first();

        return $this->view('claims/index', [
            'title' => 'My ownership claims',
            'pagination' => $pagination,
            'status' => $status,
            'search' => $search,
            'counts' => $counts,
            'upcomingCollection' => $upcomingCollection,
        ]);
    }

    public function create(Request $request, string $foundItemId): Response
    {
        $user = $this->currentUser();
        $this->authorize(!$user->isAdmin(), 'Administrators cannot submit ownership claims.');
        $itemId = (int) $foundItemId;

        if ($itemId <= 0) {
            $this->flashError('Please select a found item to claim.');

            return $this->redirect('/found-items');
        }

        try {
            $item = (new FoundItemApiClient())->fetch($itemId);
        } catch (IntegrationException $e) {
            $this->flashError($e->getMessage());

            return $this->redirect('/found-items');
        }

        if (($item['status'] ?? '') !== 'unclaimed') {
            $this->flashError('This item is not currently available for ownership claims.');

            return $this->redirect('/found-items');
        }

        if (!empty($item['linkedReportId']) && (int) ($item['linkedClaimantId'] ?? 0) === (int) $user->id) {
            return Response::redirect(\Shared\Settings::publicUrl('/found-items/' . $itemId . '?from_list=report'));
        }

        $existing = OwnershipClaim::query()
            ->where('found_item_id', $itemId)
            ->where('claimant_id', $user->id)
            ->whereIn('status', ['submitted', 'under_review', 'approved', 'collection_arranged'])
            ->first();

        if ($existing instanceof OwnershipClaim) {
            $this->flashError('You already have an active claim for this item.');

            return $this->redirect('/claims/' . $existing->claim_reference);
        }

        return $this->view('claims/create', [
            'title' => 'Submit an ownership claim',
            'item' => $item,
        ]);
    }

    public function fromReport(Request $request, string $foundItemId): Response
    {
        $user = $this->currentUser();
        $this->authorize(!$user->isAdmin(), 'Administrators cannot submit ownership claims.');
        try {
            $claim = (new ClaimService())->submitReport($user, (int) $foundItemId);
            $this->flashSuccess('Claim submitted using your existing Lost Report.');
            return $this->redirect('/claims/' . $claim->claim_reference);
        } catch (DomainException|IntegrationException $error) {
            $this->flashError($error->getMessage());
            return Response::redirect(\Shared\Settings::publicUrl('/found-items/' . (int) $foundItemId . '?from_list=report'));
        }
    }

    public function store(Request $request): Response
    {
        $user = $this->currentUser();
        $this->authorize(!$user->isAdmin(), 'Administrators cannot submit ownership claims.');
        $foundItemId = (int) $request->integer('found_item_id');

        $validator = Validator::make($request->all(), [
            'found_item_id' => 'required|integer|min:1',
            'claimant_description' => 'required|string|min:10|max:2000',
            'proof_details' => 'required|string|min:10|max:3000',
            'lost_date' => 'nullable|date_format:Y-m-d|before_or_equal:today|after_or_equal:' . \Shared\DateWindow::earliest()->format('Y-m-d'),
            'lost_location' => 'nullable|string|max:150',
            'contact_phone' => 'required|string|phone|max:30',
        ]);

        $redirectPath = $foundItemId > 0 ? '/claims/create/' . $foundItemId : '/found-items';

        if ($validator->fails()) {
            return $this->validationRedirect($redirectPath, $validator->errors(), $request->all());
        }

        try {
            $claim = (new ClaimService())->submit(
                $user,
                $foundItemId,
                $validator->validated(),
                $request->files('evidence')
            );
        } catch (DomainException $e) {
            return $this->validationRedirect($redirectPath, ['evidence' => [$e->getMessage()]], $request->all(), $e->getMessage());
        }

        $this->flashSuccess('Your ownership claim ' . $claim->claim_reference . ' has been submitted.');

        return $this->redirect('/claims/' . $claim->claim_reference);
    }

    public function show(Request $request, string $reference): Response
    {
        $user = $this->currentUser();
        $claim = $this->findClaimOrFail($reference);
        $this->authorize(
            ClaimPolicy::view($user, $claim),
            'You do not have access to this ownership claim.',
            ['claim' => $claim->claim_reference]
        );

        $workflow = new ClaimWorkflow($claim, $user);

        return $this->view('claims/show', [
            'claimSource' => $request->query('from'),
            'title' => 'Claim ' . $claim->claim_reference,
            'claim' => $claim,
            'workflow' => $workflow,
            'canReview' => ClaimPolicy::review($user, $claim),
            'evidence' => $claim->evidence(),
            'history' => $claim->statusHistory(),
            'collection' => $claim->collection(),
            'handover' => $claim->handover(),
            'claimant' => $claim->claimant(),
            'verifier' => $claim->verifier(),
        ]);
    }

    public function status(Request $request, string $reference): Response
    {
        $user = $this->currentUser();
        $claim = $this->findClaimOrFail($reference);
        $this->authorize(
            ClaimPolicy::view($user, $claim),
            'You do not have access to this ownership claim.',
            ['claim' => $claim->claim_reference]
        );

        return $this->view('claims/status', [
            'claimSource' => $request->query('from'),
            'title' => 'Claim status — ' . $claim->claim_reference,
            'claim' => $claim,
            'history' => $claim->statusHistory(),
            'collection' => $claim->collection(),
            'handover' => $claim->handover(),
        ]);
    }
}
