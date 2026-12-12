<?php
// Module owner: Yang Ji Yuan.
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);
namespace App\Controllers;

use App\Core\HttpException;
use App\Models\LostReport;
use App\Services\ReportValidator;

class LostApiController
{
    public static function respond(array $payload, int $http = 200): never
    {
        http_response_code($http);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload + ['timeStamp' => date('Y-m-d H:i:s')], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        exit;
    }

    /** Resolve a match recipient inside Lost Reporting without exposing owner data in its API. */
    public static function activeReportOwner(string $reportId): ?string
    {
        if (!ctype_digit($reportId) || strlen($reportId) > 20) {
            return null;
        }
        return LostReport::query()->whereKey($reportId)->where('status', 'Open')
            ->lockForUpdate()->value('user_id');
    }

    public function index(): never
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            header('Allow: GET');
            throw new HttpException(405, 'Only GET is supported.');
        }
        $key = config('services.lost_api_key');
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!is_string($key) || strlen($key) < 32 || !hash_equals('Bearer ' . $key, $header)) {
            throw new HttpException(401, 'A valid Bearer API key is required.');
        }
        $requestId = requestString($_GET, 'requestID');
        $timestamp = requestString($_GET, 'timeStamp');
        if ($requestId !== '' && !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $requestId)) { throw new HttpException(422, 'requestID must contain 1–64 letters, digits, underscores or hyphens.'); }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $timestamp);
        if ($requestId === '' && (!$date || $date->format('Y-m-d H:i:s') !== $timestamp)) { throw new HttpException(422, 'Include requestID or a valid timeStamp (YYYY-MM-DD HH:MM:SS).'); }
        $id = requestString($_GET, 'reportId');
        if ($id !== '' && (!ctype_digit($id) || strlen($id) > 9 || (int) $id < 1)) { throw new HttpException(422, 'Invalid reportId.'); }
        if ($id !== '') {
            if (requestString($_GET, 'context') === '1') {
                $report = LostReport::find((int) $id);
                if (!$report) { throw new HttpException(404, 'Report not found.'); }
                $user = \App\Models\User::where('user_id', $report->user_id)->first();
                $claimant = $user ? \Shared\Identity::claimId($user->toArray()) : null;
                $dismissed = [];
                foreach ($report->events()->where('action', 'Match dismissed')->pluck('message') as $message) {
                    if (preg_match('/^Found item #([0-9]+) marked as not mine\.$/D', $message, $match)) { $dismissed[] = $match[1]; }
                }
                self::respond(['status' => 'S', 'data' => ['reportId' => (string) $report->id,
                    'claimantId' => $claimant, 'status' => $report->status, 'dismissed' => $dismissed,
                    'report' => $report->publicData(), 'contactPhone' => (string) ($user?->phone ?? '')]]);
            }
            \App\Services\ReportLifecycle::refresh();
            $report = LostReport::where('status', 'Open')->find((int) $id);
            if (!$report) { throw new HttpException(404, 'Open report not found.'); }
            self::respond(['status' => 'S', 'requestID' => $requestId ?: null, 'data' => $report->publicData()]);
        }
        \App\Services\ReportLifecycle::refresh();
        $pageText = requestString($_GET, 'page', '1');
        $limitText = requestString($_GET, 'limit', '20');
        $category = requestString($_GET, 'category');
        if (!ctype_digit($pageText) || (int) $pageText < 1 || (int) $pageText > 10000 || !ctype_digit($limitText) || (int) $limitText < 1 || (int) $limitText > 100 || ($category && !in_array($category, ReportValidator::CATEGORIES, true))) { throw new HttpException(422, 'Invalid page, limit or category.'); }
        $query = LostReport::where('status', 'Open');
        if ($category) { $query->where('category', $category); }
        $total = (clone $query)->count();
        $page = (int) $pageText;
        $limit = (int) $limitText;
        $records = $query->orderBy('id')->skip(($page - 1) * $limit)->take($limit)->get();
        self::respond([
            'status' => 'S', 'requestID' => $requestId ?: null,
            'data' => $records->map(fn (LostReport $report) => $report->publicData())->all(),
            'pagination' => ['page' => $page, 'limit' => $limit, 'total' => $total, 'pages' => (int) ceil($total / $limit)],
        ]);
    }
}
