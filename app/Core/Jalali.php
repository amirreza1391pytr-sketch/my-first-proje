<?php
declare(strict_types=1);
namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Study Nest — تاریخ شمسی (الگوریتم jalaali؛ تبدیل دقیق میلادی↔جلالی) + قالب‌بندی
 * ایندکس روز هفته: ۰ = شنبه … ۶ = جمعه
 */
final class Jalali
{
    public const MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    public const WEEKDAYS = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];
    public const WEEKDAYS_SHORT = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];
    public const TZ = 'Asia/Tehran';

    private const BREAKS = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];

    private static function div(int $a, int $b): int { return $b === 0 ? 0 : intdiv($a, $b); }
    private static function mod(int $a, int $b): int { return $a - self::div($a, $b) * $b; }

    /** @return array{leap: int, gy: int, march: int} */
    public static function jalCal(int $jy): array
    {
        $bl = count(self::BREAKS);
        $gy = $jy + 621;
        $leapJ = -14;
        $jp = self::BREAKS[0];
        $jump = 0;
        for ($i = 1; $i < $bl; $i++) {
            $jm = self::BREAKS[$i];
            $jump = $jm - $jp;
            if ($jy < $jm) { break; }
            $leapJ = $leapJ + self::div($jump, 33) * 8 + self::div(self::mod($jump, 33), 4);
            $jp = $jm;
        }
        $n = $jy - $jp;
        $leapJ = $leapJ + self::div($n, 33) * 8 + self::div(self::mod($n, 33) + 3, 4);
        if (self::mod($jump, 33) === 4 && $jump - $n === 4) { $leapJ += 1; }
        $leapG = self::div($gy, 4) - self::div((self::div($gy, 100) + 1) * 3, 4) - 150;
        $march = 20 + $leapJ - $leapG;
        if ($jump - $n < 6) { $n = $n - $jump + self::div($jump + 4, 33) * 33; }
        $leap = self::mod(self::mod($n + 1, 33) - 1, 4);
        if ($leap === -1) { $leap = 4; }
        return ['leap' => $leap, 'gy' => $gy, 'march' => $march];
    }

    public static function isLeap(int $jy): bool { return self::jalCal($jy)['leap'] === 0; }

    /** طول ماه جلالی */
    public static function monthLength(int $jy, int $jm): int
    {
        if ($jm <= 6) { return 31; }
        if ($jm <= 11) { return 30; }
        return self::isLeap($jy) ? 30 : 29;
    }

    public static function g2d(int $gy, int $gm, int $gd): int
    {
        $d = self::div(($gy + self::div($gm - 8, 6) + 100100) * 1461, 4) + self::div(153 * self::mod($gm + 9, 12) + 2, 5) + $gd - 34840408;
        return $d - self::div(self::div($gy + 100100 + self::div($gm - 8, 6), 100) * 3, 4) + 752;
    }

    /** @return array{gy: int, gm: int, gd: int} */
    public static function d2g(int $jdn): array
    {
        $j = 4 * $jdn + 139361631;
        $j = $j + self::div(self::div(4 * $jdn + 183187720, 146097) * 3, 4) * 4 - 3908;
        $i = self::div(self::mod($j, 1461), 4) * 5 + 308;
        $gd = self::div(self::mod($i, 153), 5) + 1;
        $gm = self::mod(self::div($i, 153), 12) + 1;
        $gy = self::div($j, 1461) - 100100 + self::div(8 - $gm, 6);
        return ['gy' => $gy, 'gm' => $gm, 'gd' => $gd];
    }

    public static function j2d(int $jy, int $jm, int $jd): int
    {
        $r = self::jalCal($jy);
        return self::g2d($r['gy'], 3, $r['march']) + ($jm - 1) * 31 - self::div($jm, 7) * ($jm - 7) + $jd - 1;
    }

    /** @return array{0: int, 1: int, 2: int}  [jy, jm, jd] */
    public static function d2j(int $jdn): array
    {
        $gy = self::d2g($jdn)['gy'];
        $jy = $gy - 621;
        $r = self::jalCal($jy);
        $jdn1f = self::g2d($gy, 3, $r['march']);
        $k = $jdn - $jdn1f;
        if ($k >= 0) {
            if ($k <= 185) { return [$jy, 1 + self::div($k, 31), self::mod($k, 31) + 1]; }
            $k -= 186;
        } else {
            $jy -= 1;
            $k += 179;
            if ($r['leap'] === 1) { $k += 1; }
        }
        return [$jy, 7 + self::div($k, 30), self::mod($k, 30) + 1];
    }

    /** 'Y-m-d' (میلادی) → [jy, jm, jd] */
    public static function toJalali(string $gregorian): array
    {
        [$y, $m, $d] = array_map('intval', explode('-', $gregorian));
        return self::d2j(self::g2d($y, $m, $d));
    }

    /** [jy, jm, jd] → 'Y-m-d' (میلادی) */
    public static function toGregorian(int $jy, int $jm, int $jd): string
    {
        $g = self::d2g(self::j2d($jy, $jm, $jd));
        return sprintf('%04d-%02d-%02d', $g['gy'], $g['gm'], $g['gd']);
    }

    /** 'Y-m-d' → '1405/09/13' */
    public static function format(string $gregorian, string $sep = '/'): string
    {
        if ($gregorian === '' || $gregorian === null) { return ''; }
        [$jy, $jm, $jd] = self::toJalali(substr((string)$gregorian, 0, 10));
        return sprintf('%04d%s%02d%s%02d', $jy, $sep, $jm, $sep, $jd);
    }

    /** 'Y-m-d' → '۱۳ آبان ۱۴۰۵' */
    public static function formatLong(string $gregorian): string
    {
        [$jy, $jm, $jd] = self::toJalali(substr((string)$gregorian, 0, 10));
        return $jd . ' ' . self::MONTHS[$jm - 1] . ' ' . $jy;
    }

    /** 'Y-m-d' → 'دوشنبه ۱۳ آبان' */
    public static function formatWithWeekday(string $gregorian): string
    {
        return self::WEEKDAYS[self::weekdayIndex($gregorian)] . '، ' . self::formatLong($gregorian);
    }

    /** ۰ = شنبه … ۶ = جمعه */
    public static function weekdayIndex(string $gregorian): int
    {
        $ts = strtotime(substr((string)$gregorian, 0, 10) . ' 12:00:00');
        return $ts === false ? 0 : ((int)date('N', $ts) + 1) % 7;
    }

    /** امروز به وقت ایران (Y-m-d میلادی) */
    public static function today(?int $ts = null): string
    {
        return self::tehranDate($ts ?? time());
    }

    /** شروع روزِ (Y-m-d میلادی) به وقت ایران، به‌صورت timestamp UTC */
    public static function dayStartUtc(string $gregorian): int
    {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $gregorian, new DateTimeZone(self::TZ));
        return $dt === false ? 0 : $dt->getTimestamp();
    }

    /** افزودن/کم کردن روز: 'Y-m-d' → 'Y-m-d' */
    public static function addDays(string $gregorian, int $days): string
    {
        return gmdate('Y-m-d', strtotime($gregorian . ' 12:00:00') + $days * 86400);
    }

    /** تاریخِ تهرانِ یک timestamp → 'Y-m-d' */
    public static function tehranDate(int $ts): string
    {
        $dt = (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone(self::TZ));
        return $dt->format('Y-m-d');
    }

    /** 'Y-m-d H:i:s' (UTC در دیتابیس) → ['date' => 'Y-m-d' تهران, 'time' => 'H:i' تهران, 'ts' => int, 'j' => [jy,jm,jd], 'weekday' => int] */
    public static function explainUtc(?string $utc): array
    {
        $ts = $utc === null || $utc === '' ? time() : strtotime($utc . ' UTC');
        if ($ts === false) { $ts = time(); }
        $dt = (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone(self::TZ));
        $date = $dt->format('Y-m-d');
        return ['date' => $date, 'time' => $dt->format('H:i'), 'ts' => $ts, 'j' => self::toJalali($date), 'weekday' => self::weekdayIndex($date), 'datetime' => $dt->format('Y-m-d H:i:s')];
    }

    /** روزِ هفته (شنبه‌محور) شامل یک تاریخ: ['start' => 'Y-m-d', 'days' => 7 تای 'Y-m-d' از شنبه] */
    public static function weekOf(string $gregorian): array
    {
        $w = self::weekdayIndex($gregorian);
        $start = self::addDays($gregorian, -$w);
        $days = [];
        for ($i = 0; $i < 7; $i++) { $days[] = self::addDays($start, $i); }
        return ['start' => $start, 'days' => $days];
    }

    /** بازهٔ «این هفته / هفته قبل / این ماه / ماه قبل» (میلادی Y-m-d، شامل روز جاری) */
    public static function period(string $range, ?string $today = null): array
    {
        $today = $today ?? self::today();
        [$jy, $jm] = self::toJalali($today);
        switch ($range) {
            case 'last_week':
                $w = self::weekOf(self::addDays($today, -7));
                return ['from' => $w['start'], 'to' => self::addDays($w['start'], 6), 'label' => 'هفته قبل'];
            case 'this_month':
                return ['from' => self::toGregorian($jy, $jm, 1), 'to' => self::toGregorian($jy, $jm, self::monthLength($jy, $jm)), 'label' => self::MONTHS[$jm - 1] . ' ' . $jy];
            case 'last_month':
                $pm = $jm === 1 ? 12 : $jm - 1; $py = $jm === 1 ? $jy - 1 : $jy;
                return ['from' => self::toGregorian($py, $pm, 1), 'to' => self::toGregorian($py, $pm, self::monthLength($py, $pm)), 'label' => self::MONTHS[$pm - 1] . ' ' . $py];
            case 'this_week':
            default:
                $w = self::weekOf($today);
                return ['from' => $w['start'], 'to' => self::addDays($w['start'], 6), 'label' => 'این هفته'];
        }
    }

    /** تعداد روزهای میان دو تاریخ Y-m-d */
    public static function daysBetween(string $a, string $b): int
    {
        return (int)round((strtotime($b . ' 12:00:00') - strtotime($a . ' 12:00:00')) / 86400);
    }
}
