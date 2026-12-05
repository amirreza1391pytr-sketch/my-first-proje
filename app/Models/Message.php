<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;

/** Study Nest — پیام گفتگوی اتاق (sn_messages؛ ساختار v1: group_id = شناسهٔ اتاق) */
final class Message extends Model
{
    protected static string $table = 'messages';
    protected static string $pk = 'seq';

    /** @return array<int, array<string, mixed>> پیام‌های بعد از $afterSeq با نام فرستنده */
    public static function since(string $roomId, int $afterSeq, int $limit = 60): array
    {
        return Database::all('SELECT m.seq, m.id, m.user_id, m.is_system, m.body, m.created_at, u.name AS user_name, u.username FROM {t:messages} m LEFT JOIN {t:users} u ON u.id = m.user_id WHERE m.group_id = ? AND m.seq > ? ORDER BY m.seq ASC LIMIT ' . $limit, [$roomId, $afterSeq]);
    }

    public static function lastSeq(string $roomId): int
    {
        return (int)Database::val('SELECT COALESCE(MAX(seq), 0) FROM {t:messages} WHERE group_id = ?', [$roomId]);
    }

    public static function post(string $roomId, ?string $userId, string $body, bool $system = false): int
    {
        Database::insert('messages', ['id' => new_id('m'), 'group_id' => $roomId, 'user_id' => $userId, 'is_system' => $system ? 1 : 0, 'body' => mb_substr($body, 0, 1000), 'created_at' => Database::now()]);
        return (int)Database::pdo()->lastInsertId();
    }
}
