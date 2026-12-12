<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);
namespace App\Services;

use Shared\Settings;

class GmailPasswordResetDelivery
{
    private const HOST = 'smtp.gmail.com';
    private const PORT = 587;
    private string $gmailAddress;
    private string $appPassword;
    private string $baseUrl;

    public function __construct(string $gmailAddress, string $appPassword, string $baseUrl, private PasswordResetSmtpTransport $transport)
    {
        $gmailAddress = mb_strtolower(trim($gmailAddress));
        $appPassword = preg_replace('/\s+/', '', $appPassword) ?? '';
        if (!filter_var($gmailAddress, FILTER_VALIDATE_EMAIL)
            || !str_ends_with($gmailAddress, '@gmail.com')
            || !preg_match('/^[A-Za-z0-9]{16}$/D', $appPassword)
            || !self::validBaseUrl($baseUrl)) {
            throw new \InvalidArgumentException('Gmail password-reset delivery configuration is invalid.');
        }
        $this->gmailAddress = $gmailAddress;
        $this->appPassword = $appPassword;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public static function fromEnvironment(?PasswordResetSmtpTransport $transport = null): ?self
    {
        if (PasswordResetConfiguration::deliveryMode() !== 'gmail') { return null; }
        if ($transport === null && !extension_loaded('openssl')) { return null; }
        $address = Settings::get('TULFMS_GMAIL_ADDRESS');
        $password = Settings::get('TULFMS_GMAIL_APP_PASSWORD');
        $baseUrl = Settings::get('TULFMS_PASSWORD_RESET_BASE_URL');
        try {
            return new self($address, $password, $baseUrl, $transport ?? new GmailSmtpTransport());
        } catch (\Throwable) {
            return null;
        }
    }

    public static function validBaseUrl(string $url): bool
    {
        if (strlen($url) > 500 || !filter_var($url, FILTER_VALIDATE_URL)) { return false; }
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) { return false; }
        $scheme = strtolower((string) $parts['scheme']);
        $host = strtolower((string) $parts['host']);
        if ($scheme !== 'https' && !($scheme === 'http' && in_array($host, ['127.0.0.1', 'localhost', '::1'], true))) { return false; }
        if (isset($parts['port']) && ($parts['port'] < 1 || $parts['port'] > 65535)) { return false; }
        $path = (string) ($parts['path'] ?? '');
        if (preg_match('~(?:^|/)\.{1,2}(?:/|$)|[\r\n]~', $path)) { return false; }
        return true;
    }

    public function __invoke(string $recipient, string $token): void
    {
        $recipient = trim($recipient);
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)
            || strlen($recipient) > 254
            || !filter_var($recipient, FILTER_VALIDATE_EMAIL)
            || str_ends_with(mb_strtolower($recipient), '.invalid')
            || preg_match('/[\r\n]/', $recipient)) {
            throw new \RuntimeException('Password-reset delivery failed.');
        }
        $url = $this->baseUrl . '/index.php?route=reset-password#' . $token;
        $subject = 'TULFMS password reset';
        $message = 'From: TULFMS <' . $this->gmailAddress . ">\r\n"
            . 'To: <' . $recipient . ">\r\n"
            . 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n"
            . "A password reset was requested for your TULFMS account.\r\n"
            . "If you did not request this, you can ignore this email.\r\n"
            . "This link expires in 30 minutes and can be used once.\r\n\r\n"
            . $url . "\r\n";
        $this->transport->send(self::HOST, self::PORT, true, $this->gmailAddress, $this->appPassword, $recipient, $message);
    }
}
