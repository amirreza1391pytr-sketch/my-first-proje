<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Database;
use App\Core\Jalali;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Models\CalendarEvent;
use App\Models\Task;
use App\Services\Profanity;
use App\Services\SessionService;
use App\Services\Stats;

/** Study Nest — تقویم جلالی راست‌به‌چپ: نمای ماه/روز، برنامهٔ روزانه، هدف، یادآوری، امتحان، کارها */
final class CalendarController extends Controller
{
    public function index(Request $r): Response
    {
        $u = $this->user();
        $uid = (string)$u->id;
        $today = Jalali::today();
        $day = $r->string('day');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) { $day = $today; }
        [$jy, $jm] = Jalali::toJalali($day);
        $y = $r->int('y'); $m = $r->int('m');
        if ($y >= 1300 && $y <= 1500 && $m >= 1 && $m <= 12) { $jy = $y; $jm = $m; $day = Jalali::toGregorian($jy, $jm, 1); }
        $monthStart = Jalali::toGregorian($jy, $jm, 1);
        $monthLen = Jalali::monthLength($jy, $jm);
        $monthEnd = Jalali::toGregorian($jy, $jm, $monthLen);
        // شبکهٔ ماه از شنبهٔ هفتهٔ شامل روز اول
        $gridStart = Jalali::weekOf($monthStart)['start'];
        $cells = [];
        $cursor = $gridStart;
        for ($i = 0; $i < 42; $i++) {
            $inMonth = ($cursor >= $monthStart && $cursor <= $monthEnd);
            $cells[] = ['date' => $cursor, 'in_month' => $inMonth, 'is_today' => $cursor === $today, 'jd' => Jalali::toJalali($cursor)[2]];
            $cursor = Jalali::addDays($cursor, 1);
        }
        // رویدادها/کارها/دقیقه‌های ماه در سه کوئری
        $ev = Database::all('SELECT day, id, type, title, start_time, done_at FROM {t:calendar_events} WHERE user_id = ? AND day BETWEEN ? AND ? ORDER BY start_time', [$uid, $gridStart, Jalali::addDays($gridStart, 41)]);
        $tk = Database::all('SELECT date_key AS day, COUNT(*) AS c, SUM(is_done) AS d FROM {t:tasks} WHERE user_id = ? AND date_key BETWEEN ? AND ? GROUP BY date_key', [$uid, $gridStart, Jalali::addDays($gridStart, 41)]);
        $mn = Database::all("SELECT day, COALESCE(SUM(minutes), 0) AS m FROM {t:study_logs} WHERE user_id = ? AND type = 'study' AND day BETWEEN ? AND ? GROUP BY day", [$uid, $gridStart, Jalali::addDays($gridStart, 41)]);
        $byDay = []; foreach ($ev as $e) { $byDay[$e['day']]['events'][] = $e; }
        foreach ($tk as $t) { $byDay[$t['day']]['tasks'] = (int)$t['c']; $byDay[$t['day']]['tasks_done'] = (int)$t['d']; }
        foreach ($mn as $x) { $byDay[$x['day']]['minutes'] = (int)$x['m']; }
        foreach ($cells as &$c) { $c['events'] = $byDay[$c['date']]['events'] ?? []; $c['tasks'] = $byDay[$c['date']]['tasks'] ?? 0; $c['tasks_done'] = $byDay[$c['date']]['tasks_done'] ?? 0; $c['minutes'] = $byDay[$c['date']]['minutes'] ?? 0; }
        unset($c);
        $prevM = $jm === 1 ? [$jy - 1, 12] : [$jy, $jm - 1]; $nextM = $jm === 12 ? [$jy + 1, 1] : [$jy, $jm + 1];
        $selected = $day;
        $weekDays = Stats::weekDays($uid, $today);
        return Response::view('calendar/index', [
            'title' => 'تقویم', 'page_js' => ['assets/js/calendar.js'],
            'jy' => $jy, 'jm' => $jm, 'month_name' => Jalali::MONTHS[$jm - 1] . ' ' . fa($jy), 'cells' => $cells, 'today' => $today, 'selected' => $selected,
            'selected_jalali' => fa(Jalali::formatWithWeekday($selected)),
            'prev' => ['y' => $prevM[0], 'm' => $prevM[1]], 'next' => ['y' => $nextM[0], 'm' => $nextM[1]],
            'events' => CalendarEvent::forDay($uid, $selected), 'tasks' => Task::forDay($uid, $selected),
            'upcoming' => CalendarEvent::upcoming($uid, $today, 8), 'types' => CalendarEvent::TYPES,
            'week' => $weekDays, 'goal' => max(1, (int)($u->daily_goal_min ?? 180)),
            'today_minutes' => SessionService::todayMinutes($uid), 'streak' => Stats::streak($uid, $today),
            'running' => SessionService::running($uid),
        ]);
    }

    public function storeEvent(Request $r): Response
    {
        $u = $this->user();
        $v = new Validator($r->post, ['title' => 'required|min:1|max:120', 'day' => 'required|date', 'type' => 'required|in:plan,goal,reminder,exam', 'start_time' => 'time', 'end_time' => 'time', 'subject' => 'max:60'], ['title' => 'عنوان', 'day' => 'روز', 'type' => 'نوع']);
        $title = clean_text($r->string('title'), 120);
        if ($title !== '' && Profanity::word($title) !== null) { $v->errors['title'] = 'عنوان مناسب نیست.'; }
        if ($v->fails()) { return $this->fail($r, implode(' ', $v->errors()), '/calendar'); }
        $start = $r->string('start_time'); $end = $r->string('end_time');
        if ($start !== '' && $end !== '' && $end <= $start) { return $this->fail($r, 'ساعت پایان باید بعد از شروع باشد.', '/calendar'); }
        $day = $r->string('day');
        $minutes = ($start !== '' && $end !== '') ? max(0, (int)((strtotime($end) - strtotime($start)) / 60)) : $r->int('minutes');
        Database::insert('calendar_events', ['id' => new_id('e'), 'user_id' => (string)$u->id, 'day' => $day, 'type' => $r->string('type') ?: 'plan', 'title' => $title, 'body' => clean_text($r->string('body'), 1000), 'start_time' => $start !== '' ? $start : null, 'end_time' => $end !== '' ? $end : null, 'minutes' => $minutes, 'subject' => clean_text($r->string('subject'), 60), 'done_at' => null, 'source_id' => null, 'created_at' => Database::now(), 'updated_at' => Database::now()]);
        if ($r->bool('also_task')) {
            Database::insert('tasks', ['id' => new_id('t'), 'user_id' => (string)$u->id, 'title' => $title, 'subject' => clean_text($r->string('subject'), 60) ?: 'عمومی', 'minutes' => $minutes > 0 ? $minutes : 30, 'date_key' => $day, 'is_done' => 0, 'created_at' => Database::now(), 'done_at' => null, 'room_id' => null, 'updated_at' => null]);
        }
        return $this->done($r, 'رویداد ذخیره شد.', '/calendar?day=' . $day);
    }

    public function updateEvent(Request $r, array $p): Response
    {
        $u = $this->user();
        $e = CalendarEvent::find((string)($p['id'] ?? ''));
        if ($e === null || (string)$e->user_id !== (string)$u->id) { return $this->fail($r, 'رویداد پیدا نشد.', '/calendar'); }
        $title = clean_text($r->string('title'), 120);
        if ($title === '') { return $this->fail($r, 'عنوان را بنویس.', '/calendar?day=' . $e->day); }
        if (Profanity::word($title) !== null) { return $this->fail($r, 'عنوان مناسب نیست.', '/calendar?day=' . $e->day); }
        $type = in_array($r->string('type'), array_keys(CalendarEvent::TYPES), true) ? $r->string('type') : (string)$e->type;
        $start = $r->string('start_time'); $end = $r->string('end_time');
        if ($start !== '' && $end !== '' && $end <= $start) { return $this->fail($r, 'ساعت پایان باید بعد از شروع باشد.', '/calendar?day=' . $e->day); }
        $minutes = ($start !== '' && $end !== '') ? max(0, (int)((strtotime($end) - strtotime($start)) / 60)) : $r->int('minutes', (int)$e->minutes);
        Database::update('calendar_events', ['title' => $title, 'type' => $type, 'subject' => clean_text($r->string('subject'), 60), 'body' => clean_text($r->string('body'), 1000), 'start_time' => $start !== '' ? $start : null, 'end_time' => $end !== '' ? $end : null, 'minutes' => $minutes, 'updated_at' => Database::now()], 'id = ? AND user_id = ?', [(string)$e->id, (string)$u->id]);
        return $this->done($r, 'رویداد ویرایش شد.', '/calendar?day=' . $e->day);
    }

    public function deleteEvent(Request $r, array $p): Response
    {
        $u = $this->user();
        $e = CalendarEvent::find((string)($p['id'] ?? ''));
        if ($e === null || (string)$e->user_id !== (string)$u->id) { return $this->fail($r, 'رویداد پیدا نشد.', '/calendar'); }
        Database::delete('calendar_events', 'id = ? AND user_id = ?', [(string)$e->id, (string)$u->id]);
        return $this->done($r, 'رویداد حذف شد.', '/calendar?day=' . $e->day);
    }

    public function toggleDone(Request $r, array $p): Response
    {
        $u = $this->user();
        $e = CalendarEvent::find((string)($p['id'] ?? ''));
        if ($e === null || (string)$e->user_id !== (string)$u->id) { return $this->fail($r, 'رویداد پیدا نشد.', '/calendar'); }
        $done = $e->done_at === null ? Database::now() : null;
        Database::update('calendar_events', ['done_at' => $done, 'updated_at' => Database::now()], 'id = ? AND user_id = ?', [(string)$e->id, (string)$u->id]);
        if ($r->wantsJson()) { return Response::json(['ok' => true, 'done' => $done !== null]); }
        return $this->done($r, $done !== null ? 'انجام شد.' : 'به انجام‌نشده برگشت.', '/calendar?day=' . $e->day);
    }

    public function addTask(Request $r): Response
    {
        $u = $this->user();
        $title = clean_text($r->string('title'), 120);
        $day = $r->string('day') !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $r->string('day')) ? $r->string('day') : Jalali::today();
        if ($title === '') { return $this->fail($r, 'عنوان کار را بنویس.', '/calendar?day=' . $day); }
        if (Profanity::word($title) !== null) { return $this->fail($r, 'عنوان مناسب نیست.', '/calendar?day=' . $day); }
        Database::insert('tasks', ['id' => new_id('t'), 'user_id' => (string)$u->id, 'title' => $title, 'subject' => clean_text($r->string('subject'), 60) ?: 'عمومی', 'minutes' => max(5, min(480, $r->int('minutes', 30))), 'date_key' => $day, 'is_done' => 0, 'created_at' => Database::now(), 'done_at' => null, 'room_id' => null, 'updated_at' => null]);
        return $this->done($r, 'کار اضافه شد.', '/calendar?day=' . $day);
    }

    public function toggleTask(Request $r, array $p): Response
    {
        $u = $this->user();
        $t = Task::find((string)($p['id'] ?? ''));
        if ($t === null || (string)$t->user_id !== (string)$u->id) { return $this->fail($r, 'کار پیدا نشد.', '/calendar'); }
        $done = (int)$t->is_done === 1 ? 0 : 1;
        Database::update('tasks', ['is_done' => $done, 'done_at' => $done ? Database::now() : null, 'updated_at' => Database::now()], 'id = ? AND user_id = ?', [(string)$t->id, (string)$u->id]);
        if ($r->wantsJson()) { return Response::json(['ok' => true, 'done' => $done === 1]); }
        return $this->done($r, $done ? 'کار انجام شد.' : 'تیک برداشته شد.', '/calendar?day=' . $t->date_key);
    }

    public function deleteTask(Request $r, array $p): Response
    {
        $u = $this->user();
        $t = Task::find((string)($p['id'] ?? ''));
        if ($t === null || (string)$t->user_id !== (string)$u->id) { return $this->fail($r, 'کار پیدا نشد.', '/calendar'); }
        Database::delete('tasks', 'id = ? AND user_id = ?', [(string)$t->id, (string)$u->id]);
        return $this->done($r, 'کار حذف شد.', '/calendar?day=' . $t->date_key);
    }

    /** ذخیرهٔ برنامهٔ تولیدشدهٔ برنامه‌ریز (هر مورد → یک رویداد plan) */
    public function savePlan(Request $r): Response
    {
        $u = $this->user();
        $items = $r->post['items'] ?? [];
        if (!is_array($items) || $items === []) { return $this->fail($r, 'برنامه‌ای برای ذخیره نیست.', '/tools'); }
        $n = 0;
        foreach (array_slice($items, 0, 200) as $it) {
            if (!is_array($it)) { continue; }
            $day = (string)($it['day'] ?? ''); $title = clean_text((string)($it['title'] ?? ''), 120); $start = (string)($it['start'] ?? ''); $end = (string)($it['end'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) || $title === '' || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $start) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $end) || $end <= $start) { continue; }
            if (Profanity::word($title) !== null) { continue; }
            Database::insert('calendar_events', ['id' => new_id('e'), 'user_id' => (string)$u->id, 'day' => $day, 'type' => 'plan', 'title' => $title, 'body' => clean_text((string)($it['subject'] ?? ''), 200), 'start_time' => $start, 'end_time' => $end, 'minutes' => (int)((strtotime($end) - strtotime($start)) / 60), 'subject' => clean_text((string)($it['subject'] ?? ''), 60), 'done_at' => null, 'source_id' => null, 'created_at' => Database::now(), 'updated_at' => Database::now()]);
            $n++;
        }
        return $this->done($r, fa($n) . ' مورد برنامه در تقویم ذخیره شد.', '/tools?w=planner');
    }
}
