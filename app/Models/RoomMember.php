<?php
declare(strict_types=1);
namespace App\Models;

/** Study Nest — عضویت در اتاق (sn_room_members): pending | active | banned */
final class RoomMember extends Model
{
    protected static string $table = 'room_members';
    protected static string $pk = 'room_id';

    public static function status(string $roomId, string $userId): string
    {
        $v = \App\Core\Database::val('SELECT status FROM {t:room_members} WHERE room_id = ? AND user_id = ?', [$roomId, $userId]);
        return (string)($v ?? '');
    }

    public static function isMember(string $roomId, string $userId): bool { return self::status($roomId, $userId) === 'active'; }
}
