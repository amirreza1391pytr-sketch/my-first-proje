<?php
declare(strict_types=1);
namespace App\Models;

/** Study Nest — رویداد تقویم (sn_calendar_events): plan | goal | reminder | exam */
final class CalendarEvent extends Model
{
    protected static string $table = 'calendar_events';
    public const TYPES = ['plan' => 'برنامه', 'goal' => 'هدف', 'reminder' => 'یادآوری', 'exam' => 'امتحان'];

    /** @return array<int, static> */
    public static function forDay(string $userId, string $date): array
    {
        return self::where('user_id = ? AND day = ?', [$userId, $date], 'ORDER BY start_time ASC, created_at ASC');
    }

    /** @return array<int, static> */
    public static function upcoming(string $userId, string $from, int $limit = 10): array
    {
        return self::where('user_id = ? AND day >= ?', [$userId, $from], 'ORDER BY day ASC, start_time ASC LIMIT ' . $limit);
    }
}
