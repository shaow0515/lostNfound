<?php
// Module owner: Ng Shao Wei. Practical 5 REST consumer style: cURL + json_decode.
namespace App\Integrations;

use App\Support\DemoRecords;
use App\Support\ModuleIdentity;
use Carbon\CarbonImmutable;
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
        $client = curl_init($url); // Configured URL only, never a form input.
        $headers = ['Accept: application/json'];
        if (config('found.lost_api_token')) {
            $headers[] =
                'Authorization: Bearer ' .
                config('found.lost_api_token');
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
            if ($response === false || $code < 200 || $code >= 300) {
                throw new RuntimeException(
                    'The Lost Item Reporting API is unavailable. Try again later.',
                );
            }
            $decoded = json_decode(
                $response,
                true,
                512,
                JSON_THROW_ON_ERROR,
            );
            $reports = $decoded['data'] ?? null;
            if (
                !is_array($reports) ||
                !array_is_list($reports) ||
                count($reports) > 2000
            ) {
                throw new RuntimeException(
                    'The Lost Item Reporting API returned an unexpected format or too many reports.',
                );
            }
            foreach ($reports as $report) {
                if (!is_array($report)) {
                    throw new RuntimeException(
                        'The Lost Item Reporting API returned an invalid report.',
                    );
                }
                foreach (
                    [
                        'id',
                        'name',
                        'category',
                        'location',
                        'lost_date',
                        'description',
                    ]
                    as $field
                ) {
                    if (
                        !isset($report[$field]) ||
                        !is_string($report[$field]) ||
                        strlen($report[$field]) > 5000
                    ) {
                        throw new RuntimeException(
                            'A lost report has invalid fields.',
                        );
                    }
                }
                if (
                    isset($report['colour']) &&
                    (!is_string($report['colour']) ||
                        strlen($report['colour']) > 80)
                ) {
                    throw new RuntimeException(
                        'A lost report has an invalid colour.',
                    );
                }
                if (
                    !CarbonImmutable::hasFormat(
                        $report['lost_date'],
                        'Y-m-d',
                    ) ||
                    CarbonImmutable::parse(
                        $report['lost_date'],
                    )->toDateString() !== $report['lost_date']
                ) {
                    throw new RuntimeException(
                        'A lost report has an invalid date.',
                    );
                }
            }
            return $reports;
        } catch (\JsonException $exception) {
            throw new RuntimeException(
                'The Lost Item Reporting API returned invalid JSON.',
            );
        } finally {
            curl_close($client);
        }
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
