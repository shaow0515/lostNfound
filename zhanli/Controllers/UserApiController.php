<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Models\User;
use Shared\UserProfileApiClient;

final class UserApiController
{
    public static function requestId(): ?string
    {
        $requestId = $_GET['requestID'] ?? null;
        return is_string($requestId) && preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $requestId)
            ? $requestId
            : null;
    }

    public static function respond(array $payload, int $http = 200): never
    {
        http_response_code($http);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode($payload + [
            'requestID' => self::requestId(),
            'timeStamp' => date('Y-m-d H:i:s'),
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        exit;
    }

    public function show(): never
    {
        $key = config('services.user_api_key');
        if (!is_string($key) || !UserProfileApiClient::validKey($key)) {
            throw new HttpException(503, 'User service is not configured.');
        }
        $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!is_string($authorization) || !hash_equals('Bearer ' . $key, $authorization)) {
            header('WWW-Authenticate: Bearer');
            throw new HttpException(401, 'A valid User API Bearer key is required.');
        }
        $userId = $_GET['userId'] ?? null;
        if (!is_string($userId) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $userId)
            || self::requestId() === null
        ) {
            throw new HttpException(422, 'Include a valid userId and requestID.');
        }

        $user = User::query()->whereKey($userId)->where('status', 'Active')
            ->first(['user_id', 'full_name']);
        if (!$user || $user->user_id !== $userId) {
            throw new HttpException(404, 'The user profile is unavailable.');
        }
        self::respond([
            'status' => 'S',
            'userDetails' => ['userId' => $user->user_id, 'userName' => $user->full_name],
        ]);
    }
}
