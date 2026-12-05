<?php
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';
use App\Core\HttpException;
use App\Services\ActivityLogService;
$service = new ActivityLogService();
$filters = $service->validate(['action' => 'user.login', 'start' => '2026-01-01', 'end' => '2026-01-31', 'page' => '2', 'search' => '%_!']);
if ($filters['page'] !== 2 || $filters['search'] !== '%_!') { throw new RuntimeException('Valid filters failed.'); }
foreach ([['action' => 'invalid'], ['page' => '0'], ['page' => '10001'], ['start' => '2026-02-30'], ['start' => '2026-03-01', 'end' => '2026-02-01'], ['search' => []]] as $invalid) {
    try { $service->validate($invalid); throw new RuntimeException('Invalid filters accepted.'); }
    catch (HttpException $error) { if ($error->status !== 422) { throw $error; } }
}
try { $service->record('TEST', 'invalid'); throw new RuntimeException('Invalid action accepted.'); }
catch (InvalidArgumentException) {}
function requireRole(string ...$roles): never { if ($roles !== ['Administrator']) { throw new RuntimeException('Incorrect role.'); } throw new HttpException(403, 'Denied'); }
try { (new App\Controllers\AdminActivityController())->index(); throw new RuntimeException('Access granted.'); }
catch (HttpException $error) { if ($error->status !== 403) { throw $error; } }
echo "Activity log validation and authorization checks passed.\n";
