<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Core\Jalali;

/**
 * DarsBox — آمار و تحلیل مطالعه (همه از پایگاه داده؛ هیچ عدد ساختگی نیست)
 */
final class Stats
{
    private const TYPES = ['study' => 'مطالعه', 'test' => 'تست', 'descriptive' => 'تشریحی', 'class' => 'کلاس', 'mobile' => 'موبایل'];

    public static function typeLabel(string $type): string { return self::TYPES[$type] ?? $type; }

    /** مجموع دقیقه‌ها به تفکیک نوع در بازه‌ای از روزهای جلالی */
    public static function byType(string $userId, array $days): array
    {
        $out = ['study' => 0, 'test' => 0, 'descriptive' => 0, 'class' => 0, 'mobile' => 0];
        if ($days === []) { return $out; }
        $in = implode(',', array_fill(0, count($days), '?'));
        $rows = Database::all("SELECT type, COALESCE(SUM(minutes), 0) AS minutes FROM {t:study_logs} WHERE user_id = ? AND day IN ($in) GROUP BY type", array_merge([$userId], $days));
        foreach ($rows as $r) { if (isset($out[$r['type']])) { $out[$r['type']] = (int)$r['minutes']; } }
        return $out;
    }

    /** دقیقه‌های هر روز هفته (شنبه … جمعه) */
    public static function weekDays(string $userId, string $dayKey): array
    {
        $days = Jalali::weekOf($dayKey)['days'];
        $in = implode(',', array_fill(0, count($days), '?'));
        $rows = Database::all("SELECT day, COALESCE(SUM(minutes), 0) AS minutes FROM {t:study_logs} WHERE user_id = ? AND day IN ($in) AND type = 'study' GROUP BY day", array_merge([$userId], $days));
        $map = []; foreach ($rows as $r) { $map[$r['day']] = (int)$r['minutes']; }
        $out = [];
        foreach ($days as $i => $d) {
            $out[] = ['day' => $d, 'label' => Jalali::WEEKDAYS[$i], 'minutes' => $map[$d] ?? 0, 'future' => $d > $dayKey];
        }
        return $out;
    }

    /** ۱۴ روز گذشته (برای نمودار روند) */
    public static function trend(string $userId, string $todayKey): array
    {
        $out = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = Jalali::addDays($todayKey, -$i);
            $out[] = ['day' => $d, 'minutes' => 0];
        }
        $in = implode(',', array_fill(0, count($out), '?'));
        $rows = Database::all("SELECT day, COALESCE(SUM(minutes), 0) AS minutes FROM {t:study_logs} WHERE user_id = ? AND day IN ($in) AND type = 'study' GROUP BY day", array_merge([$userId], array_column($out, 'day')));
        $map = []; foreach ($rows as $r) { $map[$r['day']] = (int)$r['minutes']; }
        foreach ($out as &$o) { $o['minutes'] = $map[$o['day']] ?? 0; }
        unset($o);
        return $out;
    }

    /** پیوستگی: طول زنجیرهٔ روزهای پشت‌سرهم مطالعه (تا امروز/دیروز) */
    public static function streak(string $userId, string $todayKey): int
    {
        $rows = Database::all("SELECT DISTINCT day FROM {t:study_logs} WHERE user_id = ? AND day <= ? AND type = 'study' AND minutes > 0 ORDER BY day DESC LIMIT 400", [$userId, $todayKey]);
        $set = array_column($rows, 'day');
        $streak = 0; $d = $todayKey;
        if (!in_array($todayKey, $set, true)) { $d = Jalali::addDays($todayKey, -1); }
        while (in_array($d, $set, true)) {
            $streak++;
            $d = Jalali::addDays($d, -1);
        }
        return $streak;
    }

    public static function totalMinutes(string $userId): int
    {
        return (int)Database::val("SELECT COALESCE(SUM(minutes), 0) FROM {t:study_logs} WHERE user_id = ? AND type = 'study'", [$userId]);
    }

    public static function periodMinutes(string $userId, string $fromDay, string $toDay): int
    {
        return (int)Database::val("SELECT COALESCE(SUM(minutes), 0) FROM {t:study_logs} WHERE user_id = ? AND type = 'study' AND day BETWEEN ? AND ?", [$userId, $fromDay, $toDay]);
    }

    /** روزهای دارای مطالعه در بازه */
    public static function activeDays(string $userId, string $from, string $to): array
    {
        return array_column(Database::all("SELECT DISTINCT day FROM {t:study_logs} WHERE user_id = ? AND type = 'study' AND minutes > 0 AND day BETWEEN ? AND ? ORDER BY day", [$userId, $from, $to]), 'day');
    }

    public static function periodLabel(string $period): string
    {
        return ['this_week' => 'این هفته', 'last_week' => 'هفتهٔ قبل', 'this_month' => 'این ماه', 'last_month' => 'ماه قبل'][$period] ?? 'این هفته';
    }

    /** تحلیل یک بازه (این هفته / هفتهٔ قبل / این ماه / ماه قبل) */
    public static function periodReport(string $userId, string $period, string $todayKey): array
    {
        $p = self::periodRange($period, $todayKey);
        $days = self::daysRange($p['from'], $p['to']);
        $types = self::byType($userId, $days);
        $prevDays = self::daysRange($p['prev_from'], $p['prev_to']);
        $prev = self::byType($userId, $prevDays);
        $activeDays = count(self::activeDays($userId, $p['from'], $p['to']));
        $total = array_sum($types);
        $prevTotal = array_sum($prev);
        return [
            'period' => $period, 'label' => self::periodLabel($period), 'from' => $p['from'], 'to' => $p['to'],
            'types' => $types, 'total' => $total, 'previous_total' => $prevTotal,
            'active_days' => $activeDays, 'span_days' => count($days),
            'avg_per_active_day' => $activeDays > 0 ? intdiv($total, $activeDays) : 0,
            'change_pct' => $prevTotal > 0 ? (int)round(100 * ($total - $prevTotal) / $prevTotal) : ($total > 0 ? 100 : 0),
            'chart' => self::weekDays($userId, $p['to'] >= $todayKey ? $todayKey : $p['to']),
            'trend' => self::trend($userId, $todayKey),
        ];
    }

    /** بازهٔ فعلی و بازهٔ قبلیِ هم‌اندازه (Y-m-d تهران) */
    public static function periodRange(string $period, string $todayKey): array
    {
        $cur = Jalali::period($period, $todayKey);
        $len = max(0, Jalali::daysBetween($cur['from'], $cur['to']));
        if ($period === 'last_week') {
            $prev = Jalali::period('this_week', Jalali::addDays($todayKey, -14));
            $prevFrom = $prev['from']; $prevTo = $prev['to'];
        } elseif ($period === 'last_month') {
            [$jy, $jm] = Jalali::toJalali($todayKey);
            $pm = $jm <= 2 ? $jm + 10 : $jm - 2; $py = $jm <= 2 ? $jy - 1 : $jy;
            $prevFrom = Jalali::toGregorian($py, $pm, 1); $prevTo = Jalali::toGregorian($py, $pm, Jalali::monthLength($py, $pm));
        } else {
            $prevFrom = Jalali::addDays($cur['from'], -($len + 1)); $prevTo = Jalali::addDays($cur['from'], -1);
        }
        return ['from' => $cur['from'], 'to' => $cur['to'], 'prev_from' => $prevFrom, 'prev_to' => $prevTo, 'label' => $cur['label']];
    }

    /** فهرست روزهای میان دو تاریخ (شامل هر دو) */
    public static function daysRange(string $from, string $to): array
    {
        $n = Jalali::daysBetween($from, $to);
        if ($n < 0) { return []; }
        if ($n > 400) { $n = 400; }
        $out = [];
        for ($i = 0; $i <= $n; $i++) { $out[] = Jalali::addDays($from, $i); }
        return $out;
    }

    /** برترین روز (برای دستاوردها) */
    public static function bestDay(string $userId): ?array
    {
        $r = Database::one("SELECT day, COALESCE(SUM(minutes), 0) AS minutes FROM {t:study_logs} WHERE user_id = ? AND type = 'study' GROUP BY day ORDER BY minutes DESC LIMIT 1", [$userId]);
        return $r === null ? null : ['day' => (string)$r['day'], 'minutes' => (int)$r['minutes']];
    }

    /** پرکارترین روز هفته */
    public static function bestWeekDay(string $userId, string $todayKey): ?string
    {
        $days = Jalali::weekOf($todayKey)['days'];
        $in = implode(',', array_fill(0, count($days), '?'));
        $r = Database::one("SELECT day, COALESCE(SUM(minutes), 0) AS minutes FROM {t:study_logs} WHERE user_id = ? AND day IN ($in) AND type = 'study' GROUP BY day ORDER BY minutes DESC LIMIT 1", array_merge([$userId], $days));
        if ($r === null || (int)$r['minutes'] === 0) { return null; }
        $idx = array_search((string)$r['day'], $days, true);
        return $idx === false ? null : Jalali::WEEKDAYS[$idx];
    }

    /** فهرست دستاوردها با وضعیت باز/قفل */
    public static function achievements(string $userId, string $todayKey): array
    {
        $total = self::totalMinutes($userId);
        $streak = self::streak($userId, $todayKey);
        $best = self::bestDay($userId);
        $tasks = (int)Database::val('SELECT COUNT(*) FROM {t:tasks} WHERE user_id = ? AND is_done = 1', [$userId]);
        $rooms = (int)Database::val("SELECT COUNT(*) FROM {t:room_members} WHERE user_id = ? AND status = 'active'", [$userId]);
        $tests = (int)Database::val("SELECT COALESCE(SUM(count), 0) FROM {t:study_logs} WHERE user_id = ? AND type = 'test'", [$userId]);
        // دستاوردهای هفتگی: روزهای مطالعه در هفتهٔ جاری + روزهایی که هدف روزانه کامل شده
        $week = \App\Core\Jalali::period('this_week', $todayKey);
        $weekDays = (int)Database::val("SELECT COUNT(DISTINCT day) FROM {t:study_logs} WHERE user_id = ? AND type = 'study' AND minutes > 0 AND day BETWEEN ? AND ?", [$userId, $week['from'], $week['to']]);
        $goal = max(1, (int)Database::val('SELECT daily_goal_min FROM {t:users} WHERE id = ?', [$userId]));
        $goalDays = 0;
        foreach (Database::all("SELECT day, SUM(minutes) AS m FROM {t:study_logs} WHERE user_id = ? AND type = 'study' GROUP BY day", [$userId]) as $row) { if ((int)$row['m'] >= $goal) { $goalDays++; } }
        return [
            ['id' => 'first', 'title' => 'اولین قدم', 'desc' => 'نخستین جلسهٔ مطالعه را تمام کن', 'unlocked' => $total >= 1],
            ['id' => 'h10', 'title' => 'ده ساعت', 'desc' => 'مجموع ۱۰ ساعت مطالعه', 'unlocked' => $total >= 600],
            ['id' => 'h50', 'title' => 'پنجاه ساعت', 'desc' => 'مجموع ۵۰ ساعت مطالعه', 'unlocked' => $total >= 3000],
            ['id' => 'streak3', 'title' => 'سه روز پیاپی', 'desc' => '۳ روز پشت‌سرهم مطالعه کن', 'unlocked' => $streak >= 3],
            ['id' => 'streak7', 'title' => 'یک هفتهٔ کامل', 'desc' => '۷ روز پشت‌سرهم مطالعه کن', 'unlocked' => $streak >= 7],
            ['id' => 'streak30', 'title' => 'یک ماه آتشین', 'desc' => '۳۰ روز پشت‌سرهم مطالعه کن', 'unlocked' => $streak >= 30],
            ['id' => 'day120', 'title' => 'روز پرکار', 'desc' => 'در یک روز ۲ ساعت یا بیشتر مطالعه کن', 'unlocked' => ($best['minutes'] ?? 0) >= 120],
            ['id' => 'tasks10', 'title' => 'برنامه‌ریز', 'desc' => '۱۰ کار را انجام‌شده علامت بزن', 'unlocked' => $tasks >= 10],
            ['id' => 'tests100', 'title' => 'تست‌زن', 'desc' => '۱۰۰ تست بزن و ثبت کن', 'unlocked' => $tests >= 100],
            ['id' => 'social', 'title' => 'هم‌مسیر', 'desc' => 'عضو ۲ اتاق مطالعه شو', 'unlocked' => $rooms >= 2],
            ['id' => 'week5', 'title' => 'هفتهٔ پرکار', 'desc' => 'در ۵ روز مختلفِ این هفته مطالعه کن', 'unlocked' => $weekDays >= 5, 'weekly' => true],
            ['id' => 'goal3', 'title' => 'هدف‌گذار', 'desc' => 'در ۳ روز، هدف روزانه‌ات را کامل کن', 'unlocked' => $goalDays >= 3, 'weekly' => true],
            ['id' => 'record', 'title' => 'رکوردشکن', 'desc' => 'در یک روز ۴ ساعت یا بیشتر مطالعه کن', 'unlocked' => ($best['minutes'] ?? 0) >= 240],
        ];
    }

    /** ثبت دستی یک ورودی مطالعه (تست/تشریحی/کلاس/موبایل یا مطالعهٔ آفلاین) */
    public static function logEntry(string $userId, string $day, string $type, int $minutes, int $count = 0, string $note = ''): void
    {
        if ($minutes <= 0 && $count <= 0) { return; }
        $minutes = max(0, min(1440, $minutes));
        Database::insert('study_logs', ['user_id' => $userId, 'day' => $day, 'type' => $type, 'minutes' => $minutes, 'count' => max(0, min(1000, $count)), 'note' => mb_substr($note, 0, 120), 'session_id' => null, 'created_at' => Database::now()]);
    }
}
