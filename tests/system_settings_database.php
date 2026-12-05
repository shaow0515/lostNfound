<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';
use App\Services\SystemSettingsService;
use Illuminate\Database\Capsule\Manager as DB;
$db = DB::connection();
$service = new SystemSettingsService();
$db->beginTransaction();
try {
    $before = $service->get(true);
    $changed = ['registration_enabled' => $before['registration_enabled'] === '1' ? '0' : '1', 'maintenance_enabled' => '1', 'maintenance_text' => 'Temporary settings test'];
    $service->update($changed, 'settings_test');
    if ($service->get() !== $changed) { throw new RuntimeException('Settings persistence failed.'); }
    echo "System settings persistence check passed; test writes will be rolled back.\n";
} finally { $db->rollBack(); }
