<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Consumes Module 3's Found Item API over HTTP (with a local demo fallback).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module4\Services;

use App\Core\IntegrationException;
use App\Core\Logger;
use App\Modules\Module3\Services\MockFoundItemService;
use Throwable;

class FoundItemApiClient
{
    private array $config;
    private string $mode;
    private int $timeout;
    private string $apiKey;

    public function __construct(?array $config = null)
    {
        $override = $config ?? [];
        $this->config = array_merge(config('integrations.found_item', []), $override);
        $this->mode = (string) ($override['mode'] ?? config('integrations.mode', 'auto'));
        $this->timeout = max(1, (int) ($override['timeout'] ?? config('integrations.timeout', 3)));
        $this->apiKey = (string) ($override['api_key'] ?? config('integrations.api_key', ''));
    }

    /** @return array<string, mixed> */
    public function fetch(int $id, ?string $requestId = null): array
    {
        $requestId ??= self::newRequestId();

        if ($this->mode === 'local') {
            return MockFoundItemService::get($id);
        }

        try {
            return $this->httpFetch($id, $requestId);
        } catch (Throwable $e) {
            if ($this->mode === 'auto') {
                Logger::error('Found Item API unavailable; using local demo service.', [
                    'item_id' => $id,
                    'error' => $e->getMessage(),
                ]);

                return MockFoundItemService::get($id);
            }

            throw new IntegrationException('Found Item API request failed: ' . $e->getMessage(), 0, $e);
        }
    }

    public function mode(): string
    {
        return $this->mode;
    }

    public static function newRequestId(): string
    {
        return 'mod4-' . bin2hex(random_bytes(8));
    }

    /** @return array<string, mixed> */
    private function httpFetch(int $id, string $requestId): array
    {
        $baseUrl = rtrim((string) ($this->config['base_url'] ?? ''), '/');
        $path = str_replace('{id}', rawurlencode((string) $id), (string) ($this->config['path'] ?? '/api/v1/found-items/{id}'));

        if ($baseUrl === '') {
            throw new IntegrationException('Found Item API base URL is not configured.');
        }

        $url = $baseUrl . '/' . ltrim($path, '/');
        $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query([
            'requestID' => $requestId,
            'timestamp' => gmdate('c'),
        ]);

        $handle = curl_init($url);

        if ($handle === false) {
            throw new IntegrationException('Could not initialise the HTTP client.');
        }

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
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
            throw new IntegrationException('Found Item API returned invalid JSON (HTTP ' . $status . ').');
        }

        if ($status !== 200 || ($decoded['status'] ?? '') !== 'success' || !is_array($decoded['data'] ?? null)) {
            $message = $decoded['error']['message'] ?? 'Unexpected response from the Found Item API.';
            throw new IntegrationException((string) $message . ' (HTTP ' . $status . ')');
        }

        return $decoded['data'];
    }
}
