<?php
// Module owner: Ng Shao Wei. Business logic shared by pages and API queries.
namespace App\Services;

use App\Models\FoundItem;
use App\Repositories\FoundItemRepository;
use Carbon\CarbonImmutable;
use App\Support\Photos;
use App\Support\InputError;
use Throwable;

class FoundItemService
{
    public const DUE_SOON_DAYS = 7;

    public function __construct(
        private FoundItemRepository $repository,
    ) {}

    public function find(string $id): array
    {
        return (new FoundItem($this->repository->find($id)))->toArray();
    }

    public function all(): array
    {
        $items = array_map(
            fn($item) => (new FoundItem($item))->toArray(),
            $this->repository->all(),
        );
        usort(
            $items,
            fn($a, $b) => strcmp($b['created_at'], $a['created_at']),
        );
        return $items;
    }

    public function filter(
        array $filters,
        bool $unclaimed = false,
    ): array {
        return array_values(
            array_filter($this->all(), function (array $item) use (
                $filters,
                $unclaimed,
            ) {
                if (
                    $unclaimed &&
                    !in_array(
                        $item['status'],
                        ['available', 'archived'],
                        true,
                    )
                ) {
                    return false;
                }
                if (!empty($filters['q'])) {
                    $text = implode(' ', [
                        $item['id'],
                        $item['name'],
                        $item['description'],
                        $item['colour'],
                        $item['location'],
                        $item['location_detail'],
                    ]);
                    if (mb_stripos($text, $filters['q']) === false) {
                        return false;
                    }
                }
                foreach (['category', 'location'] as $key) {
                    if (
                        !empty($filters[$key]) &&
                        $item[$key] !== $filters[$key]
                    ) {
                        return false;
                    }
                }
                $status = $filters['status'] ?? '';
                $matchesStatus = match ($status) {
                    '' => true,
                    'overdue' => $item['overdue'],
                    'due-soon' => $unclaimed &&
                        $item['status'] === 'available' &&
                        $item['days_remaining'] >= 0 &&
                        $item['days_remaining'] <= self::DUE_SOON_DAYS,
                    default => $item['status'] === $status,
                };
                if (!$matchesStatus) {
                    return false;
                }
                if (
                    !empty($filters['from']) &&
                    $item['found_date'] < $filters['from']
                ) {
                    return false;
                }
                if (
                    !empty($filters['to']) &&
                    $item['found_date'] > $filters['to']
                ) {
                    return false;
                }
                return true;
            }),
        );
    }

    public function stats(): array
    {
        $items = $this->all();
        return [
            'all' => count($items),
            'available' => count(
                array_filter(
                    $items,
                    fn($i) => $i['status'] === 'available',
                ),
            ),
            'overdue' => count(
                array_filter($items, fn($i) => $i['overdue']),
            ),
            'archived' => count(
                array_filter(
                    $items,
                    fn($i) => $i['status'] === 'archived',
                ),
            ),
        ];
    }

    private function savePhotos(array $files): array
    {
        $photos = [];
        try {
            foreach ($files as $file) {
                $mime = $file->getMimeType();
                $path = Photos::save($file);
                if (!$path) {
                    throw new \RuntimeException(
                        'Could not save a photo.',
                    );
                }
                $photos[] = [
                    'id' => newRecordId(),
                    'path' => $path,
                    'mime' => $mime,
                ];
            }
            return $photos;
        } catch (Throwable $exception) {
            $this->deletePhotos($photos);
            throw $exception;
        }
    }

    private function deletePhotos(array $photos): void
    {
        foreach ($photos as $photo) {
            Photos::delete($photo['path']);
        }
    }

    public function create(
        array $data,
        array $files,
        array $actor,
    ): array {
        unset($data['photos']);
        $photos = $this->savePhotos($files);
        $now = now()->toIso8601String();
        $item = array_merge($data, [
            'colour' => $data['colour'] ?? '',
            'id' => newRecordId(),
            'owner_id' => (string) $actor['id'],
            'status' => 'available',
            'photos' => $photos,
            'version' => 1,
            'retain_until' => CarbonImmutable::parse(
                $data['found_date'],
            )
                ->addDays(config('found.retention_days'))
                ->toDateString(),
            'created_at' => $now,
            'updated_at' => $now,
            'archived_at' => null,
            'archive_reason' => null,
            'history' => [
                [
                    'action' => 'Found item registered',
                    'by' => $actor['name'],
                    'at' => $now,
                ],
            ],
        ]);
        try {
            $saved = $this->repository->insert($item);
        } catch (Throwable $exception) {
            $this->deletePhotos($photos);
            throw $exception;
        }
        FoundItemNotifications::changed($saved, 'found.registered');
        return $saved;
    }

    public function update(
        string $id,
        array $data,
        array $files,
        array $actor,
    ): array {
        $old = $this->find($id);
        $removedIds = $data['remove_photos'] ?? [];
        if (
            array_diff($removedIds, array_column($old['photos'], 'id'))
        ) {
            throw new InputError([
                'remove_photos' =>
                    'A selected photo does not belong to this item. Reload and retry.',
            ]);
        }
        $kept = array_values(
            array_filter(
                $old['photos'],
                fn($p) => !in_array($p['id'], $removedIds, true),
            ),
        );
        if (count($kept) + count($files) > 5) {
            throw new InputError([
                'photos' =>
                    'Keep at most five photos. Remove an existing photo before adding another.',
            ]);
        }
        $newPhotos = $this->savePhotos($files);
        $version = (int) $data['version'];
        unset(
            $data['version'],
            $data['photos'],
            $data['remove_photos'],
        );
        try {
            $item = $this->repository->update($id, $version, function (
                array $item,
            ) use ($data, $newPhotos, $kept, $actor) {
                abort_unless(
                    $item['status'] === 'available',
                    409,
                    'Only available items can be edited.',
                );
                $item = array_merge($item, $data);
                $item['colour'] = $data['colour'] ?? '';
                $item['retain_until'] = CarbonImmutable::parse(
                    $data['found_date'],
                )
                    ->addDays(config('found.retention_days'))
                    ->toDateString();
                $item['photos'] = array_merge($kept, $newPhotos);
                $item['updated_at'] = now()->toIso8601String();
                $item['history'][] = [
                    'action' => 'Found item updated',
                    'by' => $actor['name'],
                    'at' => $item['updated_at'],
                ];
                return $item;
            });
        } catch (Throwable $exception) {
            $this->deletePhotos($newPhotos);
            throw $exception;
        }
        $this->deletePhotos(
            array_filter(
                $old['photos'],
                fn($p) => in_array($p['id'], $removedIds, true),
            ),
        );
        FoundItemNotifications::changed($item, 'found.updated');
        return $item;
    }

    public function archive(
        string $id,
        int $version,
        string $reason,
        array $actor,
    ): array {
        $saved = $this->repository->update($id, $version, function (
            array $item,
        ) use ($reason, $actor) {
            abort_unless(
                (new FoundItem($item))->toArray()['overdue'],
                409,
                'Only overdue, available items can be archived.',
            );
            $item['status'] = 'archived';
            $item['archived_at'] = now()->toIso8601String();
            $item['updated_at'] = $item['archived_at'];
            $item['archive_reason'] = $reason;
            $item['history'][] = [
                'action' => 'Archived: ' . $reason,
                'by' => $actor['name'],
                'at' => $item['updated_at'],
            ];
            return $item;
        });
        FoundItemNotifications::changed($saved, 'unclaimed.archived');
        return $saved;
    }

    public function restore(
        string $id,
        int $version,
        string $reason,
        array $actor,
    ): array {
        $saved = $this->repository->update($id, $version, function (
            array $item,
        ) use ($reason, $actor) {
            abort_unless(
                $item['status'] === 'archived',
                409,
                'Only archived records can be restored.',
            );
            $item['status'] = 'available';
            $item['archived_at'] = null;
            $item['archive_reason'] = null;
            $item['updated_at'] = now()->toIso8601String();
            $item['history'][] = [
                'action' => 'Restored for review: ' . $reason,
                'by' => $actor['name'],
                'at' => $item['updated_at'],
            ];
            // Preserve the original deadline: restoration does not restart retention.
            return $item;
        });
        FoundItemNotifications::changed($saved, 'unclaimed.restored');
        return $saved;
    }
}
