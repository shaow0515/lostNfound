<?php
// Module owner: Ng Shao Wei.

namespace App\Http\Controllers;
use App\Http\Requests\StoreFoundItemRequest;
use App\Http\Requests\UpdateFoundItemRequest;
use App\Policies\FoundItemPolicy;
use App\Services\FoundItemService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Support\Photos;
use Illuminate\Validation\Rule;
use Shared\Settings;
use Shared\TeamApi;

class FoundItemController
{
    public function __construct(
        private FoundItemService $items,
        private FoundItemPolicy $policy,
    ) {}
    public static function filters(Request $request, bool $unclaimed = false): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => [
                'nullable',
                Rule::in(config('found.categories')),
            ],
            'location' => [
                'nullable',
                Rule::in(config('found.locations')),
            ],
            'status' => [
                'nullable',
                Rule::in([
                    ...($unclaimed
                        ? ['available', 'claimed', 'archived', 'reserved', 'overdue', 'due-soon', 'withdrawn']
                        : ['available', 'overdue', 'due-soon', 'claimed', 'withdrawn']),
                ]),
            ],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when(
                    $request->filled('from'),
                    'after_or_equal:from',
                ),
            ],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);
    }
    public static function paginate(
        array $items,
        Request $request,
    ): LengthAwarePaginator {
        $perPage = 30;
        $page = max(1, min((int) $request->input('page', 1), max(1, (int) ceil(count($items) / $perPage))));
        return (new LengthAwarePaginator(
            array_slice($items, ($page - 1) * $perPage, $perPage),
            count($items),
            $perPage,
            $page,
            ['path' => $request->url()],
        ))->appends($request->query());
    }
    public function index(Request $request)
    {
        if (($request->attributes->get('module_actor')['role'] ?? '') === 'admin') {
            return redirectTo('unclaimed.index');
        }
        $filters = self::filters($request);
        return view('found-items.index', [
            'items' => self::paginate(
                $this->items->filter($filters, false, (string) $request->attributes->get('module_actor')['id']),
                $request,
            ),
            'stats' => $this->items->stats(),
            'filters' => $filters,
            'unclaimed' => false,
        ]);
    }
    public function tracking(Request $request, bool $adminQueue)
    {
        $actor = $request->attributes->get('module_actor');
        abort_if($adminQueue && !$this->policy->administer($actor), 403);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'intake_status' => ['nullable', 'in:pending_intake,received,available,reserved,claimed,archived,withdrawn'],
            'source' => ['nullable', 'in:community'],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);
        $allRecords = $this->items->all();
        $myRecords = array_filter($allRecords, static fn(array $item) => (string) $item['owner_id'] === (string) $actor['id']
            && ($item['status'] !== 'archived' || !empty($item['withdrawn'])));
        $records = array_values(array_filter($allRecords, static function (array $item) use ($actor, $adminQueue, $filters): bool {
            if (!$adminQueue && ((string) $item['owner_id'] !== (string) $actor['id']
                || ($item['status'] === 'archived' && empty($item['withdrawn'])))) {
                return false;
            }
            if (!empty($filters['source']) && empty($item['community_submission'])) {
                return false;
            }
            $status = !empty($item['withdrawn']) ? 'withdrawn' : $item['status'];
            $selectedStatus = $filters['intake_status'] ?? '';
            $matchesStatus = $selectedStatus === '' || $selectedStatus === $status
                || ($selectedStatus === 'received' && !empty($item['received_at']));
            return $matchesStatus
                && (empty($filters['q']) || mb_stripos($item['name'] . ' ' . $item['id'] . ' ' . $item['location'], $filters['q']) !== false);
        }));
        return view('found-items.tracking', [
            'items' => self::paginate($records, $request),
            'filters' => $filters,
            'adminQueue' => $adminQueue,
            'myRecords' => $adminQueue ? $allRecords : $myRecords,
        ]);
    }

    public function create(?string $reportId = null)
    {
        $linkedReport = $reportId === null ? null : $this->openReport($reportId);
        return view('found-items.form', ['item' => null, 'linkedReport' => $linkedReport]);
    }

    public function store(Request $request, ?string $reportId = null)
    {
        $data = validateItem($request, new StoreFoundItemRequest());
        $actor = $request->attributes->get('module_actor');
        if ($actor['role'] === 'admin') {
            $username = trim((string)$request->input('user_name', ''));
            $email = trim((string)$request->input('user_email', ''));
            if ($username !== '' || $email !== '') {
                $target = \Shared\Identity::registrationUser($username, $email);
                if (!$target) { throw new \App\Support\InputError(['user_email' => ['Enter a matching username and email for an active user account, or leave both fields blank.']]); }
                $data['registration_owner_id'] = (string) \Shared\Identity::claimId($target);
            }
        }
        if ($reportId !== null) {
            $this->openReport($reportId);
        }
        $item = $this->items->create(
            $data,
            $request->file('photos', []),
            $request->attributes->get('module_actor'),
            $reportId,
        );
        $pending = $item['status'] === 'pending_intake';
        $query = foundListQuery();
        if ($pending && !isset($query['from_list'])) {
            $query['from_list'] = 'mine';
        }
        return redirectTo('found.show', $item['id'], $query)
            ->with('success', $pending
                ? 'Item submitted. Bring it to your chosen campus drop-off point and provide this record number.'
                : 'Found item registered. The record is now available for matching.');
    }

    private function openReport(string $reportId): array
    {
        abort_unless(Settings::enabled() && preg_match('/^[1-9][0-9]{0,8}$/D', $reportId), 404);
        try {
            $result = (new TeamApi())->request(Settings::teamUrl('api/lost-reports', [
                'reportId' => $reportId,
                'requestID' => bin2hex(random_bytes(16)),
            ]));
        } catch (\RuntimeException $error) {
            abort(409, 'The linked lost report could not be opened. Check that it is still open and try again.');
        }
        abort_unless((string) ($result['data']['reportId'] ?? '') === $reportId, 404);
        return $result['data'];
    }
    public function show(Request $request, string $id)
    {
        $item = $this->items->find($id);
        $actor = $request->attributes->get('module_actor');
        $admin = $this->policy->administer($actor);
        abort_if($item['status'] === 'archived' && empty($item['withdrawn'])
            && !$admin, 404);
        $canManage = $this->policy->manage($actor, $item);
        $ownsLinkedReport = (string) ($item['linked_claimant_id'] ?? '') === (string) $actor['id'];
        $linkedOwner = $ownsLinkedReport && empty($item['linked_rejected']);
        abort_if((!empty($item['withdrawn']) || !empty($item['private_match']) || $item['status'] === 'pending_intake') && !$canManage && !$linkedOwner, 404);
        $reportStatus = $item['linked_report_status'] ?? null;
        $linkedReportUrl = $reportStatus !== null && ($reportStatus === 'Open' || $ownsLinkedReport || $admin)
            ? Settings::teamUrl('reports/show', ['id' => $item['lost_report_id']])
            : null;
        $canAmend = $this->policy->amend($actor, $item);
        $canEdit = $this->policy->edit($actor, $item);
        $ownClaim = $this->items->claimFor((string) $item['id'], (string) $actor['id']);
        $completedClaim = $admin && $item['status'] === 'claimed'
            ? $this->items->completedClaimFor((string) $item['id']) : null;
        return view('found-items.show', compact('item', 'canManage', 'canAmend', 'canEdit', 'linkedOwner', 'linkedReportUrl', 'ownClaim', 'completedClaim'));
    }
    public function edit(Request $request, string $id)
    {
        $item = $this->items->find($id);
        abort_unless(
            $this->policy->edit(
                $request->attributes->get('module_actor'),
                $item,
            ),
            403,
            'Only the finder before campus receipt or a campus administrator can update this item.',
        );
        abort_unless(
            in_array($item['status'], ['available', 'pending_intake'], true),
            409,
            'Only available items and items awaiting receipt can be edited.',
        );
        return view('found-items.form', ['item' => $item]);
    }
    public function update(Request $request, string $id)
    {
        $item = $this->items->find($id);
        abort_unless(
            $this->policy->edit(
                $request->attributes->get('module_actor'),
                $item,
            ),
            403,
            'Only the finder before campus receipt or a campus administrator can update this item.',
        );
        $savedFoundDate = $item['found_date'];
        if ($savedFoundDate < \Shared\DateWindow::earliest()->format('Y-m-d') && !$request->filled('found_date')) {
            $request->merge(['found_date' => $savedFoundDate]);
        }
        $this->items->update(
            $id,
            validateItem($request, new UpdateFoundItemRequest($savedFoundDate)),
            $request->file('photos', []),
            $request->attributes->get('module_actor'),
        );
        return redirectTo('found.show', $id, foundListQuery())
            ->with('success', 'Changes saved.');
    }
    public function photo(Request $request, string $id, string $photo)
    {
        $item = $this->items->find($id);
        abort_if($item['status'] === 'archived' && empty($item['withdrawn'])
            && !$this->policy->administer($request->attributes->get('module_actor')), 404);
        abort_if((!empty($item['withdrawn']) || !empty($item['private_match']) || $item['status'] === 'pending_intake')
            && (string) ($item['linked_claimant_id'] ?? '') !== (string) $request->attributes->get('module_actor')['id']
            && !$this->policy->manage(
            $request->attributes->get('module_actor'), $item,
        ), 404);
        $entry = collect($item['photos'])->firstWhere('id', $photo);
        abort_unless(
            $entry && is_file(Photos::path($entry['path'])),
            404,
            'Photo not found.',
        );
        return new \Symfony\Component\HttpFoundation\BinaryFileResponse(
            Photos::path($entry['path']),
            200,
            [
                'Content-Type' => $entry['mime'],
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
        );
    }
}
