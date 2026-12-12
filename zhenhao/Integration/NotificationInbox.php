<?php
// Module owner: Liew Zheng Hao.
/**
 * Read-only bridge to the inbox owned by zhanli. No duplicate notification storage.
 * Author: Liew Zheng Hao
 */
declare(strict_types=1);
namespace App\Integration;

use Shared\Database;

final class NotificationInbox
{
    private static function teamUserId(int $claimUserId): ?string
    {
        $query = Database::pdo('claims')->prepare('SELECT team_user_id FROM team_claim_identities WHERE claim_user_id=?');
        $query->execute([$claimUserId]);
        $id = $query->fetchColumn();
        return $id === false ? null : (string) $id;
    }

    public static function unreadCount(int $claimUserId): int
    {
        $id = self::teamUserId($claimUserId);
        if ($id === null) { return 0; }
        $query = Database::pdo('team')->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL');
        $query->execute([$id]);
        return (int) $query->fetchColumn();
    }

    public static function recent(int $claimUserId): array
    {
        $id = self::teamUserId($claimUserId);
        if ($id === null) { return []; }
        $query = Database::pdo('team')->prepare('SELECT id,title,message,created_at,(read_at IS NOT NULL) AS is_read FROM notifications WHERE user_id=? ORDER BY created_at DESC,id DESC LIMIT 5');
        $query->execute([$id]);
        return $query->fetchAll(\PDO::FETCH_OBJ);
    }
}
