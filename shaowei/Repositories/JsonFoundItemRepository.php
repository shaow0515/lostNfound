<?php
// Module owner: Ng Shao Wei. Demonstration store only; no database connection.
namespace App\Repositories;

use App\Support\DemoRecords;
use RuntimeException;

class JsonFoundItemRepository implements FoundItemRepository
{
    private string $path;

    public function __construct(string $path)
    {
        $this->path = $path;
    }

    private function transaction(callable $operation): mixed
    {
        if (!is_dir(dirname($this->path))) {
            mkdir(dirname($this->path), 0775, true);
        }
        $handle = fopen($this->path, 'c+');
        if ($handle === false) {
            throw new RuntimeException(
                'Cannot open the local demonstration store.',
            );
        }
        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException(
                    'Cannot lock the demonstration store.',
                );
            }
            $contents = stream_get_contents($handle);
            $items =
                $contents === ''
                    ? DemoRecords::found()
                    : json_decode(
                        $contents,
                        true,
                        512,
                        JSON_THROW_ON_ERROR,
                    );
            $result = $operation($items);
            $json = json_encode(
                $items,
                JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR,
            );
            rewind($handle);
            if (
                fwrite($handle, $json) !== strlen($json) ||
                !ftruncate($handle, strlen($json))
            ) {
                throw new RuntimeException(
                    'Could not save the demonstration store.',
                );
            }
            fflush($handle);
            return $result;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function all(): array
    {
        return $this->transaction(function (array &$items) {
            return array_values($items);
        });
    }

    public function find(string $id): array
    {
        return $this->transaction(function (array &$items) use ($id) {
            abort_unless(
                isset($items[$id]),
                404,
                'This found item does not exist.',
            );
            return $items[$id];
        });
    }

    public function insert(array $item): array
    {
        return $this->transaction(function (array &$items) use ($item) {
            $items[$item['id']] = $item;
            return $item;
        });
    }

    public function update(
        string $id,
        int $version,
        callable $change,
    ): array {
        return $this->transaction(function (array &$items) use (
            $id,
            $version,
            $change,
        ) {
            abort_unless(isset($items[$id]), 404);
            abort_if(
                $items[$id]['version'] !== $version,
                409,
                'This record changed in another window. Reload it before saving.',
            );
            $item = $change($items[$id]);
            $item['version'] = $version + 1;
            $items[$id] = $item;
            return $item;
        });
    }
}
