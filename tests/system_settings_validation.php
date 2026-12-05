<?php
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';
use App\Core\HttpException;
use App\Services\SystemSettingsService;
$service = new SystemSettingsService();
$valid = ['registration_enabled' => '1', 'maintenance_enabled' => '1', 'maintenance_text' => '<script>alert(1)</script>'];
if ($service->validate($valid) !== $valid) { throw new RuntimeException('Valid settings rejected.'); }
foreach ([array_merge($valid, ['secret' => 'x']), array_merge($valid, ['registration_enabled' => 'yes']), array_merge($valid, ['maintenance_text' => '']), array_merge($valid, ['maintenance_text' => str_repeat('a', 1001)])] as $bad) {
    try { $service->validate($bad); throw new RuntimeException('Invalid settings accepted.'); }
    catch (HttpException $e) { if ($e->status !== 422) { throw $e; } }
}
function requireRole(string ...$roles): never { if ($roles !== ['Administrator']) { throw new RuntimeException('Wrong role.'); } throw new HttpException(403, 'Denied'); }
try { (new App\Controllers\AdminSettingsController())->index(); throw new RuntimeException('Authorization bypassed.'); }
catch (HttpException $e) { if ($e->status !== 403) { throw $e; } }
echo "System settings validation and authorization checks passed.\n";
