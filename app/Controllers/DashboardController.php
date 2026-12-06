<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Jalali;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Data\Quotes;
use App\Models\CalendarEvent;
use App\Models\Notification;
use App\Models\Room;
use App\Models\StudySession;
use App\Models\Task;
use App\Services\ExamCountdown;
use App\Services\RoomService;
use App\Services\SessionService;
use App\Services\Stats;

/** تب‌های داشبورد (کامپوننت مشترک تب‌ها؛ تب فعال در رندر کامل، بقیه با اولین کلیک از سرور) */
final class DashboardController extends Controller
{
    public const TABS = ['overview' => 'نمای کلی', 'paradigm' => 'پارادایم مطالعه', 'stats' => 'آمار و عملکرد', 'reports' => 'گزارش‌های مطالعاتی', 'plan' => 'برنامهٔ روزانه', 'activity' => 'فعالیت‌های اخیر'];
    private const ICONS = ['overview' => 'home', 'paradigm' => 'chart', 'stats' => 'trend', 'reports' => 'flag', 'plan' => 'calendar', 'activity' => 'clock'];

    public function index(Request $r): Response
    {
        $u = $this->user();
        $uid = (string)$u->id;
        $today = Jalali::today();
        $tab = isset(self::TABS[$r->string('tab')]) ? $r->string('tab') : 'overview';
        $base = $this->base($u, $today);
        $data = $base + ['tab' => $tab, 'tabs' => $this->tabs($tab)];

        if ($tab !== 'overview') { $data += $this->tabData($tab, $uid, $today, $u->displayName()); }
        if (View::partialRequested() && $r->string('panel') !== '') {
            return Response::json(['ok' => true, 'html' => View::partial('dashboard/_' . $tab, $data)]);
        }
        return Response::view('dashboard/index', $data);
    }

    /** دادهٔ مشترک همهٔ تب‌ها (و تب «نمای کلی») */
    private function base(\App\Models\User $u, string $today): array
    {
        $uid = (string)$u->id;
        $myRooms = RoomService::forUser($uid);
        $running = StudySession::running($uid);
        $goal = max(1, (int)($u->daily_goal_min ?? 180));
        return [
            'title' => 'داشبورد', 'page_heading' => 'سلام ' . $u->displayName(),
            'page_js' => ['assets/js/dashboard.js'],
            'today' => $today, 'today_jalali' => fa(Jalali::formatWithWeekday($today)),
            'cards' => RoomService::cards(array_map(static fn(Room $rm): string => (string)$rm->id, $myRooms)),
            'others' => RoomService::publicRooms($uid), 'online' => RoomService::onlineUsers(),
            'top' => SessionService::topOfDay($today, 3),
            'today_minutes' => SessionService::todayMinutes($uid), 'goal' => $goal,
            'streak' => Stats::streak($uid, $today),
            'quote' => Quotes::ofDay($today),
            'exam' => ExamCountdown::forUser($u, $today),
            'running' => $running, 'running_since' => $running !== null ? $running->started_at : null,
            'unread' => Notification::unreadCount($uid),
            'personal' => RoomService::personalRoom($uid, $u->displayName()),
            'server_time' => time(),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function tabs(string $active): array
    {
        $out = [];
        foreach (self::TABS as $id => $label) {
            $out[] = ['id' => $id, 'label' => $label, 'icon' => self::ICONS[$id], 'href' => url('/dashboard' . ($id === 'overview' ? '' : '?tab=' . $id)), 'active' => $id === $active];
        }
        return $out;
    }

    /** دادهٔ مخصوص هر تب (فقط تب فعال/درخواست‌شده محاسبه می‌شود) */
    private function tabData(string $tab, string $uid, string $today, string $name): array
    {
        switch ($tab) {
            case 'paradigm':
                $report = Stats::periodReport($uid, 'this_week', $today);
                return ['report' => $report, 'total' => Stats::totalMinutes($uid), 'best' => Stats::bestDay($uid)];
            case 'stats':
                $week = Stats::weekDays($uid, $today);
                $total = Stats::totalMinutes($uid);
                $month = Jalali::period('this_month', $today);
                return [
                    'week' => $week, 'week_total' => (int)array_sum(array_column($week, 'minutes')),
                    'month_total' => Stats::periodMinutes($uid, (string)$month['from'], $today),
                    'total' => $total, 'level' => level_for($total),
                    'best' => Stats::bestDay($uid), 'best_weekday' => Stats::bestWeekDay($uid, $today),
                    'types' => Stats::byType($uid, Stats::daysRange(Jalali::addDays($today, -29), $today)),
                ];
            case 'reports':
                $week = Stats::weekDays($uid, $today);
                return [
                    'week' => $week, 'trend' => Stats::trend($uid, $today),
                    'sessions' => \App\Core\Database::all('SELECT s.*, r.name AS room_name FROM {t:study_sessions} s LEFT JOIN {t:rooms} r ON r.id = s.room_id WHERE s.user_id = ? AND s.ended_at IS NOT NULL ORDER BY s.ended_at DESC LIMIT 15', [$uid]),
                    'types' => Stats::byType($uid, Stats::daysRange(Jalali::addDays($today, -29), $today)),
                    'this_month' => Stats::periodMinutes($uid, (string)Jalali::period('this_month', $today)['from'], $today),
                    'last_month' => Stats::periodMinutes($uid, (string)Jalali::period('last_month', $today)['from'], (string)Jalali::period('last_month', $today)['to']),
                ];
            case 'plan':
                return ['tasks' => Task::forDay($uid, $today), 'events' => CalendarEvent::forDay($uid, $today), 'upcoming' => CalendarEvent::upcoming($uid, $today, 5)];
            case 'activity':
                return [
                    'notifications' => Notification::where('user_id = ?', [$uid], 'ORDER BY created_at DESC LIMIT 10'),
                    'sessions' => \App\Core\Database::all('SELECT s.*, r.name AS room_name FROM {t:study_sessions} s LEFT JOIN {t:rooms} r ON r.id = s.room_id WHERE s.user_id = ? AND s.ended_at IS NOT NULL ORDER BY s.ended_at DESC LIMIT 8', [$uid]),
                ];
        }
        return ['name' => $name];
    }
}
