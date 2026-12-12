<?php
// Module owner: Ng Shao Wei.

namespace App\Services;

use App\Models\FoundItem;
use App\Policies\FoundItemPolicy;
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

    private array $reportContexts = [];
    private array $claimProgress = [];
    private ?array $completedClaims = null;

    public function completedClaimFor(string $itemId): ?array
    {
        if (!\Shared\Settings::enabled()) { return null; }
        if ($this->completedClaims === null) {
            try { $this->completedClaims = (new \Shared\TeamApi())->completedClaims(); }
            catch (\RuntimeException) { abort(503, 'Claim progress is temporarily unavailable. Please try again shortly.'); }
        }
        return $this->completedClaims[$itemId] ?? null;
    }

    public function claimFor(string $itemId, string $claimantId): ?array
    {
        return $this->progressFor($claimantId)[$itemId] ?? null;
    }

    private function progressFor(string $claimantId): array
    {
        if (!\Shared\Settings::enabled() || $claimantId === '') { return []; }
        if (!array_key_exists($claimantId, $this->claimProgress)) {
            try {
                $this->claimProgress[$claimantId] = (new \Shared\TeamApi())->claimProgress($claimantId);
            } catch (\RuntimeException) {
                abort(503, 'Claim progress is temporarily unavailable. Please try again shortly.');
            }
        }
        return $this->claimProgress[$claimantId];
    }

    private function visibility(array $item): array
    {
        $item['private_match'] = !empty($item['lost_report_id']) && empty($item['public_release']);
        if (!empty($item['lost_report_id']) && \Shared\Settings::enabled()) {
            $report = (string) $item['lost_report_id'];
            if (!array_key_exists($report, $this->reportContexts)) {
                try {
                    $response = (new \Shared\TeamApi())->request(\Shared\Settings::teamUrl('api/lost-reports', [
                        'reportId' => $report, 'context' => '1', 'requestID' => bin2hex(random_bytes(12)),
                    ]));
                    $this->reportContexts[$report] = $response['data'];
                } catch (\Throwable) {
                    $this->reportContexts[$report] = [];
                }
            }
            $context = $this->reportContexts[$report];
            $item['linked_report_status'] = $context['status'] ?? null;
            $item['linked_claimant_id'] = (string) ($context['claimantId'] ?? '');
            $item['linked_rejected'] = in_array((string) $item['id'], $context['dismissed'] ?? [], true);
            $item['private_match'] = empty($item['public_release']) && !in_array((string) $item['id'], $context['dismissed'] ?? [], true);
        }
        return $item;
    }

    public function find(string $id, bool $includePrivate = true): array
    {
        $item = $this->visibility((new FoundItem($this->repository->find($id)))->toArray());
        abort_if(!$includePrivate && (!empty($item['withdrawn']) || !empty($item['private_match']) || in_array($item['status'], ['pending_intake', 'archived'], true)), 404);
        return $item;
    }

    public function all(): array
    {
        $items = array_map(
            fn($item) => $this->visibility((new FoundItem($item))->toArray()),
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
        ?string $viewerId = null,
    ): array {
        $claimedIds = [];
        $myClaimedIds = [];
        if (!$unclaimed && ($filters['status'] ?? '') === 'claimed' && $viewerId !== null && $viewerId !== '') {
            // Scope to the claimant, independently of the finder who registered the item.
            $myClaimedIds = array_filter($this->progressFor($viewerId),
                static fn(array $claim): bool => $claim['status'] === 'handed_over');
        }
        if ($unclaimed && ($filters['status'] ?? '') === 'claimed') {
            try { $claimedIds = array_fill_keys((new \Shared\TeamApi())->claimedItemIds(), true); }
            catch (\RuntimeException) { abort(503, 'Claimed item information is temporarily unavailable. Please try again shortly.'); }
        }
        return array_values(
            array_filter($this->all(), function (array $item) use (
                $filters,
                $unclaimed,
                $claimedIds,
                $myClaimedIds,
                $viewerId,
            ) {
                $myWithdrawn = !$unclaimed && ($filters['status'] ?? '') === 'withdrawn';
                if (!$unclaimed && ($filters['status'] ?? '') === 'claimed') {
                    if (!isset($myClaimedIds[(string) $item['id']])) { return false; }
                } elseif ($myWithdrawn) {
                    if ($viewerId === null || $viewerId === '' || empty($item['withdrawn']) || (string)$item['owner_id'] !== $viewerId) { return false; }
                } elseif ($item['status'] === 'pending_intake' || (!$unclaimed && (!empty($item['withdrawn']) || !empty($item['private_match']) || in_array($item['status'], ['archived', 'claimed', 'reserved'], true)))) {
                    return false;
                }
                if ($unclaimed) {
                    $onlyWithdrawn = ($filters['status'] ?? '') === 'withdrawn';
                    if (!empty($item['withdrawn']) !== $onlyWithdrawn) { return false; }
                }
                if (
                    $unclaimed &&
                    !in_array(
                        $item['status'],
                        match ($filters['status'] ?? '') {
                            'claimed' => ['available', 'archived', 'claimed'],
                            'reserved' => ['reserved'],
                            default => ['available', 'archived', 'reserved'],
                        },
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
                    'withdrawn' => !empty($item['withdrawn']),
                    'claimed' => $unclaimed ? isset($claimedIds[(string)$item['id']]) : isset($myClaimedIds[(string)$item['id']]),
                    'overdue' => $item['overdue'],
                    'due-soon' => $item['status'] === 'available' &&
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
        ?string $lostReportId = null,
    ): array {
        $ownerId = $actor['role'] === 'admin' ? ($data['registration_owner_id'] ?? $actor['id']) : $actor['id'];
        unset($data['photos'], $data['registration_owner_id']);
        $requiresReceipt = $actor['role'] !== 'admin';
        $photos = $this->savePhotos($files);
        $now = now()->toIso8601String();
        $item = array_merge($data, [
            'colour' => $data['colour'] ?? '',
            'id' => newRecordId(),
            'owner_id' => (string) $ownerId,
            'status' => $requiresReceipt ? 'pending_intake' : 'available',
            'campus_receipt_pending' => $requiresReceipt,
            'community_submission' => $requiresReceipt,
            'received_at' => $requiresReceipt ? null : $now,
            'lost_report_id' => $lostReportId,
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
                    'action' => $requiresReceipt ? 'Found item submitted for campus receipt' : 'Found item registered at campus',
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
        if (!$requiresReceipt) {
            FoundItemNotifications::changed($saved, 'found.registered');
        } elseif (!empty($saved['lost_report_id'])) {
            \Shared\NotificationPublisher::send('matching', 'matching.finder_submitted', 'lost_report', (string) $saved['lost_report_id'], (string) $saved['id']);
        }
        return $saved;
    }

    public function publish(string $id, int $version, string $reason, array $actor): void
    {
        $this->repository->update($id, $version, function (array $item) use ($reason, $actor): array {
            abort_unless($item['status'] === 'available' && empty($item['withdrawn']), 409, 'Only received, available items can be published.');
            $item['public_release'] = true;
            $item['history'][] = ['action' => 'Opened to campus catalogue: ' . $reason, 'by' => $actor['name'], 'at' => now()->toIso8601String()];
            return $item;
        });
    }

    public function receive(string $id, int $version, string $storageLocation, array $actor): array
    {
        $saved = $this->repository->update($id, $version, function (array $item) use ($storageLocation, $actor) {
            abort_unless($item['status'] === 'pending_intake', 409, 'This item is no longer awaiting campus receipt.');
            $now = now();
            $item['status'] = 'available';
            $item['campus_receipt_pending'] = false;
            $item['storage_location'] = $storageLocation;
            $item['updated_at'] = $item['received_at'] = $now->toIso8601String();
            $item['history'][] = [
                'action' => 'Campus receipt confirmed',
                'by' => $actor['name'],
                'at' => $item['received_at'],
            ];
            return $item;
        });
        FoundItemNotifications::changed($saved, 'found.registered');
        if (!empty($saved['lost_report_id'])) {
            \Shared\NotificationPublisher::send('matching', 'matching.item_received', 'lost_report', (string) $saved['lost_report_id'], (string) $saved['id']);
        }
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
                    (new FoundItemPolicy())->edit($actor, $item),
                    403,
                    'Only the finder before campus receipt or a campus administrator can update this item.',
                );
                abort_unless(
                    in_array($item['status'], ['available', 'pending_intake'], true),
                    409,
                    'Only available items and items awaiting receipt can be edited.',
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
        if ($item['status'] === 'available') {
            FoundItemNotifications::changed($item, 'found.updated');
        }
        return $item;
    }

    public function archive(
        string $id,
        int $version,
        string $reason,
        array $actor,
        bool $withdraw = false,
    ): array {
        $saved = $this->repository->update($id, $version, function (
            array $item,
        ) use ($reason, $actor, $withdraw) {
            $eligible = $withdraw
                ? in_array($item['status'], ['available', 'pending_intake'], true)
                : (new FoundItem($item))->toArray()['overdue'];
            abort_unless($eligible, 409, $withdraw
                ? 'Only available items and items awaiting receipt can be withdrawn.'
                : 'Only overdue, available items can be archived.');
            $item['status'] = 'archived';
            $item['withdrawn'] = $withdraw;
            $item['archived_at'] = now()->toIso8601String();
            $item['updated_at'] = $item['archived_at'];
            $item['archive_reason'] = $reason;
            $item['history'][] = [
                'action' => ($withdraw ? 'Withdrawn: ' : 'Archived: ') . $reason,
                'by' => $actor['name'],
                'at' => $item['updated_at'],
            ];
            return $item;
        });
        if (empty($saved['campus_receipt_pending'])) {
            FoundItemNotifications::changed($saved, 'unclaimed.archived');
        }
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
            $item['status'] = empty($item['campus_receipt_pending']) ? 'available' : 'pending_intake';
            unset($item['withdrawn']);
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
        if ($saved['status'] === 'available') {
            FoundItemNotifications::changed($saved, 'unclaimed.restored');
        }
        return $saved;
    }
}
