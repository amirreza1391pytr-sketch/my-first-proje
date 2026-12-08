<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Jalali;

/** شمارش معکوس تا آزمون (پیش‌فرض: ۲۹ خردادِ سال بعد — زمان معمول آزمون تیزهوشان؛ قابل تغییر در تنظیمات) */
final class ExamCountdown
{
    public static function forUser(\App\Models\User $u, string $today): array
    {
        $label = 'آزمون';
        $target = trim((string)($u->exam_date ?? ''));
        if ($target === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $target)) {
            $label = 'تیزهوشان';
            [$jy, $jm] = Jalali::toJalali($today);
            $target = Jalali::toGregorian($jm >= 3 && ($jm > 3 || (int)Jalali::toJalali($today)[2] >= 29) ? $jy + 1 : $jy, 3, 29);
            $default = true;
        } else { $default = false; }
        $days = Jalali::daysBetween($today, $target);
        return ['label' => $label, 'date' => $target, 'days' => max(0, $days), 'default' => $default, 'jalali' => fa(Jalali::formatLong($target))];
    }
}
