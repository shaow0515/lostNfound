<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Administrator claim queue, verification, decisions, collection and handover.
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
use App\Models\CollectionArrangement;
use App\Models\Handover;
use App\Models\OwnershipClaim;
use App\Services\ClaimPolicy;
use App\Services\ClaimWorkflow;
use App\Services\FoundItemApiClient;
use App\Core\IntegrationException;
use DomainException;

class AdminClaimController extends Controller
{
    public function index(Request $request): Response
    {
        $status = trim($request->string('status'));
        $search = trim($request->string('q'));
        $allowed = ['submitted', 'under_review', 'approved', 'rejected', 'collection_arranged', 'handed_over'];

        if (!in_array($status, $allowed, true)) {
            $status = '';
        }

        $query = OwnershipClaim::query();

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->whereAny(['claim_reference', 'item_name', 'found_location'], $search);
        }

        $pagination = $query
            ->orderBy('created_at', 'desc')
            ->paginate(10, max(1, (int) $request->query('page', 1)));

        $counts = [];

        foreach ($allowed as $value) {
            $counts[$value] = OwnershipClaim::query()->where('status', $value)->count();
        }

        return $this->view('admin/claims/index', [
            'title' => 'Claim verification queue',
            'pagination' => $pagination,
            'status' => $status,
            'search' => $search,
            'counts' => $counts,
        ]);
    }

    public function show(Request $request, string $reference): Response
    {
        $user = $this->currentUser();
        $claim = $this->findClaimOrFail($reference);
        $this->authorize($user->isAdmin(), 'Administrator access is required.');

        $liveItem = null;
        $liveItemError = null;

        try {
            $liveItem = (new FoundItemApiClient())->fetch((int) $claim->found_item_id);
        } catch (IntegrationException $e) {
            $liveItemError = $e->getMessage();
        }

        return $this->view('admin/claims/show', [
            'claimSource' => $request->query('from'),
            'title' => 'Verify claim ' . $claim->claim_reference,
            'claim' => $claim,
            'workflow' => new ClaimWorkflow($claim, $user),
            'canReview' => ClaimPolicy::review($user, $claim),
            'evidence' => $claim->evidence(),
            'history' => $claim->statusHistory(),
            'collection' => $claim->collection(),
            'handover' => $claim->handover(),
            'claimant' => $claim->claimant(),
            'verifier' => $claim->verifier(),
            'liveItem' => $liveItem,
            'liveItemError' => $liveItemError,
        ]);
    }

    public function cancelApproval(Request $request, string $reference): Response
    {
        $user = $this->currentUser();
        $claim = $this->findClaimOrFail($reference);
        $this->authorize(ClaimPolicy::review($user, $claim), 'Administrator access is required.');
        try {
            (new ClaimWorkflow($claim, $user))->cancelApproval($request->string('remarks'));
            $this->flashSuccess('Approval cancelled. This claim is closed and the item is available for a new claim.');
        } catch (DomainException $error) {
            $this->flashError($error->getMessage());
        }
        return $this->redirect('/admin/claims/' . $claim->claim_reference);
    }

    public function beginReview(Request $request, string $reference): Response
    {
        $user = $this->currentUser();
        $claim = $this->findClaimOrFail($reference);
        $this->authorize(
            ClaimPolicy::review($user, $claim),
            'You cannot review this ownership claim.',
            ['claim' => $claim->claim_reference]
        );

        try {
            (new ClaimWorkflow($claim, $user))->beginReview($request->string('remarks'));
            $this->flashSuccess('Verification started for ' . $claim->claim_reference . '.');
        } catch (DomainException $e) {
            $this->flashError($e->getMessage());
        }

        return $this->redirect('/admin/claims/' . $claim->claim_reference);
    }

    public function decide(Request $request, string $reference): Response
    {
        $user = $this->currentUser();
        $claim = $this->findClaimOrFail($reference);
        $this->authorize(
            ClaimPolicy::review($user, $claim),
            'You cannot decide this ownership claim.',
            ['claim' => $claim->claim_reference]
        );

        $validator = Validator::make($request->all(), [
            'decision' => 'required|in:approve,reject',
            'remarks' => 'required|string|min:5|max:1000',
        ]);

        if ($validator->fails()) {
            return $this->validationRedirect(
                '/admin/claims/' . $claim->claim_reference,
                $validator->errors(),
                $request->all()
            );
        }

        $decision = $request->string('decision');
        $remarks = $request->string('remarks');
        $workflow = new ClaimWorkflow($claim, $user);

        try {
            if ($decision === 'approve') {
                $workflow->approve($remarks);
                $this->flashSuccess('Claim ' . $claim->claim_reference . ' has been approved.');
            } else {
                $workflow->reject($remarks);
                $this->flashSuccess('Claim ' . $claim->claim_reference . ' has been rejected.');
            }
        } catch (DomainException $e) {
            $this->flashError($e->getMessage());
        }

        return $this->redirect('/admin/claims/' . $claim->claim_reference);
    }

    public function collectionForm(Request $request, string $reference): Response
    {
        $user = $this->currentUser();
        $claim = $this->findClaimOrFail($reference);
        $this->authorize(
            ClaimPolicy::arrangeCollection($user, $claim),
            'You cannot arrange collection for this claim.',
            ['claim' => $claim->claim_reference]
        );

        $workflow = new ClaimWorkflow($claim, $user);

        if (!$workflow->can('arrange_collection')) {
            $this->flashError('Collection can only be arranged for an approved claim.');

            return $this->redirect('/admin/claims/' . $claim->claim_reference);
        }

        return $this->view('admin/collections/create', [
            'title' => 'Arrange collection — ' . $claim->claim_reference,
            'claim' => $claim,
            'collection' => $claim->collection(),
        ]);
    }

    public function arrangeCollection(Request $request, string $reference): Response
    {
        $user = $this->currentUser();
        $claim = $this->findClaimOrFail($reference);
        $this->authorize(
            ClaimPolicy::arrangeCollection($user, $claim),
            'You cannot arrange collection for this claim.',
            ['claim' => $claim->claim_reference]
        );

        $validator = Validator::make($request->all(), [
            'scheduled_at' => 'required|date',
            'location' => 'required|string|max:150',
            'instructions' => 'nullable|string|max:1000',
        ]);

        $redirectPath = '/admin/claims/' . $claim->claim_reference . '/collection';

        if ($validator->fails()) {
            return $this->validationRedirect($redirectPath, $validator->errors(), $request->all());
        }

        try {
            (new ClaimWorkflow($claim, $user))->arrangeCollection($validator->validated());
            $this->flashSuccess('Collection has been arranged for ' . $claim->claim_reference . '.');
        } catch (DomainException $e) {
            return $this->validationRedirect($redirectPath, ['scheduled_at' => [$e->getMessage()]], $request->all(), $e->getMessage());
        }

        return $this->redirect('/admin/claims/' . $claim->claim_reference);
    }

    public function handoverForm(Request $request, string $reference): Response
    {
        $user = $this->currentUser();
        $claim = $this->findClaimOrFail($reference);
        $this->authorize(
            ClaimPolicy::recordHandover($user, $claim),
            'You cannot record a handover for this claim.',
            ['claim' => $claim->claim_reference]
        );

        $workflow = new ClaimWorkflow($claim, $user);

        if (!$workflow->can('confirm_handover')) {
            $this->flashError('A handover can only be recorded after collection has been arranged.');

            return $this->redirect('/admin/claims/' . $claim->claim_reference);
        }

        $collection = $claim->collection();

        if (!$collection instanceof CollectionArrangement) {
            $this->flashError('A collection appointment is required before recording a handover.');

            return $this->redirect('/admin/claims/' . $claim->claim_reference);
        }

        return $this->view('admin/handovers/create', [
            'title' => 'Record handover — ' . $claim->claim_reference,
            'claim' => $claim,
            'collection' => $collection,
        ]);
    }

    public function handover(Request $request, string $reference): Response
    {
        $user = $this->currentUser();
        $claim = $this->findClaimOrFail($reference);
        $this->authorize(
            ClaimPolicy::recordHandover($user, $claim),
            'You cannot record a handover for this claim.',
            ['claim' => $claim->claim_reference]
        );

        $validator = Validator::make($request->all(), [
            'received_by_name' => 'required|string|max:150',
            'received_by_id_number' => 'nullable|string|max:50',
            'handover_at' => 'required|date',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $redirectPath = '/admin/claims/' . $claim->claim_reference . '/handover';

        if ($validator->fails()) {
            return $this->validationRedirect($redirectPath, $validator->errors(), $request->all());
        }

        try {
            (new ClaimWorkflow($claim, $user))->confirmHandover($validator->validated());
            $this->flashSuccess('Handover recorded for ' . $claim->claim_reference . '.');
        } catch (DomainException $e) {
            return $this->validationRedirect($redirectPath, ['handover_at' => [$e->getMessage()]], $request->all(), $e->getMessage());
        }

        return $this->redirect('/admin/handovers');
    }

    public function collections(Request $request): Response
    {
        $approved = OwnershipClaim::query()
            ->where('status', 'approved')
            ->orderBy('created_at', 'asc')
            ->get();

        $scheduled = CollectionArrangement::query()
            ->where('status', 'scheduled')
            ->orderBy('scheduled_at', 'asc')
            ->get();

        $completed = CollectionArrangement::query()
            ->where('status', 'completed')
            ->orderBy('updated_at', 'desc')
            ->limit(5)
            ->get();

        return $this->view('admin/collections/index', [
            'title' => 'Collection arrangements',
            'approved' => $approved,
            'scheduled' => $scheduled,
            'completed' => $completed,
        ]);
    }

    public function handovers(Request $request): Response
    {
        $search = trim($request->string('q'));
        $query = Handover::query();

        if ($search !== '') {
            $query->whereAny(['received_by_name', 'received_by_id_number', 'remarks'], $search);
        }

        $pagination = $query
            ->orderBy('handover_at', 'desc')
            ->paginate(12, max(1, (int) $request->query('page', 1)));

        return $this->view('admin/handovers/index', [
            'title' => 'Handover history',
            'pagination' => $pagination,
            'search' => $search,
        ]);
    }
}
