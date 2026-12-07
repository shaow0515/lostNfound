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
        abort_unless(
            $this->policy->administer(
                $request->attributes->get('module_actor'),
            ),
            403,
        );
        $data = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);
        $actor = $request->attributes->get('module_actor');
        if ($action === 'archive') {
            $this->items->archive(
                $id,
                (int) $data['version'],
                $data['reason'],
                $actor,
            );
        } else {
            $this->items->restore(
                $id,
                (int) $data['version'],
                $data['reason'],
                $actor,
            );
        }
        return redirectTo('found.show', $id, foundListQuery())
            ->with(
                'success',
                $action === 'archive'
                    ? 'Item archived. Its record and photos are retained.'
                    : 'Item restored for review. The original retention deadline is unchanged.',
            );
    }
}
