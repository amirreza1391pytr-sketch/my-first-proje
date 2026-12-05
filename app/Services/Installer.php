<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;
use PDO;

/**
 * Study Nest — نصب‌کننده: ساخت جداول غایب، افزودن ستون‌های غایب به جداول موجود، مهاجرت داده‌های v1 (بدون حذف)
 * همهٔ مراحل قابل اجرای مجدد (idempotent) هستند؛ هیچ جدول/ردیفی حذف نمی‌شود.
 */
final class Installer
{
    /** کش «جداول غایب» در همین درخواست (هر درخواست فقط یک کوئری SHOW TABLES) @var array<int, string>|null */
    private static ?array $missingCache = null;

    /** وضعیت نصب: آیا همهٔ جداول v2 وجود دارند؟ */
    public static function isInstalled(): bool
    {
        return self::missingTables() === [];
    }

    /**
     * جداول v2 که در دیتابیس نیستند (با یک SHOW TABLES، نه ۲۰ کوئری information_schema).
     * اگر اتصال/کوئری شکست بخورد، ['<db-error: …>'] برمی‌گرداند تا علت در پاسخ 503 دیده شود.
     * @return array<int, string>
     */
    public static function resetCache(): void { self::$missingCache = null; }

    public static function missingTables(): array
    {
        if (self::$missingCache !== null) { return self::$missingCache; }
        try {
            $pdo = Database::pdo();
            $rows = $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'sqlite'
                ? $pdo->query('SELECT name FROM sqlite_master WHERE type = \'table\'')->fetchAll(\PDO::FETCH_COLUMN)
                : $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
            $have = array_map('strval', is_array($rows) ? $rows : []);
            $missing = [];
            foreach (array_keys(Schema::tables()) as $t) { if (!in_array(Database::t($t), $have, true)) { $missing[] = $t; } }
        } catch (\Throwable $e) {
            $missing = ['<db-error: ' . $e->getMessage() . '>'];
        }
        self::$missingCache = $missing;
        return $missing;
    }

    /** نسخهٔ PHP و افزونه‌ها */
    public static function environment(): array
    {
        $checks = [];
        $checks[] = ['PHP ≥ 7.4', PHP_VERSION, version_compare(PHP_VERSION, '7.4.0', '>=')];
        foreach (['pdo', 'pdo_mysql', 'mbstring', 'json', 'fileinfo', 'ctype', 'openssl'] as $ext) {
            $checks[] = ['افزونهٔ ' . $ext, extension_loaded($ext) ? 'فعال' : 'غیرفعال', extension_loaded($ext)];
        }
        $checks[] = ['GD (پردازش تصویر آواتار)', extension_loaded('gd') ? 'فعال' : 'غیرفعال — آپلود بدون پردازش مجدد', true];
        return $checks;
    }

    /**
     * ساخت/تکمیل ساختار. @return array{created: string[], altered: array<string, string[]>, errors: string[]}
     */
    public static function ensureSchema(): array
    {
        $sqlite = Database::isSqlite();
        $report = ['created' => [], 'altered' => [], 'errors' => []];
        foreach (Schema::tables() as $name => $spec) {
            $full = Database::t($name);
            if (!Database::tableExists($name)) {
                try {
                    Database::pdo()->exec(Schema::createTable($full, $name, $spec, $sqlite));
                    foreach (Schema::indexStatements($full, $name, $spec, $sqlite) as $idx) { Database::pdo()->exec($idx); }
                    $report['created'][] = $name;
                } catch (\Throwable $e) {
                    $report['errors'][] = "CREATE $name: " . $e->getMessage();
                    Logger::error("install: create $name failed", ['e' => $e->getMessage()]);
                }
                continue;
            }
            // جدول موجود (مثلاً از v1): ستون‌های غایب را اضافه کن
            $existing = array_keys(Database::columns($name));
            foreach ($spec['columns'] as $col => $c) {
                if (in_array($col, $existing, true)) { continue; }
                try {
                    $ddl = Schema::columnDef($c, $sqlite);
                    if ($sqlite && !empty($c['auto'])) { continue; } // SQLite کلید خودکار را با ALTER نمی‌پذیرد
                    Database::pdo()->exec(sprintf('ALTER TABLE %s ADD COLUMN %s %s', $sqlite ? '"' . $full . '"' : '`' . $full . '`', $sqlite ? '"' . $col . '"' : '`' . $col . '`', $ddl));
                    $report['altered'][$name][] = $col;
                } catch (\Throwable $e) {
                    $report['errors'][] = "ALTER $name.$col: " . $e->getMessage();
                }
            }
        }
        $report['dropped_fks'] = self::dropLegacyForeignKeys();
        self::$missingCache = null;   // جداول تازه ساخته شدند؛ وضعیت نصب دوباره حساب شود
        return $report;
    }

    /**
     * کلیدهای خارجی نسخهٔ قبلی را از جداولی که v2 دوباره استفاده می‌کند حذف می‌کند وقتی به جداولِ فقط-v1
     * (مثل groups) اشاره می‌کنند: در v2 اتاق‌ها در rooms هستند و این قیدها درج پیام/درخواست استراحت/حضور را
     * با خطای 1452 «Cannot add or update a child row» می‌شکنند. فقط قید حذف می‌شود، نه داده؛ قابل اجرای مکرر.
     * (SQLite در تست FK ندارد؛ آن‌جا کاری نمی‌کند.) @return array<int, string>
     */
    public static function dropLegacyForeignKeys(): array
    {
        if (Database::isSqlite()) { return []; }
        $v2 = array_map(static fn(string $t): string => Database::t($t), array_keys(Schema::tables()));
        $in = implode(',', array_fill(0, count($v2), '?'));
        $rows = Database::all("SELECT TABLE_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL AND TABLE_NAME IN ($in) AND REFERENCED_TABLE_NAME NOT IN ($in)
            GROUP BY TABLE_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME", array_merge($v2, $v2));
        $dropped = [];
        foreach ($rows as $r) {
            try {
                Database::pdo()->exec(sprintf('ALTER TABLE `%s` DROP FOREIGN KEY `%s`', (string)$r['TABLE_NAME'], (string)$r['CONSTRAINT_NAME']));
                $dropped[] = (string)$r['CONSTRAINT_NAME'] . ' (' . (string)$r['TABLE_NAME'] . ' → ' . (string)$r['REFERENCED_TABLE_NAME'] . ')';
            } catch (\Throwable $e) {
                Logger::error('install: drop legacy fk failed', ['fk' => (string)$r['CONSTRAINT_NAME'], 'e' => $e->getMessage()]);
            }
        }
        return $dropped;
    }

    /** خطاهای مرحله‌ای آخرین اجرای migrateV1 (برای نمایش در گزارش نصب) @var array<int, string> */
    public static array $migrationErrors = [];

    /**
     * مهاجرت داده‌های v1 → v2 (فقط ردیف‌هایی که هنوز منتقل نشده‌اند). @return array<string,int>
     * هر مرحله جداگانه اجرا می‌شود؛ خطای یک مرحله (مثلاً ستونِ متفاوت در جداول قدیمی) در $migrationErrors ثبت
     * می‌شود و بقیهٔ مراحل و نصب را متوقف نمی‌کند. جداول مقصد فقط وقتی وجود دارند که ensureSchema موفق بوده.
     */
    public static function migrateV1(): array
    {
        $c = static function (string $t): string { return Database::t($t); };
        $counts = ['rooms' => 0, 'members' => 0, 'pending' => 0, 'sessions' => 0, 'logs' => 0, 'events' => 0, 'users_seen' => 0];
        self::$migrationErrors = [];
        $step = static function (string $label, callable $fn) use (&$counts): void {
            try { $fn(); }
            catch (\Throwable $e) {
                self::$migrationErrors[] = $label . ': ' . $e->getMessage();
                Logger::error('install: migration step failed', ['step' => $label, 'e' => $e->getMessage()]);
            }
        };
        $has = static function (string ...$tables): bool { foreach ($tables as $t) { if (!Database::tableExists($t)) { return false; } } return true; };
        return Database::tx(static function () use ($c, $counts, $step, $has): array {
            // 1) گروه‌ها → اتاق‌ها
            $step('groups→rooms', static function () use ($c, &$counts, $has): void {
                if (!$has('groups', 'rooms')) { return; }
                $rows = Database::all("SELECT g.* FROM {$c('groups')} g LEFT JOIN {$c('rooms')} r ON r.id = g.id WHERE r.id IS NULL");
                $usedSlugs = array_map('strval', array_column(Database::all("SELECT slug FROM {$c('rooms')}"), 'slug'));
                foreach ($rows as $g) {
                    $slug = slugify((string)$g['name']);
                    if ($slug === '' || in_array($slug, $usedSlugs, true)) { $slug = 'room-' . substr((string)$g['id'], -6); }
                    $usedSlugs[] = $slug;
                    Database::insert('rooms', [
                        'id' => (string)$g['id'], 'slug' => $slug, 'code' => (string)$g['code'], 'name' => (string)$g['name'], 'description' => (string)($g['description'] ?? ''),
                        'theme' => RoomTheme::forId((string)$g['id']), 'owner_id' => (string)$g['manager_id'],
                        'is_public' => 1, 'require_approval' => 1, 'min_daily_min' => (int)($g['min_daily_min'] ?? 60), 'max_break_min' => (int)($g['max_break_min'] ?? 15),
                        'focus_mode' => (int)($g['focus_mode'] ?? 0), 'chat_enabled' => 1, 'created_at' => (string)$g['created_at'],
                    ]);
                    $counts['rooms']++;
                }
            });
            // 2) اعضا
            $step('group_members→room_members', static function () use ($c, &$counts, $has): void {
                if (!$has('group_members', 'rooms', 'room_members')) { return; }
                $counts['members'] = Database::run("INSERT INTO {$c('room_members')} (room_id, user_id, status, joined_at, decided_at)
                    SELECT gm.group_id, gm.user_id, 'active', gm.joined_at, gm.joined_at FROM {$c('group_members')} gm
                    LEFT JOIN {$c('rooms')} r ON r.id = gm.group_id
                    WHERE r.id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM {$c('room_members')} rm WHERE rm.room_id = gm.group_id AND rm.user_id = gm.user_id)")->rowCount();
            });
            // 3) درخواست‌های در انتظار
            $step('join_requests→room_members', static function () use ($c, &$counts, $has): void {
                if (!$has('join_requests', 'rooms', 'room_members')) { return; }
                $counts['pending'] = Database::run("INSERT INTO {$c('room_members')} (room_id, user_id, status, joined_at)
                    SELECT j.group_id, j.user_id, 'pending', j.created_at FROM {$c('join_requests')} j
                    LEFT JOIN {$c('rooms')} r ON r.id = j.group_id
                    WHERE r.id IS NOT NULL AND j.status = 'pending' AND NOT EXISTS (SELECT 1 FROM {$c('room_members')} rm WHERE rm.room_id = j.group_id AND rm.user_id = j.user_id)")->rowCount();
            });
            // 4) جلسه‌ها → جلسه‌های مطالعه + ثبت در study_logs
            $step('sessions→study_sessions', static function () use ($c, &$counts, $has): void {
                if (!$has('sessions', 'study_sessions', 'study_logs')) { return; }
                // جلسهٔ v1 که هنوز باز مانده (ended_at NULL) دیگر ضربانی ندارد → همان لحظهٔ شروع بسته می‌شود (بدون دقیقهٔ ساختگی)
                $counts['sessions'] = Database::run("INSERT INTO {$c('study_sessions')} (id, user_id, room_id, room_session_id, source, started_at, ended_at, minutes, date_key, created_at)
                    SELECT s.id, s.user_id, s.group_id, NULL, 'v1', s.started_at, COALESCE(s.ended_at, s.started_at), COALESCE(s.minutes, 0), s.date_key, COALESCE(s.ended_at, s.started_at) FROM {$c('sessions')} s
                    WHERE NOT EXISTS (SELECT 1 FROM {$c('study_sessions')} x WHERE x.id = s.id)")->rowCount();
                // لاگ فقط برای جلسه‌های بسته‌شده؛ جلسهٔ در حال اجرا لاگش را موقع پایان می‌گیرد (وگرنه پایان با 1062 روبه‌رو می‌شد)
                $counts['logs'] = Database::run("INSERT INTO {$c('study_logs')} (user_id, day, type, minutes, count, note, session_id, created_at)
                    SELECT s.user_id, s.date_key, 'study', s.minutes, 0, '', s.id, s.ended_at FROM {$c('study_sessions')} s
                    WHERE s.ended_at IS NOT NULL AND NOT EXISTS (SELECT 1 FROM {$c('study_logs')} l WHERE l.session_id = s.id)")->rowCount();
            });
            // 5) اسلات‌های برنامه → رویداد تقویم
            $step('plan_slots→calendar_events', static function () use ($c, &$counts, $has): void {
                if (!$has('plan_slots', 'plan_days', 'calendar_events')) { return; }
                $now = Database::pdo()->quote(Database::now());
                $counts['events'] = Database::run("INSERT INTO {$c('calendar_events')} (id, user_id, day, type, title, body, start_time, end_time, minutes, subject, done_at, source_id, created_at, updated_at)
                    SELECT sl.id, d.user_id, d.date_key, 'plan', sl.title, sl.subject, sl.start_time, sl.end_time, sl.minutes, sl.subject, CASE WHEN sl.is_done = 1 THEN $now ELSE NULL END, sl.id, $now, $now
                    FROM {$c('plan_slots')} sl JOIN {$c('plan_days')} d ON d.id = sl.day_id
                    WHERE sl.kind <> 'break' AND sl.start_time IS NOT NULL AND sl.start_time <> '' AND NOT EXISTS (SELECT 1 FROM {$c('calendar_events')} e WHERE e.source_id = sl.id)")->rowCount();
            });
            // 6) last_seen_at
            $step('users.last_seen_at', static function () use ($c, &$counts, $has): void {
                if (!$has('users')) { return; }
                $counts['users_seen'] = Database::run("UPDATE {$c('users')} SET last_seen_at = last_login WHERE last_seen_at IS NULL AND last_login IS NOT NULL")->rowCount();
            });
            // 7) ترمیم: جلسهٔ «در حال اجرا» که از قبل لاگ دارد (اجرای قبلی مهاجرت) ناسازگار است → همان لحظهٔ شروع بسته می‌شود
            $step('repair: running session with existing log', static function () use ($c, &$counts, $has): void {
                if (!$has('study_sessions', 'study_logs')) { return; }
                $counts['stale_closed'] = Database::run("UPDATE {$c('study_sessions')} SET ended_at = started_at WHERE ended_at IS NULL AND EXISTS (SELECT 1 FROM {$c('study_logs')} l WHERE l.session_id = {$c('study_sessions')}.id)")->rowCount();
            });
            return $counts;
        });
    }

    /** @return array<string, array{rows: int, status: string}> */
    public static function tableStatus(): array
    {
        $out = [];
        foreach (array_keys(Schema::tables()) as $t) {
            if (!Database::tableExists($t)) { $out[$t] = ['rows' => 0, 'status' => 'missing']; continue; }
            try { $out[$t] = ['rows' => (int)Database::val('SELECT COUNT(*) FROM ' . Database::t($t)), 'status' => 'ok']; }
            catch (\Throwable $e) { $out[$t] = ['rows' => 0, 'status' => 'error']; }
        }
        return $out;
    }

    public static function dbInfo(): array
    {
        $pdo = Database::pdo();
        $v = $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
        $cfg = Config::get('db', []);
        return ['server' => (string)$v, 'host' => (string)($cfg['DB_HOST'] ?? ''), 'name' => (string)($cfg['DB_NAME'] ?? ''), 'prefix' => Database::prefix(), 'config_file' => Config::databaseFile(Config::root())];
    }

    /** نوشتن فایل تنظیمات دیتابیس (اول خارج از ریشهٔ عمومی، وگرنه config/database.php) */
    public static function writeDatabaseConfig(array $cfg): array
    {
        $root = Config::root();
        $targets = [];
        $outside = Config::outsideDirCandidate($root);   // با open_basedir (InfinityFree) null → فقط config/ داخل پروژه
        if ($outside !== null) { $targets[] = $outside; }
        $targets[] = $root . '/config';
        $content = "<?php\n// Study Nest — تنظیمات دیتابیس (این فایل را به اشتراک نگذار؛ در گیت نادیده گرفته می‌شود)\nreturn [\n"
            . "    'DB_HOST'   => " . var_export((string)$cfg['DB_HOST'], true) . ",\n"
            . "    'DB_PORT'   => " . (int)($cfg['DB_PORT'] ?? 3306) . ",\n"
            . "    'DB_NAME'   => " . var_export((string)$cfg['DB_NAME'], true) . ",\n"
            . "    'DB_USER'   => " . var_export((string)$cfg['DB_USER'], true) . ",\n"
            . "    'DB_PASS'   => " . var_export((string)($cfg['DB_PASS'] ?? ''), true) . ",\n"
            . "    'DB_PREFIX' => " . var_export((string)($cfg['DB_PREFIX'] ?? 'sn_'), true) . ",\n"
            . "    'TEST_KEY'  => " . var_export((string)($cfg['TEST_KEY'] ?? ''), true) . ",\n"
            . "    'DEBUG'     => false,\n"
            . "];\n";
        foreach ($targets as $dir) {
            if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
            if (!is_dir($dir) || !is_writable($dir)) { continue; }
            $file = $dir . '/database.php';
            if (file_put_contents($file, $content, LOCK_EX) === false) { continue; }
            @chmod($file, 0640);
            return ['ok' => true, 'file' => $file, 'outside_root' => strpos($file, $root) !== 0];
        }
        return ['ok' => false, 'content' => $content];
    }
}

/** انتخاب تم تصویری اتاق بر اساس شناسه (پایدار) */
final class RoomTheme
{
    public static function forId(string $id): string
    {
        $sum = 0;
        foreach (str_split($id) as $ch) { $sum += ord($ch); }
        $themes = \App\Models\Room::THEMES;
        return $themes[$sum % count($themes)];
    }
}
