<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Services\NotificationService;
use App\Services\NotificationValidator;

class NotificationApiController
{
    public static function respond(array $payload, int $http = 200): never
    {
        http_response_code($http);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload + ['timeStamp' => date('Y-m-d H:i:s')], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        exit;
    }

    public function create(): never
    {
        $sourceModule = $this->sourceModule();
        $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($length < 1 || $length > 65536) { throw new HttpException(422, 'Invalid notification request body.'); }
        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        if (!str_starts_with($contentType, 'application/json')) {
            throw new HttpException(415, 'Notification requests must use application/json.');
        }
        try { $payload = json_decode((string) file_get_contents('php://input'), true, 16, JSON_THROW_ON_ERROR); }
        catch (\JsonException) { throw new HttpException(422, 'Invalid notification JSON.'); }
        if (!is_array($payload)) { throw new HttpException(422, 'Invalid notification JSON.'); }
        $data = (new NotificationValidator())->create($payload);
        [$notification, $created] = (new NotificationService())->create($data, $sourceModule);
        self::respond([
            'status' => 'S', 'requestID' => $data['request_id'], 'duplicate' => !$created,
            'data' => $notification->publicData(),
        ], $created ? 201 : 200);
    }

    private function sourceModule(): string
    {
        $keys = config('services.notification_api_keys');
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!is_array($keys) || !is_string($header)) {
            throw new HttpException(401, 'A valid notification Bearer API key is required.');
        }
        foreach ($keys as $module => $key) {
            if (is_string($module) && preg_match('/^[a-z][a-z0-9_-]{1,49}$/D', $module)
                && is_string($key) && strlen($key) >= 32 && hash_equals('Bearer ' . $key, $header)) {
                return $module;
            }
        }
        throw new HttpException(401, 'A valid notification Bearer API key is required.');
    }
}
