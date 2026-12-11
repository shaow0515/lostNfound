<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;

class NotificationValidator
{
    public function create(array $input): array
    {
        $data = [
            'request_id' => $this->string($input, 'requestID'),
            'user_id' => $this->string($input, 'recipientUserId'),
            'source_event_id' => $this->string($input, 'sourceEventId'),
            'event_type' => $this->string($input, 'eventType'),
            'title' => $this->string($input, 'title'),
            'message' => $this->string($input, 'message'),
            'reference_type' => $this->optionalString($input, 'referenceType'),
            'reference_id' => $this->optionalString($input, 'referenceId'),
        ];
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $data['request_id'])
            || !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $data['user_id'])
            || !preg_match('/^[A-Za-z0-9._:-]{1,100}$/D', $data['source_event_id'])
            || !preg_match('/^[a-z][a-z0-9_.-]{2,63}$/D', $data['event_type'])
            || mb_strlen($data['title']) < 1 || mb_strlen($data['title']) > 160
            || mb_strlen($data['message']) < 1 || mb_strlen($data['message']) > 1000) {
            throw new HttpException(422, 'Invalid notification request.');
        }
        if (($data['reference_type'] === null) !== ($data['reference_id'] === null)
            || ($data['reference_type'] !== null && (!preg_match('/^[a-z][a-z0-9_.-]{1,49}$/D', $data['reference_type'])
                || !preg_match('/^[A-Za-z0-9._:-]{1,100}$/D', $data['reference_id'])))) {
            throw new HttpException(422, 'Invalid notification reference.');
        }
        return $data;
    }

    public function pagination(array $input, bool $history = false): array
    {
        $page = $this->inputString($input, 'page', '1');
        $limit = $this->inputString($input, 'limit', '20');
        $filter = $this->inputString($input, 'filter', $history ? 'all' : 'unread');
        if (!ctype_digit($page) || (int) $page < 1 || (int) $page > 10000
            || !ctype_digit($limit) || (int) $limit < 1 || (int) $limit > 100
            || !in_array($filter, ['all', 'unread', 'read'], true)) {
            throw new HttpException(422, 'Invalid notification filters.');
        }
        return ['page' => (int) $page, 'limit' => (int) $limit, 'filter' => $filter];
    }

    private function string(array $input, string $key): string
    {
        return $this->inputString($input, $key);
    }

    private function optionalString(array $input, string $key): ?string
    {
        $value = $this->inputString($input, $key);
        return $value === '' ? null : $value;
    }

    private function inputString(array $input, string $key, string $default = ''): string
    {
        $value = $input[$key] ?? $default;
        if (!is_string($value)) { throw new HttpException(422, 'Invalid notification request.'); }
        return trim($value);
    }
}
