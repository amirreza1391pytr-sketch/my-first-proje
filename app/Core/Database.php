<?php
declare(strict_types=1);
namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

/**
 * Study Nest — اتصال PDO (MySQL در تولید، SQLite در تست) + کوئری‌های کمکی
 * همهٔ کوئری‌ها Prepared هستند؛ نام جداول با پیشوند (پیش‌فرض sn_) از config خوانده می‌شود.
 */
final class Database
{
    private static ?PDO $pdo = null;
    private static string $prefix = 'sn_';
    /** @var array<string, array<string, mixed>>|null> */
    private static ?array $dialectCache = null;

    public static function setPdo(?PDO $pdo, string $prefix = 'sn_'): void
    {
        self::$pdo = $pdo;
        self::$prefix = $prefix;
    }

    /** اتصال با تنظیمات داده‌شده (نصب‌کننده): با موفقیت، تنظیمات در Config ثبت و اتصال قبلی کنار گذاشته می‌شود */
    public static function connect(array $cfg): PDO
    {
        if (empty($cfg['DB_HOST']) || empty($cfg['DB_NAME']) || empty($cfg['DB_USER'])) { throw new RuntimeException('db-incomplete'); }
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $cfg['DB_HOST'], (int)($cfg['DB_PORT'] ?? 3306), $cfg['DB_NAME']);
        try {
            $pdo = new PDO($dsn, (string)$cfg['DB_USER'], (string)($cfg['DB_PASS'] ?? ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        } catch (PDOException $e) {
            throw new RuntimeException('db-unavailable: ' . $e->getMessage(), 0, $e);
        }
        Config::set('db', $cfg);
        self::$pdo = $pdo;
        self::$prefix = (string)($cfg['DB_PREFIX'] ?? 'sn_');
        return $pdo;
    }

    public static function prefix(): string { return self::$prefix; }

    /** نام واقعی جدول با پیشوند: t('users') → sn_users */
    public static function t(string $table): string { return self::$prefix . $table; }

    /** جای‌گذاری {t} با نام جدول در SQL خام */
    public static function sql(string $sql): string
    {
        return preg_replace_callback('/\{t:([a-z_]+)\}/', static function (array $m): string { return self::t($m[1]); }, $sql) ?? $sql;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) { return self::$pdo; }
        $cfg = Config::get('db', []);
        if (empty($cfg['DB_HOST']) || empty($cfg['DB_NAME'])) {
            throw new RuntimeException('db-not-configured');
        }
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $cfg['DB_HOST'], (int)($cfg['DB_PORT'] ?? 3306), $cfg['DB_NAME']);
        try {
            self::$pdo = new PDO($dsn, (string)$cfg['DB_USER'], (string)($cfg['DB_PASS'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException('db-unavailable: ' . $e->getMessage(), 0, $e);
        }
        return self::$pdo;
    }

    public static function isSqlite(): bool
    {
        return self::pdo()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $st = self::pdo()->prepare(self::sql($sql));
        $st->execute($params);
        return $st;
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    /** @return mixed */
    public static function val(string $sql, array $params = [])
    {
        $row = self::run($sql, $params)->fetch(PDO::FETCH_NUM);
        return $row === false ? null : $row[0];
    }

    /** درج؛ شناسهٔ ردیف (اگر جدول کلید خودکار ندارد، $data['id']) */
    public static function insert(string $table, array $data): string
    {
        $cols = array_keys($data);
        $sql = sprintf('INSERT INTO %s (%s) VALUES (%s)', self::t($table),
            implode(', ', $cols), implode(', ', array_fill(0, count($cols), '?')));
        self::run($sql, array_values($data));
        return (string)($data['id'] ?? self::pdo()->lastInsertId());
    }

    public static function update(string $table, array $data, string $where, array $params = []): int
    {
        $sets = [];
        foreach (array_keys($data) as $c) { $sets[] = "$c = ?"; }
        $sql = sprintf('UPDATE %s SET %s WHERE %s', self::t($table), implode(', ', $sets), $where);
        return self::run($sql, array_merge(array_values($data), $params))->rowCount();
    }

    public static function delete(string $table, string $where, array $params = []): int
    {
        return self::run(sprintf('DELETE FROM %s WHERE %s', self::t($table), $where), $params)->rowCount();
    }

    public static function tableExists(string $table): bool
    {
        $pdo = self::pdo();
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $row = self::one("SELECT name FROM sqlite_master WHERE type = 'table' AND name = ?", [self::t($table)]);
            return $row !== null;
        }
        $row = self::one('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? LIMIT 1',
            [(string)Config::get('db.DB_NAME', ''), self::t($table)]);
        return $row !== null;
    }

    /** @return array<string, array{type: string, null: bool, default: ?string}>  name → meta */
    public static function columns(string $table): array
    {
        $pdo = self::pdo();
        $out = [];
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            foreach (self::all('PRAGMA table_info(' . self::t($table) . ')') as $c) {
                $out[(string)$c['name']] = ['type' => (string)$c['type'], 'null' => (int)$c['notnull'] === 0, 'default' => $c['dflt_value']];
            }
            return $out;
        }
        foreach (self::all('SHOW COLUMNS FROM ' . self::t($table)) as $c) {
            $out[(string)$c['Field']] = ['type' => (string)$c['Type'], 'null' => strtoupper((string)$c['Null']) === 'YES', 'default' => $c['Default']];
        }
        return $out;
    }

    /** @param callable():mixed $fn */
    public static function tx(callable $fn)
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) { return $fn(); }
        $pdo->beginTransaction();
        try {
            $r = $fn();
            $pdo->commit();
            return $r;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
    }

    /** زمان حال به UTC: 'Y-m-d H:i:s' (همهٔ زمان‌های دیتابیس UTC‌اند) */
    public static function now(): string { return gmdate('Y-m-d H:i:s'); }
}
