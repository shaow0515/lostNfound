<?php
// Module owner: Ng Shao Wei. Read-only REST provider. No custody locations, photos or actor IDs.
namespace App\Http\Controllers\Api;
use App\Http\Controllers\FoundItemController;
use App\Integrations\LostItemApiClient;
use App\Services\FoundItemService;
use App\Services\ItemMatchingService;
use App\Strategies\AttributeMatchingStrategy;
use App\Strategies\StrictMatchingStrategy;
use App\Support\ModuleIdentity;
use Illuminate\Http\Request;
use RuntimeException;

class FoundItemApiController
{
    public static function present(array $item): array
    {
        return array_intersect_key(
            $item,
            array_flip([
                'id',
                'name',
                'description',
                'category',
                'colour',
                'location',
                'found_date',
                'status',
                'created_at',
                'updated_at',
            ]),
        );
    }
    private function meta(): array
    {
        return [
            'demo' => ModuleIdentity::demoEnabled(),
            'storage' => \Shared\Settings::enabled()
                ? 'mysql'
                : 'local-json',
            'module' => 'found-items',
        ];
    }
    public function index(Request $request, FoundItemService $service)
    {
        $items = FoundItemController::paginate(
            $service->filter(FoundItemController::filters($request)),
            $request,
        );
        return json([
            'data' => array_map(
                [self::class, 'present'],
                $items->items(),
            ),
            'meta' => $this->meta() + [
                'page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'total' => $items->total(),
            ],
        ]);
    }
    public function show(string $id, FoundItemService $service)
    {
        return json([
            'data' => self::present($service->find($id)),
            'meta' => $this->meta(),
        ]);
    }
    public function matches(
        Request $request,
        string $id,
        FoundItemService $items,
        LostItemApiClient $client,
    ) {
        $request->validate([
            'strategy' => ['nullable', 'in:balanced,strict'],
        ]);
        $item = $items->find($id);
        $service = new ItemMatchingService(
            $request->input('strategy') === 'strict'
                ? new StrictMatchingStrategy()
                : new AttributeMatchingStrategy(),
        );
        try {
            $matches = $service->match($item, $client->getReports());
        } catch (RuntimeException $exception) {
            return json(
                ['message' => $exception->getMessage()],
                502,
            );
        }
        return json([
            'data' => $matches,
            'meta' => $this->meta() + [
                'source' => $client->source(),
                'ownership_verified' => false,
            ],
        ]);
    }
}
