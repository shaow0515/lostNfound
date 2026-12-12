<?php
// Module owner: Ng Shao Wei.

declare(strict_types=1);

namespace App\Integration;

use App\Repositories\FoundItemRepository;
use Carbon\CarbonImmutable;
use Illuminate\Database\Capsule\Manager as DB;

final class MySqlFoundItemRepository implements FoundItemRepository
{
    private function data(
        FoundRecord $record,
        ?FoundRecordDetails $details,
    ): array {
        $date = (string) $record->found_date;
        $payload = $details?->payload ?? [];
        return array_replace(
            [
                'colour' => '',
                'location_detail' => (string) $record->found_location,
                'storage_location' => 'Not specified',
                'retain_until' => CarbonImmutable::parse($date)
                    ->addDays(config('found.retention_days'))
                    ->toDateString(),
                'photos' => [],
                'version' => 1,
                'archived_at' => null,
                'archive_reason' => null,
                'history' => [],
            ],
            $payload,
            [
                'id' => (string) $record->id,
                'owner_id' => (string) $record->registered_by,
                'name' => (string) $record->item_name,
                'category' => (string) $record->category,
                'description' => (string) $record->description,
                'location' => (string) $record->found_location,
                'found_date' => $date,
                'status' => match (true) {
                    $record->status === 'unclaimed' => 'available',
                    $record->status === 'archived' && !empty($payload['campus_receipt_pending']) && empty($payload['withdrawn'])
                        => 'pending_intake',
                    default => $record->status,
                },
                'created_at' => $record->created_at->toIso8601String(),
                'updated_at' => $record->updated_at->toIso8601String(),
            ],
        );
    }

    private function fields(array $item): array
    {
        return [
            'item_name' => $item['name'],
            'description' => $item['description'],
            'category' => $item['category'],
            'found_location' => $item['location'],
            'found_date' => $item['found_date'],
            // Pending intake uses the existing non-claimable database state until receipt.
            'status' => match ($item['status']) {
                'available' => 'unclaimed',
                'pending_intake' => 'archived',
                default => $item['status'],
            },
        ];
    }

    public function all(): array
    {
        $records = FoundRecord::all();
        $details = FoundRecordDetails::whereIn(
            'found_item_id',
            $records->modelKeys(),
        )
            ->get()
            ->keyBy('found_item_id');
        return $records
            ->map(
                fn(FoundRecord $record) => $this->data(
                    $record,
                    $details->get($record->id),
                ),
            )
            ->all();
    }

    public function find(string $id): array
    {
        abort_unless(ctype_digit($id) && strlen($id) <= 10, 404);
        $record = FoundRecord::find($id);
        abort_unless($record, 404, 'This found item does not exist.');
        return $this->data($record, FoundRecordDetails::find($id));
    }

    public function insert(array $item): array
    {
        return DB::connection('shared_claims')->transaction(
            function () use ($item) {
                $record = FoundRecord::create(
                    $this->fields($item) + [
                        'registered_by' => (int) $item['owner_id'],
                    ],
                );
                $details = FoundRecordDetails::create([
                    'found_item_id' => $record->id,
                    'payload' => $item,
                ]);
                return $this->data($record, $details);
            },
        );
    }

    public function update(
        string $id,
        int $version,
        callable $change,
    ): array {
        abort_unless(ctype_digit($id) && strlen($id) <= 10, 404);
        return DB::connection('shared_claims')->transaction(
            function () use ($id, $version, $change) {
                $record = FoundRecord::lockForUpdate()->find($id);
                abort_unless($record, 404);
                $details = FoundRecordDetails::find($id);
                $item = $this->data($record, $details);
                abort_if(
                    $item['version'] !== $version,
                    409,
                    'Reload the record before saving.',
                );
                $next = $change($item);
                if (empty($item['withdrawn']) && !empty($next['withdrawn'])) {
                    // The claim workflow locks this same found item before saving a claim.
                    $activeClaim = $record->getConnection()->table('ownership_claims')
                        ->where('found_item_id', $record->id)
                        ->whereIn('status', ['submitted', 'under_review', 'approved', 'collection_arranged'])
                        ->exists();
                    abort_if($activeClaim, 409, 'Resolve the active ownership claim before withdrawing this item.');
                }
                $next['version'] = $version + 1;
                $record->fill($this->fields($next))->save();
                $details = FoundRecordDetails::updateOrCreate(
                    ['found_item_id' => $record->id],
                    ['payload' => $next],
                );
                return $this->data($record, $details);
            },
        );
    }
}
