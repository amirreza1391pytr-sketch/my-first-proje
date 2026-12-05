<?php
declare(strict_types=1);
namespace App\Core;

use App\Models\User;
use App\Services\Throttle;

/**
 * Study Nest — احراز هویت (نشست + ثبت نشست‌ها در دیتابیس + محدودسازی تلاش ورود)
 */
final class Auth
{
    private static ?User $user = null;
    private static bool $resolved = false;

    public static function check(): bool { return self::user() !== null; }

    public static function id(): ?string { $u = self::user(); return $u === null ? null : $u->id; }

    public static function user(): ?User
    {
        if (self::$resolved) { return self::$user; }
        self::$resolved = true;
        self::$user = null;
        $uid = Session::get('uid');
        $sid = Session::get('sid_hash');
        if (!is_string($uid) || $uid === '' || !is_string($sid)) { return null; }
        try {
            $row = Database::one('SELECT revoked_at FROM {t:user_sessions} WHERE sid_hash = ?', [$sid]);
            if ($row === null || $row['revoked_at'] !== null) { return null; }   // نشست باطل شده
            self::$user = User::find($uid);
            if (self::$user === null) { return null; }
            Database::update('user_sessions', ['last_seen_at' => Database::now()], 'sid_hash = ?', [$sid]);
            User::touchSeen(self::$user->id);
        } catch (\Throwable $e) {
            Logger::write('error', 'auth check failed: ' . $e->getMessage());
            return null;
        }
        return self::$user;
    }

    public static function setUser(?User $user): void { self::$user = $user; self::$resolved = true; }

    /** تلاش ورود: ['ok' => bool, 'user' => ?, 'error' => ?] */
    public static function attempt(string $username, string $password, Request $r): array
    {
        $username = Validator::normalizeUsername($username);
        $ip = $r->ip();
        if (!Throttle::hit('login:' . $username, (int)Config::get('security.login_max_per_user', 10), 900)
            || !Throttle::hit('loginip:' . $ip, (int)Config::get('security.login_max_per_ip', 60), 900)) {
            return ['ok' => false, 'error' => 'too-many', 'retry' => 900];
        }
        $user = User::findByUsername($username);
        if ($user === null || !self::verifyPassword($password, $user->pass_hash)) {
            return ['ok' => false, 'error' => 'credentials'];
        }
        Throttle::clear('login:' . $username);
        // رمزهای قدیمی (v1: sha256) پس از ورود موفق به password_hash ارتقا می‌یابند
        if (!self::isModernHash((string)$user->pass_hash) || password_needs_rehash((string)$user->pass_hash, PASSWORD_DEFAULT)) {
            try { \App\Core\Database::update('users', ['pass_hash' => password_hash($password, PASSWORD_DEFAULT), 'pass_updated_at' => \App\Core\Database::now()], 'id = ?', [(string)$user->id]); } catch (\Throwable $e) { /* ignore */ }
        }
        self::login($user, $r);
        return ['ok' => true, 'user' => $user];
    }

    public static function isModernHash(string $hash): bool { return (bool)preg_match('/^\$(2y|2a|argon2id|argon2i)\$/', $hash); }

    public static function verifyPassword(string $plain, string $hash): bool
    {
        if (strpos($hash, 'sha256:') === 0) {   // حساب‌های منتقل‌شده از حالت محلی (v1)
            return hash_equals(substr($hash, 7), hash('sha256', $plain));
        }
        return password_verify($plain, $hash);
    }

    public static function login(User $user, Request $r): void
    {
        Session::regenerate();
        Session::set('uid', $user->id);
        Session::set('sid_hash', self::registerSession($user, $r));
        Session::set('login_at', time());
        Database::update('users', ['last_login' => Database::now(), 'last_seen_at' => Database::now()], 'id = ?', [$user->id]);
        self::$user = $user; self::$resolved = true;
    }

    public static function logout(): void
    {
        $sid = Session::get('sid_hash');
        if (is_string($sid) && $sid !== '') {
            try { Database::update('user_sessions', ['revoked_at' => Database::now()], 'sid_hash = ?', [$sid]); } catch (\Throwable $e) { /* ignore */ }
        }
        Session::destroy();
        self::$user = null; self::$resolved = false;
    }

    public static function registerSession(User $user, Request $r): string
    {
        $sidHash = hash('sha256', Session::id() . '|' . bin2hex(random_bytes(8)));
        Database::insert('user_sessions', [
            'sid_hash' => $sidHash, 'user_id' => $user->id, 'ip' => $r->ip(), 'user_agent' => $r->userAgent(),
            'created_at' => Database::now(), 'last_seen_at' => Database::now(),
        ]);
        return $sidHash;
    }

    /** @return array<int, array<string, mixed>> */
    public static function sessions(string $userId): array
    {
        return Database::all('SELECT * FROM {t:user_sessions} WHERE user_id = ? AND revoked_at IS NULL ORDER BY last_seen_at DESC', [$userId]);
    }

    public static function revokeAllSessions(string $userId, ?string $exceptHash = null): int
    {
        if ($exceptHash === null) {
            return Database::update('user_sessions', ['revoked_at' => Database::now()], 'user_id = ? AND revoked_at IS NULL', [$userId]);
        }
        return Database::update('user_sessions', ['revoked_at' => Database::now()], 'user_id = ? AND revoked_at IS NULL AND sid_hash <> ?', [$userId, $exceptHash]);
    }
}
