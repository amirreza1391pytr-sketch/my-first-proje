<?php
/**
 * Study Nest — تست اتصال و ساختار دیتابیس (برای اجرای روی هاست)
 *   api/test.php?key=<TEST_KEY از config.php>            → گزارش HTML (فارسی)
 *   api/test.php?key=<TEST_KEY>&format=json              → همان گزارش به‌صورت JSON
 * هیچ داده‌ای تغییر نمی‌کند؛ فقط یک INSERT/DELETE آزمایشی روی ردیف تاریخ ۱۹۷۰-01-01 انجام می‌دهد که وجودش مهم نیست.
 */
define('SN_API', true);
require __DIR__ . '/lib/bootstrap.php';

$key = trim((string)($_GET['key'] ?? ''));
$want = (string)sn_config('TEST_KEY', '');
if ($want === '') { http_response_code(403); exit('TEST_KEY در api/config.php خالی است. یک مقدار دلخواه (مثل sn-8f3k2q) بگذار، ذخیره کن و دوباره همین آدرس را باز کن.'); }
if ($key === '' || !hash_equals($want, $key)) { http_response_code(403); exit('کلید اشتباه است. همین صفحه را با ?key=' . $want . ' باز کن (دقیقاً همان TEST_KEY که در api/config.php نوشته‌ای: بدون فاصله، با همین حروف بزرگ/کوچک).'); }

$wantJson = (($_GET['format'] ?? '') === 'json');
$report = ['ok' => true, 'time' => sn_iso(sn_utc()), 'php' => PHP_VERSION, 'checks' => []];
$check = function (string $name, bool $pass, $detail = null) use (&$report) { $report['checks'][] = ['name' => $name, 'pass' => $pass, 'detail' => $detail]; if (!$pass) $report['ok'] = false; return $pass; };

$check('pdo_mysql', extension_loaded('pdo_mysql'), 'افزونهٔ pdo_mysql ' . (extension_loaded('pdo_mysql') ? 'فعال' : 'غیرفعال'));
$check('mbstring', extension_loaded('mbstring'), extension_loaded('mbstring') ? 'فعال' : 'غیرفعال (برای فارسی لازم است)');
$check('https', !empty($_SERVER['HTTPS']), empty($_SERVER['HTTPS']) ? 'بدون SSL — رمز عبور هنگام ورود به‌صورت رمزنگاری‌نشده ارسال می‌شود؛ SSL رایگان هاست را فعال کن.' : 'SSL فعال');

try {
    $db = sn_db();
    $check('connect', true, 'اتصال برقرار شد؛ سرور: ' . sn_val($db, 'SELECT VERSION()'));
} catch (Throwable $e) {
    $msg = $e->getMessage();
    $hint = '';
    if (strpos($msg, '1044') !== false) $hint = ' ← نام دیتابیس (DB_NAME) اشتباه است، یا کاربر MySQL به این دیتابیس اختصاص داده نشده (پنل هاست → MySQL Databases → Add User To Database). هاست/کاربر/رمز درست‌اند.';
    elseif (strpos($msg, '1045') !== false) $hint = ' → نام کاربری یا رمز MySQL (DB_USER/DB_PASS) اشتباه است. DB_HOST درست است.';
    elseif (strpos($msg, '2002') !== false || stripos($msg, 'getaddrinfo') !== false || stripos($msg, 'No such file') !== false) $hint = ' → DB_HOST اشتباه است (نام هاست MySQL را از پنل کپی کن؛ «localhost» نیست) یا پورت.';
    elseif (strpos($msg, 'could not find driver') !== false) $hint = ' → افزونهٔ pdo_mysql در این نسخهٔ PHP فعال نیست؛ نسخهٔ PHP را در پنل عوض کن.';
    $check('connect', false, $msg . $hint); $db = null;
}

if ($db) {
    $prefix = (string)sn_config('DB_PREFIX', 'sn_');
    $tables = ['users', 'auth_tokens', 'groups', 'group_members', 'join_requests', 'messages', 'break_requests', 'plans', 'plan_days', 'plan_slots', 'tasks', 'sessions', 'daily_stats', 'presence', 'learned', 'celebrations'];
    $schema = (string)sn_val($db, 'SELECT DATABASE()');
    $charset = (string)sn_val($db, 'SELECT DEFAULT_CHARACTER_SET_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$schema]);
    $check('charset', in_array($charset, ['utf8mb4'], true), 'charset دیتابیس: ' . $charset . ($charset === 'utf8mb4' ? '' : ' (پیشنهاد: utf8mb4؛ جداول خودشان utf8mb4 ساخته می‌شوند)'));

    $existing = [];
    foreach (sn_all($db, 'SELECT TABLE_NAME, TABLE_ROWS, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME LIKE ?', [$schema, $prefix . '%']) as $t) $existing[(string)$t['TABLE_NAME']] = $t;
    $tableReport = [];
    foreach ($tables as $t) {
        $name = $prefix . $t;
        $exists = isset($existing[$name]);
        $cols = $exists ? (int)sn_val($db, 'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?', [$schema, $name]) : 0;
        $rows = $exists ? (int)sn_val($db, "SELECT COUNT(*) FROM `$name`") : 0;
        $tableReport[$name] = ['exists' => $exists, 'columns' => $cols, 'rows' => $rows, 'engine' => $exists ? null : null];
        $check('table:' . $name, $exists, $exists ? "$cols ستون، $rows ردیف" : 'وجود ندارد — schema.sql را import کن');
    }
    $report['tables'] = $tableReport;

    // کلیدهای خارجی مورد انتظار
    $wantFk = ['fk_token_user', 'fk_groups_manager', 'fk_members_group', 'fk_members_user', 'fk_join_group', 'fk_join_user', 'fk_join_decider', 'fk_messages_group', 'fk_messages_user', 'fk_break_group', 'fk_break_user', 'fk_break_decider', 'fk_plans_user', 'fk_plan_days_user', 'fk_slots_day', 'fk_tasks_user', 'fk_sessions_user', 'fk_sessions_group', 'fk_daily_user', 'fk_presence_user', 'fk_presence_group', 'fk_learned_user'];
    $haveFk = array_map(function ($r) { return (string)$r['CONSTRAINT_NAME']; }, sn_all($db, 'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = ? AND CONSTRAINT_TYPE = ? AND TABLE_NAME LIKE ?', [$schema, 'FOREIGN KEY', $prefix . '%']));
    $missingFk = array_values(array_diff($wantFk, $haveFk));
    $check('foreign-keys', !$missingFk, count($haveFk) . ' FK فعال' . ($missingFk ? ' — کم دارد: ' . implode(', ', $missingFk) : ''));

    // یگنده‌ها
    $wantUq = ['uq_users_username', 'uq_token_hash', 'uq_groups_code', 'uq_join_group_user', 'uq_messages_id', 'uq_plan_days_user_date'];
    $haveUq = array_map(function ($r) { return (string)$r['CONSTRAINT_NAME']; }, sn_all($db, 'SELECT DISTINCT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = ? AND CONSTRAINT_TYPE = ? AND TABLE_NAME LIKE ?', [$schema, 'UNIQUE', $prefix . '%']));
    $missingUq = array_values(array_diff($wantUq, $haveUq));
    $check('unique-keys', !$missingUq, count($haveUq) . ' UNIQUE' . ($missingUq ? ' — کم دارد: ' . implode(', ', $missingUq) : ''));

    // تست نوشتن (بی‌خطر)
    try {
        $existed = (bool)sn_val($db, 'SELECT 1 FROM ' . sn_tbl('celebrations') . ' WHERE date_key = ?', ['1970-01-01']);
        if (!$existed) sn_q($db, 'INSERT INTO ' . sn_tbl('celebrations') . ' (date_key, payload_json, created_at) VALUES (?,?,?)', ['1970-01-01', '[]', sn_utc()]);
        if (!$existed) sn_q($db, 'DELETE FROM ' . sn_tbl('celebrations') . ' WHERE date_key = ? AND payload_json = ?', ['1970-01-01', '[]']);
        $check('write', true, 'INSERT/DELETE آزمایشی موفق');
    } catch (Throwable $e) { $check('write', false, $e->getMessage()); }

    try { $report['grants'] = array_map(function ($r) { return implode(' ', array_values($r)); }, sn_all($db, 'SHOW GRANTS')); } catch (Throwable $e) { $report['grants'] = ['(SHOW GRANTS در دسترس نیست)']; }
}

if ($wantJson) { header('Content-Type: application/json; charset=utf-8'); echo json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT); exit; }

$pass = count(array_filter($report['checks'], function ($c) { return $c['pass']; }));
$total = count($report['checks']);
?><!doctype html>
<html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>Study Nest — تست دیتابیس</title>
<style>body{font-family:Tahoma,sans-serif;background:#0f172a;color:#e2e8f0;padding:24px;line-height:1.7}h1{font-size:20px}table{border-collapse:collapse;width:100%;margin:12px 0}td,th{border:1px solid #334155;padding:8px 10px;text-align:right;font-size:14px}.ok{color:#34d399}.bad{color:#f87171}.muted{color:#94a3b8}code{background:#1e293b;padding:2px 6px;border-radius:6px;direction:ltr;display:inline-block}</style></head>
<body>
<h1>🧪 تست اتصال Study Nest به MySQL</h1>
<p>نتیجه: <b class="<?= $report['ok'] ? 'ok' : 'bad' ?>"><?= $report['ok'] ? 'همه‌چیز سالم است ✅' : 'مشکل پیدا شد ❌' ?></b> — <?= $pass ?> از <?= $total ?> بررسی موفق · PHP <?= htmlspecialchars($report['php']) ?> · <?= htmlspecialchars($report['time']) ?></p>
<table><tr><th>بررسی</th><th>نتیجه</th><th>جزئیات</th></tr>
<?php foreach ($report['checks'] as $c): ?>
<tr><td><?= htmlspecialchars($c['name']) ?></td><td class="<?= $c['pass'] ? 'ok' : 'bad' ?>"><?= $c['pass'] ? '✓' : '✗' ?></td><td class="muted"><?= htmlspecialchars((string)($c['detail'] ?? '')) ?></td></tr>
<?php endforeach; ?></table>
<?php if (!empty($report['tables'])): ?>
<h2>جداول</h2>
<table><tr><th>جدول</th><th>ستون</th><th>ردیف</th></tr>
<?php foreach ($report['tables'] as $n => $t): ?><tr><td><code><?= htmlspecialchars($n) ?></code></td><td><?= $t['exists'] ? $t['columns'] : '—' ?></td><td><?= $t['exists'] ? $t['rows'] : '<span class="bad">موجود نیست</span>' ?></td></tr><?php endforeach; ?></table>
<?php endif; ?>
<?php if (!empty($report['grants'])): ?><h2>دسترسی‌های کاربر MySQL</h2><ul><?php foreach ($report['grants'] as $g): ?><li><code><?= htmlspecialchars($g) ?></code></li><?php endforeach; ?></ul><?php endif; ?>
</body></html>
