<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Local stand-in for Module 3's Found Item API (used in demo/local mode).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module3\Services;

use App\Core\IntegrationException;
use App\Modules\Module3\Models\FoundItem;

class MockFoundItemService
{
    /** @return array<string, mixed> */
    public static function get(int $id): array
    {
        $item = FoundItem::find($id);

        if (!$item instanceof FoundItem) {
            throw new IntegrationException('Found item ' . $id . ' was not found.');
        }

        return self::toPayload($item);
    }

    /** @return array<int, array<string, mixed>> */
    public static function all(?string $status = null, ?string $search = null): array
    {
        $query = FoundItem::query();

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        if ($search !== null && trim($search) !== '') {
            $query->whereAny(['item_name', 'description', 'found_location', 'category'], trim($search));
        }

        $items = $query->orderBy('found_date', 'desc')->orderBy('id', 'desc')->get();

        return array_map(static fn (FoundItem $item): array => self::toPayload($item), $items);
    }

    /** @return array<string, mixed> */
    public static function toPayload(FoundItem $item): array
    {
        return [
            'id' => (int) $item->id,
            'itemName' => (string) $item->item_name,
            'description' => (string) $item->description,
            'category' => (string) $item->category,
            'foundLocation' => (string) $item->found_location,
            'foundDate' => (string) $item->found_date,
            'photoUrl' => $item->photo_path !== null && $item->photo_path !== ''
                ? url((string) $item->photo_path)
                : null,
            'status' => (string) $item->status,
            'registeredBy' => $item->registrar()?->name,
        ];
    }
}
