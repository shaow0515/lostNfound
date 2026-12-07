<?php
declare(strict_types=1);
namespace App\Services;

class PasswordResetDeliveryFactory
{
    public static function fromEnvironment(string $remoteAddress): ?callable
    {
        return match (PasswordResetConfiguration::deliveryMode()) {
            'mailpit' => MailpitPasswordResetDelivery::fromEnvironment($remoteAddress),
            'gmail' => GmailPasswordResetDelivery::fromEnvironment(),
            default => null,
        };
    }
}
