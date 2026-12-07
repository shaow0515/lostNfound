<?php
declare(strict_types=1);
namespace App\Services;
use Illuminate\Database\Capsule\Manager as DB;

class PasswordResetThrottleService
{
    public function allow(string $email, string $ip, string $secret): bool
    {
        return $this->check(['email:' . $email, 'ip:' . $ip], $secret, 5);
    }

    public function allowRedemption(string $ip, string $secret): bool
    {
        return $this->check(['redeem-ip:' . $ip], $secret, 20);
    }

    private function check(array $subjects, string $secret, int $limit): bool
    {
        if (strlen($secret) < 32) { throw new \RuntimeException('Reset throttling is unavailable.'); }
        $keys = array_map(fn (string $subject): string => hash_hmac('sha256', $subject, $secret), $subjects);
        sort($keys);
        return DB::connection()->transaction(function () use ($keys, $limit): bool {
            $allowed = true;
            foreach ($keys as $key) {
                $table = DB::connection()->table('password_reset_throttles');
                $table->insertOrIgnore(['bucket_key' => $key, 'window_start' => date('Y-m-d H:i:s'), 'attempts' => 0]);
                $row = $table->where('bucket_key', $key)->lockForUpdate()->first();
                $start = strtotime($row->window_start);
                $reset = $start === false || $start <= time() - 3600;
                $attempts = $reset ? 1 : (int) $row->attempts + 1;
                $table->where('bucket_key', $key)->update(['window_start' => $reset ? date('Y-m-d H:i:s') : $row->window_start, 'attempts' => $attempts]);
                if ($attempts > $limit) { $allowed = false; }
            }
            return $allowed;
        });
    }
}
