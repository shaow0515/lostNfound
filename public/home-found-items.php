<?php

declare(strict_types=1);

use App\Integration\MySqlFoundItemRepository;
use App\Repositories\JsonFoundItemRepository;
use App\Services\FoundItemService;
use Illuminate\Database\Capsule\Manager;
use Shared\Database;
use Shared\Settings;

require_once dirname(__DIR__) . '/shared/load.php';
require_once dirname(__DIR__) . '/shaowei/Support/http.php';

date_default_timezone_set('Asia/Kuala_Lumpur');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    if (Settings::enabled()) {
        $database = new Manager();
        $database->addConnection(Database::config('claims'), 'shared_claims');
        $database->bootEloquent();
        $database->setAsGlobal();
        $repository = new MySqlFoundItemRepository();
    } else {
        $repository = new JsonFoundItemRepository((string) config('found.store'));
    }

    $service = new FoundItemService($repository);
    $allItems = $service->filter([]);
    $totalCount = count($allItems);
    $availableCount = count(array_filter(
        $allItems,
        static fn(array $item): bool => ($item['status'] ?? '') === 'available'
    ));

    // Prioritize available items with photos, then available items, then newest records
    usort($allItems, static function (array $a, array $b): int {
        $aAvail = ($a['status'] ?? '') === 'available' ? 1 : 0;
        $bAvail = ($b['status'] ?? '') === 'available' ? 1 : 0;
        if ($aAvail !== $bAvail) {
            return $bAvail <=> $aAvail;
        }
        $aPhoto = !empty($a['photos']) ? 1 : 0;
        $bPhoto = !empty($b['photos']) ? 1 : 0;
        if ($aPhoto !== $bPhoto) {
            return $bPhoto <=> $aPhoto;
        }
        return strcmp((string) ($b['found_date'] ?? ''), (string) ($a['found_date'] ?? ''));
    });

    $showcase = array_slice($allItems, 0, 10);
    $payload = array_map(static function (array $item): array {
        $id = (string) ($item['id'] ?? '');
        $photos = is_array($item['photos'] ?? null) ? $item['photos'] : [];
        $firstPhotoId = !empty($photos[0]['id']) ? (string) $photos[0]['id'] : null;

        return [
            'id' => $id,
            'name' => (string) ($item['name'] ?? 'Found Item'),
            'category' => (string) ($item['category'] ?? 'General'),
            'location' => (string) ($item['location'] ?? 'TAR UMT Campus'),
            'foundDate' => (string) ($item['found_date'] ?? ''),
            'status' => (string) ($item['status'] ?? 'available'),
            'photoUrl' => $firstPhotoId !== null
                ? '../public/found-items/' . rawurlencode($id) . '/photos/' . rawurlencode($firstPhotoId)
                : null,
            'url' => '../public/found-items/' . rawurlencode($id),
        ];
    }, $showcase);

    echo json_encode([
        'items' => array_values($payload),
        'stats' => [
            'total' => $totalCount,
            'available' => $availableCount,
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode([
        'items' => [],
        'stats' => ['total' => 0, 'available' => 0],
        'error' => 'Unable to load found items.',
    ]);
}
