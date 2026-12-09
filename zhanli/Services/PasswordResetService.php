<?php
declare(strict_types=1);
namespace App\Services;
use App\Models\User;
use Illuminate\Database\Capsule\Manager as DB;

class PasswordResetService
{
    /** Returns the IP rate limit's remaining seconds when it blocks a request. */
    public function request(string $email, string $ip, string $secret, ?callable $deliver): ?int
    {
        $email = mb_strtolower(trim($email));
        $rateLimit = (new PasswordResetThrottleService())->checkRequest($email, $ip, $secret);
        if (!$rateLimit['allowed']) { return $rateLimit['retry_after']; }
        if ($deliver === null || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) { return null; }
        $token = bin2hex(random_bytes(32));
        DB::connection()->transaction(function () use ($email, $token, $deliver): void {
            $user = User::where('email', $email)->lockForUpdate()->first();
            if (!$user || !$user->isActive()) { return; }
            // Delivery failure must throw: the insert and invalidation then roll back together.
            if ($deliver((string) $user->email, $token) === false) { throw new \RuntimeException('Reset delivery failed.'); }
            DB::connection()->table('password_reset_tokens')->where('user_id', $user->user_id)->whereNull('used_at')->update(['used_at' => date('Y-m-d H:i:s')]);
            DB::connection()->table('password_reset_tokens')->insert(['user_id' => $user->user_id, 'token_hash' => hash('sha256', $token), 'created_at' => date('Y-m-d H:i:s'), 'expires_at' => date('Y-m-d H:i:s', time() + 1800)]);
        });
        return null;
    }

    public function redeem(string $token, string $passwordHash): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) { return false; }
        return $this->redeemHash(hash('sha256', $token), $passwordHash);
    }

    public function redeemHash(string $hash, string $passwordHash): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $hash)) { return false; }
        return DB::connection()->transaction(function () use ($hash, $passwordHash): bool {
            $candidate = DB::connection()->table('password_reset_tokens')->where('token_hash', $hash)->first();
            if (!$candidate) { return false; }
            $user = User::where('user_id', $candidate->user_id)->lockForUpdate()->first();
            $row = DB::connection()->table('password_reset_tokens')->where('token_hash', $hash)->lockForUpdate()->first();
            if (!$user || !$user->isActive() || !$row || $row->used_at !== null || strtotime($row->expires_at) <= time()) { return false; }
            if (!is_numeric($user->session_version) || (int) $user->session_version < 1 || (int) $user->session_version >= 4294967295) { throw new \RuntimeException('Session version unavailable.'); }
            $user->password_hash = $passwordHash;
            $user->session_version = (int) $user->session_version + 1;
            $user->save();
            self::invalidate($user->user_id);
            (new ActivityLogService())->record($user->user_id, 'user.password_reset', $user->user_id);
            return true;
        });
    }

    public static function invalidate(string $userId): void
    {
        // Before the additive migration there cannot be any reset tokens.
        if (!DB::connection()->getSchemaBuilder()->hasTable('password_reset_tokens')) { return; }
        DB::connection()->table('password_reset_tokens')->where('user_id', $userId)->whereNull('used_at')->update(['used_at' => date('Y-m-d H:i:s')]);
    }
}
