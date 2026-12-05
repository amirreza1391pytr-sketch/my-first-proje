<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Jalali;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Room;
use App\Models\RoomMember;
use App\Models\StudySession;
use App\Models\Task;
use App\Models\CalendarEvent;
use App\Services\RoomService;
use App\Services\SessionService;
use App\Services\Stats;

/** Study Nest — میز شخصی و شروع/پایان مطالعه (زمان سمت سرور) */
final class StudyController extends Controller
{
    /** میز شخصی: مطالعهٔ فردی */
    public function desk(Request $r): Response
    {
        $u = $this->user();
        $today = Jalali::today();
        $running = StudySession::running((string)$u->id);
        $goal = max(1, (int)($u->daily_goal_min ?? 180));
        return Response::view('rooms/desk', [
            'title' => 'میز شخصی', 'page_js' => ['assets/js/timer.js'],
            'running' => $running, 'since' => $running !== null ? $running->started_at : null, 'room' => null,
            'today_minutes' => SessionService::todayMinutes((string)$u->id), 'goal' => $goal,
            'today' => $today, 'today_jalali' => fa(Jalali::formatWithWeekday($today)),
            'tasks' => Task::forDay((string)$u->id, $today),
            'events' => CalendarEvent::forDay((string)$u->id, $today),
            'break_active' => SessionService::activeBreak((string)$u->id),
            'server_time' => time(),
        ]);
    }

    public function start(Request $r): Response
    {
        $u = $this->user();
        $slug = $r->string('room');
        $roomId = null; $back = '/desk';
        if ($slug !== '') {
            $room = Room::findBySlug($slug);
            if ($room === null || $room->deleted_at !== null) { return $this->fail($r, 'اتاق پیدا نشد.', '/rooms'); }
            $back = '/rooms/' . $room->slug;
            if (!RoomMember::isMember((string)$room->id, (string)$u->id)) { return $this->fail($r, 'ابتدا به اتاق بپیوند.', $back); }
            $roomId = (string)$room->id;
        }
        $s = SessionService::start((string)$u->id, $roomId, $roomId === null ? 'desk' : 'room');
        if ($r->wantsJson()) {
            return Response::json(['ok' => true, 'session' => ['id' => $s->id, 'started_at' => $s->started_at, 'room_id' => $s->room_id], 'server_time' => time()]);
        }
        Session::flash('success', 'مطالعه شروع شد؛ زمان از حالا ثبت می‌شود.');
        return Response::redirect(url($back));
    }

    public function stop(Request $r): Response
    {
        $u = $this->user();
        $slug = $r->string('room');
        $back = $slug !== '' ? '/rooms/' . $slug : '/desk';
        $s = SessionService::stop((string)$u->id);
        if ($r->wantsJson()) {
            return Response::json(['ok' => true, 'minutes' => $s !== null ? (int)$s->minutes : 0, 'today_minutes' => SessionService::todayMinutes((string)$u->id), 'server_time' => time()]);
        }
        Session::flash($s !== null ? 'success' : 'info', $s !== null ? 'جلسه ثبت شد: ' . minutes_fmt((int)$s->minutes) . ' مطالعه.' : 'جلسهٔ فعالی در جریان نبود.');
        return Response::redirect(url($back));
    }

    /** وضعیت فعلی (برای همگام‌سازی مرورگر) */
    public function state(Request $r): Response
    {
        $u = $this->user();
        $running = StudySession::running((string)$u->id);
        $brk = SessionService::activeBreak((string)$u->id);
        return Response::json([
            'ok' => true, 'server_time' => time(),
            'running' => $running === null ? null : ['id' => $running->id, 'started_at' => $running->started_at, 'room_id' => $running->room_id, 'elapsed_min' => $running->elapsedMinutes()],
            'break' => $brk === null ? null : ['id' => $brk->id, 'minutes' => (int)$brk->minutes],
            'today_minutes' => SessionService::todayMinutes((string)$u->id),
            'goal' => (int)($u->daily_goal_min ?? 180),
        ]);
    }

    /** ثبت دستی (تست/تشریحی/کلاس/موبایل/مطالعهٔ آفلاین) */
    public function logManual(Request $r): Response
    {
        $u = $this->user();
        $v = new \App\Core\Validator($r->post, ['type' => 'required|in:study,test,descriptive,class,mobile', 'minutes' => 'required|int|min:1|max:600', 'day' => 'date', 'count' => 'int|max:2000'], ['type' => 'نوع', 'minutes' => 'مدت', 'day' => 'روز', 'count' => 'تعداد']);
        if ($v->fails()) { return $this->fail($r, implode(' ', $v->errors()), '/profile'); }
        $day = $r->string('day') !== '' ? $r->string('day') : Jalali::today();
        if (Jalali::daysBetween($day, Jalali::today()) < 0) { return $this->fail($r, 'نمی‌توانی برای روز آینده ثبت کنی.', '/profile'); }
        Stats::logEntry((string)$u->id, $day, $r->string('type'), $r->int('minutes'), $r->int('count'), clean_text($r->string('note'), 120));
        return $this->done($r, 'ثبت شد.', '/profile');
    }
}
