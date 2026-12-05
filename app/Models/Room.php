<?php
declare(strict_types=1);
namespace App\Models;

/** Study Nest — اتاق مطالعه (sn_rooms) */
final class Room extends Model
{
    protected static string $table = 'rooms';
    public const THEMES = ['blue', 'gold', 'green', 'violet'];

    public static function findBySlug(string $slug): ?self { return self::first('slug = ?', [$slug]); }
    public static function findByCode(string $code): ?self { return self::first('code = ?', [strtoupper($code)]); }

    public function cover(): string
    {
        return '/assets/images/rooms/' . $this->theme . '.jpg';
    }

    public function isOwner(string $userId): bool { return (string)$this->owner_id === $userId; }
}
