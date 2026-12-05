<?php
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\HttpException;
use App\Services\NotificationMonitoringService;

$service = new NotificationMonitoringService();
$valid = $service->validate(['source' => 'lost_reporting', 'event' => 'report.updated', 'search' => '%_!', 'start' => '2026-02-01', 'end' => '2026-02-28', 'page' => '2']);
if ($valid['page'] !== 2 || $valid['search'] !== '%_!') { throw new RuntimeException('Valid filters were changed unexpectedly.'); }
foreach ([['start' => '2026-02-30'], ['start' => '2026-03-01', 'end' => '2026-02-01'], ['page' => '0'], ['page' => '10001'], ['source' => ['bad']], ['event' => 'BAD']] as $invalid) {
    try { $service->validate($invalid); throw new RuntimeException('Invalid filters were accepted.'); }
    catch (HttpException $e) { if ($e->status !== 422) { throw $e; } }
}
// The controller must deny a non-administrator before any service query is attempted.
function requireRole(string ...$roles): never { if ($roles !== ['Administrator']) { throw new RuntimeException('Wrong role requirement.'); } throw new HttpException(403, 'Denied'); }
try { (new App\Controllers\AdminNotificationController())->index(); throw new RuntimeException('Authorization was bypassed.'); }
catch (HttpException $e) { if ($e->status !== 403) { throw $e; } }

function esc(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $route, array $params = []): string { return 'index.php?' . http_build_query(['route' => $route] + $params); }
$filters = $valid;
$record = (object) ['id' => 1, 'source_module' => '<script>', 'event_type' => 'report.updated', 'created_at' => null, 'delivery_status' => 'Delivered', 'read_at' => null, 'title' => 'PRIVATE_TITLE', 'message' => 'PRIVATE_MESSAGE', 'user_id' => 'PRIVATE_USER', 'source_event_id' => 'PRIVATE_EVENT'];
$result = ['stats' => (object) ['total' => 21, 'read_count' => 0, 'unread' => 21], 'statuses' => collect([(object) ['delivery_status' => 'Delivered', 'total' => 21]]), 'records' => collect([$record]), 'page' => 2, 'pages' => 3];
ob_start();
require dirname(__DIR__) . '/app/Views/admin/notifications.php';
$html = ob_get_clean();
foreach (['PRIVATE_TITLE', 'PRIVATE_MESSAGE', 'PRIVATE_USER', 'PRIVATE_EVENT', '<script>'] as $private) { if (str_contains($html, $private)) { throw new RuntimeException('Private or unescaped data rendered.'); } }
if (!str_contains($html, '&lt;script&gt;') || !str_contains($html, 'page=3') || !str_contains($html, 'source=lost_reporting')) { throw new RuntimeException('Escaping or pagination filter retention failed.'); }
echo "Notification monitoring validation, authorization and view checks passed.\n";
