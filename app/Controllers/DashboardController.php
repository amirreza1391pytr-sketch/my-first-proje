<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Jalali;
use App\Core\Request;
use App\Core\Response;
use App\Data\Quotes;
use App\Models\Notification;
use App\Models\Room;
use App\Models\StudySession;
use App\Services\RoomService;
use App\Services\SessionService;
use App\Services\Stats;
use App\Services\ExamCountdown;

/** Study Nest — داشبورد (خانه) */
final class DashboardController extends Controller
{
    public function index(Request $r): Response
    {
        $u = $this->user();
        $today = Jalali::today();
        $myRooms = RoomService::forUser((string)$u->id);
        $cards = RoomService::cards(array_map(static fn(Room $rm): string => (string)$rm->id, $myRooms));
        $others = RoomService::publicRooms((string)$u->id);
        $online = RoomService::onlineUsers();
        $running = StudySession::running((string)$u->id);
        $goal = max(1, (int)($u->daily_goal_min ?? 180));
        return Response::view('dashboard/index', [
            'title' => 'داشبورد', 'page_heading' => 'سلام ' . $u->displayName(),
            'page_js' => ['assets/js/dashboard.js'],
            'today' => $today, 'today_jalali' => fa(Jalali::formatWithWeekday($today)),
            'cards' => $cards, 'others' => $others, 'online' => $online,
            'top' => SessionService::topOfDay($today, 3),
            'today_minutes' => SessionService::todayMinutes((string)$u->id), 'goal' => $goal,
            'streak' => Stats::streak((string)$u->id, $today),
            'quote' => Quotes::ofDay($today),
            'exam' => ExamCountdown::forUser($u, $today),
            'running' => $running, 'running_since' => $running !== null ? $running->started_at : null,
            'unread' => Notification::unreadCount((string)$u->id),
            'personal' => RoomService::personalRoom((string)$u->id, $u->displayName()),
            'server_time' => time(),
        ]);
    }
}
