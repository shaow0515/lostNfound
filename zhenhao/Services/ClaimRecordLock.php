<?php
// Module owner: Liew Zheng Hao.
/**
 * Locks shared claim/item records before checking business preconditions.
 * Author: Liew Zheng Hao
 */
declare(strict_types=1);
namespace App\Services;
use App\Core\Database;
use App\Integration\Models\FoundItem;
use App\Models\OwnershipClaim;
use DomainException;
use PDO;

final class ClaimRecordLock
{
    public static function foundItem(int $id): FoundItem
    {
        $row = self::row('found_items', $id);
        if ($row === null) { throw new DomainException('This found item is no longer available.'); }
        return FoundItem::hydrate($row);
    }

    public static function refreshClaim(OwnershipClaim $claim): void
    {
        $row = self::row('ownership_claims', (int) $claim->id);
        if ($row === null) { throw new DomainException('This ownership claim is no longer available.'); }
        $claim->fill($row);
        foreach (['created_at', 'updated_at'] as $field) {
            if (array_key_exists($field, $row)) { $claim->$field = $row[$field]; }
        }
    }

    private static function row(string $table, int $id): ?array
    {
        $pdo = Database::connection();
        $suffix = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
        // Table names are fixed internal literals; identifiers never come from a request.
        $query = $pdo->prepare('SELECT * FROM `' . $table . '` WHERE id = ?' . $suffix);
        $query->execute([$id]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }
}
