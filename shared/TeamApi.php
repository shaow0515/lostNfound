<?php

declare(strict_types=1);

namespace Shared;

use RuntimeException;

final class TeamApi
{
    public function request(string $url, ?array $payload = null, ?string $bearer = null, ?string $module = null): array
    {
        $client = curl_init($url);
        $headers = [
            'Accept: application/json',
            'Authorization: Bearer ' . ($bearer ?? Settings::serviceKey()),
        ];
        if ($module !== null) {
            $headers[] = 'X-Module: ' . $module;
            $headers[] = 'X-API-Key: ' . ($bearer ?? Settings::serviceKey());
        }
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ];
        if ($payload !== null) {
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = json_encode(
                $payload,
                JSON_THROW_ON_ERROR,
            );
        }
        curl_setopt_array(
            $client,
            $options + [CURLOPT_HTTPHEADER => $headers],
        );
        try {
            $body = curl_exec($client);
            $status = (int) curl_getinfo(
                $client,
                CURLINFO_RESPONSE_CODE,
            );
            if (
                !is_string($body) ||
                strlen($body) > 4_000_000 ||
                $status < 200 ||
                $status >= 300
            ) {
                throw new RuntimeException(
                    'The linked campus service did not complete the request.',
                );
            }
            $json = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
            if (
                !is_array($json) ||
                ($json['status'] ?? '') !== 'S' ||
                !is_array($json['data'] ?? null)
            ) {
                throw new RuntimeException(
                    'The linked campus service returned an unexpected response.',
                );
            }
            return $json;
        } catch (\JsonException $error) {
            throw new RuntimeException(
                'The linked campus service returned invalid JSON.',
                previous: $error,
            );
        } finally {
            curl_close($client);
        }
    }

    public function claimedItemIds(): array
    {
        return $this->request(Settings::claimUrl('/api/internal/claimed-items') . '?' . http_build_query([
            'requestID' => bin2hex(random_bytes(12)), 'timestamp' => gmdate('c'),
        ]), null, null, 'module2')['data'];
    }

    public function completedClaims(): array
    {
        return $this->request(Settings::claimUrl('/api/internal/completed-claims') . '?' . http_build_query([
            'requestID' => bin2hex(random_bytes(12)), 'timestamp' => gmdate('c'),
        ]), null, null, 'module2')['data'];
    }

    public function claimProgress(string $claimantId): array
    {
        return $this->request(Settings::claimUrl('/api/internal/progress') . '?' . http_build_query([
            'claimantId' => $claimantId, 'requestID' => bin2hex(random_bytes(12)), 'timestamp' => gmdate('c'),
        ]), null, null, 'module2')['data'];
    }

    public function lostReports(): array
    {
        $reports = [];
        $limit = 100;
        for ($page = 1; $page <= 20; $page++) {
            $result = $this->request(
                Settings::teamUrl('api/lost-reports', [
                    'page' => $page,
                    'limit' => $limit,
                    'requestID' => bin2hex(random_bytes(16)),
                ]),
            );
            foreach ($result['data'] as $report) {
                $reports[] = [
                    'id' => (string) $report['reportId'],
                    'name' => (string) $report['title'],
                    'category' => match ($report['category']) {
                        'Wallet & Cards' => 'Wallets',
                        'Books & Stationery' => 'Books',
                        default => (string) $report['category'],
                    },
                    'location' => (string) $report['location'],
                    'lost_date' => (string) $report['lostDate'],
                    'description' => (string) $report['description'],
                ];
            }
            if ($page >= (int) ($result['pagination']['pages'] ?? 0)) {
                return $reports;
            }
        }
        throw new RuntimeException(
            'Too many reports to compare in one request.',
        );
    }
}
