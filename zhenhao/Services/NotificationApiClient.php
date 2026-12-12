<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Consumes Module 1's Notification API over HTTP through the team integration.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Services;

use App\Core\IntegrationException;
use Throwable;

class NotificationApiClient
{
    private array $config;
    private int $timeout;
    private string $apiKey;

    public function __construct(?array $config = null)
    {
        $override = $config ?? [];
        $this->config = array_merge(config('integrations.notification', []), $override);
        $this->timeout = max(1, (int) ($override['timeout'] ?? config('integrations.timeout', 3)));
        $this->apiKey = (string) ($override['api_key'] ?? config('integrations.api_key', ''));
    }

    /** @return array<string, mixed> */
    public function send(array $payload): array
    {
        $payload['requestID'] ??= self::newRequestId();
        $payload['timestamp'] ??= gmdate('c');

        try {
            return $this->httpSend($payload);
        } catch (Throwable $e) {
            throw new IntegrationException('Notification API request failed: ' . $e->getMessage(), 0, $e);
        }
    }

    public static function newRequestId(): string
    {
        return 'mod4-' . bin2hex(random_bytes(8));
    }

    /** @return array<string, mixed> */
    private function httpSend(array $payload): array
    {
        $baseUrl = rtrim((string) ($this->config['base_url'] ?? ''), '/');
        $path = (string) ($this->config['path'] ?? '/api/v1/notifications');

        if ($baseUrl === '') {
            throw new IntegrationException('Notification API base URL is not configured.');
        }

        $url = $baseUrl . '/' . ltrim($path, '/');
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($json === false) {
            throw new IntegrationException('Could not encode the notification request.');
        }

        $handle = curl_init($url);

        if ($handle === false) {
            throw new IntegrationException('Could not initialise the HTTP client.');
        }

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/json',
                'X-API-Key: ' . $this->apiKey,
                'X-Module: module4',
            ],
        ]);

        $body = curl_exec($handle);
        $error = curl_error($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);

        if ($body === false || $error !== '') {
            throw new IntegrationException('HTTP transport error: ' . $error);
        }

        $decoded = json_decode((string) $body, true);

        if (!is_array($decoded)) {
            throw new IntegrationException('Notification API returned invalid JSON (HTTP ' . $status . ').');
        }

        if ($status !== 200 || ($decoded['status'] ?? '') !== 'success' || !is_array($decoded['data'] ?? null)) {
            $message = $decoded['error']['message'] ?? 'Unexpected response from the Notification API.';
            throw new IntegrationException((string) $message . ' (HTTP ' . $status . ')');
        }

        return $decoded['data'];
    }
}
