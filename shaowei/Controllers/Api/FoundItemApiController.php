<?php
// Module owner: Ng Shao Wei.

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
    public function reportStates(FoundItemService $service)
    {
        $states = [];
        $claims = [];
        foreach ($service->all() as $item) {
            if (empty($item['lost_report_id'])) { continue; }
            abort_if(empty($item['linked_claimant_id']), 503, 'Report ownership is temporarily unavailable.');
            if (!empty($item['linked_rejected'])) { continue; }
            $report = (string) $item['lost_report_id'];
            $states[$report] ??= 'Open';
            $claim = $service->claimFor((string) $item['id'], (string) $item['linked_claimant_id']);
            if ($claim !== null) {
                $claims[$report] ??= $claim;
                if ($claim['status'] === 'handed_over') { $states[$report] = 'Recovered'; $claims[$report] = $claim; }
                elseif (in_array($claim['status'], ['approved', 'collection_arranged'], true) && $states[$report] !== 'Recovered') {
                    $states[$report] = 'In progress'; $claims[$report] = $claim;
                }
            }
        }
        return json(['data' => $states, 'claims' => $claims]);
    }

    public function linked(string $report, FoundItemService $service)
    {
        abort_unless(preg_match('/^[1-9][0-9]{0,8}$/D', $report), 404);
        $items = array_values(array_filter($service->all(), static fn(array $item): bool =>
            (string) ($item['lost_report_id'] ?? '') === $report
            && empty($item['withdrawn'])
            && in_array($item['status'], ['pending_intake', 'available', 'reserved', 'claimed'], true)));
        return json(['data' => array_map(static fn(array $item): array => [
            'id' => $item['id'],
            'name' => $item['name'],
            'status' => $item['status'],
            'description' => $item['description'],
            'category' => $item['category'],
            'location' => $item['location'],
            'found_date' => $item['found_date'],
            'photo' => $item['photos'][0]['id'] ?? null,
            'claim' => $service->claimFor((string) $item['id'], (string) ($item['linked_claimant_id'] ?? '')),
        ], $items)]);
    }

    public function linkedPhoto(string $report, string $id, string $photo, FoundItemService $service)
    {
        $item = $service->find($id);
        abort_unless((string) ($item['lost_report_id'] ?? '') === $report && empty($item['withdrawn']), 404);
        $entry = collect($item['photos'])->firstWhere('id', $photo);
        abort_unless($entry && is_file(\App\Support\Photos::path($entry['path'])), 404);
        return new \Symfony\Component\HttpFoundation\BinaryFileResponse(
            \App\Support\Photos::path($entry['path']), 200,
            ['Content-Type' => $entry['mime'], 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']
        );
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
            'data' => self::present($service->find($id, includePrivate: false)),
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
        $item = $items->find($id, includePrivate: false);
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
