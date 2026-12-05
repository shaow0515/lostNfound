<?php
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);
namespace App\Services;

use App\Core\HttpException;
use App\Models\User;

class UserApiClient
{
    public function fetch(string $id): array
    {
        if (config('app.demo_mode') && in_array($id, ['DEMO001', 'DEMO002'], true)) {
            return match ($id) {
                'DEMO001' => ['userId' => $id, 'userName' => 'Demo Student A'],
                'DEMO002' => ['userId' => $id, 'userName' => 'Demo Student B'],
            };
        }
        $local = User::find($id);
        if ($local && $local->isActive()) {
            return ['userId' => $local->user_id, 'userName' => $local->full_name];
        }
        $endpoint = config('services.user_api_url');
        $parts = is_string($endpoint) ? parse_url($endpoint) : false;
        if (!$parts || !in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host']) || isset($parts['user']) || isset($parts['fragment'])) {
            throw new HttpException(503, 'User service is not configured.');
        }
        $query = http_build_query(['userId' => $id, 'requestID' => bin2hex(random_bytes(16))]);
        $ch = curl_init($endpoint . (str_contains($endpoint, '?') ? '&' : '?') . $query);
        $headers = ['Accept: application/json'];
        $key = config('services.user_api_key');
        if ($key) {
            if (preg_match('/[\r\n]/', $key)) { throw new \LogicException('Invalid configured API key.'); }
            $headers[] = 'Authorization: Bearer ' . $key;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        $body = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (!is_string($body) || strlen($body) > 262144 || $http < 200 || $http >= 300) {
            throw new HttpException(503, 'The user service is unavailable. Please try again later.');
        }
        try { $json = json_decode($body, true, 32, JSON_THROW_ON_ERROR); }
        catch (\JsonException) { throw new HttpException(502, 'The user service returned invalid JSON.'); }
        // Agreed contract: status=S, timeStamp, userDetails={userId,userName}.
        $user = $json['userDetails'] ?? null;
        if (!is_array($json) || ($json['status'] ?? '') !== 'S' || !is_string($json['timeStamp'] ?? null) || !is_array($user) || ($user['userId'] ?? null) !== $id || !is_string($user['userName'] ?? null) || mb_strlen(trim($user['userName'])) < 1 || mb_strlen($user['userName']) > 100) {
            throw new HttpException(502, 'The user service response does not match the agreed interface.');
        }
        return ['userId' => $id, 'userName' => trim($user['userName'])];
    }
}
