<?php
// Module owner: Ng Shao Wei. Practical 5 REST consumer style: cURL + json_decode.
namespace App\Integrations;

use App\Support\DemoRecords;
use App\Support\ModuleIdentity;
use DateTimeImmutable;
use RuntimeException;

class LostItemApiClient
{
    public function getReports(): array
    {
        if (\Shared\Settings::enabled()) {
            return (new \Shared\TeamApi())->lostReports();
        }
        $url = (string) config('found.lost_api_url');
        if ($url === '' && ModuleIdentity::demoEnabled()) {
            return DemoRecords::lost();
        }
        if (
            $url === '' ||
            !filter_var($url, FILTER_VALIDATE_URL) ||
            !in_array(
                parse_url($url, PHP_URL_SCHEME),
                ['http', 'https'],
                true,
            )
        ) {
            throw new RuntimeException(
                'The Lost Item Reporting API is not configured.',
            );
        }
        [$endpoint, $query] = array_pad(explode('?', explode('#', $url, 2)[0], 2), 2, '');
        parse_str($query, $parameters);
        $parameters += ['page' => 1, 'limit' => 100];

        $reports = [];
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $parameters['requestID'] = bin2hex(random_bytes(16));
            $response = $this->requestPage(
                $endpoint . '?' . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986),
            );
            foreach ($response['data'] as $report) {
                $reports[] = $this->matchingReport($report);
            }
            if (count($reports) > 2000) {
                throw new RuntimeException('The Lost Item Reporting API returned too many reports.');
            }

            $page = (int) $parameters['page'];
            if ($page >= (int) ($response['pagination']['pages'] ?? 0)) {
                return $reports;
            }
            $parameters['page'] = $page + 1;
        }

        throw new RuntimeException('The Lost Item Reporting API returned too many pages.');
    }

    private function requestPage(string $url): array
    {
        $client = curl_init($url);
        $headers = ['Accept: application/json'];
        $token = config('found.lost_api_token');
        if ($token) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        curl_setopt_array($client, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => $headers,
        ]);

        try {
            $response = curl_exec($client);
            $code = curl_getinfo($client, CURLINFO_HTTP_CODE);
            if (!is_string($response) || $code < 200 || $code >= 300) {
                throw new RuntimeException('The Lost Item Reporting API is unavailable. Try again later.');
            }
            if (strlen($response) > 4_000_000) {
                throw new RuntimeException('The Lost Item Reporting API response is too large.');
            }

            $decoded = json_decode($response, true, 32, JSON_THROW_ON_ERROR);
            if (
                !is_array($decoded) ||
                !is_array($decoded['data'] ?? null) ||
                !array_is_list($decoded['data']) ||
                !in_array($decoded['status'] ?? 'S', ['S', 'success'], true)
            ) {
                throw new RuntimeException('The Lost Item Reporting API returned an unexpected response.');
            }
            return $decoded;
        } catch (\JsonException $exception) {
            throw new RuntimeException('The Lost Item Reporting API returned invalid JSON.', previous: $exception);
        } finally {
            curl_close($client);
        }
    }

    private function matchingReport(mixed $report): array
    {
        if (!is_array($report)) {
            throw new RuntimeException('The Lost Item Reporting API returned an invalid report.');
        }

        $id = $report['id'] ?? $report['reportId'] ?? null;
        $report['id'] = is_int($id) ? (string) $id : $id;
        $report['name'] = $report['name'] ?? $report['title'] ?? null;
        $report['lost_date'] = $report['lost_date'] ?? $report['lostDate'] ?? null;
        $report['category'] = match ($report['category'] ?? null) {
            'Wallet & Cards' => 'Wallets',
            'Books & Stationery' => 'Books',
            default => $report['category'] ?? null,
        };

        foreach (['id', 'name', 'category', 'location', 'lost_date', 'description'] as $field) {
            if (!is_string($report[$field] ?? null) || strlen($report[$field]) > 5000) {
                throw new RuntimeException('A lost report has invalid fields.');
            }
        }
        if (
            isset($report['colour']) &&
            (!is_string($report['colour']) || strlen($report['colour']) > 80)
        ) {
            throw new RuntimeException('A lost report has an invalid colour.');
        }

        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $report['lost_date'])
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $report['lost_date'])
            : false;
        if (!$date || $date->format('Y-m-d') !== $report['lost_date']) {
            throw new RuntimeException('A lost report has an invalid date.');
        }

        return array_intersect_key($report, array_flip([
            'id', 'name', 'category', 'location', 'lost_date', 'description', 'colour',
        ]));
    }

    public function source(): string
    {
        if (\Shared\Settings::enabled()) {
            return 'Lost Item Reporting API';
        }
        return config('found.lost_api_url')
            ? 'Connected Lost Item Reporting API'
            : 'Synthetic lost reports · teammate API pending';
    }
}
