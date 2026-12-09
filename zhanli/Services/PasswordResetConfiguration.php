<?php
declare(strict_types=1);
namespace App\Services;

use Shared\Settings;

class PasswordResetConfiguration
{
    public static function deliveryMode(): string
    {
        $mode = strtolower(trim(Settings::get('TULFMS_PASSWORD_RESET_DELIVERY')));
        return $mode === '' ? 'mailpit' : $mode;
    }

    public static function throttleSecret(): string
    {
        $environment = getenv('TULFMS_PASSWORD_RESET_THROTTLE_SECRET');
        if (is_string($environment) && $environment !== '') { return $environment; }
        $configured = config('password_reset.throttle_secret');
        return is_string($configured) ? $configured : '';
    }
}
