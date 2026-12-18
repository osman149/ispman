<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

final class NotificationService
{
    /** $userId null = visible to every staff user. */
    public static function push(?int $userId, string $title, ?string $body = null, ?string $link = null, string $type = 'info'): void
    {
        Database::insert('notifications', ['user_id' => $userId, 'title' => $title, 'body' => $body, 'link' => $link, 'type' => $type]);
    }

    public static function unread(int $userId, int $limit = 8): array
    {
        return Database::all('SELECT * FROM notifications WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0 ORDER BY id DESC LIMIT ' . (int) $limit, [$userId]);
    }

    public static function unreadCount(int $userId): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM notifications WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0', [$userId]);
    }

    public static function markAllRead(int $userId): void
    {
        Database::execute('UPDATE notifications SET is_read = 1 WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0', [$userId]);
    }
}
