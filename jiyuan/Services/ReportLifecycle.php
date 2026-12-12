<?php
// Module owner: Yang Ji Yuan.
declare(strict_types=1);
namespace App\Services;

use App\Core\HttpException;
use App\Models\LostReport;
use Illuminate\Database\Capsule\Manager as DB;
use Shared\Settings;

final class ReportLifecycle
{
    private static bool $refreshed = false;
    private static array $claims = [];

    public static function claimFor(int $reportId): ?array
    {
        self::refresh();
        return self::$claims[(string) $reportId] ?? null;
    }

    public static function assertMutable(int $reportId): void
    {
        if (self::claimFor($reportId) !== null) {
            throw new HttpException(409, 'A claim has been submitted for this report. Check its status instead.');
        }
    }

    public static function refresh(): void
    {
        if (self::$refreshed || !Settings::enabled()) { return; }
        $client = curl_init(Settings::publicUrl('/api/found-items/report-states'));
        curl_setopt_array($client, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . Settings::serviceKey(), 'Accept: application/json'],
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $body = curl_exec($client);
        $status = curl_getinfo($client, CURLINFO_RESPONSE_CODE);
        curl_close($client);
        $response = is_string($body) ? json_decode($body, true) : null;
        if ($status !== 200 || !is_array($response['data'] ?? null)) {
            throw new HttpException(503, 'Claim status information is temporarily unavailable. Try again shortly.');
        }
        if (!is_array($response['claims'] ?? null)) { throw new HttpException(503, 'Claim progress is temporarily unavailable.'); }
        self::$claims = $response['claims'];
        foreach ($response['data'] as $id => $next) {
            if (!ctype_digit((string) $id) || !in_array($next, ['Open', 'In progress', 'Recovered'], true)) {
                throw new HttpException(503, 'Invalid claim status response.');
            }
            DB::connection()->transaction(static function () use ($id, $next): void {
                $report = LostReport::lockForUpdate()->find($id);
                if (!$report || !in_array($report->status, ['Open', 'In progress'], true) || $report->status === $next) { return; }
                $report->status = $next;
                $report->save();
                $report->events()->create(['action' => $next, 'message' => match ($next) {
                    'Recovered' => 'The linked ownership claim was handed over.',
                    'In progress' => 'A linked ownership claim was approved.',
                    default => 'The linked approval ended. This report is open again.',
                }]);
            });
        }
        self::$refreshed = true;
    }
}
