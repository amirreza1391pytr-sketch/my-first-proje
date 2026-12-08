<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Data\Quotes;

/**
 * DarsBox — لندینگ (صفحهٔ اصلی مهمان‌ها): هیرو با انیمیشن‌های Line Rise / Text Reveal / Word Rotate،
 * آمار واقعی از پایگاه داده (بدون عدد ساختگی؛ اگر داده‌ای نباشد نمایش داده نمی‌شود)، امکانات، CTA.
 * هیرو بر پایهٔ الگوی hero-app: تیتر، توضیح، CTAها، کارت‌های دانلود اندروید/ویندوز (مسیرها از config/app.php) و پیش‌نمایش قاب گوشی.
 */
final class LandingController extends Controller
{
    public function index(Request $r): Response
    {
        $stats = self::stats();
        return Response::view('landing/index', [
            'title' => brand('fa') . ' — ' . (string)Config::get('app.tagline', ''),
            'page_js' => ['assets/js/landing.js'],
            'stats' => $stats,
            'quote' => Quotes::ofDay(),
            'version' => (string)Config::get('app.version', ''),
            'downloads' => (array)Config::get('app.downloads', []),
        ], 'layouts/landing');
    }

    /**
     * آمار واقعی سایت (فقط کاربران واقعی، بدون نمونه‌ها). null = داده‌ای نیست (لندینگ بخش آمار را نشان نمی‌دهد).
     * @return array{users:int, hours:int, rooms:int, sessions:int, tests:int}|null
     */
    public static function stats(): ?array
    {
        try {
            $users = (int)Database::val('SELECT COUNT(*) FROM {t:users} WHERE is_sample = 0');
            if ($users <= 0) { return null; }
            $minutes = (int)Database::val("SELECT COALESCE(SUM(minutes), 0) FROM {t:study_logs} WHERE type = 'study'");
            $sessions = (int)Database::val('SELECT COUNT(*) FROM {t:study_sessions} WHERE ended_at IS NOT NULL');
            $rooms = (int)Database::val("SELECT COUNT(*) FROM {t:rooms} WHERE deleted_at IS NULL AND slug NOT LIKE 'me-%'");
            $tests = (int)Database::val("SELECT COALESCE(SUM(count), 0) FROM {t:study_logs} WHERE type = 'test'");
            return ['users' => $users, 'hours' => intdiv($minutes, 60), 'minutes' => $minutes, 'rooms' => $rooms, 'sessions' => $sessions, 'tests' => $tests];
        } catch (\Throwable $e) {
            return null;   // دیتابیس آماده نیست (قبل از نصب) → لندینگ بدون آمار
        }
    }
}
