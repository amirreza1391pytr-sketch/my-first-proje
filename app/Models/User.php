<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;

/**
 * Study Nest — کاربر (جدول sn_users؛ ستون‌های v1 حفظ + ستون‌های جدید با نصب‌کننده اضافه می‌شوند)
 */
final class User extends Model
{
    protected static string $table = 'users';

    public static function findByUsername(string $username): ?self
    {
        return self::first('username = ?', [$username]);
    }

    public static function touchSeen(string $id): void
    {
        Database::update('users', ['last_seen_at' => Database::now()], 'id = ? AND (last_seen_at IS NULL OR last_seen_at < ?)', [$id, gmdate('Y-m-d H:i:s', time() - 60)]);
    }

    public static function existsUsername(string $username): bool { return self::count('username = ?', [$username]) > 0; }

    /** نام نمایشی ایمن (هرگز خالی) */
    public function displayName(): string
    {
        $n = trim((string)($this->attrs['name'] ?? ''));
        return $n !== '' ? $n : (string)($this->attrs['username'] ?? 'کاربر');
    }

    public function isOnline(): bool
    {
        $seen = (string)($this->attrs['last_seen_at'] ?? '');
        return $seen !== '' && strtotime($seen . ' UTC') >= time() - 300;
    }
}
