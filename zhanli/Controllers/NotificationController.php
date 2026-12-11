<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Services\NotificationService;
use App\Services\NotificationValidator;

class NotificationController
{
    public function page(): void
    {
        requireActiveUser();
        view('notifications/index');
    }

    public function index(): never
    {
        $user = requireActiveUser();
        $filters = (new NotificationValidator())->pagination($_GET);
        $result = (new NotificationService())->paginated($user->user_id, $filters);
        NotificationApiController::respond(['status' => 'S', 'data' => $result['data'], 'pagination' => $result['pagination']]);
    }

    public function history(): never
    {
        $user = requireActiveUser();
        $filters = (new NotificationValidator())->pagination($_GET, true);
        $result = (new NotificationService())->paginated($user->user_id, $filters);
        NotificationApiController::respond(['status' => 'S', 'data' => $result['data'], 'pagination' => $result['pagination']]);
    }

    public function unreadCount(): never
    {
        $user = requireActiveUser();
        NotificationApiController::respond(['status' => 'S', 'data' => ['unreadCount' => (new NotificationService())->unreadCount($user->user_id)]]);
    }

    public function markRead(): never
    {
        $user = requireActiveUser();
        verifyCsrf();
        $id = requestString($_POST, 'notificationId');
        if (!ctype_digit($id) || (int) $id < 1 || strlen($id) > 19) { throw new HttpException(422, 'Invalid notification ID.'); }
        $requestId = requestString($_POST, 'requestID');
        if ($requestId !== '' && !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $requestId)) { throw new HttpException(422, 'Invalid requestID.'); }
        $notification = (new NotificationService())->markRead($user->user_id, (int) $id);
        NotificationApiController::respond(['status' => 'S', 'requestID' => $requestId ?: null, 'data' => $notification->publicData()]);
    }

    public function markAllRead(): never
    {
        $user = requireActiveUser();
        verifyCsrf();
        $requestId = requestString($_POST, 'requestID');
        if ($requestId !== '' && !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $requestId)) { throw new HttpException(422, 'Invalid requestID.'); }
        $count = (new NotificationService())->markAllRead($user->user_id);
        NotificationApiController::respond(['status' => 'S', 'requestID' => $requestId ?: null, 'data' => ['markedRead' => $count]]);
    }
}
