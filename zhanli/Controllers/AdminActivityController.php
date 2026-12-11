<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);
namespace App\Controllers;

use App\Services\ActivityLogService;

class AdminActivityController
{
    public function index(): void
    {
        requireRole('Administrator');
        $service = new ActivityLogService();
        $filters = $service->validate($_GET);
        $result = $service->results($filters);
        view('admin/activity', compact('filters', 'result'));
    }
}
