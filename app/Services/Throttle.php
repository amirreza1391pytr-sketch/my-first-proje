<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

/**
 * Study Nest — محدودسازی نرخ (جدول sn_throttle؛ پنجرهٔ ثابت)
 */
final class Throttle
{
    /** یک ضربه ثبت می‌کند؛ false = از سقف گذشته */
    public static function hit(string $bucket, int $limit, int $windowSeconds): bool
    {
        $now = time();
        try {
            $row = Database::one('SELECT hits, window_start FROM {t:throttle} WHERE bucket = ?', [$bucket]);
            if ($row === null) {
                Database::insert('throttle', ['bucket' => $bucket, 'hits' => 1, 'window_start' => $now]);
                return true;
            }
            $hits = (int)$row['hits'];
            $start = (int)$row['window_start'];
            if ($now - $start >= $windowSeconds) { $hits = 0; $start = $now; }
            $hits++;
            Database::update('throttle', ['hits' => $hits, 'window_start' => $start], 'bucket = ?', [$bucket]);
            return $hits <= $limit;
        } catch (\Throwable $e) {
            return true;   // اگر جدول نبود، محدود نکن (نصب نشده)
        }
    }

    public static function remaining(string $bucket, int $limit, int $windowSeconds): int
    {
        $row = Database::one('SELECT hits, window_start FROM {t:throttle} WHERE bucket = ?', [$bucket]);
        if ($row === null || time() - (int)$row['window_start'] >= $windowSeconds) { return $limit; }
        return max(0, $limit - (int)$row['hits']);
    }

    public static function clear(string $bucket): void
    {
        try { Database::delete('throttle', 'bucket = ?', [$bucket]); } catch (\Throwable $e) { /* ignore */ }
    }

    /** پاک‌سازی قدیمی‌ها (هر از چندی) */
    public static function gc(int $olderThanSeconds = 86400): void
    {
        try { Database::delete('throttle', 'window_start < ?', [time() - $olderThanSeconds]); } catch (\Throwable $e) { /* ignore */ }
    }
}
