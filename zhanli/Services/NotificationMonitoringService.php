<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);
namespace App\Services;

use App\Core\HttpException;
use App\Models\Notification;
use DateTimeImmutable;

class NotificationMonitoringService
{
    public function validate(array $input): array
    {
        $filters = [];
        foreach (['source', 'event', 'search', 'start', 'end', 'page'] as $key) {
            $value = $input[$key] ?? ($key === 'page' ? '1' : '');
            if (!is_string($value)) { throw new HttpException(422, 'Invalid monitoring filters.'); }
            $filters[$key] = trim($value);
        }
        if (($filters['source'] !== '' && !preg_match('/^[a-z][a-z0-9_-]{1,49}$/D', $filters['source']))
            || ($filters['event'] !== '' && !preg_match('/^[a-z][a-z0-9_.-]{2,63}$/D', $filters['event']))
            || mb_strlen($filters['search']) > 100
            || !preg_match('/^[0-9]{1,5}$/D', $filters['page']) || (int) $filters['page'] < 1 || (int) $filters['page'] > 10000) {
            throw new HttpException(422, 'Invalid monitoring filters.');
        }
        foreach (['start', 'end'] as $key) {
            if ($filters[$key] === '') { continue; }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $filters[$key]);
            if (!$date || $date->format('Y-m-d') !== $filters[$key] || $filters[$key] < '1000-01-01' || $filters[$key] > '9999-12-30') {
                throw new HttpException(422, 'Invalid monitoring date.');
            }
        }
        if ($filters['start'] !== '' && $filters['end'] !== '' && $filters['start'] > $filters['end']) {
            throw new HttpException(422, 'Start date must not be after end date.');
        }
        $filters['page'] = (int) $filters['page'];
        return $filters;
    }

    public function results(array $filters): array
    {
        $query = Notification::query();
        if ($filters['source'] !== '') { $query->where('source_module', $filters['source']); }
        if ($filters['event'] !== '') { $query->where('event_type', $filters['event']); }
        if ($filters['start'] !== '') { $query->where('created_at', '>=', $filters['start'] . ' 00:00:00'); }
        if ($filters['end'] !== '') { $query->where('created_at', '<', (new DateTimeImmutable($filters['end']))->modify('+1 day')->format('Y-m-d') . ' 00:00:00'); }
        if ($filters['search'] !== '') {
            $term = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['search']) . '%';
            $query->where(function ($q) use ($term) { $q->whereRaw("source_module LIKE ? ESCAPE '!'", [$term])->orWhereRaw("event_type LIKE ? ESCAPE '!'", [$term]); });
        }
        $stats = (clone $query)->selectRaw('COUNT(*) AS total, COALESCE(SUM(read_at IS NOT NULL), 0) AS read_count, COALESCE(SUM(read_at IS NULL), 0) AS unread')->first();
        $statuses = (clone $query)->select('delivery_status')->selectRaw('COUNT(*) AS total')->groupBy('delivery_status')->orderBy('delivery_status')->get();
        $pages = max(1, (int) ceil((int) $stats->total / 20));
        $page = min($filters['page'], $pages);
        $records = (clone $query)->select(['id', 'source_module', 'event_type', 'created_at', 'delivery_status', 'read_at'])
            ->orderByDesc('created_at')->orderByDesc('id')->skip(($page - 1) * 20)->take(20)->get();
        return compact('stats', 'statuses', 'records', 'page', 'pages');
    }
}
