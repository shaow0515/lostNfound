<?php
// Module owner: Ng Shao Wei.

namespace App\Http\Controllers;
use App\Policies\FoundItemPolicy;
use App\Services\FoundItemService;
use Illuminate\Http\Request;

class UnclaimedItemController
{
    public function __construct(
        private FoundItemService $items,
        private FoundItemPolicy $policy,
    ) {}
    public function index(Request $request)
    {
        abort_unless(
            $this->policy->administer(
                $request->attributes->get('module_actor'),
            ),
            403,
            'Unclaimed-item administration requires an administrator. Use the local demo identity selector to test it.',
        );
        $filters = FoundItemController::filters($request, unclaimed: true);
        $records = $this->items->filter($filters, true);
        usort(
            $records,
            fn($a, $b) => strcmp(
                $a['retain_until'],
                $b['retain_until'],
            ),
        );
        return view('found-items.index', [
            'items' => FoundItemController::paginate(
                $records,
                $request,
            ),
            'stats' => $this->items->stats(),
            'filters' => $filters,
            'unclaimed' => true,
        ]);
    }
    public function change(Request $request, string $id, string $action)
    {
        abort_unless(in_array($action, ['publish', 'receive', 'withdraw', 'archive', 'restore'], true), 404);

        $actor = $request->attributes->get('module_actor');
        $withdraw = $action === 'withdraw';
        $allowed = $withdraw
            ? $this->policy->amend($actor, $this->items->find($id))
            : $this->policy->administer($actor);
        abort_unless($allowed, 403);

        if ($action === 'publish') {
            $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'min:10', 'max:500']]);
            $this->items->publish($id, (int) $data['version'], $data['reason'], $actor);
            return redirectTo('found.show', $id, foundListQuery())->with('success', 'Item opened to the campus catalogue.');
        }
        if ($action === 'receive') {
            $data = $request->validate([
                'version' => ['required', 'integer', 'min:1'],
                'storage_location' => ['required', 'string', 'max:160'],
            ]);
            $this->items->receive($id, (int) $data['version'], $data['storage_location'], $actor);
            return redirectTo('found.show', $id, foundListQuery())
                ->with('success', 'Campus receipt confirmed. The eligible owner can now submit an ownership claim.');
        }
        $data = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);
        if ($action !== 'restore') {
            $this->items->archive(
                $id,
                (int) $data['version'],
                $data['reason'],
                $actor,
                withdraw: $withdraw,
            );
        } else {
            $restored = $this->items->restore(
                $id,
                (int) $data['version'],
                $data['reason'],
                $actor,
            );
        }
        return redirectTo('found.show', $id, foundListQuery())
            ->with(
                'success',
                match ($action) {
                    'withdraw' => 'Item withdrawn from the catalogue.',
                    'archive' => 'Item archived. Its record and photos are retained.',
                    'restore' => $restored['status'] === 'pending_intake'
                        ? 'Registration returned to the campus intake queue.'
                        : 'Item restored for review. The original retention deadline is unchanged.',
                },
            );
    }
}
