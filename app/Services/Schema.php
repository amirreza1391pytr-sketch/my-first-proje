<?php
declare(strict_types=1);
namespace App\Services;


/**
 * DarsBox — تعریف ساختار دیتابیس (منبع واحد) + تولید DDL برای MySQL (تولید) و SQLite (تست)
 * جداول مشترک با v1 (users, tasks, messages, break_requests, presence, throttle, learned) با همان ستون‌های v1
 * تعریف شده‌اند + ستون‌های جدید؛ نصب‌کننده روی دیتابیس موجود فقط ستون‌های غایب را اضافه می‌کند.
 */
final class Schema
{
    /** @return array<string, array<string, mixed>>  table => ['columns' => [name => spec], 'pk' => [...], 'unique' => [[cols]...], 'index' => [[cols]...]] */
    public static function tables(): array
    {
        $dt = static function (bool $null = false): array { return ['type' => 'DATETIME', 'null' => $null, 'default' => $null ? null : "''"]; };
        return [
            'users' => [
                'columns' => [
                    'id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'username' => ['type' => 'VARCHAR(64)', 'null' => false],
                    'name' => ['type' => 'VARCHAR(80)', 'null' => false],
                    'pass_hash' => ['type' => 'VARCHAR(255)', 'null' => false],
                    'grade' => ['type' => 'VARCHAR(60)', 'null' => false, 'default' => "'دوازدهم'"],
                    'school' => ['type' => 'VARCHAR(120)', 'null' => false, 'default' => "''"],
                    'city' => ['type' => 'VARCHAR(80)', 'null' => false, 'default' => "''"],
                    'email' => ['type' => 'VARCHAR(120)', 'null' => false, 'default' => "''"],
                    'phone' => ['type' => 'VARCHAR(30)', 'null' => false, 'default' => "''"],
                    'avatar_json' => ['type' => 'VARCHAR(255)', 'null' => false, 'default' => "'{}'"],
                    'clock_style' => ['type' => "ENUM('digital','analog')", 'null' => false, 'default' => "'digital'"],
                    'daily_goal_min' => ['type' => 'SMALLINT UNSIGNED', 'null' => false, 'default' => '180'],
                    'is_sample' => ['type' => 'TINYINT(1)', 'null' => false, 'default' => '0'],
                    'last_day_seen' => ['type' => 'DATE', 'null' => true, 'default' => null],
                    'created_at' => $dt(),
                    'last_login' => $dt(true),
                    // v2
                    'role' => ['type' => 'VARCHAR(16)', 'null' => false, 'default' => "'user'"],
                    'avatar_path' => ['type' => 'VARCHAR(255)', 'null' => false, 'default' => "''"],
                    'exam_date' => ['type' => 'DATE', 'null' => true, 'default' => null],
                    'bio' => ['type' => 'VARCHAR(255)', 'null' => false, 'default' => "''"],
                    'last_seen_at' => $dt(true),
                    'pass_updated_at' => $dt(true),
                ],
                'pk' => ['id'], 'unique' => [['username']], 'index' => [],
            ],
            'user_settings' => [
                'columns' => [
                    'user_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'notif_room' => ['type' => 'TINYINT(1)', 'null' => false, 'default' => '1'],
                    'notif_break' => ['type' => 'TINYINT(1)', 'null' => false, 'default' => '1'],
                    'notif_system' => ['type' => 'TINYINT(1)', 'null' => false, 'default' => '1'],
                    'notif_plan' => ['type' => 'TINYINT(1)', 'null' => false, 'default' => '1'],
                    'celebration' => ['type' => 'TINYINT(1)', 'null' => false, 'default' => '1'],
                    'sidebar_collapsed' => ['type' => 'TINYINT(1)', 'null' => false, 'default' => '0'],
                    'updated_at' => $dt(),
                ],
                'pk' => ['user_id'], 'unique' => [], 'index' => [],
            ],
            'user_sessions' => [
                'columns' => [
                    'sid_hash' => ['type' => 'CHAR(64)', 'null' => false],
                    'user_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'ip' => ['type' => 'VARCHAR(45)', 'null' => false, 'default' => "''"],
                    'user_agent' => ['type' => 'VARCHAR(255)', 'null' => false, 'default' => "''"],
                    'created_at' => $dt(), 'last_seen_at' => $dt(), 'revoked_at' => $dt(true),
                ],
                'pk' => ['sid_hash'], 'unique' => [], 'index' => [['user_id']],
            ],
            'follows' => [
                'columns' => [
                    'follower_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'following_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'created_at' => $dt(),
                ],
                'pk' => ['follower_id', 'following_id'], 'unique' => [], 'index' => [['following_id']],
            ],
            'rooms' => [
                'columns' => [
                    'id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'slug' => ['type' => 'VARCHAR(80)', 'null' => false],
                    'code' => ['type' => 'CHAR(8)', 'null' => false],
                    'name' => ['type' => 'VARCHAR(80)', 'null' => false],
                    'description' => ['type' => 'VARCHAR(255)', 'null' => false, 'default' => "''"],
                    'theme' => ['type' => 'VARCHAR(16)', 'null' => false, 'default' => "'blue'"],
                    'owner_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'is_public' => ['type' => 'TINYINT(1)', 'null' => false, 'default' => '1'],
                    'require_approval' => ['type' => 'TINYINT(1)', 'null' => false, 'default' => '1'],
                    'min_daily_min' => ['type' => 'SMALLINT UNSIGNED', 'null' => false, 'default' => '60'],
                    'max_break_min' => ['type' => 'SMALLINT UNSIGNED', 'null' => false, 'default' => '15'],
                    'focus_mode' => ['type' => 'TINYINT(1)', 'null' => false, 'default' => '0'],
                    'chat_enabled' => ['type' => 'TINYINT(1)', 'null' => false, 'default' => '1'],
                    'created_at' => $dt(), 'deleted_at' => $dt(true),
                ],
                'pk' => ['id'], 'unique' => [['slug'], ['code']], 'index' => [['owner_id']],
            ],
            'room_members' => [
                'columns' => [
                    'room_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'user_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'status' => ['type' => "ENUM('pending','active','banned')", 'null' => false, 'default' => "'pending'"],
                    'joined_at' => $dt(), 'decided_at' => $dt(true), 'left_at' => $dt(true),
                ],
                'pk' => ['room_id', 'user_id'], 'unique' => [], 'index' => [['user_id'], ['room_id', 'status']],
            ],
            'room_sessions' => [
                'columns' => [
                    'id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'room_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'started_by' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'started_at' => $dt(), 'ended_at' => $dt(true),
                ],
                'pk' => ['id'], 'unique' => [], 'index' => [['room_id'], ['ended_at']],
            ],
            'study_sessions' => [
                'columns' => [
                    'id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'user_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'room_id' => ['type' => 'VARCHAR(32)', 'null' => true, 'default' => null],
                    'room_session_id' => ['type' => 'VARCHAR(32)', 'null' => true, 'default' => null],
                    'source' => ['type' => 'VARCHAR(16)', 'null' => false, 'default' => "'desk'"],
                    'started_at' => $dt(), 'ended_at' => $dt(true),
                    'minutes' => ['type' => 'SMALLINT UNSIGNED', 'null' => false, 'default' => '0'],
                    'date_key' => ['type' => 'CHAR(10)', 'null' => false, 'default' => "''"],
                    'created_at' => $dt(),
                ],
                'pk' => ['id'], 'unique' => [], 'index' => [['user_id', 'date_key'], ['room_id'], ['ended_at']],
            ],
            'study_logs' => [
                'columns' => [
                    'id' => ['type' => 'BIGINT UNSIGNED', 'null' => false, 'auto' => true],
                    'user_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'day' => ['type' => 'CHAR(10)', 'null' => false],
                    'type' => ['type' => 'VARCHAR(16)', 'null' => false],
                    'minutes' => ['type' => 'SMALLINT UNSIGNED', 'null' => false, 'default' => '0'],
                    'count' => ['type' => 'SMALLINT UNSIGNED', 'null' => false, 'default' => '0'],
                    'note' => ['type' => 'VARCHAR(255)', 'null' => false, 'default' => "''"],
                    'session_id' => ['type' => 'VARCHAR(32)', 'null' => true, 'default' => null],
                    'created_at' => $dt(),
                ],
                'pk' => ['id'], 'unique' => [['session_id']], 'index' => [['user_id', 'day'], ['user_id', 'type']],
            ],
            'tasks' => [
                'columns' => [
                    'id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'user_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'title' => ['type' => 'VARCHAR(255)', 'null' => false],
                    'subject' => ['type' => 'VARCHAR(80)', 'null' => false, 'default' => "'عمومی'"],
                    'minutes' => ['type' => 'SMALLINT UNSIGNED', 'null' => false, 'default' => '30'],
                    'date_key' => ['type' => 'CHAR(10)', 'null' => false],
                    'is_done' => ['type' => 'TINYINT(1)', 'null' => false, 'default' => '0'],
                    'created_at' => $dt(),
                    // v2
                    'done_at' => $dt(true), 'room_id' => ['type' => 'VARCHAR(32)', 'null' => true, 'default' => null], 'updated_at' => $dt(true),
                ],
                'pk' => ['id'], 'unique' => [], 'index' => [['user_id', 'date_key']],
            ],
            'calendar_events' => [
                'columns' => [
                    'id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'user_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'day' => ['type' => 'CHAR(10)', 'null' => false],
                    'type' => ['type' => 'VARCHAR(16)', 'null' => false, 'default' => "'plan'"],
                    'title' => ['type' => 'VARCHAR(255)', 'null' => false],
                    'body' => ['type' => 'VARCHAR(1000)', 'null' => false, 'default' => "''"],
                    'start_time' => ['type' => 'CHAR(5)', 'null' => true, 'default' => null],
                    'end_time' => ['type' => 'CHAR(5)', 'null' => true, 'default' => null],
                    'minutes' => ['type' => 'SMALLINT UNSIGNED', 'null' => false, 'default' => '0'],
                    'subject' => ['type' => 'VARCHAR(80)', 'null' => false, 'default' => "''"],
                    'done_at' => $dt(true),
                    'source_id' => ['type' => 'VARCHAR(32)', 'null' => true, 'default' => null],
                    'created_at' => $dt(), 'updated_at' => $dt(),
                ],
                'pk' => ['id'], 'unique' => [['source_id']], 'index' => [['user_id', 'day']],
            ],
            'notifications' => [
                'columns' => [
                    'id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'user_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'type' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'title' => ['type' => 'VARCHAR(120)', 'null' => false],
                    'body' => ['type' => 'VARCHAR(500)', 'null' => false, 'default' => "''"],
                    'link' => ['type' => 'VARCHAR(200)', 'null' => false, 'default' => "''"],
                    'created_at' => $dt(), 'read_at' => $dt(true),
                ],
                'pk' => ['id'], 'unique' => [], 'index' => [['user_id', 'read_at']],
            ],
            'consultations' => [
                'columns' => [
                    'id' => ['type' => 'BIGINT UNSIGNED', 'null' => false, 'auto' => true],
                    'user_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'topic' => ['type' => 'VARCHAR(120)', 'null' => false, 'default' => "''"],
                    'status' => ['type' => 'VARCHAR(16)', 'null' => false, 'default' => "'waitlist'"],
                    'note' => ['type' => 'VARCHAR(1000)', 'null' => false, 'default' => "''"],
                    'created_at' => $dt(),
                ],
                'pk' => ['id'], 'unique' => [], 'index' => [['user_id']],
            ],
            'support_tickets' => [
                'columns' => [
                    'id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'user_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'subject' => ['type' => 'VARCHAR(160)', 'null' => false],
                    'body' => ['type' => 'TEXT', 'null' => false],
                    'status' => ['type' => 'VARCHAR(16)', 'null' => false, 'default' => "'open'"],
                    'reply' => ['type' => 'TEXT', 'null' => true, 'default' => null],
                    'created_at' => $dt(), 'replied_at' => $dt(true),
                ],
                'pk' => ['id'], 'unique' => [], 'index' => [['user_id']],
            ],
            'system_markers' => [
                'columns' => [
                    'name' => ['type' => 'VARCHAR(64)', 'null' => false],
                    'value' => ['type' => 'VARCHAR(255)', 'null' => false, 'default' => "''"],
                    'updated_at' => $dt(),
                ],
                'pk' => ['name'], 'unique' => [], 'index' => [],
            ],
            // ---- v3: مقالات آموزشی (بخش عمومی؛ پنل مدیریت در مرحلهٔ بعد) ----
            'articles' => [
                'columns' => [
                    'id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'slug' => ['type' => 'VARCHAR(140)', 'null' => false],
                    'title' => ['type' => 'VARCHAR(200)', 'null' => false],
                    'summary' => ['type' => 'VARCHAR(500)', 'null' => false, 'default' => "''"],
                    // مرحلهٔ ۵: توضیحات متای اختصاصی (NULL = از خلاصه ساخته می‌شود)؛ افزودنی، با ensureSchema به جدول موجود اضافه می‌شود
                    'seo_description' => ['type' => 'VARCHAR(300)', 'null' => true, 'default' => null],
                    'body_html' => ['type' => 'MEDIUMTEXT', 'null' => false],
                    'cover_path' => ['type' => 'VARCHAR(255)', 'null' => false, 'default' => "''"],
                    'category' => ['type' => 'VARCHAR(60)', 'null' => false, 'default' => "''"],
                    'author_id' => ['type' => 'VARCHAR(32)', 'null' => true, 'default' => null],
                    'status' => ['type' => "ENUM('draft','published')", 'null' => false, 'default' => "'draft'"],
                    'reading_minutes' => ['type' => 'SMALLINT UNSIGNED', 'null' => false, 'default' => '1'],
                    'published_at' => $dt(true),
                    'created_at' => $dt(),
                    'updated_at' => $dt(true),
                ],
                'pk' => ['id'], 'unique' => [['slug']], 'index' => [['status', 'published_at'], ['category']],
            ],
            // ---- جداول v1 که بدون تغییر ستونی استفاده می‌شوند (ساختار v1) ----
            'messages' => [
                'columns' => [
                    'seq' => ['type' => 'BIGINT UNSIGNED', 'null' => false, 'auto' => true],
                    'id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'group_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'user_id' => ['type' => 'VARCHAR(32)', 'null' => true, 'default' => null],
                    'is_system' => ['type' => 'TINYINT(1)', 'null' => false, 'default' => '0'],
                    'body' => ['type' => 'VARCHAR(1000)', 'null' => false],
                    'created_at' => ['type' => 'DATETIME', 'null' => false],
                ],
                'pk' => ['seq'], 'unique' => [['id']], 'index' => [['group_id', 'created_at']],
            ],
            'break_requests' => [
                'columns' => [
                    'id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'group_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'user_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'minutes' => ['type' => 'TINYINT UNSIGNED', 'null' => false, 'default' => '10'],
                    'status' => ['type' => "ENUM('pending','approved','rejected')", 'null' => false, 'default' => "'pending'"],
                    'created_at' => $dt(), 'decided_at' => $dt(true), 'decided_by' => ['type' => 'VARCHAR(32)', 'null' => true, 'default' => null], 'ended_at' => $dt(true),
                ],
                'pk' => ['id'], 'unique' => [], 'index' => [['group_id', 'status']],
            ],
            'presence' => [
                'columns' => [
                    'user_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'studying_since' => ['type' => 'BIGINT UNSIGNED', 'null' => true, 'default' => null],
                    'group_id' => ['type' => 'VARCHAR(32)', 'null' => true, 'default' => null],
                    'on_break' => ['type' => 'TINYINT(1)', 'null' => false, 'default' => '0'],
                    'updated_at' => $dt(),
                ],
                'pk' => ['user_id'], 'unique' => [], 'index' => [['updated_at']],
            ],
            'throttle' => [
                'columns' => [
                    'bucket' => ['type' => 'VARCHAR(190)', 'null' => false],
                    'hits' => ['type' => 'INT UNSIGNED', 'null' => false, 'default' => '1'],
                    'window_start' => ['type' => 'INT UNSIGNED', 'null' => false, 'default' => '0'],
                ],
                'pk' => ['bucket'], 'unique' => [], 'index' => [],
            ],
            'learned' => [
                'columns' => [
                    'id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'user_id' => ['type' => 'VARCHAR(32)', 'null' => false],
                    'question' => ['type' => 'TEXT', 'null' => false],
                    'answer' => ['type' => 'TEXT', 'null' => false],
                    'created_at' => $dt(),
                ],
                'pk' => ['id'], 'unique' => [], 'index' => [['user_id', 'created_at']],
            ],
        ];
    }

    /**
     * مقدار پیش‌فرض یک ستون در DDL.
     * MySQL/MariaDB در حالت سخت‌گیرانه (پیش‌فرض ۵.۷+/MariaDB ۱۰.۲+) به DATETIME NOT NULL DEFAULT '' خطای
     * «Invalid default value» می‌دهد؛ برای DATETIME بدون مقدار، CURRENT_TIMESTAMP می‌گذاریم (کد همیشه مقدار صریح می‌فرستد).
     * @param array<string, mixed> $c
     */
    private static function defaultClause(array $c, bool $sqlite): string
    {
        if (!array_key_exists('default', $c) || $c['default'] === null) { return $sqlite && empty($c['null']) ? " DEFAULT ''" : ''; }
        $d = (string)$c['default'];
        if (!$sqlite && strtoupper((string)$c['type']) === 'DATETIME' && $d === "''") { return ' DEFAULT CURRENT_TIMESTAMP'; }
        return ' DEFAULT ' . $d;
    }

    /** DDL کامل یک جدول */
    public static function createTable(string $fullName, string $name, array $spec, bool $sqlite): string
    {
        $cols = [];
        $pk = $spec['pk'];
        foreach ($spec['columns'] as $col => $c) {
            $type = $sqlite ? self::sqliteType((string)$c['type']) : (string)$c['type'];
            $line = self::q($col, $sqlite) . ' ' . $type;
            if (!empty($c['auto'])) { $line = self::q($col, $sqlite) . ' ' . ($sqlite ? 'INTEGER' : $type) . ' ' . ($sqlite ? '' : 'AUTO_INCREMENT'); }
            $line .= empty($c['null']) ? ' NOT NULL' : ' NULL';
            $line .= self::defaultClause($c, $sqlite);
            $cols[] = $line;
        }
        $pkCols = implode(', ', array_map(static fn(string $c): string => self::q($c, $sqlite), $pk));
        $cols[] = 'PRIMARY KEY (' . $pkCols . ')';
        foreach ($spec['unique'] as $u) {
            $list = implode(', ', array_map(static fn(string $c): string => self::q($c, $sqlite), $u));
            // SQLite نام‌گذاری قید را در CREATE TABLE نمی‌پذیرد
            $cols[] = $sqlite ? "UNIQUE ($list)" : 'UNIQUE KEY ' . self::q('uq_' . $name . '_' . implode('_', $u), false) . " ($list)";
        }
        if (!$sqlite) {
            foreach ($spec['index'] as $i) {
                $cols[] = 'KEY ' . self::q('ix_' . $name . '_' . implode('_', $i), false) . ' (' . implode(', ', array_map(static fn(string $c): string => self::q($c, false), $i)) . ')';
            }
        }
        $tail = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        return sprintf('CREATE TABLE IF NOT EXISTS %s (%s)%s;', self::q($fullName, $sqlite), implode(', ', $cols), $tail);
    }

    /** دستورهای CREATE INDEX (SQLite آن‌ها را داخل CREATE TABLE نمی‌پذیرد) */
    public static function indexStatements(string $fullName, string $name, array $spec, bool $sqlite): array
    {
        if (!$sqlite) { return []; }
        $out = [];
        foreach ($spec['index'] as $i) {
            $out[] = sprintf('CREATE INDEX IF NOT EXISTS %s ON %s (%s);', self::q('ix_' . $name . '_' . implode('_', $i), true), self::q($fullName, true), implode(', ', array_map(static fn(string $c): string => self::q($c, true), $i)));
        }
        return $out;
    }

    /** تعریف یک ستون برای ALTER TABLE ADD COLUMN */
    public static function columnDef(array $c, bool $sqlite): string
    {
        $type = $sqlite ? self::sqliteType((string)$c['type']) : (string)$c['type'];
        if ($sqlite && !empty($c['auto'])) { $type = 'INTEGER'; }
        $line = $type . (empty($c['null']) ? ' NOT NULL' : ' NULL');
        return $line . self::defaultClause($c, $sqlite);
    }

    private static function sqliteType(string $mysql): string
    {
        $u = strtoupper($mysql);
        if (strpos($u, 'INT') !== false) { return 'INTEGER'; }
        if (strpos($u, 'DECIMAL') !== false || strpos($u, 'FLOAT') !== false || strpos($u, 'DOUBLE') !== false) { return 'REAL'; }
        return 'TEXT';
    }

    private static function q(string $name, bool $sqlite): string { return $sqlite ? '"' . $name . '"' : '`' . $name . '`'; }

    /** خروجی کامل MySQL (برای database/schema.sql) */
    public static function mysqlSchema(string $prefix): string
    {
        $out = "-- DarsBox — schema (MySQL) — generated from app/Services/Schema.php\nSET NAMES utf8mb4;\n\n";
        foreach (self::tables() as $name => $spec) { $out .= self::createTable($prefix . $name, $name, $spec, false) . "\n\n"; }
        return $out;
    }
}
