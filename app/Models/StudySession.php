<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;

/** Study Nest — جلسهٔ مطالعهٔ یک کاربر (sn_study_sessions)؛ زمان‌ها سمت سرور */
final class StudySession extends Model
{
    protected static string $table = 'study_sessions';
    public const MAX_MINUTES = 180;

    public static function running(string $userId): ?self
    {
        return self::first('user_id = ? AND ended_at IS NULL ORDER BY started_at DESC', [$userId]);
    }

    public static function runningCount(string $roomId): int
    {
        return self::count('room_id = ? AND ended_at IS NULL', [$roomId]);
    }

    /** دقیقه‌های سپری‌شدهٔ جلسهٔ در حال اجرا (سقف ۱۸۰) */
    public function elapsedMinutes(?int $now = null): int
    {
        $start = strtotime((string)$this->started_at . ' UTC');
        $end = $this->ended_at ? strtotime((string)$this->ended_at . ' UTC') : ($now ?? time());
        if ($start === false || $end === false) { return 0; }
        return max(0, min(self::MAX_MINUTES, (int)floor(($end - $start) / 60)));
    }

    public function isRunning(): bool { return empty($this->ended_at); }
}
