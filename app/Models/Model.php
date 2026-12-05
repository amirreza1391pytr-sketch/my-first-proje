<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;

/**
 * Study Nest — پایهٔ مدل‌ها: ردیف دیتابیس ↔ شیء (بدون ORM سنگین؛ Prepared همیشه)
 */
abstract class Model
{
    protected static string $table = '';
    protected static string $pk = 'id';
    /** @var array<string, mixed> */
    public array $attrs = [];

    /** @param array<string, mixed> $attrs */
    public function __construct(array $attrs = []) { $this->attrs = $attrs; }

    /** @return mixed */
    public function __get(string $key) { return $this->attrs[$key] ?? null; }
    public function __isset(string $key): bool { return isset($this->attrs[$key]); }
    /** @return array<string, mixed> */
    public function toArray(): array { return $this->attrs; }
    public function id(): string { return (string)($this->attrs[static::$pk] ?? ''); }

    public static function find(string $id): ?static
    {
        $row = Database::one('SELECT * FROM {t:' . static::$table . '} WHERE ' . static::$pk . ' = ?', [$id]);
        return $row === null ? null : new static($row);
    }

    public static function first(string $where, array $params = []): ?static
    {
        $row = Database::one('SELECT * FROM {t:' . static::$table . '} WHERE ' . $where . ' LIMIT 1', $params);
        return $row === null ? null : new static($row);
    }

    /** @return array<int, static> */
    public static function where(string $where, array $params = [], string $extra = ''): array
    {
        return array_map(static function (array $row): static { return new static($row); },
            Database::all('SELECT * FROM {t:' . static::$table . '} WHERE ' . $where . ' ' . $extra, $params));
    }

    public static function count(string $where = '1', array $params = []): int
    {
        return (int)Database::val('SELECT COUNT(*) FROM {t:' . static::$table . '} WHERE ' . $where, $params);
    }

    public static function create(array $data): static
    {
        Database::insert(static::$table, $data);
        return new static($data);
    }

    public function save(array $changes = []): void
    {
        $this->attrs = array_merge($this->attrs, $changes);
        $data = $changes === [] ? $this->attrs : $changes;
        unset($data[static::$pk]);
        Database::update(static::$table, $data, static::$pk . ' = ?', [$this->id()]);
    }

    public function delete(): void
    {
        Database::delete(static::$table, static::$pk . ' = ?', [$this->id()]);
    }
}
