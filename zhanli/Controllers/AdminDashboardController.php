<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Notification;
use App\Models\User;

class AdminDashboardController
{
    public function overview(): void
    {
        requireRole('Administrator');
        $users = User::query()->selectRaw("COUNT(*) AS total, COALESCE(SUM(status = 'Active'), 0) AS active, COALESCE(SUM(status = 'Suspended'), 0) AS suspended, COALESCE(SUM(role = 'Administrator'), 0) AS administrators")->first();
        $notifications = Notification::query()->selectRaw('COUNT(*) AS total, COALESCE(SUM(read_at IS NOT NULL), 0) AS read_count, COALESCE(SUM(read_at IS NULL), 0) AS unread')->first();
        view('admin/dashboard', compact('users', 'notifications'));
    }
}
