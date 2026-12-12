<?php
// Module owner: Ng Shao Wei.

namespace App\Http\Controllers;
use App\Integrations\LostItemApiClient;
use App\Services\FoundItemService;
use App\Services\ItemMatchingService;
use App\Strategies\AttributeMatchingStrategy;
use App\Strategies\StrictMatchingStrategy;
use Illuminate\Http\Request;
use RuntimeException;

class ItemMatchingController
{
    public function show(
        Request $request,
        string $id,
        FoundItemService $items,
        LostItemApiClient $client,
    ) {
        $request->validate([
            'strategy' => ['nullable', 'in:balanced,strict'],
        ]);
        $item = $items->find($id, includePrivate: false);
        $strategy = $request->input('strategy', 'balanced');
        $service = new ItemMatchingService(
            new AttributeMatchingStrategy(),
        );
        if ($strategy === 'strict') {
            $service->setStrategy(new StrictMatchingStrategy());
        }
        $matches = [];
        $error = null;
        try {
            $matches = $service->match($item, $client->getReports());
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
        return view(
            'found-items.matches',
            compact('item', 'strategy', 'matches', 'error') + [
                'source' => $client->source(),
            ],
        );
    }
}
