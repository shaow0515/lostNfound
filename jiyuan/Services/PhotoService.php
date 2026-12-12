<?php
// Module owner: Yang Ji Yuan.
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);
namespace App\Services;

use App\Core\HttpException;

class PhotoService
{
    public function upload(?array $file): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return null; }
        if (!is_int($file['error'] ?? null) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new HttpException(422, 'The photograph could not be uploaded. Check its size and try again.');
        }
        $tmp = $file['tmp_name'] ?? '';
        if (!is_string($tmp) || !is_uploaded_file($tmp) || filesize($tmp) > 2 * 1024 * 1024 || filesize($tmp) < 1) {
            throw new HttpException(422, 'Upload a photograph up to 2 MB.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $types = ['image/jpeg' => ['jpg', IMAGETYPE_JPEG], 'image/png' => ['png', IMAGETYPE_PNG], 'image/webp' => ['webp', IMAGETYPE_WEBP]];
        $image = @getimagesize($tmp);
        if (!isset($types[$mime]) || !$image || $image[2] !== $types[$mime][1] || $image[0] < 1 || $image[1] < 1 || $image[0] > 8000 || $image[1] > 8000 || $image[0] * $image[1] > 24000000) {
            throw new HttpException(422, 'Choose a valid JPG, PNG or WebP photograph, up to 8000 pixels per side and 24 megapixels.');
        }
        $dir = ROOT . '/storage/photos';
        if (!is_dir($dir)) { mkdir($dir, 0775, true); }
        $filename = bin2hex(random_bytes(24)) . '.' . $types[$mime][0];
        if (!move_uploaded_file($tmp, $dir . '/' . $filename)) {
            throw new \RuntimeException('Photo storage is not writable.');
        }
        // Never directly serve this directory. The controller streams known MIME types.
        return $filename;
    }

    public function delete(?string $path): void
    {
        if ($path && preg_match('/^[a-f0-9]{48}\.(jpg|png|webp)$/D', $path)) {
            $full = ROOT . '/storage/photos/' . $path;
            if (is_file($full)) { unlink($full); }
        }
    }

    public function send(string $path): never
    {
        if (!preg_match('/^[a-f0-9]{48}\.(jpg|png|webp)$/D', $path) || !is_file(ROOT . '/storage/photos/' . $path)) {
            throw new HttpException(404, 'Photograph not found.');
        }
        $full = ROOT . '/storage/photos/' . $path;
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($full);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new HttpException(404, 'Photograph not found.');
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($full));
        header('Content-Disposition: inline; filename="item-photo.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
        readfile($full);
        exit;
    }
}
