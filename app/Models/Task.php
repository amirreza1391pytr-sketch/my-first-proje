<?php
declare(strict_types=1);
namespace App\Models;

/** Study Nest — کار روزانه (sn_tasks؛ ساختار v1 + ستون‌های جدید done_at/room_id/updated_at) */
final class Task extends Model
{
    protected static string $table = 'tasks';

    /** @return array<int, static> */
    public static function forDay(string $userId, string $date): array
    {
        return self::where('user_id = ? AND date_key = ?', [$userId, $date], 'ORDER BY is_done ASC, created_at ASC');
    }
}
