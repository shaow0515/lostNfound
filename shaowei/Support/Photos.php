<?php
// Module owner: Ng Shao Wei.

namespace App\Support;

use Illuminate\Http\UploadedFile;

final class Photos
{
    public static function path(string $name): string
    {
        if (!preg_match('~^found-photos/[a-z0-9_.-]+\.(?:jpe?g|png|webp)$~iD', $name)) {
            throw new \InvalidArgumentException('Invalid photo path.');
        }

        return storage_path('app/private/'.$name);
    }

    public static function save(UploadedFile $file): string
    {
        $name = 'found-photos/'.newRecordId().'.'.$file->guessExtension();
        $path = self::path($name);
        $file->move(dirname($path), basename($path));

        return $name;
    }

    public static function delete(string $name): void
    {
        $path = self::path($name);
        if (is_file($path)) {
            unlink($path);
        }
    }
}
