<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);
namespace App\Controllers;
use App\Services\SystemSettingsService;

class AdminSettingsController
{
    public function index(): void
    {
        $actor = requireRole('Administrator');
        $service = new SystemSettingsService();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            $service->update($service->validate($_POST), $actor->user_id);
            flash('System settings updated.');
            redirect('admin/settings');
        }
        $settings = $service->get();
        view('admin/settings', compact('settings'));
    }
}
