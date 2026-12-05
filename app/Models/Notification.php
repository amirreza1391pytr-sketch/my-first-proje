<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;

/** Study Nest — اعلان (sn_notifications) */
final class Notification extends Model
{
    protected static string $table = 'notifications';

    public static function notify(string $userId, string $type, string $title, string $body, string $link = ''): self
    {
        return self::create(['id' => new_id('n'), 'user_id' => $userId, 'type' => $type, 'title' => mb_substr($title, 0, 120), 'body' => mb_substr($body, 0, 500), 'link' => mb_substr($link, 0, 200), 'created_at' => Database::now()]);
    }

    public static function unreadCount(string $userId): int { return self::count('user_id = ? AND read_at IS NULL', [$userId]); }

    public static function markAllRead(string $userId): void
    {
        Database::update('notifications', ['read_at' => Database::now()], 'user_id = ? AND read_at IS NULL', [$userId]);
    }
}
