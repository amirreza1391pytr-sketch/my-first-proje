<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Jalali;
use App\Core\Request;
use App\Core\Response;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Room;
use App\Models\RoomMember;
use App\Models\StudySession;
use App\Services\RoomService;
use App\Services\SessionService;
use App\Services\Throttle;

/** DarsBox — نقطه‌های JSON (برای ajax بدون پسوند) */
final class ApiController extends Controller
{
    /** ساعت سرور (همگام‌سازی ساعت زندهٔ مرورگر) */
    public function clock(Request $r): Response
    {
        return Response::json(['ok' => true, 'server_time' => time(), 'iso' => gmdate('c'), 'tehran' => Jalali::explainUtc(gmdate('Y-m-d H:i:s'))]);
    }

    public function heartbeat(Request $r): Response
    {
        $u = $this->user();
        $roomId = null;
        $slug = $r->string('room');
        if ($slug !== '') { $room = Room::findBySlug($slug); $roomId = $room !== null ? (string)$room->id : null; }
        $hb = SessionService::heartbeat((string)$u->id, $roomId);
        $running = $hb['running'];
        return Response::json(['ok' => true, 'server_time' => time(), 'capped' => $hb['capped'], 'today_minutes' => SessionService::todayMinutes((string)$u->id),
            'running' => $running === null ? null : ['id' => $running->id, 'started_at' => $running->started_at, 'elapsed_min' => $running->elapsedMinutes()]]);
    }

    /** نظرسنجی سبک برای نوار بالا: اعلان، آنلاین‌ها، وضعیت مطالعه */
    public function poll(Request $r): Response
    {
        $u = $this->user();
        $running = StudySession::running((string)$u->id);
        return Response::json(['ok' => true, 'server_time' => time(), 'unread' => Notification::unreadCount((string)$u->id), 'online' => RoomService::onlineUsers(),
            'running' => $running === null ? null : ['id' => $running->id, 'started_at' => $running->started_at, 'elapsed_min' => $running->elapsedMinutes()],
            'latest' => array_map(static function ($n): array { return ['id' => (string)$n->id, 'title' => (string)$n->title, 'body' => (string)$n->body, 'link' => (string)($n->link ?? ''), 'created_at' => (string)$n->created_at]; }, Notification::where('user_id = ? AND read_at IS NULL', [(string)$u->id], 'ORDER BY created_at DESC LIMIT 3'))]);
    }

    /** پیام‌های جدید گفتگوی اتاق */
    public function chat(Request $r, array $p): Response
    {
        $u = $this->user();
        $room = Room::findBySlug((string)($p['slug'] ?? ''));
        if ($room === null || (int)$room->chat_enabled !== 1) { return Response::json(['ok' => false, 'error' => 'not-found'], 404); }
        if (!RoomMember::isMember((string)$room->id, (string)$u->id)) { return Response::json(['ok' => false, 'error' => 'forbidden'], 403); }
        $after = max(0, $r->int('after'));
        $msgs = Message::since((string)$room->id, $after, 60);
        $last = Message::lastSeq((string)$room->id);
        $breaks = \App\Models\BreakRequest::pendingForRoom((string)$room->id);
        return Response::json(['ok' => true, 'server_time' => time(), 'messages' => $msgs, 'last_seq' => $last, 'pending_breaks' => $breaks, 'members' => RoomService::members((string)$room->id), 'studying_count' => StudySession::runningCount((string)$room->id)]);
    }

    /** حضور و وضعیت زندهٔ اعضای اتاق */
    public function presence(Request $r, array $p): Response
    {
        $u = $this->user();
        $room = Room::findBySlug((string)($p['slug'] ?? ''));
        if ($room === null) { return Response::json(['ok' => false, 'error' => 'not-found'], 404); }
        $hb = SessionService::heartbeat((string)$u->id, (string)$room->id);
        $members = RoomService::members((string)$room->id);
        $isOwner = (string)$room->owner_id === (string)$u->id;
        return Response::json(['ok' => true, 'server_time' => time(), 'capped' => $hb['capped'],
            'members' => $members, 'members_count' => count($members), 'online' => RoomService::onlineMembers((string)$room->id), 'studying_count' => StudySession::runningCount((string)$room->id),
            'running' => $hb['running'] === null ? null : ['id' => $hb['running']->id, 'started_at' => $hb['running']->started_at, 'room_id' => $hb['running']->room_id, 'elapsed_min' => $hb['running']->elapsedMinutes()],
            'ranking' => SessionService::roomRanking((string)$room->id),
            'my_today' => SessionService::todayMinutes((string)$u->id),
            'pending_breaks' => $isOwner ? \App\Models\BreakRequest::pendingForRoom((string)$room->id) : [],
            'pending_joins' => $isOwner ? count(RoomService::members((string)$room->id, 'pending')) : 0]);
    }
}
