<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Jalali;
use App\Core\Request;
use App\Core\Response;
use App\Services\Assistant;
use App\Services\SessionService;
use App\Services\Stats;

/**
 * Study Nest — ابزارک‌ها
 *  • /tools      → صفحهٔ «به‌زودی» (نام ابزارک‌ها روی نوارهای مایلِ ۴۵ درجه، مات و در حال رد شدن)
 *  • /tools/lab  → ابزارهای فعلی: تایمر، کرنومتر، ماشین‌حساب، برنامه‌ریز، محاسبه‌گر زمان مطالعه، هدف روزانه، دستیار هوشمند
 */
final class ToolsController extends Controller
{
    public const WIDGETS = ['timer', 'stopwatch', 'calculator', 'planner', 'studycalc', 'goal', 'assistant'];

    /** @return array<int, string> */
    public const COMING_SOON = ['هوش مصنوعی', 'موزیک مطالعه', 'پومودورو هوشمند', 'ماشین‌حساب', 'فلش‌کارت', 'نقشهٔ ذهنی', 'یادداشت سریع', 'تبدیل واحد', 'تایمر آزمون', 'خلاصه‌ساز جزوه', 'برنامه‌ریز هفتگی', 'کتاب‌خوان'];

    public function soon(Request $r): Response
    {
        return Response::view('tools/soon', ['title' => 'ابزارک‌ها', 'page_heading' => 'ابزارک‌ها', 'page_js' => [], 'widgets' => self::COMING_SOON]);
    }

    public function index(Request $r): Response
    {
        $u = $this->user();
        $w = $r->string('w');
        $widget = in_array($w, self::WIDGETS, true) ? $w : 'timer';
        $today = Jalali::today();
        return Response::view('tools/index', [
            'title' => 'ابزارها', 'page_js' => ['assets/js/tools.js', 'assets/js/timer.js'], 'widget' => $widget, 'widgets' => self::WIDGETS,
            'today' => $today, 'today_jalali' => fa(Jalali::formatWithWeekday($today)),
            'today_minutes' => SessionService::todayMinutes((string)$u->id), 'goal' => max(1, (int)($u->daily_goal_min ?? 180)),
            'running' => SessionService::running((string)$u->id), 'since' => SessionService::running((string)$u->id) !== null ? SessionService::running((string)$u->id)->started_at : null,
            'streak' => Stats::streak((string)$u->id, $today), 'server_time' => time(),
            'chips' => Assistant::chips(),
        ]);
    }

    public function ask(Request $r): Response
    {
        $u = $this->user();
        $res = Assistant::respond((string)$u->id, (int)($u->daily_goal_min ?? 180), (string)($r->post['q'] ?? ''));
        $res['unread'] = \App\Models\Notification::unreadCount((string)$u->id);
        return Response::json($res, $res['ok'] ? 200 : 422);
    }

    public function learned(Request $r): Response
    {
        $u = $this->user();
        return Response::json(['ok' => true, 'items' => Assistant::learned((string)$u->id)]);
    }

    public function forget(Request $r, array $p): Response
    {
        $u = $this->user();
        Assistant::forget((string)$u->id, (string)($p['id'] ?? ''));
        return Response::json(['ok' => true, 'items' => Assistant::learned((string)$u->id)]);
    }
}
