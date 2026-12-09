<?php

declare(strict_types=1);

namespace Shared;

final class UserProfileApiFailure extends \RuntimeException {}

final class UserProfileApiClient
{
    public function __construct(private string $endpoint, private string $key) {}

    public static function configuredUrl(): string
    {
        return Settings::get('SHARED_USER_API_URL', Settings::teamUrl('api/users'));
    }

    public static function validKey(string $key): bool
    {
        return preg_match('/^[\x21-\x7e]{32,512}$/D', $key) === 1;
    }

    /** @return array{userId: string, userName: string} */
    public function fetch(string $userId): array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $userId)) {
            throw new UserProfileApiFailure('Invalid user ID.', 422);
        }

        $parts = parse_url($this->endpoint);
        $host = strtolower($parts['host'] ?? '');
        $scheme = $parts['scheme'] ?? '';
        $loopback = in_array($host, ['localhost', '127.0.0.1', '[::1]'], true);
        parse_str($parts['query'] ?? '', $query);
        if ($host === '' || ($scheme !== 'https' && !($scheme === 'http' && $loopback))
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
            || array_key_exists('userId', $query) || array_key_exists('requestID', $query)
            || preg_match('/[\x00-\x20\x7f]/', $this->endpoint)
            || !self::validKey($this->key) || !function_exists('curl_init')
        ) {
            throw new UserProfileApiFailure('User service is not configured.', 503);
        }

        $requestId = bin2hex(random_bytes(16));
        $url = $this->endpoint . (str_contains($this->endpoint, '?') ? '&' : '?')
            . http_build_query(['userId' => $userId, 'requestID' => $requestId], '', '&', PHP_QUERY_RFC3986);
        $client = curl_init($url);
        if ($client === false) {
            throw new UserProfileApiFailure('The user service is unavailable. Please try again later.', 503);
        }

        $body = '';
        try {
            curl_setopt_array($client, [
                CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer ' . $this->key],
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
                    if (strlen($body) + strlen($chunk) > 262144) {
                        return 0;
                    }
                    $body .= $chunk;
                    return strlen($chunk);
                },
            ]);
            $ok = curl_exec($client);
            $curlError = curl_errno($client);
            $status = (int) curl_getinfo($client, CURLINFO_RESPONSE_CODE);
            $contentType = (string) curl_getinfo($client, CURLINFO_CONTENT_TYPE);
        } finally {
            curl_close($client);
        }

        if ($ok === false || $status === 0 || $status >= 500 || in_array($status, [401, 403], true)) {
            error_log(sprintf('TULFMS User API request %s failed: HTTP %d; curl error %d.', $requestId, $status, $curlError));
        }
        if ($ok === false || $status === 0 || $status >= 500) {
            throw new UserProfileApiFailure('The user service is unavailable. Please try again later.', 503);
        }
        if ($status === 404) {
            throw new UserProfileApiFailure('The user profile is unavailable.', 404);
        }
        if ($status !== 200 || !preg_match('~^application/json(?:\s*;|$)~i', $contentType)) {
            throw new UserProfileApiFailure('The user service returned an unexpected response.', 502);
        }

        try {
            $json = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new UserProfileApiFailure('The user service returned invalid JSON.', 502);
        }
        $profile = $json['userDetails'] ?? null;
        $timestamp = $json['timeStamp'] ?? null;
        $name = is_array($profile) ? ($profile['userName'] ?? null) : null;
        if (!is_array($json) || ($json['status'] ?? null) !== 'S'
            || ($json['requestID'] ?? null) !== $requestId
            || !is_string($timestamp) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $timestamp)
            || !is_array($profile) || ($profile['userId'] ?? null) !== $userId
            || !is_string($name) || trim($name) === '' || mb_strlen($name, 'UTF-8') > 100
        ) {
            throw new UserProfileApiFailure('The user service response does not match the agreed interface.', 502);
        }

        return ['userId' => $userId, 'userName' => trim($name)];
    }
}
