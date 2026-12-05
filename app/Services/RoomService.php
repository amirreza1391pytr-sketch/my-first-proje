<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Room;
use App\Models\RoomMember;
use App\Models\User;

/**
 * Study Nest — منطق اتاق‌های مطالعه: ساخت/پیوستن/ترک/تأیید/حذف نرم، اعضا، حضور، جست‌وجو
 */
final class RoomService
{
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // بدون حروف/اعداد مبهم

    public static function makeCode(): string
    {
        do {
            $code = 'SN-';
            for ($i = 0; $i < 5; $i++) { $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)]; }
        } while (Room::findByCode($code) !== null);
        return $code;
    }

    private static function uniqueSlug(string $name, string $id): string
    {
        $base = slugify($name);
        if ($base === '') { $base = 'room'; }
        $slug = $base; $i = 2;
        while (Room::findBySlug($slug) !== null) {
            $slug = $base . '-' . substr($id, -4) . ($i > 2 ? '-' . $i : '');
            $i++;
        }
        return $slug;
    }

    /** ساخت اتاق؛ سازنده عضو فعال می‌شود */
    public static function create(string $ownerId, array $data): Room
    {
        $id = new_id('r');
        return Database::tx(static function () use ($ownerId, $data, $id): Room {
            Database::insert('rooms', [
                'id' => $id, 'slug' => isset($data['slug']) ? self::uniqueSlug((string)$data['slug'], $id) : self::uniqueSlug((string)$data['name'], $id), 'code' => self::makeCode(), 'name' => mb_substr(trim((string)$data['name']), 0, 80),
                'description' => mb_substr(trim((string)($data['description'] ?? '')), 0, 255), 'theme' => (string)($data['theme'] ?? 'blue'),
                'owner_id' => $ownerId, 'is_public' => (int)!empty($data['is_public']), 'require_approval' => (int)!empty($data['require_approval']),
                'min_daily_min' => max(0, min(600, (int)($data['min_daily_min'] ?? 60))), 'max_break_min' => max(1, min(120, (int)($data['max_break_min'] ?? 15))),
                'focus_mode' => (int)!empty($data['focus_mode']), 'chat_enabled' => 1, 'created_at' => Database::now(),
            ]);
            Database::insert('room_members', ['room_id' => $id, 'user_id' => $ownerId, 'status' => 'active', 'joined_at' => Database::now(), 'decided_at' => Database::now()]);
            Message::post($id, null, 'اتاق «' . $data['name'] . '» ساخته شد.', true);
            return Room::find($id) ?? new Room(['id' => $id]);
        });
    }

    /** اتاق شخصی (مطالعهٔ فردی): هر کاربر یکی دارد؛ خصوصی و بدون تأیید */
    public static function personalRoom(string $userId, string $displayName): Room
    {
        $room = Room::first('owner_id = ? AND is_public = 0 AND slug LIKE ?', [$userId, 'me-%']);
        if ($room !== null) { return $room; }
        return self::create($userId, ['name' => 'میز شخصی ' . $displayName, 'slug' => 'me-' . substr(preg_replace('/[^a-z0-9]/', '', strtolower($userId)) ?? 'me', -10), 'description' => 'اتاق خصوصی شما برای مطالعهٔ فردی', 'theme' => 'violet', 'is_public' => 0, 'require_approval' => 0, 'min_daily_min' => 0]);
    }

    /** پیوستن: نتیجه = ['status' => 'active'|'pending', 'message' => …] یا ['error' => …] */
    public static function join(Room $room, User $user, bool $byCode = false): array
    {
        $status = RoomMember::status($room->id, $user->id);
        if ($status === 'active') { return ['status' => 'active', 'message' => 'قبلاً عضو هستی.']; }
        if ($status === 'banned') { return ['error' => 'دسترسی تو به این اتاق بسته شده است.']; }
        if (!$room->is_public && !$byCode && $status !== 'pending') { return ['error' => 'این اتاق خصوصی است؛ با کد اتاق بپیوند.']; }
        $needApproval = (int)$room->require_approval === 1 && $room->owner_id !== $user->id;
        if ($status === 'pending' && $needApproval) { return ['status' => 'pending', 'message' => 'درخواست تو در انتظار تأیید مدیر اتاق است.']; }
        $new = $needApproval ? 'pending' : 'active';
        if ($status === 'pending') { Database::delete('room_members', 'room_id = ? AND user_id = ?', [$room->id, $user->id]); }
        Database::insert('room_members', ['room_id' => $room->id, 'user_id' => $user->id, 'status' => $new, 'joined_at' => Database::now(), 'decided_at' => $new === 'active' ? Database::now() : null]);
        if ($new === 'active') {
            Message::post($room->id, $user->id, $user->displayName() . ' به اتاق پیوست.', true);
            if ($room->owner_id !== $user->id) { Notification::notify($room->owner_id, 'room', 'عضو جدید', $user->displayName() . ' به اتاق «' . $room->name . '» پیوست.', '/rooms/' . $room->slug); }
            return ['status' => 'active', 'message' => 'به اتاق پیوستی.'];
        }
        Notification::notify($room->owner_id, 'room', 'درخواست پیوستن', $user->displayName() . ' می‌خواهد به اتاق «' . $room->name . '» بپیوندد.', '/rooms/' . $room->slug . '?tab=details');
        return ['status' => 'pending', 'message' => 'درخواست تو برای مدیر اتاق فرستاده شد.'];
    }

    public static function leave(Room $room, string $userId): void
    {
        if ($room->isOwner($userId)) { return; }   // سازنده با حذف اتاق خارج می‌شود
        Database::delete('room_members', 'room_id = ? AND user_id = ?', [$room->id, $userId]);
        $u = User::find($userId);
        if ($u !== null) { Message::post($room->id, $userId, $u->displayName() . ' اتاق را ترک کرد.', true); }
    }

    public static function decide(Room $room, string $userId, bool $approve, string $actorId): bool
    {
        if (!$room->isOwner($actorId) || RoomMember::status($room->id, $userId) !== 'pending') { return false; }
        Database::tx(static function () use ($room, $userId, $approve): void {
            if ($approve) {
                Database::update('room_members', ['status' => 'active', 'decided_at' => Database::now()], 'room_id = ? AND user_id = ?', [$room->id, $userId]);
                $u = User::find($userId);
                Message::post($room->id, $userId, ($u !== null ? $u->displayName() : 'کاربر') . ' به اتاق پیوست.', true);
                Notification::notify($userId, 'room', 'درخواست تأیید شد', 'مدیر اتاق «' . $room->name . '» درخواست تو را تأیید کرد.', '/rooms/' . $room->slug);
            } else {
                Database::delete('room_members', 'room_id = ? AND user_id = ?', [$room->id, $userId]);
                Notification::notify($userId, 'room', 'درخواست رد شد', 'مدیر اتاق «' . $room->name . '» درخواست تو را تأیید نکرد.', '/rooms');
            }
        });
        return true;
    }

    public static function kick(Room $room, string $userId, string $actorId): bool
    {
        if (!$room->isOwner($actorId) || $room->isOwner($userId)) { return false; }
        Database::update('room_members', ['status' => 'banned', 'decided_at' => Database::now()], 'room_id = ? AND user_id = ?', [$room->id, $userId]);
        Notification::notify($userId, 'room', 'خروج از اتاق', 'مدیر اتاق «' . $room->name . '» تو را از اتاق بیرون گذاشت.', '/rooms');
        return true;
    }

    /** رفع مسدودی عضو (فقط مدیر اتاق) */
    public static function unban(Room $room, string $userId, string $actorId): bool
    {
        if (!$room->isOwner($actorId) || RoomMember::status($room->id, $userId) !== 'banned') { return false; }
        Database::update('room_members', ['status' => 'active', 'decided_at' => Database::now()], 'room_id = ? AND user_id = ?', [$room->id, $userId]);
        Notification::notify($userId, 'room', 'مسدودیت برداشته شد', 'مدیر اتاق «' . $room->name . '» مسدودیت تو را برداشت؛ دوباره عضو اتاق هستی.', '/rooms/' . $room->slug);
        return true;
    }

    /** حذف نرم اتاق (هیچ داده‌ای پاک نمی‌شود) */
    public static function softDelete(Room $room, string $actorId): bool
    {
        if (!$room->isOwner($actorId)) { return false; }
        Database::update('rooms', ['deleted_at' => Database::now()], 'id = ?', [$room->id]);
        return true;
    }

    public static function update(Room $room, string $actorId, array $data): bool
    {
        if (!$room->isOwner($actorId)) { return false; }
        $set = ['name' => mb_substr(trim((string)$data['name']), 0, 80), 'description' => mb_substr(trim((string)($data['description'] ?? '')), 0, 255),
            'theme' => (string)($data['theme'] ?? $room->theme), 'is_public' => (int)!empty($data['is_public']), 'require_approval' => (int)!empty($data['require_approval']),
            'min_daily_min' => max(0, min(600, (int)($data['min_daily_min'] ?? 60))), 'max_break_min' => max(1, min(120, (int)($data['max_break_min'] ?? 15))), 'focus_mode' => (int)!empty($data['focus_mode']), 'chat_enabled' => (int)!empty($data['chat_enabled'])];
        Database::update('rooms', $set, 'id = ?', [$room->id]);
        return true;
    }

    /** @return array<int, array<string, mixed>> اعضای فعال با اطلاعات کاربر و وضعیت مطالعه */
    public static function members(string $roomId, string $status = 'active'): array
    {
        $rows = Database::all('SELECT u.id, u.username, u.name, u.avatar_path, u.last_seen_at, u.grade, rm.status, rm.joined_at,
                (SELECT COUNT(*) FROM {t:study_sessions} s WHERE s.user_id = u.id AND s.room_id = rm.room_id AND s.ended_at IS NULL) AS is_studying,
                (SELECT MAX(s.started_at) FROM {t:study_sessions} s WHERE s.user_id = u.id AND s.room_id = rm.room_id AND s.ended_at IS NULL) AS studying_since,
                (SELECT COUNT(*) FROM {t:break_requests} b WHERE b.user_id = u.id AND b.group_id = rm.room_id AND b.status = \'approved\' AND b.ended_at IS NULL) AS on_break,
                (SELECT COALESCE(SUM(l.minutes), 0) FROM {t:study_logs} l WHERE l.user_id = u.id AND l.day = ? AND l.type = \'study\') AS today_minutes
            FROM {t:room_members} rm JOIN {t:users} u ON u.id = rm.user_id
            WHERE rm.room_id = ? AND rm.status = ? ORDER BY is_studying DESC, today_minutes DESC, u.name ASC', [JalaliToday::get(), $roomId, $status]);
        $now = time();
        foreach ($rows as &$r) {
            $seen = $r['last_seen_at'] ? strtotime((string)$r['last_seen_at'] . ' UTC') : 0;
            $r['online'] = $seen !== false && $now - $seen <= 300;
            $r['display_name'] = trim((string)$r['name']) !== '' ? (string)$r['name'] : (string)$r['username'];
        }
        unset($r);
        return $rows;
    }

    /** @return array<int, Room> */
    public static function forUser(string $userId): array
    {
        $rows = Database::all('SELECT r.* FROM {t:rooms} r JOIN {t:room_members} rm ON rm.room_id = r.id WHERE rm.user_id = ? AND rm.status = ? AND r.deleted_at IS NULL ORDER BY r.created_at DESC', [$userId, 'active']);
        return array_map(static function (array $row): Room { return new Room($row); }, $rows);
    }

    private const CARD_SELECT = "r.*, u.name AS owner_name, u.username AS owner_username,
                (SELECT COUNT(*) FROM {t:room_members} rm WHERE rm.room_id = r.id AND rm.status = 'active') AS members_count,
                (SELECT COUNT(*) FROM {t:room_members} rm JOIN {t:users} mu ON mu.id = rm.user_id WHERE rm.room_id = r.id AND rm.status = 'active' AND mu.last_seen_at >= ?) AS online_count,
                (SELECT COUNT(*) FROM {t:study_sessions} s WHERE s.room_id = r.id AND s.ended_at IS NULL) AS studying_count";

    /** @return array<int, array<string, mixed>> */
    public static function publicRooms(string $excludeOwnedBy = ''): array
    {
        $rows = Database::all('SELECT ' . self::CARD_SELECT . "
            FROM {t:rooms} r JOIN {t:users} u ON u.id = r.owner_id
            WHERE r.is_public = 1 AND r.deleted_at IS NULL AND r.owner_id <> ?
              AND NOT EXISTS (SELECT 1 FROM {t:room_members} x WHERE x.room_id = r.id AND x.user_id = ?)
            ORDER BY members_count DESC, r.created_at DESC LIMIT 60", [gmdate('Y-m-d H:i:s', time() - 300), $excludeOwnedBy, $excludeOwnedBy]);
        return self::enrich($rows);
    }

    /** کارت اتاق برای داشبورد/فهرست (با شمارنده‌ها، اعضای نمونه و سطح آن‌ها) */
    public static function cards(array $roomIds): array
    {
        if ($roomIds === []) { return []; }
        $in = implode(',', array_fill(0, count($roomIds), '?'));
        $rows = Database::all('SELECT ' . self::CARD_SELECT . "
            FROM {t:rooms} r JOIN {t:users} u ON u.id = r.owner_id
            WHERE r.id IN ($in) AND r.deleted_at IS NULL ORDER BY r.created_at DESC", array_merge([gmdate('Y-m-d H:i:s', time() - 300)], $roomIds));
        return self::enrich($rows);
    }

    /**
     * تکمیل کارت‌ها: اعضای نمونه (نام کاربری، آواتار، سطح) برای «صندلی‌های» روی تصویر و پشتهٔ آواتار
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private static function enrich(array $rows): array
    {
        if ($rows === []) { return $rows; }
        $levels = [];
        foreach ($rows as &$r) {
            $r['member_avatars'] = Database::all("SELECT u.id, u.name, u.username, u.avatar_path FROM {t:room_members} rm JOIN {t:users} u ON u.id = rm.user_id WHERE rm.room_id = ? AND rm.status = 'active' ORDER BY rm.joined_at ASC LIMIT 6", [(string)$r['id']]);
            foreach ($r['member_avatars'] as $m) { $levels[(string)$m['id']] = 0; }
            $r['require_approval'] = (int)($r['require_approval'] ?? 0);
            $r['is_public'] = (int)($r['is_public'] ?? 1);
        }
        unset($r);
        if ($levels !== []) {
            $ids = array_keys($levels);
            $in = implode(',', array_fill(0, count($ids), '?'));
            foreach (Database::all("SELECT user_id, COALESCE(SUM(minutes), 0) AS m FROM {t:study_logs} WHERE user_id IN ($in) GROUP BY user_id", $ids) as $l) { $levels[(string)$l['user_id']] = (int)$l['m']; }
            foreach ($rows as &$r) {
                foreach ($r['member_avatars'] as &$m) { $m['level'] = level_for($levels[(string)$m['id']] ?? 0)['level']; $m['level_title'] = level_for($levels[(string)$m['id']] ?? 0)['title']; }
                unset($m);
            }
            unset($r);
        }
        return $rows;
    }

    /** جست‌وجو: اتاق‌های عمومی و کاربران */
    public static function search(string $q): array
    {
        $q = trim($q);
        if ($q === '') { return ['rooms' => [], 'users' => []]; }
        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
        $code = strtoupper($q);
        $rooms = Database::all("SELECT r.*, u.name AS owner_name,
                (SELECT COUNT(*) FROM {t:room_members} rm WHERE rm.room_id = r.id AND rm.status = 'active') AS members_count,
                (SELECT COUNT(*) FROM {t:room_members} rm JOIN {t:users} mu ON mu.id = rm.user_id WHERE rm.room_id = r.id AND rm.status = 'active' AND mu.last_seen_at >= ?) AS online_count,
                (SELECT COUNT(*) FROM {t:study_sessions} s WHERE s.room_id = r.id AND s.ended_at IS NULL) AS studying_count
            FROM {t:rooms} r JOIN {t:users} u ON u.id = r.owner_id
            WHERE r.deleted_at IS NULL AND (r.code = ? OR r.name LIKE ? OR r.description LIKE ?) ORDER BY r.is_public DESC, members_count DESC LIMIT 20", [gmdate('Y-m-d H:i:s', time() - 300), $code, $like, $like]);
        $users = Database::all("SELECT id, username, name, avatar_path, grade, bio FROM {t:users} WHERE username LIKE ? OR name LIKE ? ORDER BY name ASC LIMIT 20", [$like, $like]);
        return ['rooms' => $rooms, 'users' => $users];
    }

    /** حضور کاربر (برای «کاربران آنلاین») */
    public static function touchPresence(string $userId, ?string $roomId, bool $studying): void
    {
        Database::run('DELETE FROM {t:presence} WHERE user_id = ?', [$userId]);
        Database::insert('presence', ['user_id' => $userId, 'studying_since' => $studying ? time() * 1000 : null, 'group_id' => $roomId, 'on_break' => 0, 'updated_at' => Database::now()]);
        Database::update('users', ['last_seen_at' => Database::now()], 'id = ?', [$userId]);
    }

    public static function onlineUsers(): int
    {
        return (int)Database::val('SELECT COUNT(*) FROM {t:users} WHERE last_seen_at >= ?', [gmdate('Y-m-d H:i:s', time() - 300)]);
    }

    public static function onlineMembers(string $roomId): int
    {
        return (int)Database::val('SELECT COUNT(*) FROM {t:room_members} rm JOIN {t:users} u ON u.id = rm.user_id WHERE rm.room_id = ? AND rm.status = \'active\' AND u.last_seen_at >= ?', [$roomId, gmdate('Y-m-d H:i:s', time() - 300)]);
    }
}

/** امروز به وقت ایران (یک‌جا؛ برای استفاده در کوئری‌ها) */
final class JalaliToday
{
    public static function get(): string { return \App\Core\Jalali::today(); }
}
