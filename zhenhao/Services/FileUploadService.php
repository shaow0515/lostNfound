<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Secure evidence upload: MIME sniffing, image checks, random names and
 * private storage outside the web root.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\ClaimEvidence;
use finfo;
use Throwable;

class FileUploadService
{
    private array $config;

    public function __construct(?array $config = null)
    {
        $this->config = array_merge(config('app.upload', []), $config ?? []);
    }

    /**
     * @return array{tmp_name: string, original_name: string, mime: string, extension: string, size: int}
     */
    public function validateFile(array $file, bool $enforceUploadedFile = true): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error !== UPLOAD_ERR_OK) {
            throw new UploadException($this->uploadErrorMessage($error));
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');

        if ($tmpName === '' || !is_file($tmpName)) {
            throw new UploadException('The uploaded file could not be read.');
        }

        if ($enforceUploadedFile && !is_uploaded_file($tmpName)) {
            throw new UploadException('The uploaded file is not a valid HTTP upload.');
        }

        $size = filesize($tmpName);

        if ($size === false || $size <= 0) {
            throw new UploadException('The uploaded file is empty.');
        }

        $maxBytes = (int) ($this->config['max_bytes'] ?? 5242880);

        if ($size > $maxBytes) {
            throw new UploadException(
                'Each file must be ' . $this->formatBytes($maxBytes) . ' or smaller.'
            );
        }

        $allowed = $this->config['allowed'] ?? [];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);

        if (!is_string($mime) || !isset($allowed[$mime])) {
            throw new UploadException('Only JPG, PNG, WebP images and PDF documents are accepted.');
        }

        $extension = (string) $allowed[$mime];

        if (str_starts_with($mime, 'image/')) {
            $info = @getimagesize($tmpName);

            if ($info === false) {
                throw new UploadException('The image file is corrupted or not a real image.');
            }

            $width = (int) ($info[0] ?? 0);
            $height = (int) ($info[1] ?? 0);
            $type = (int) ($info[2] ?? 0);
            $maxWidth = (int) ($this->config['max_width'] ?? 6000);
            $maxHeight = (int) ($this->config['max_height'] ?? 6000);
            $maxPixels = (int) ($this->config['max_pixels'] ?? 24000000);

            if ($width < 10 || $height < 10) {
                throw new UploadException('The image dimensions are too small to be useful evidence.');
            }

            if ($width > $maxWidth || $height > $maxHeight || ($width * $height) > $maxPixels) {
                throw new UploadException('The image dimensions are too large.');
            }

            $expectedType = match ($mime) {
                'image/jpeg' => IMAGETYPE_JPEG,
                'image/png' => IMAGETYPE_PNG,
                'image/webp' => IMAGETYPE_WEBP,
                default => null,
            };

            if ($expectedType === null || $type !== $expectedType) {
                throw new UploadException('The image content does not match its file type.');
            }
        }

        if ($mime === 'application/pdf') {
            $handle = fopen($tmpName, 'rb');

            if ($handle === false) {
                throw new UploadException('The PDF file could not be read.');
            }

            $signature = fread($handle, 5);
            fclose($handle);

            if ($signature !== '%PDF-') {
                throw new UploadException('The PDF file is invalid.');
            }
        }

        return [
            'tmp_name' => $tmpName,
            'original_name' => $this->safeOriginalName((string) ($file['name'] ?? ''), $extension),
            'mime' => $mime,
            'extension' => $extension,
            'size' => $size,
        ];
    }

    public function storeUploadedFile(
        array $file,
        int $claimId,
        int $userId,
        bool $enforceUploadedFile = true
    ): ClaimEvidence {
        $info = $this->validateFile($file, $enforceUploadedFile);
        $directory = storage_path('evidence/' . $claimId);

        if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new UploadException('The evidence storage directory could not be created.');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $info['extension'];
        $destination = $directory . DIRECTORY_SEPARATOR . $storedName;

        $moved = $enforceUploadedFile
            ? move_uploaded_file($info['tmp_name'], $destination)
            : rename($info['tmp_name'], $destination);

        if (!$moved) {
            throw new UploadException('The evidence file could not be stored.');
        }

        @chmod($destination, 0640);

        try {
            return ClaimEvidence::create([
                'claim_id' => $claimId,
                'original_name' => $info['original_name'],
                'stored_name' => $storedName,
                'file_path' => 'evidence/' . $claimId . '/' . $storedName,
                'mime_type' => $info['mime'],
                'file_size' => $info['size'],
                'uploaded_by' => $userId,
            ]);
        } catch (Throwable $e) {
            @unlink($destination);
            throw $e;
        }
    }

    public function resolvePath(ClaimEvidence $evidence): ?string
    {
        $relative = ltrim(str_replace('\\', '/', (string) $evidence->file_path), '/');
        $candidate = storage_path($relative);
        $real = realpath($candidate);
        $root = realpath(storage_path('evidence'));

        if ($real === false || $root === false) {
            return null;
        }

        $rootPrefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        if (!str_starts_with(strtolower($real), strtolower($rootPrefix))) {
            return null;
        }

        return is_file($real) && is_readable($real) ? $real : null;
    }

    public function deleteStored(ClaimEvidence $evidence): void
    {
        $path = $this->resolvePath($evidence);

        if ($path !== null) {
            @unlink($path);
        }
    }

    private function safeOriginalName(string $name, string $extension): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^A-Za-z0-9._ -]/', '_', $name) ?? '';
        $name = trim($name, " .\t\n\r\0\x0B");

        if ($name === '') {
            return 'evidence.' . $extension;
        }

        if (mb_strlen($name) > 255) {
            $name = mb_substr($name, 0, 240) . '.' . $extension;
        }

        return $name;
    }

    private function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is larger than the server upload limit.',
            UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'The server upload temporary directory is missing.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded file.',
            UPLOAD_ERR_EXTENSION => 'A server extension stopped the upload.',
            default => 'The file upload failed.',
        };
    }

    private function formatBytes(int $bytes): string
    {
        return $bytes >= 1048576
            ? number_format($bytes / 1048576, 1) . ' MB'
            : number_format($bytes / 1024) . ' KB';
    }
}
