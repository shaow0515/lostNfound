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
                    'available',
                    'claimed',
                    'archived',
                    'reserved',
                    'overdue',
                    ...($unclaimed ? ['due-soon'] : []),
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
        $page = (int) $request->input('page', 1);
        return (new LengthAwarePaginator(
            array_slice($items, ($page - 1) * 8, 8),
            count($items),
            8,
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
                $this->items->filter($filters),
                $request,
            ),
            'stats' => $this->items->stats(),
            'filters' => $filters,
            'unclaimed' => false,
        ]);
    }
    public function create()
    {
        return view('found-items.form', ['item' => null]);
    }
    public function store(Request $request)
    {
        $item = $this->items->create(
            validateItem($request, new StoreFoundItemRequest()),
            $request->file('photos', []),
            $request->attributes->get('module_actor'),
        );
        return redirectTo('found.show', $item['id'], foundListQuery())
            ->with(
                'success',
                'Found item registered. The record is now available for matching.',
            );
    }
    public function show(Request $request, string $id)
    {
        $item = $this->items->find($id);
        return view('found-items.show', [
            'item' => $item,
            'canManage' => $this->policy->manage(
                $request->attributes->get('module_actor'),
                $item,
            ),
        ]);
    }
    public function edit(Request $request, string $id)
    {
        $item = $this->items->find($id);
        abort_unless(
            $this->policy->manage(
                $request->attributes->get('module_actor'),
                $item,
            ),
            403,
            'You can only edit your own found-item records.',
        );
        abort_unless(
            $item['status'] === 'available',
            409,
            'Only available items can be edited.',
        );
        return view('found-items.form', ['item' => $item]);
    }
    public function update(Request $request, string $id)
    {
        $item = $this->items->find($id);
        abort_unless(
            $this->policy->manage(
                $request->attributes->get('module_actor'),
                $item,
            ),
            403,
            'You can only edit your own found-item records.',
        );
        $this->items->update(
            $id,
            validateItem($request, new UpdateFoundItemRequest()),
            $request->file('photos', []),
            $request->attributes->get('module_actor'),
        );
        return redirectTo('found.show', $id, foundListQuery())
            ->with('success', 'Changes saved.');
    }
    public function photo(Request $request, string $id, string $photo)
    {
        $item = $this->items->find($id);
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
