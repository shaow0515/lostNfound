<?php
// Module owner: Ng Shao Wei

use App\Http\Controllers\Api\FoundItemApiController;
use App\Http\Controllers\FoundItemController;
use App\Http\Controllers\ItemMatchingController;
use App\Http\Controllers\UnclaimedItemController;
use App\Integration\ClaimIntegrationController;
use App\Services\FoundItemService;
use App\Integrations\LostItemApiClient;
use App\Support\ModuleIdentity;
use App\Policies\FoundItemPolicy;
use Shared\Settings;
use Symfony\Component\HttpFoundation\RedirectResponse;

return static function (FoundItemService $items): array {
    $policy = new FoundItemPolicy();
    $found = new FoundItemController($items, $policy);
    $unclaimed = new UnclaimedItemController($items, $policy);
    $matches = new ItemMatchingController();
    $client = new LostItemApiClient();
    $api = new FoundItemApiController();
    $claims = new ClaimIntegrationController();

    return [
        'home' => ['GET', '/', fn() => Settings::enabled()
            ? new RedirectResponse(Settings::teamUrl('reports'))
            : redirectTo('found.index')],
        'demo.identity' => ['POST', '/demo/identity', function ($request) {
            abort_unless(ModuleIdentity::demoEnabled(), 404);
            $data = $request->validate(['identity' => ['required', 'in:demo-ng,demo-other,demo-admin']]);
            session_regenerate_id(true);
            $_SESSION['_found']['found_actor'] = $data['identity'];
            return redirectTo('found.index')->with('success', 'Demo identity changed.');
        }],
        'found.index' => ['GET', '/found-items', fn($request) => $found->index($request)],
        'found.create' => ['GET', '/found-items/create', fn() => $found->create()],
        'found.store' => ['POST', '/found-items', fn($request) => $found->store($request)],
        'unclaimed.index' => ['GET', '/unclaimed-items', fn($request) => $unclaimed->index($request)],
        'found.show' => ['GET', '/found-items/:id', fn($request, $id) => $found->show($request, $id)],
        'found.edit' => ['GET', '/found-items/:id/edit', fn($request, $id) => $found->edit($request, $id)],
        'found.update' => ['PUT', '/found-items/:id', fn($request, $id) => $found->update($request, $id)],
        'found.photo' => ['GET', '/found-items/:id/photos/:photo', fn($request, $id, $photo) => $found->photo($request, $id, $photo)],
        'found.matches' => ['GET', '/found-items/:id/matches', fn($request, $id) => $matches->show($request, $id, $items, $client)],
        'found.lifecycle' => ['POST', '/found-items/:id/:action', fn($request, $id, $action) => $unclaimed->change($request, $id, $action)],
        'api.found.index' => ['GET', '/api/found-items', fn($request) => $api->index($request, $items)],
        'api.found.show' => ['GET', '/api/found-items/:id', fn($request, $id) => $api->show($id, $items)],
        'api.found.matches' => ['GET', '/api/found-items/:id/matches', fn($request, $id) => $api->matches($request, $id, $items, $client)],
        'api.team.item' => ['GET', '/api/team/found-items/:id', fn($request, $id) => $claims->item($request, $id, $items)],
        'api.team.notify' => ['POST', '/api/team/notifications', fn($request) => $claims->notify($request)],
    ];
};
