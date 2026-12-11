<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);
namespace App\Controllers;

use App\Services\NotificationMonitoringService;

class AdminNotificationController
{
    public function index(): void
    {
        requireRole('Administrator');
        $service = new NotificationMonitoringService();
        $filters = $service->validate($_GET);
        $result = $service->results($filters);
        view('admin/notifications', compact('filters', 'result'));
    }
}
