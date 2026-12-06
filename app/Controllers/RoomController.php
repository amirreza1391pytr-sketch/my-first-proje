<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Database;
use App\Core\Jalali;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Models\BreakRequest;
use App\Models\Message;
use App\Models\Room;
use App\Models\RoomMember;
use App\Models\StudySession;
use App\Models\User;
use App\Services\Profanity;
use App\Services\RoomService;
use App\Services\SessionService;
use App\Services\Throttle;

/** DarsBox — سالن مطالعه: فهرست، ساخت، پیوستن، صفحهٔ اتاق (رتبه‌بندی / اتاق مطالعه / جزئیات)، گفتگو، استراحت */
final class RoomController extends Controller
{
    public function index(Request $r): Response
    {
        $u = $this->user();
        $tab = in_array($r->string('tab'), ['mine', 'all', 'join'], true) ? $r->string('tab') : 'mine';
        $mine = RoomService::cards(array_map(static fn(Room $rm): string => (string)$rm->id, RoomService::forUser((string)$u->id)));
        $all = RoomService::publicRooms((string)$u->id);
        $pending = Database::all('SELECT r.id, r.slug, r.name FROM {t:room_members} rm JOIN {t:rooms} r ON r.id = rm.room_id WHERE rm.user_id = ? AND rm.status = ?', [(string)$u->id, 'pending']);
        return Response::view('rooms/index', ['title' => 'سالن مطالعه', 'page_js' => ['assets/js/rooms.js'], 'tab' => $tab, 'mine' => $mine, 'all' => $all, 'pending' => $pending, 'online' => RoomService::onlineUsers()]);
    }

    public function createForm(Request $r): Response
    {
        return Response::view('rooms/create', ['title' => 'ایجاد اتاق جدید', 'page_js' => ['assets/js/rooms.js'], 'themes' => Room::THEMES, 'old' => Session::oldInput()]);
    }

    public function store(Request $r): Response
    {
        $u = $this->user();
        if (!Throttle::hit('rcreate:' . (string)$u->id, 30, 3600)) { return $this->fail($r, 'اتاق‌های زیادی ساخته‌ای؛ یک ساعت بعد دوباره.', '/rooms'); }
        $v = new Validator($r->post, ['name' => 'required|min:2|max:60', 'description' => 'max:200', 'theme' => 'in:' . implode(',', Room::THEMES), 'min_daily_min' => 'int|min:0|max:600', 'max_break_min' => 'int|min:1|max:120'], ['name' => 'نام اتاق', 'description' => 'توضیح', 'min_daily_min' => 'حداقل مطالعهٔ روزانه', 'max_break_min' => 'بیشینهٔ استراحت']);
        $name = clean_text($r->string('name'), 60);
        if ($name !== '' && Profanity::word($name . ' ' . $r->string('description')) !== null) { $v->errors['name'] = 'نام یا توضیح اتاق مناسب نیست.'; }
        if ($v->fails()) {
            Session::flashInput($r->post);
            return $this->fail($r, implode(' ', $v->errors()), '/rooms/create');
        }
        $count = RoomMember::count('user_id = ? AND status = ?', [(string)$u->id, 'active']);
        if ($count >= 12) { return $this->fail($r, 'حداکثر ۱۲ اتاق فعال می‌توانی داشته باشی.', '/rooms'); }
        $room = RoomService::create((string)$u->id, ['name' => $name, 'description' => clean_text($r->string('description'), 200), 'theme' => $r->string('theme') ?: 'blue', 'is_public' => $r->bool('is_public'), 'require_approval' => $r->bool('require_approval'), 'min_daily_min' => $r->int('min_daily_min', 60), 'max_break_min' => $r->int('max_break_min', 15), 'focus_mode' => $r->bool('focus_mode')]);
        Throttle::clear('rcreate:' . (string)$u->id);
        Session::flash('success', 'اتاق «' . $room->name . '» ساخته شد؛ کد آن: ' . $room->code);
        return Response::redirect(url('/rooms/' . $room->slug));
    }

    /** پیوستن با کد (از سالن مطالعه یا جست‌وجو) */
    public function joinByCode(Request $r): Response
    {
        $u = $this->user();
        $code = strtoupper(preg_replace('/\s+/', '', $r->string('code')) ?? '');
        $room = Room::findByCode($code);
        if ($room === null || $room->deleted_at !== null) { return $this->fail($r, 'اتاقی با این کد پیدا نشد.', '/rooms?tab=all'); }
        return $this->joinResult($r, RoomService::join($room, $u, true), '/rooms/' . $room->slug);
    }

    public function join(Request $r, array $p): Response
    {
        $u = $this->user();
        $room = $this->room($p['slug'] ?? '');
        if ($room === null) { return $this->fail($r, 'اتاق پیدا نشد.', '/rooms'); }
        return $this->joinResult($r, RoomService::join($room, $u), '/rooms/' . $room->slug);
    }

    private function joinResult(Request $r, array $res, string $back): Response
    {
        if (isset($res['error'])) { return $this->fail($r, $res['error'], '/rooms?tab=all'); }
        $type = $res['status'] === 'active' ? 'success' : 'info';
        if ($r->wantsJson()) { return Response::json(['ok' => true, 'status' => $res['status'], 'message' => $res['message'], 'redirect' => url($back)]); }
        Session::flash($type, $res['message']);
        return Response::redirect(url($back));
    }

    public function leave(Request $r, array $p): Response
    {
        $u = $this->user();
        $room = $this->room($p['slug'] ?? '');
        if ($room === null) { return $this->fail($r, 'اتاق پیدا نشد.', '/rooms'); }
        if ($room->isOwner((string)$u->id)) { return $this->fail($r, 'سازندهٔ اتاق نمی‌تواند آن را ترک کند؛ می‌توانی اتاق را حذف کنی.', '/rooms/' . $room->slug); }
        if (StudySession::running((string)$u->id) !== null) { SessionService::stop((string)$u->id, 'leave'); }
        RoomService::leave($room, (string)$u->id);
        return $this->done($r, 'از اتاق خارج شدی.', '/rooms');
    }

    public function memberDecide(Request $r, array $p): Response
    {
        $u = $this->user();
        $room = $this->room($p['slug'] ?? '');
        if ($room === null) { return $this->fail($r, 'اتاق پیدا نشد.', '/rooms'); }
        $action = (string)($p['action'] ?? '');
        $userId = (string)($p['user'] ?? '');
        $back = '/rooms/' . $room->slug . '?tab=details';
        if (!$room->isOwner((string)$u->id)) { return $this->fail($r, 'فقط مدیر اتاق می‌تواند.', $back); }
        if (in_array($action, ['approve', 'reject'], true)) {
            $ok = RoomService::decide($room, $userId, $action === 'approve', (string)$u->id);
            return $ok ? $this->done($r, $action === 'approve' ? 'عضویت تأیید شد.' : 'درخواست رد شد.', $back) : $this->fail($r, 'درخواستی برای تصمیم نیست.', $back);
        }
        if ($action === 'kick') {
            $ok = RoomService::kick($room, $userId, (string)$u->id);
            return $ok ? $this->done($r, 'عضو از اتاق بیرون گذاشته شد.', $back) : $this->fail($r, 'امکان این کار نیست.', $back);
        }
        if ($action === 'unban') {
            $ok = RoomService::unban($room, $userId, (string)$u->id);
            return $ok ? $this->done($r, 'مسدودیت عضو برداشته شد.', $back) : $this->fail($r, 'امکان این کار نیست.', $back);
        }
        return $this->fail($r, 'عمل نامعتبر.', $back);
    }

    public function settingsForm(Request $r, array $p): Response
    {
        $u = $this->user();
        $room = $this->room($p['slug'] ?? '');
        if ($room === null) { return $this->fail($r, 'اتاق پیدا نشد.', '/rooms'); }
        if (!$room->isOwner((string)$u->id)) { return (new ErrorController())->forbidden($r); }
        if (\App\Core\View::partialRequested() && ($r->query['panel'] ?? '') === '1') { return Response::json(['ok' => true, 'html' => \App\Core\View::partial('rooms/_settings_form', ['room' => $room, 'themes' => Room::THEMES, 'errors' => []])]); }
        return Response::view('rooms/settings', ['title' => 'تنظیمات اتاق', 'page_js' => ['assets/js/rooms.js'], 'room' => $room, 'themes' => Room::THEMES, 'old' => $room->toArray()]);
    }

    public function update(Request $r, array $p): Response
    {
        $u = $this->user();
        $room = $this->room($p['slug'] ?? '');
        if ($room === null) { return $this->fail($r, 'اتاق پیدا نشد.', '/rooms'); }
        $back = '/rooms/' . $room->slug . '/settings';
        if (!$room->isOwner((string)$u->id)) { return $this->fail($r, 'فقط مدیر اتاق.', $back); }
        $v = new Validator($r->post, ['name' => 'required|min:2|max:60', 'description' => 'max:200', 'theme' => 'in:' . implode(',', Room::THEMES), 'min_daily_min' => 'int|min:0|max:600', 'max_break_min' => 'int|min:1|max:120'], ['name' => 'نام اتاق', 'description' => 'توضیح']);
        $name = clean_text($r->string('name'), 60);
        if ($name !== '' && Profanity::word($name . ' ' . $r->string('description')) !== null) { $v->errors['name'] = 'نام یا توضیح اتاق مناسب نیست.'; }
        if ($v->fails()) { Session::flashInput($r->post); return $this->fail($r, implode(' ', $v->errors()), $back); }
        RoomService::update($room, (string)$u->id, ['name' => $name, 'description' => clean_text($r->string('description'), 200), 'theme' => $r->string('theme') ?: (string)$room->theme, 'is_public' => $r->bool('is_public'), 'require_approval' => $r->bool('require_approval'), 'min_daily_min' => $r->int('min_daily_min', 60), 'max_break_min' => $r->int('max_break_min', 15), 'focus_mode' => $r->bool('focus_mode'), 'chat_enabled' => $r->bool('chat_enabled')]);
        return $this->done($r, 'تنظیمات اتاق ذخیره شد.', '/rooms/' . $room->slug);
    }

    public function delete(Request $r, array $p): Response
    {
        $u = $this->user();
        $room = $this->room($p['slug'] ?? '');
        if ($room === null) { return $this->fail($r, 'اتاق پیدا نشد.', '/rooms'); }
        if (!$room->isOwner((string)$u->id)) { return $this->fail($r, 'فقط مدیر اتاق.', '/rooms/' . $room->slug); }
        if ($r->string('confirm') !== 'DELETE') { return $this->fail($r, 'برای حذف، عبارت DELETE را بنویس.', '/rooms/' . $room->slug . '/settings'); }
        RoomService::softDelete($room, (string)$u->id);
        return $this->done($r, 'اتاق حذف شد (داده‌ها نگه داشته شده‌اند).', '/rooms');
    }

    /** صفحهٔ اتاق: تب‌های رتبه‌بندی / اتاق مطالعه / جزئیات / تنظیمات (مدیر؛ پنل تنبل از settingsForm?panel=1) */
    public function show(Request $r, array $p): Response
    {
        $u = $this->user();
        $room = $this->room($p['slug'] ?? '');
        if ($room === null) { return (new ErrorController())->notFound($r); }
        $uid = (string)$u->id;
        $status = RoomMember::status((string)$room->id, $uid);
        $tab = in_array($r->string('tab'), ['ranking', 'study', 'details', 'settings'], true) ? $r->string('tab') : 'study';
        if ($tab === 'settings' && !$room->isOwner((string)$u->id)) { $tab = 'study'; }   // تب تنظیمات فقط برای مدیر اتاق
        $members = RoomService::members((string)$room->id);
        $running = StudySession::running($uid);
        $owner = User::find((string)$room->owner_id);
        $today = Jalali::today();
        $data = [
            'title' => (string)$room->name, 'page_js' => ['assets/js/rooms.js'], 'room' => $room, 'tab' => $tab, 'status' => $status, 'is_owner' => $room->isOwner($uid),
            'members' => $members, 'owner_name' => $owner !== null ? $owner->displayName() : '—',
            'online_members' => RoomService::onlineMembers((string)$room->id), 'studying_count' => StudySession::runningCount((string)$room->id),
            'running' => $running, 'since' => $running !== null ? $running->started_at : null, 'today' => $today,
            'ranking' => SessionService::roomRanking((string)$room->id), 'history' => SessionService::roomHistory((string)$room->id),
            'pending' => $room->isOwner($uid) ? RoomService::members((string)$room->id, 'pending') : [],
            'pending_breaks' => $room->isOwner($uid) ? BreakRequest::pendingForRoom((string)$room->id) : [],
            'banned' => $room->isOwner($uid) ? RoomService::members((string)$room->id, 'banned') : [],
            'my_break' => SessionService::activeBreak($uid),
            'chat_enabled' => (int)$room->chat_enabled === 1, 'messages' => (int)$room->chat_enabled === 1 && $status === 'active' ? Message::since((string)$room->id, max(0, Message::lastSeq((string)$room->id) - 40), 40) : [],
            'last_seq' => Message::lastSeq((string)$room->id), 'server_time' => time(),
        ];
        if (($r->query['partial'] ?? '') === 'members') { return Response::html(\App\Core\View::partial('rooms/_members', $data)); }
        return Response::view('rooms/show', $data);
    }

    /** ارسال پیام گفتگو (CSRF؛ محدودیت نرخ؛ فیلتر توهین) */
    public function chat(Request $r, array $p): Response
    {
        $u = $this->user();
        $room = $this->room($p['slug'] ?? '');
        if ($room === null || (int)$room->chat_enabled !== 1) { return Response::json(['ok' => false, 'error' => 'گفتگو در دسترس نیست.'], 404); }
        if (!RoomMember::isMember((string)$room->id, (string)$u->id)) { return Response::json(['ok' => false, 'error' => 'عضو اتاق نیستی.'], 403); }
        if (!Throttle::hit('chat:' . (string)$u->id, (int)\App\Core\Config::get('security.chat_max_per_10s', 20), 10)) { return Response::json(['ok' => false, 'error' => 'آهسته‌تر پیام بفرست.'], 429); }
        $body = clean_text((string)($r->post['body'] ?? ''), 500);
        if ($body === '') { return Response::json(['ok' => false, 'error' => 'پیام خالی است.'], 422); }
        if (Profanity::word($body) !== null) { return Response::json(['ok' => false, 'error' => 'فحش و توهین ممنوع است؛ پیام ارسال نشد.'], 422); }
        $seq = Message::post((string)$room->id, (string)$u->id, $body);
        return Response::json(['ok' => true, 'seq' => $seq, 'server_time' => time()]);
    }

    public function requestBreak(Request $r, array $p): Response
    {
        $u = $this->user();
        $room = $this->room($p['slug'] ?? '');
        if ($room === null) { return $this->fail($r, 'اتاق پیدا نشد.', '/rooms'); }
        $back = '/rooms/' . $room->slug;
        if (!RoomMember::isMember((string)$room->id, (string)$u->id)) { return $this->fail($r, 'عضو اتاق نیستی.', $back); }
        $res = SessionService::requestBreak((string)$u->id, $room, $r->int('minutes', 10));
        if (isset($res['error'])) { return $this->fail($r, $res['error'], $back); }
        return $this->done($r, 'درخواست استراحت ' . fa((int)$res['minutes']) . ' دقیقه‌ای فرستاده شد.', $back);
    }

    public function decideBreak(Request $r, array $p): Response
    {
        $u = $this->user();
        $room = $this->room($p['slug'] ?? '');
        if ($room === null) { return $this->fail($r, 'اتاق پیدا نشد.', '/rooms'); }
        $back = '/rooms/' . $room->slug . '?tab=details';
        $ok = SessionService::decideBreak((string)($p['id'] ?? ''), ($p['action'] ?? '') === 'approve', (string)$u->id, $room);
        return $ok ? $this->done($r, 'تصمیم ثبت شد.', $back) : $this->fail($r, 'این درخواست وجود ندارد یا تصمیم گرفته شده.', $back);
    }

    public function endBreak(Request $r, array $p): Response
    {
        $u = $this->user();
        SessionService::endBreak((string)$u->id);
        $back = isset($p['slug']) ? '/rooms/' . $p['slug'] : '/desk';
        return $this->done($r, 'استراحت تمام شد.', $back);
    }

    private function room(string $slug): ?Room
    {
        $room = Room::findBySlug($slug);
        return ($room === null || $room->deleted_at !== null) ? null : $room;
    }
}
