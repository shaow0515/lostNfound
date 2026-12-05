<?php
declare(strict_types=1);
namespace App\Services;

interface PasswordResetSmtpTransport
{
    public function send(string $host, int $port, bool $startTls, string $username, string $password, string $recipient, string $message): void;
}
