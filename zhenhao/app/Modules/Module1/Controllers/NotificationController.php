<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Notification inbox populated through Module 1's Notification API.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module1\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Modules\Module1\Models\Notification;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->currentUser();

        $pagination = Notification::query()
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(15, max(1, (int) $request->query('page', 1)));

        return $this->view('Module1.notifications/index', [
            'title' => 'Notifications',
            'pagination' => $pagination,
        ]);
    }

    public function markRead(Request $request, string $id): Response
    {
        $user = $this->currentUser();
        $notification = Notification::find((int) $id);

        if (!$notification instanceof Notification) {
            throw HttpException::notFound('The notification could not be found.');
        }

        $this->authorize(
            (int) $notification->user_id === (int) $user->id,
            'You do not have access to this notification.',
            ['notification_id' => $notification->id]
        );

        $notification->markAsRead();

        return $this->redirect('/notifications');
    }

    public function markAllRead(Request $request): Response
    {
        $user = $this->currentUser();

        Notification::query()
            ->where('user_id', $user->id)
            ->where('is_read', 0)
            ->update(['is_read' => 1]);

        $this->flashSuccess('All notifications have been marked as read.');

        return $this->redirect('/notifications');
    }
}
