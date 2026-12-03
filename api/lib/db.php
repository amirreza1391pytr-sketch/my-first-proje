<?php
if (!defined('SN_API')) { http_response_code(403); exit('Forbidden'); }
/**
 * Study Nest — لایهٔ دسترسی به داده (PDO)
 * همهٔ توابع $db را صریح می‌گیرند تا با MySQL واقعی و همچنین SQLite (تست محلی) کار کنند.
 * SQLها فقط ANSI/مشترک هستند (بدون NOW()، ON DUPLICATE KEY، …) تا روی MySQL 5.7+/MariaDB هاست اشتراکی اجرا شوند.
 */

function sn_config(string $key, $default = null)
{
    $cfg = isset($GLOBALS['SN_CONFIG']) ? $GLOBALS['SN_CONFIG'] : (isset($SN_CONFIG) ? $SN_CONFIG : []);
    return is_array($cfg) && array_key_exists($key, $cfg) ? $cfg[$key] : $default;
}

/** اتصال تنبل (lazy) به MySQL */
function sn_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', sn_config('DB_HOST'), (int)sn_config('DB_PORT', 3306), sn_config('DB_NAME'));
    $pdo = new PDO($dsn, (string)sn_config('DB_USER'), (string)sn_config('DB_PASS'), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 10,
    ]);
    return $pdo;
}

/** نام جدول با پیشوند */
function sn_tbl(string $name): string { return sn_config('DB_PREFIX', 'sn_') . $name; }

function sn_q(PDO $db, string $sql, array $params = []): PDOStatement { $st = $db->prepare($sql); $st->execute($params); return $st; }
function sn_all(PDO $db, string $sql, array $params = []): array { return sn_q($db, $sql, $params)->fetchAll(); }
function sn_one(PDO $db, string $sql, array $params = []): ?array { $r = sn_q($db, $sql, $params)->fetch(); return $r === false ? null : $r; }
function sn_val(PDO $db, string $sql, array $params = []) { $r = sn_q($db, $sql, $params)->fetch(PDO::FETCH_NUM); return $r === false ? null : $r[0]; }

/** اجرای چند کوئری در یک تراکنش */
function sn_tx(PDO $db, callable $fn)
{
    if ($db->inTransaction()) return $fn($db);
    $db->beginTransaction();
    try { $r = $fn($db); $db->commit(); return $r; }
    catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
}

/**
 * upsert قابل‌حمل (به‌جای INSERT … ON DUPLICATE KEY UPDATE مخصوص MySQL):
 * اگر ردیفی با $key وجود داشت UPDATE می‌شود، وگرنه INSERT؛ اگر هم‌زمان دو درخواست INSERT کردند، دومی به UPDATE برمی‌گردد.
 * $values: ستون => مقدار   |   $touch: ستونی که زمان آخرین تغییر در آن نوشته می‌شود (null = هیچ)
 */
function sn_upsert_row(PDO $db, string $table, array $key, array $values, ?string $touch = null, array $insertOnly = []): void
{
    if ($touch !== null) $values[$touch] = sn_utc();
    $keyCols = array_keys($key);
    $where = implode(' AND ', array_map(function ($c) { return "$c = ?"; }, $keyCols));
    $exists = sn_val($db, "SELECT 1 FROM $table WHERE $where", array_values($key));
    if ($exists) {
        $sets = implode(', ', array_map(function ($c) { return "$c = ?"; }, array_keys($values)));
        sn_q($db, "UPDATE $table SET $sets WHERE $where", array_merge(array_values($values), array_values($key)));
        return;
    }
    $insCols = array_merge(array_keys($values), array_keys($insertOnly));
    $insVals = array_merge(array_values($values), array_values($insertOnly));
    $cols = array_merge($keyCols, $insCols);
    $ph = implode(',', array_fill(0, count($cols), '?'));
    try {
        sn_q($db, "INSERT INTO $table (" . implode(',', $cols) . ') VALUES (' . $ph . ')', array_merge(array_values($key), $insVals));
    } catch (PDOException $e) {
        if (!in_array((string)$e->getCode(), ['23000', '23505'], true)) throw $e;   // کلید تکراری → مسیر UPDATE
        $sets = implode(', ', array_map(function ($c) { return "$c = ?"; }, array_keys($values)));
        sn_q($db, "UPDATE $table SET $sets WHERE $where", array_merge(array_values($values), array_values($key)));
    }
}

/** کد خطای MySQL از پیام PDOException (مثل 1044، 1045، 2002) — برای تشخیص بدون افشای جزئیات */
function sn_pdo_code(Throwable $e): ?string
{
    if (preg_match('/\[(\d{3,5})\]/', $e->getMessage(), $m)) return $m[1];
    $c = (string)$e->getCode();
    return preg_match('/^\d{4}$/', $c) ? $c : null;
}
/** راهنمای فارسی برای خطاهای رایج اتصال */
function sn_pdo_hint(Throwable $e): string
{
    $msg = $e->getMessage(); $code = sn_pdo_code($e);
    if ($code === '1044') return 'نام دیتابیس (DB_NAME) اشتباه است یا کاربر MySQL به این دیتابیس اختصاص داده نشده (پنل → MySQL Databases → Add User To Database). هاست/کاربر/رمز درست‌اند.';
    if ($code === '1045') return 'نام کاربری یا رمز MySQL (DB_USER/DB_PASS) اشتباه است. DB_HOST درست است.';
    if (in_array($code, ['2002', '2003', '2006'], true) || stripos($msg, 'getaddrinfo') !== false || stripos($msg, 'No such file') !== false) return 'DB_HOST اشتباه است (نام هاست MySQL را از پنل کپی کن؛ «localhost» نیست) یا پورت.';
    if (strpos($msg, 'could not find driver') !== false) return 'افزونهٔ pdo_mysql در این نسخهٔ PHP فعال نیست؛ نسخهٔ PHP را در پنل عوض کن.';
    if (stripos($msg, 'Unknown database') !== false) return 'دیتابیس با این نام وجود ندارد؛ DB_NAME را از «List of MySQL Databases» پنل کپی کن.';
    return 'خطای اتصال به MySQL.';
}

// ------------------------------------------------------------------ زمان
function sn_utc(?int $ts = null): string { return gmdate('Y-m-d H:i:s', $ts === null ? time() : $ts); }
function sn_utc_ms(?int $ts = null): string { $t = $ts === null ? microtime(true) : ($ts / 1000); return gmdate('Y-m-d H:i:s', (int)$t) . '.' . str_pad((string)((int)round(($t - floor($t)) * 1000)), 3, '0', STR_PAD_LEFT); }

/** ISO-8601 کلاینت (2026-12-02T21:13:28.000Z) → 'Y-m-d H:i:s' UTC ؛ نامعتبر → null */
function sn_dt_from_iso($iso): ?string
{
    if (!is_string($iso) || $iso === '') return null;
    $ts = strtotime($iso);
    if ($ts === false) return null;
    // کسر ثانیه (دقت میلی‌ثانیه) حفظ می‌شود تا مقایسهٔ «created_at > since» دقیق باشد
    $frac = preg_match('/\.(\d{1,6})/', $iso, $m) ? '.' . str_pad(substr($m[1], 0, 3), 3, '0') : '';
    return gmdate('Y-m-d H:i:s', $ts) . $frac;
}
/** 'Y-m-d H:i:s[.vvv]' UTC → ISO با Z (کسر ثانیه حفظ می‌شود) */
function sn_iso($dt): ?string
{
    if (!is_string($dt) || $dt === '') return null;
    $frac = (strlen($dt) > 19 && $dt[19] === '.') ? '.' . str_pad(substr($dt, 20, 3), 3, '0') : '';
    return str_replace(' ', 'T', substr($dt, 0, 19)) . $frac . 'Z';
}
/** 'Y-m-d H:i:s' UTC → epoch ms */
function sn_ms($dt): ?int
{
    if (!is_string($dt) || $dt === '') return null;
    $t = strtotime(substr($dt, 0, 19) . ' UTC');
    if ($t === false) return null;
    $frac = substr($dt, 19);
    $frac = (is_string($frac) && $frac !== '' && is_numeric($frac)) ? (float)$frac : 0.0;
    return (int)round($t * 1000 + $frac * 1000);
}
/** 'Y-m-d H:i:s' (UTC) → epoch seconds */
function sn_ts($dt): ?int { if (!is_string($dt) || $dt === '') return null; $t = strtotime(substr($dt, 0, 19) . ' UTC'); return $t === false ? null : $t; }

// ------------------------------------------------------------------ شناسه‌ها
/** هم‌شکلِ U.uid در کلاینت: prefix + base36(ms) + ۶ کاراکتر تصادفی */
function sn_uid(string $prefix): string
{
    return $prefix . '_' . base_convert((string)(int)floor(microtime(true) * 1000), 10, 36) . substr(bin2hex(random_bytes(4)), 0, 6);
}
/** کد گروه مثل کلاینت: SN-7K3Q9 (بدون حروف مبهم) */
function sn_group_code(): string
{
    $chars = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $s = '';
    for ($i = 0; $i < 5; $i++) $s .= $chars[random_int(0, strlen($chars) - 1)];
    return 'SN-' . $s;
}
/** آواتار: فقط کلیدهای مجدد با مقدار عددی محدود → JSON کوتاه و معتبر (حداکثر ۲۵۵ بایت = اندازهٔ ستون) */
function sn_avatar_json($av, string $current = '{}'): string
{
    $base = json_decode($current, true); if (!is_array($base)) $base = [];
    if (is_array($av)) {
        foreach (['skin' => [0, 5], 'hair' => [0, 4], 'hairColor' => [0, 6], 'shirt' => [0, 7], 'wall' => [0, 5], 'desk' => [0, 3]] as $k => [$lo, $hi]) {
            if (isset($av[$k]) && is_numeric($av[$k])) $base[$k] = max($lo, min($hi, (int)$av[$k]));
        }
        foreach (['glasses', 'phones', 'plant', 'lamp'] as $k) if (array_key_exists($k, $av)) $base[$k] = empty($av[$k]) ? 0 : 1;
    }
    $json = json_encode((object)$base, JSON_UNESCAPED_UNICODE);
    return is_string($json) && strlen($json) <= 255 ? $json : '{}';
}

// ------------------------------------------------------------------ محدودیت نرخ (ضد brute-force / اسپم)
/**
 * شمارندهٔ پنجره‌ای در جدول throttle. true = مجاز.
 * $count=false فقط نگاه می‌کند (بدون افزایش) — برای سقفِ «شکست‌ها» که فقط بعد از نتیجهٔ واقعی باید بشمارد.
 * اگر جدول نبود (نصب قدیمی) یک بار ساخته می‌شود؛ اگر باز نشد، محدودیت فعال نمی‌شود (fail-open) تا سایت نشکند.
 */
function sn_rate(?PDO $db, string $bucket, int $max, int $windowSec, bool $count = true): bool
{
    if (!$db instanceof PDO || $bucket === '') return true;
    $t = sn_tbl('throttle'); $bucket = mb_substr($bucket, 0, 190); $now = time();
    try {
        $row = sn_one($db, "SELECT hits, window_start FROM $t WHERE bucket = ?", [$bucket]);
        if (!$row || (int)$row['window_start'] + $windowSec <= $now) {
            if ($count) {
                try { sn_q($db, "INSERT INTO $t (bucket, hits, window_start) VALUES (?,?,?)", [$bucket, 1, $now]); }
                catch (PDOException $e) { sn_q($db, "UPDATE $t SET hits = 1, window_start = ? WHERE bucket = ?", [$now, $bucket]); }
            }
            return true;
        }
        $hits = (int)$row['hits'];
        if ($count) { $hits++; sn_q($db, "UPDATE $t SET hits = ? WHERE bucket = ?", [$hits, $bucket]); }
        if (random_int(1, 200) === 1) { try { sn_q($db, "DELETE FROM $t WHERE window_start + 86400 < ?", [$now]); } catch (Throwable $e) { /* */ } }   // خانه‌تکانی گاه‌به‌گاه
        return $hits <= $max;
    } catch (PDOException $e) {
        if ((string)$e->getCode() === '42S02' || stripos($e->getMessage(), 'no such table') !== false) {
            try { sn_q($db, "CREATE TABLE IF NOT EXISTS $t (bucket VARCHAR(190) NOT NULL, hits INT NOT NULL DEFAULT 1, window_start INT NOT NULL, PRIMARY KEY (bucket))"); } catch (Throwable $e2) { /* */ }
        } else { error_log('Study Nest rate: ' . $e->getMessage()); }
        return true;
    }
}
function sn_rate_reset(?PDO $db, string $bucket): void
{
    if (!$db instanceof PDO) return;
    try { sn_q($db, 'DELETE FROM ' . sn_tbl('throttle') . ' WHERE bucket = ?', [mb_substr($bucket, 0, 190)]); } catch (Throwable $e) { /* */ }
}

/** اعتبارسنجی شناسهٔ تولیدشده در کلاینت (مثل g_m3x9k2k3ab12cd) */
function sn_client_id($id): ?string
{
    if (!is_string($id) || !preg_match('/^[a-z]{1,2}_[a-z0-9]{6,24}$/i', $id)) return null;
    return $id;
}
function sn_is_day($d): bool { return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1; }

// ------------------------------------------------------------------ ورودی
function sn_str(array $in, string $key, int $max = 255, string $default = ''): string
{
    $v = $in[$key] ?? $default;
    if (is_array($v) || is_object($v)) return $default;
    $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', (string)$v) ?? '');   // کنترل‌ها + کاراکترهای تغییر جهت (RTL/LTR override)
    return mb_substr($v, 0, $max);
}
function sn_int(array $in, string $key, int $min, int $max, int $default): int
{
    $v = $in[$key] ?? $default;
    if (is_string($v) && !preg_match('/^-?\d+$/', trim($v))) return $default;
    if (!is_numeric($v)) return $default;
    $v = (int)$v;
    return max($min, min($max, $v));
}
function sn_bool($v): bool { return $v === true || $v === 1 || $v === '1' || $v === 'true' || $v === 'on'; }

/** خروجی JSON و پایان */
function sn_json_out(array $res, int $status = 200): void
{
    if (!headers_sent()) { header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); http_response_code($status); }
    echo json_encode($res, JSON_UNESCAPED_UNICODE | (defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0));
    exit;
}
