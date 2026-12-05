<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;

/** Study Nest — درخواست استراحت (sn_break_requests؛ ساختار v1: group_id = شناسهٔ اتاق) */
final class BreakRequest extends Model
{
    protected static string $table = 'break_requests';

    public static function pendingForRoom(string $roomId): array
    {
        return self::where('group_id = ? AND status = ?', [$roomId, 'pending'], 'ORDER BY created_at ASC');
    }

    public static function activeForUser(string $userId): ?self
    {
        return self::first('user_id = ? AND status = ? AND ended_at IS NULL', [$userId, 'approved']);
    }

    public static function create_(string $roomId, string $userId, int $minutes): self
    {
        return self::create(['id' => new_id('b'), 'group_id' => $roomId, 'user_id' => $userId, 'minutes' => max(1, min(60, $minutes)), 'status' => 'pending', 'created_at' => Database::now()]);
    }
}
