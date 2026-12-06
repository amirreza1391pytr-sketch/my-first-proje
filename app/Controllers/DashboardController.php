<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Jalali;
use App\Core\Request;
use App\Core\Response;
use App\Models\CalendarEvent;
use App\Models\Notification;
use App\Models\Room;
use App\Models\StudySession;
use App\Models\Task;
use App\Services\ExamCountdown;
use App\Services\RoomService;
use App\Services\SessionService;
use App\Services\Stats;

/**
 * خانه (داشبورد شخصی یکپارچه): خوشامد + تاریخ، کارت وضعیت مطالعه، هدف و پیشرفت روزانه، برنامهٔ پیش رو،
 * خلاصهٔ عملکرد، اتاق‌های من و فعالیت‌های اخیر — همه از پایگاه داده؛ بدون تب.
 * (ناوبری بدون رفرش: nav.js همین صفحه را با هدر X-DarsBox-Partial به‌صورت پاکت JSON می‌گیرد.)
 */
final class DashboardController extends Controller
{
    public function index(Request $r): Response
    {
        $u = $this->user();
        $uid = (string)$u->id;
        $today = Jalali::today();
        $myRooms = RoomService::forUser($uid);
        $personal = RoomService::personalRoom($uid, $u->displayName());   // میز شخصی (اتاق یک‌نفره) تضمین می‌شود؛ تکرار ساخته نمی‌شود
        $running = StudySession::running($uid);
        $goal = max(1, (int)($u->daily_goal_min ?? 180));
        $week = Stats::weekDays($uid, $today);
        $total = Stats::totalMinutes($uid);
        $month = Jalali::period('this_month', $today);
        $notifications = Notification::where('user_id = ?', [$uid], 'ORDER BY created_at DESC LIMIT 6');
        return Response::view('dashboard/index', [
            'title' => 'خانه', 'page_heading' => 'خانه',
            'page_js' => ['assets/js/dashboard.js'],
            'user' => $u, 'name' => $u->displayName(),
            'today' => $today, 'today_jalali' => fa(Jalali::formatWithWeekday($today)),
            'cards' => RoomService::cards(array_map(static fn(Room $rm): string => (string)$rm->id, $myRooms)), 'personal' => $personal,
            'others' => RoomService::publicRooms($uid), 'online' => RoomService::onlineUsers(),
            'top' => SessionService::topOfDay($today, 3),
            'today_minutes' => SessionService::todayMinutes($uid), 'goal' => $goal,
            'running' => $running, 'running_since' => $running !== null ? $running->started_at : null,
            // عملکرد
            'streak' => Stats::streak($uid, $today), 'total' => $total, 'level' => level_for($total),
            'week' => $week, 'week_total' => (int)array_sum(array_column($week, 'minutes')),
            'month_total' => Stats::periodMinutes($uid, (string)$month['from'], $today),
            'best' => Stats::bestDay($uid), 'trend' => Stats::trend($uid, $today),
            // برنامهٔ پیش رو
            'tasks' => Task::forDay($uid, $today), 'events' => CalendarEvent::forDay($uid, $today), 'upcoming' => CalendarEvent::upcoming($uid, $today, 5),
            'exam' => ExamCountdown::forUser($u, $today),
            // فعالیت‌های اخیر
            'notifications' => array_map(static fn(Notification $n): array => $n->toArray(), $notifications),
            'sessions' => \App\Core\Database::all('SELECT s.*, r.name AS room_name FROM {t:study_sessions} s LEFT JOIN {t:rooms} r ON r.id = s.room_id WHERE s.user_id = ? AND s.ended_at IS NOT NULL ORDER BY s.ended_at DESC LIMIT 5', [$uid]),
            'unread' => Notification::unreadCount($uid),
            'quote' => \App\Data\Quotes::ofDay($today),
            'server_time' => time(),
        ]);
    }
}
