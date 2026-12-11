<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);
namespace App\Services;

/** Minimal Gmail SMTP client. Credentials are sent only after STARTTLS succeeds. */
class GmailSmtpTransport implements PasswordResetSmtpTransport
{
    public function send(string $host, int $port, bool $startTls, string $username, string $password, string $recipient, string $message): void
    {
        if ($host !== 'smtp.gmail.com' || $port !== 587 || !$startTls
            || preg_match('/[\r\n<>]/', $username) || preg_match('/[\r\n<>]/', $recipient)) {
            throw new \RuntimeException('Password-reset delivery failed.');
        }
        $context = stream_context_create(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'peer_name' => 'smtp.gmail.com',
            'SNI_enabled' => true,
        ]]);
        $socket = @stream_socket_client('tcp://smtp.gmail.com:587', $errno, $error, 10, STREAM_CLIENT_CONNECT, $context);
        if ($socket === false) { throw new \RuntimeException('Password-reset delivery failed.'); }
        stream_set_timeout($socket, 10);
        try {
            $this->expect($socket, [220]);
            $this->command($socket, "EHLO tulfms.local\r\n", [250]);
            $this->command($socket, "STARTTLS\r\n", [220]);
            if (@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                throw new \RuntimeException('Password-reset delivery failed.');
            }
            $this->command($socket, "EHLO tulfms.local\r\n", [250]);
            $this->command($socket, "AUTH LOGIN\r\n", [334]);
            $this->command($socket, base64_encode($username) . "\r\n", [334]);
            $this->command($socket, base64_encode($password) . "\r\n", [235]);
            $this->command($socket, 'MAIL FROM:<' . $username . ">\r\n", [250]);
            $this->command($socket, 'RCPT TO:<' . $recipient . ">\r\n", [250, 251]);
            $this->command($socket, "DATA\r\n", [354]);
            $data = preg_replace('/\r?\n/', "\r\n", $message) ?? '';
            $data = preg_replace('/^\./m', '..', $data) ?? '';
            $this->command($socket, $data . ".\r\n", [250]);
            @fwrite($socket, "QUIT\r\n");
        } finally {
            fclose($socket);
        }
    }

    private function command($socket, string $command, array $expected): void
    {
        $length = strlen($command);
        $offset = 0;
        while ($offset < $length) {
            $written = @fwrite($socket, substr($command, $offset));
            if ($written === false || $written === 0) { throw new \RuntimeException('Password-reset delivery failed.'); }
            $offset += $written;
        }
        $this->expect($socket, $expected);
    }

    private function expect($socket, array $expected): void
    {
        for ($lines = 0; $lines < 100; $lines++) {
            $line = @fgets($socket, 1024);
            if ($line === false || !preg_match('/^([0-9]{3})([ -])/', $line, $match)
                || !in_array((int) $match[1], $expected, true)) {
                throw new \RuntimeException('Password-reset delivery failed.');
            }
            if ($match[2] === ' ') { return; }
        }
        throw new \RuntimeException('Password-reset delivery failed.');
    }
}
