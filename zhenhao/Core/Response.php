<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * HTTP response wrapper with security headers and file streaming.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core;

class Response
{
    private string $body = '';
    private int $status = 200;
    private array $headers = [];
    private ?string $filePath = null;
    private ?string $downloadName = null;
    private ?string $fileMime = null;
    private bool $inlineFile = false;

    public static function html(string $body, int $status = 200, array $headers = []): self
    {
        $response = new self();
        $response->body = $body;
        $response->status = $status;
        $response->headers = $headers;
        $response->headers['Content-Type'] ??= 'text/html; charset=UTF-8';

        return $response;
    }

    public static function json(array $data, int $status = 200, array $headers = []): self
    {
        $response = new self();
        $response->body = (string) json_encode(
            $data,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
        $response->status = $status;
        $response->headers = $headers;
        $response->headers['Content-Type'] = 'application/json; charset=UTF-8';

        return $response;
    }

    public static function redirect(string $url, int $status = 302): self
    {
        $response = new self();
        $response->status = $status;
        $response->headers['Location'] = str_replace(["\r", "\n"], '', $url);

        return $response;
    }

    public static function file(
        string $path,
        string $downloadName,
        string $mime,
        bool $inline = false
    ): self {
        $response = new self();
        $response->filePath = $path;
        $response->downloadName = $downloadName;
        $response->fileMime = $mime;
        $response->inlineFile = $inline;

        return $response;
    }

    public function withHeader(string $name, string $value): self
    {
        $this->headers[str_replace(["\r", "\n"], '', $name)] = str_replace(["\r", "\n"], '', $value);

        return $this;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function send(): void
    {
        $this->applySecurityHeaders();

        if ($this->status === 419) {
            header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . ' 419 Page Expired', true, 419);
        } else {
            http_response_code($this->status);
        }

        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        if ($this->filePath !== null) {
            $this->streamFile();
            return;
        }

        echo $this->body;
    }

    private function applySecurityHeaders(): void
    {
        $defaults = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()',
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'",
        ];

        foreach ($defaults as $name => $value) {
            if (!isset($this->headers[$name])) {
                $this->headers[$name] = $value;
            }
        }
    }

    private function streamFile(): void
    {
        $path = $this->filePath ?? '';

        if (!is_file($path) || !is_readable($path)) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'File not found.';
            return;
        }

        $mime = $this->fileMime ?? 'application/octet-stream';
        $name = $this->downloadName ?? basename($path);
        $disposition = $this->inlineFile ? 'inline' : 'attachment';
        $fallback = preg_replace('/[^A-Za-z0-9._ -]/', '_', $name) ?: 'download';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header(
            'Content-Disposition: ' . $disposition . '; filename="' . $fallback
            . '"; filename*=UTF-8\'\'' . rawurlencode($name)
        );
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');

        readfile($path);
    }
}
