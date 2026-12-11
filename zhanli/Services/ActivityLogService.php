<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);
namespace App\Services;

use App\Core\HttpException;
use App\Models\ActivityLog;
use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as DB;

class ActivityLogService
{
    public const ACTIONS = [
        'user.registered' => 'User registered.', 'user.login' => 'User signed in.',
        'user.logout' => 'User signed out.', 'user.profile_updated' => 'Profile updated.',
        'user.password_changed' => 'Password changed.', 'user.status_changed' => 'Account status changed.',
        'user.role_changed' => 'Account role changed.',
        'system.settings_updated' => 'System settings updated.',
        'user.password_reset' => 'Password reset completed.',
    ];

    public function record(string $actor, string $action, ?string $target = null): void
    {
        if (!isset(self::ACTIONS[$action]) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $actor)
            || ($target !== null && !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $target))) {
            throw new \InvalidArgumentException('Invalid audit event.');
        }
        DB::connection()->table('activity_logs')->insert([
            'actor_user_id' => $actor, 'action_type' => $action,
            'target_type' => $target === null ? null : 'user', 'target_id' => $target,
            'description' => self::ACTIONS[$action], 'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function validate(array $input): array
    {
        $f = [];
        foreach (['action', 'start', 'end', 'search', 'page'] as $key) {
            $value = $input[$key] ?? ($key === 'page' ? '1' : '');
            if (!is_string($value)) { throw new HttpException(422, 'Invalid activity filters.'); }
            $f[$key] = trim($value);
        }
        if (($f['action'] !== '' && !isset(self::ACTIONS[$f['action']])) || mb_strlen($f['search']) > 64
            || !preg_match('/^[0-9]{1,5}$/D', $f['page']) || (int) $f['page'] < 1 || (int) $f['page'] > 10000) {
            throw new HttpException(422, 'Invalid activity filters.');
        }
        foreach (['start', 'end'] as $key) {
            if ($f[$key] === '') { continue; }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $f[$key]);
            if (!$date || $date->format('Y-m-d') !== $f[$key] || $f[$key] < '1000-01-01' || $f[$key] > '9999-12-30') { throw new HttpException(422, 'Invalid activity date.'); }
        }
        if ($f['start'] !== '' && $f['end'] !== '' && $f['start'] > $f['end']) { throw new HttpException(422, 'Start date must not be after end date.'); }
        $f['page'] = (int) $f['page'];
        return $f;
    }

    public function results(array $f): array
    {
        $query = ActivityLog::query();
        if ($f['action'] !== '') { $query->where('action_type', $f['action']); }
        if ($f['start'] !== '') { $query->where('created_at', '>=', $f['start'] . ' 00:00:00'); }
        if ($f['end'] !== '') { $query->where('created_at', '<', (new DateTimeImmutable($f['end']))->modify('+1 day')->format('Y-m-d') . ' 00:00:00'); }
        if ($f['search'] !== '') {
            $term = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $f['search']) . '%';
            $query->where(function ($q) use ($term) { $q->whereRaw("action_type LIKE ? ESCAPE '!'", [$term])->orWhereRaw("actor_user_id LIKE ? ESCAPE '!'", [$term])->orWhereRaw("target_id LIKE ? ESCAPE '!'", [$term]); });
        }
        $total = (clone $query)->count();
        $counts = (clone $query)->select('action_type')->selectRaw('COUNT(*) AS total')->groupBy('action_type')->orderBy('action_type')->get();
        $pages = max(1, (int) ceil($total / 20));
        $page = min($f['page'], $pages);
        $records = (clone $query)->select(['id', 'actor_user_id', 'action_type', 'target_type', 'target_id', 'description', 'created_at'])->orderByDesc('created_at')->orderByDesc('id')->skip(($page - 1) * 20)->take(20)->get();
        return compact('total', 'counts', 'pages', 'page', 'records');
    }
}
