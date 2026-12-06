<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Core\Jalali;
use App\Models\BreakRequest;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Room;
use App\Models\StudyLog;
use App\Models\StudySession;

/**
 * DarsBox — جلسه‌های مطالعه با زمان سروری: شروع/پایان/ضربان، سقف ۱۸۰ دقیقه، ثبت لاگ، استراحت
 */
final class SessionService
{
    /** حداقل فاصلهٔ نوشتن حضور (ثانیه) — نظرسنجیِ ۱ ثانیه‌ای اتاق بیشتر از این روی دیتابیس نمی‌نویسد */
    public const PRESENCE_WRITE_EVERY = 8;

    /** شروع مطالعه (اگر جلسهٔ در حال اجرا دارد، همان را برمی‌گرداند) */
    public static function start(string $userId, ?string $roomId, string $source = 'desk'): StudySession
    {
        return Database::tx(static function () use ($userId, $roomId, $source): StudySession {
            $running = StudySession::running($userId);
            if ($running !== null) {
                if ($roomId !== null && $running->room_id !== $roomId) {
                    self::close($running, 'switch');
                } else {
                    self::heartbeat($userId);
                    return $running;
                }
            }
            $roomSessionId = null;
            if ($roomId !== null) {
                $rs = Database::one('SELECT id FROM {t:room_sessions} WHERE room_id = ? AND ended_at IS NULL ORDER BY started_at DESC', [$roomId]);
                if ($rs === null) {
                    $roomSessionId = new_id('rs');
                    Database::insert('room_sessions', ['id' => $roomSessionId, 'room_id' => $roomId, 'started_by' => $userId, 'started_at' => Database::now()]);
                } else {
                    $roomSessionId = (string)$rs['id'];
                }
            }
            $id = new_id('s');
            Database::insert('study_sessions', ['id' => $id, 'user_id' => $userId, 'room_id' => $roomId, 'room_session_id' => $roomSessionId, 'source' => $source, 'started_at' => Database::now(), 'ended_at' => null, 'minutes' => 0, 'date_key' => Jalali::today(), 'created_at' => Database::now()]);
            RoomService::touchPresence($userId, $roomId, true);
            return StudySession::find($id) ?? new StudySession(['id' => $id]);
        });
    }

    /** پایان مطالعه؛ دقیقه‌های واقعی (حداقل ۱ اگر بیش از ۳۰ ثانیه) ثبت می‌شود */
    public static function stop(string $userId, string $reason = 'user'): ?StudySession
    {
        return Database::tx(static function () use ($userId, $reason): ?StudySession {
            $s = StudySession::running($userId);
            if ($s === null) { return null; }
            self::close($s, $reason);
            RoomService::touchPresence($userId, null, false);
            return StudySession::find($s->id);
        });
    }

    /** @param StudySession|\App\Models\StudySession $s */
    private static function close($s, string $reason): void
    {
        $start = strtotime((string)$s->started_at . ' UTC');
        if ($start === false) { $start = time(); }
        $end = ($reason === 'cap') ? $start + StudySession::MAX_MINUTES * 60 : time();
        $minutes = (int)floor(($end - $start) / 60);
        if ($minutes < 1 && ($end - $start) >= 30) { $minutes = 1; }
        $minutes = max(0, min(StudySession::MAX_MINUTES, $minutes));
        $endedAt = gmdate('Y-m-d H:i:s', $end);
        Database::update('study_sessions', ['ended_at' => $endedAt, 'minutes' => $minutes], 'id = ?', [$s->id]);
        // اگر از قبل برای این جلسه لاگ وجود دارد (مثلاً مهاجرت v1 یا اجرای قبلی نیمه‌کاره)، دوباره ننویس (کلید یکتای session_id → 1062)
        $hasLog = Database::one('SELECT id FROM {t:study_logs} WHERE session_id = ?', [$s->id]) !== null;
        if (!$hasLog && ($minutes > 0 || $reason !== 'cap')) {
            Database::run('INSERT INTO {t:study_logs} (user_id, day, type, minutes, count, note, session_id, created_at) VALUES (?, ?, ?, ?, 0, ?, ?, ?)',
                [$s->user_id, $s->date_key ?: Jalali::today(), 'study', $minutes, $reason === 'cap' ? 'سقف ۱۸۰ دقیقه' : '', $s->id, $endedAt]);
        }
        // اگر در اتاق کسی دیگر در حال مطالعه نیست، دورهٔ گروهی بسته می‌شود
        if ($s->room_id !== null && $s->room_session_id !== null) {
            $n = (int)Database::val('SELECT COUNT(*) FROM {t:study_sessions} WHERE room_session_id = ? AND ended_at IS NULL', [$s->room_session_id]);
            if ($n === 0) { Database::update('room_sessions', ['ended_at' => $endedAt], 'id = ?', [$s->room_session_id]); }
        }
    }

    /** ضربان: حضور + بستن خودکار جلسه‌های بیش از ۱۸۰ دقیقه */
    public static function heartbeat(string $userId, ?string $roomId = null): array
    {
        $running = StudySession::running($userId);
        $capped = false;
        if ($running !== null) {
            $start = strtotime((string)$running->started_at . ' UTC');
            if ($start !== false && time() - $start >= StudySession::MAX_MINUTES * 60) { self::close($running, 'cap'); $running = null; $capped = true; }
        }
        // ضربانِ هر ثانیه (نظرسنجی حضور اتاق) نباید هر بار بنویسد: اگر «آخرین دیدار» تازه است، فقط سقف را بررسی کردیم
        $last = (string)Database::val('SELECT last_seen_at FROM {t:users} WHERE id = ?', [$userId]);
        $seenTs = $last !== '' ? strtotime($last . ' UTC') : 0;
        if ($seenTs === false || time() - $seenTs >= self::PRESENCE_WRITE_EVERY) {
            RoomService::touchPresence($userId, $roomId ?? ($running->room_id ?? null), $running !== null);
        }
        return ['running' => $running, 'capped' => $capped];
    }

    public static function running(string $userId): ?StudySession { return StudySession::running($userId); }

    /** دقیقه‌های مطالعهٔ امروز (جلسه‌های بسته‌شده + جلسهٔ در حال اجرا) */
    public static function todayMinutes(string $userId): int
    {
        $today = Jalali::today();
        $closed = (int)Database::val("SELECT COALESCE(SUM(minutes), 0) FROM {t:study_logs} WHERE user_id = ? AND day = ? AND type = 'study'", [$userId, $today]);
        $running = StudySession::running($userId);
        return $closed + ($running !== null ? $running->elapsedMinutes() : 0);
    }

    /** رتبه‌بندی امروزِ اعضای یک اتاق (شامل جلسهٔ زنده) */
    public static function roomRanking(string $roomId, int $limit = 50): array
    {
        $rows = RoomService::members($roomId);
        foreach ($rows as &$r) {
            $running = StudySession::running((string)$r['id']);
            $r['today_minutes'] = (int)$r['today_minutes'] + ($running !== null ? $running->elapsedMinutes() : 0);
        }
        unset($r);
        usort($rows, static function (array $a, array $b): int { return ((int)$b['today_minutes'] <=> (int)$a['today_minutes']) ?: strcmp((string)$a['display_name'], (string)$b['display_name']); });
        return array_slice($rows, 0, $limit);
    }

    /** سه نفر برتر روز (برای داشبورد و اعلان نیمه‌شب) */
    public static function topOfDay(string $day, int $limit = 3): array
    {
        return Database::all("SELECT l.user_id, u.name, u.username, u.avatar_path, SUM(l.minutes) AS minutes FROM {t:study_logs} l JOIN {t:users} u ON u.id = l.user_id WHERE l.day = ? AND l.type = 'study' GROUP BY l.user_id, u.name, u.username, u.avatar_path HAVING minutes > 0 ORDER BY minutes DESC, u.name ASC LIMIT $limit", [$day]);
    }

    /** تاریخچهٔ جلسه‌های اتاق (دوره‌های گروهی) */
    public static function roomHistory(string $roomId, int $limit = 20): array
    {
        return Database::all('SELECT rs.*, u.name AS started_by_name,
                (SELECT COUNT(*) FROM {t:study_sessions} s WHERE s.room_session_id = rs.id) AS sessions_count,
                (SELECT COALESCE(SUM(s.minutes), 0) FROM {t:study_sessions} s WHERE s.room_session_id = rs.id AND s.ended_at IS NOT NULL) AS total_minutes
            FROM {t:room_sessions} rs LEFT JOIN {t:users} u ON u.id = rs.started_by WHERE rs.room_id = ? ORDER BY rs.started_at DESC LIMIT ' . $limit, [$roomId]);
    }

    // ---------------------------------------------------------------- استراحت
    public static function requestBreak(string $userId, Room $room, int $minutes): array
    {
        if (BreakRequest::activeForUser($userId) !== null) { return ['error' => 'الان در استراحتی.']; }
        $pending = Database::one('SELECT id FROM {t:break_requests} WHERE user_id = ? AND status = ?', [$userId, 'pending']);
        if ($pending !== null) { return ['error' => 'درخواست استراحت تو در انتظار پاسخ است.']; }
        $minutes = max(1, min((int)$room->max_break_min, $minutes));
        BreakRequest::create_($room->id, $userId, $minutes);
        Message::post($room->id, $userId, 'درخواست استراحت ' . $minutes . ' دقیقه‌ای داد.', true);
        if ($room->owner_id !== $userId) { Notification::notify($room->owner_id, 'break', 'درخواست استراحت', 'یک عضو درخواست استراحت ' . $minutes . ' دقیقه‌ای دارد.', '/rooms/' . $room->slug); }
        return ['ok' => true, 'minutes' => $minutes];
    }

    public static function decideBreak(string $requestId, bool $approve, string $actorId, Room $room): bool
    {
        $b = BreakRequest::find($requestId);
        if ($b === null || $b->status !== 'pending' || !$room->isOwner($actorId) || $b->group_id !== $room->id) { return false; }
        Database::update('break_requests', ['status' => $approve ? 'approved' : 'rejected', 'decided_at' => Database::now(), 'decided_by' => $actorId], 'id = ?', [$requestId]);
        $u = \App\Models\User::find((string)$b->user_id);
        $name = $u !== null ? $u->displayName() : 'عضو';
        if ($approve) {
            Message::post($room->id, $b->user_id, 'استراحت ' . $name . ' (' . $b->minutes . ' دقیقه) تأیید شد.', true);
            Notification::notify((string)$b->user_id, 'break', 'استراحت تأیید شد', 'استراحت ' . $b->minutes . ' دقیقه‌ای تو تأیید شد.', '/rooms/' . $room->slug);
            // جلسهٔ مطالعه در زمان استراحت متوقف می‌شود (زمان استراحت حساب نمی‌شود)
            self::stop((string)$b->user_id, 'break');
        } else {
            Notification::notify((string)$b->user_id, 'break', 'استراحت رد شد', 'مدیر اتاق درخواست استراحت تو را تأیید نکرد.', '/rooms/' . $room->slug);
        }
        return true;
    }

    public static function endBreak(string $userId): void
    {
        Database::update('break_requests', ['ended_at' => Database::now()], 'user_id = ? AND status = ? AND ended_at IS NULL', [$userId, 'approved']);
    }

    public static function activeBreak(string $userId): ?BreakRequest { return BreakRequest::activeForUser($userId); }
}
