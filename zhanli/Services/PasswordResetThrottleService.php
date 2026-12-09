<?php
declare(strict_types=1);
namespace App\Services;
use Illuminate\Database\Capsule\Manager as DB;
use Shared\Settings;

class PasswordResetThrottleService
{
    private const WINDOW_SECONDS = 3600;

    /** @return array{allowed: bool, retry_after: ?int} */
    public function checkRequest(string $email, string $ip, string $secret): array
    {
        if (in_array($ip, ['127.0.0.1', '::1'], true)
            && Settings::get('APP_ENV') === 'local'
            && Settings::get('TULFMS_PASSWORD_RESET_REQUEST_COOLDOWN', '1') === '0') {
            return ['allowed' => true, 'retry_after' => null];
        }

        $emailKey = hash_hmac('sha256', 'email:' . $email, $secret);
        $ipKey = hash_hmac('sha256', 'ip:' . $ip, $secret);
        $blocked = $this->check([$emailKey, $ipKey], $secret, 5);

        // Keep email-based throttling private so callers cannot see another user's reset activity.
        return ['allowed' => $blocked === [], 'retry_after' => $blocked[$ipKey] ?? null];
    }

    public function allowRedemption(string $ip, string $secret): bool
    {
        $key = hash_hmac('sha256', 'redeem-ip:' . $ip, $secret);
        return $this->check([$key], $secret, 20) === [];
    }

    /** @return array<string, int> Blocked buckets and seconds remaining in their windows. */
    private function check(array $keys, string $secret, int $limit): array
    {
        if (strlen($secret) < 32) { throw new \RuntimeException('Reset throttling is unavailable.'); }
        sort($keys);
        return DB::connection()->transaction(function () use ($keys, $limit): array {
            $blocked = [];
            foreach ($keys as $key) {
                $table = DB::connection()->table('password_reset_throttles');
                $table->insertOrIgnore(['bucket_key' => $key, 'window_start' => date('Y-m-d H:i:s'), 'attempts' => 0]);
                $row = $table->where('bucket_key', $key)->lockForUpdate()->first();
                $start = strtotime($row->window_start);
                $now = time();
                $reset = $start === false || $start <= $now - self::WINDOW_SECONDS;
                $attempts = $reset ? 1 : (int) $row->attempts + 1;
                $table->where('bucket_key', $key)->update(['window_start' => $reset ? date('Y-m-d H:i:s', $now) : $row->window_start, 'attempts' => $attempts]);
                if ($attempts > $limit) {
                    $blocked[$key] = $start + self::WINDOW_SECONDS - $now;
                }
            }
            return $blocked;
        });
    }
}
