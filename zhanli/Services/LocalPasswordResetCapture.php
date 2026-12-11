<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);
namespace App\Services;

/** In-memory test sink; never available to web requests or application logs. */
class LocalPasswordResetCapture
{
    private array $messages = [];
    public function __construct()
    {
        if (PHP_SAPI !== 'cli') { throw new \LogicException('Test capture is CLI-only.'); }
    }
    public function capture(string $email, string $token): void { $this->messages[] = ['email' => $email, 'token' => $token]; }
    public function messages(): array { return $this->messages; }
}
