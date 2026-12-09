<?php
declare(strict_types=1);
namespace App\Services;

/** Explicitly enabled local development transport. Never accepts a remote SMTP host. */
class MailpitPasswordResetDelivery
{
    private const TEST_ADDRESS = 'tulfms-reset-test@example.invalid';
    private function __construct(private string $baseUrl) {}

    public static function fromEnvironment(string $remoteAddress): ?self
    {
        if (getenv('TULFMS_MAILPIT_ENABLED') !== '1' || !in_array($remoteAddress, ['127.0.0.1', '::1'], true)) { return null; }
        $url = getenv('TULFMS_MAILPIT_BASE_URL');
        if (!is_string($url) || !self::validBaseUrl($url)) { return null; }
        return new self(rtrim($url, '/'));
    }

    public static function validBaseUrl(string $url): bool
    {
        if (!preg_match('~^http://127\.0\.0\.1:(?:[0-9]{1,5})(?:/[A-Za-z0-9_-]+)*/*$~D', $url)) { return false; }
        $parts = parse_url($url);
        return is_array($parts) && isset($parts['port']) && $parts['port'] > 0 && $parts['port'] <= 65535;
    }

    public function __invoke(string $email, string $token): void
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) { throw new \RuntimeException('Invalid reset token.'); }
        // Deliberately ignore the account email: this development transport sends
        // only to the reserved .invalid address in the local Mailpit inbox.
        $url = $this->baseUrl . '/index.php?route=reset-password#' . $token;
        $message = "From: TULFMS Development <" . self::TEST_ADDRESS . ">\r\n"
            . "To: " . self::TEST_ADDRESS . "\r\n"
            . "Subject: TULFMS development password reset\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: 8bit\r\n\r\n"
            . "Local development password reset. This link expires in 30 minutes.\r\n" . $url . "\r\n";
        $socket = @stream_socket_client('tcp://127.0.0.1:1025', $errno, $error, 3);
        if ($socket === false) { throw new \RuntimeException('Local Mailpit is unavailable.'); }
        stream_set_timeout($socket, 3);
        try {
            $this->expect($socket, [220]);
            $this->command($socket, "EHLO localhost\r\n", [250]);
            $this->command($socket, 'MAIL FROM:<' . self::TEST_ADDRESS . ">\r\n", [250]);
            $this->command($socket, 'RCPT TO:<' . self::TEST_ADDRESS . ">\r\n", [250, 251]);
            $this->command($socket, "DATA\r\n", [354]);
            $this->command($socket, $message . ".\r\n", [250]);
            // QUIT is best-effort: message acceptance has already been confirmed.
            @fwrite($socket, "QUIT\r\n");
        } finally { fclose($socket); }
    }

    private function command($socket, string $command, array $codes): void
    {
        $length = strlen($command); $offset = 0;
        while ($offset < $length) {
            $written = fwrite($socket, substr($command, $offset));
            if ($written === false || $written === 0) { throw new \RuntimeException('Local Mailpit delivery failed.'); }
            $offset += $written;
        }
        $this->expect($socket, $codes);
    }

    private function expect($socket, array $codes): void
    {
        for ($i = 0; $i < 100; $i++) {
            $line = fgets($socket, 1024);
            if ($line === false || !preg_match('/^([0-9]{3})([ -])/', $line, $match)) { throw new \RuntimeException('Invalid local Mailpit response.'); }
            if (!in_array((int) $match[1], $codes, true)) { throw new \RuntimeException('Local Mailpit rejected the request.'); }
            if ($match[2] === ' ') { return; }
        }
        throw new \RuntimeException('Invalid local Mailpit response.');
    }
}
