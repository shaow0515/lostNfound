<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Models\User;

final class UserProfileApiController
{
    public function show(): never
    {
        $key = config('services.user_api_key');
        $authorization = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';
        if (!is_string($key) || strlen($key) < 32 || !hash_equals('Bearer ' . $key, $authorization)) {
            throw new HttpException(401, 'A valid Bearer API key is required.');
        }

        $userId = requestString($_GET, 'userId');
        $requestId = requestString($_GET, 'requestID');
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $userId)
            || !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $requestId)) {
            throw new HttpException(422, 'Valid userId and requestID parameters are required.');
        }

        $user = User::find($userId);
        if (!$user || !$user->isActive()) {
            throw new HttpException(404, 'Active user not found.');
        }

        NotificationApiController::respond([
            'status' => 'S',
            'requestID' => $requestId,
            'userDetails' => [
                'userId' => $user->user_id,
                'userName' => $user->full_name,
            ],
        ]);
    }
}
