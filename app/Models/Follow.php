<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;

/** Study Nest — دنبال‌کردن (sn_follows) */
final class Follow extends Model
{
    protected static string $table = 'follows';
    protected static string $pk = 'follower_id';

    public static function isFollowing(string $follower, string $target): bool
    {
        return self::count('follower_id = ? AND following_id = ?', [$follower, $target]) > 0;
    }

    public static function follow(string $follower, string $target): bool
    {
        if ($follower === $target || self::isFollowing($follower, $target)) { return false; }
        Database::insert('follows', ['follower_id' => $follower, 'following_id' => $target, 'created_at' => Database::now()]);
        return true;
    }

    public static function unfollow(string $follower, string $target): void
    {
        Database::delete('follows', 'follower_id = ? AND following_id = ?', [$follower, $target]);
    }

    public static function followersCount(string $userId): int { return self::count('following_id = ?', [$userId]); }
    public static function followingCount(string $userId): int { return self::count('follower_id = ?', [$userId]); }
}
