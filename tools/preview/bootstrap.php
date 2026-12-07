<?php
declare(strict_types=1);
/**
 * DarsBox — پیش‌نمایش محلی (فقط توسعه) با PHP-WASM + SQLite
 * ---------------------------------------------------------------------------
 * این فایل فقط توسط tools/preview/server.mjs اجرا می‌شود و هیچ نقشی در هاست ندارد.
 * • دیتابیس: SQLite در /preview/sn-preview.sqlite (به‌جای MySQL)؛ جداول با همان Installer ساخته می‌شوند
 * • نشست: PHP در حالت CLI کوکی نمی‌فرستد؛ نشست روی یک شناسهٔ ثابت ذخیره می‌شود
 * • ورود خودکار: کاربر «demo» (اطلاعات نمونه؛ فقط برای دیدن ظاهر صفحات)
 * • هدرهای HTTP به‌صورت بلوک متنی در خروجی برمی‌گردند تا سرور Node آن‌ها را به مرورگر بدهد
 */
if (PHP_SAPI === 'fpm-fcgi' || PHP_SAPI === 'apache2handler' || PHP_SAPI === 'litespeed' || PHP_SAPI === 'cgi-fcgi') { http_response_code(403); exit('preview bootstrap is for the local PHP-WASM preview only'); }
if (getenv('SN_PREVIEW') !== '1') { exit("preview bootstrap needs SN_PREVIEW=1"); }

$ROOT = dirname(__DIR__, 2);
require $ROOT . '/app/Loader.php';

use App\Core\Config;
use App\Core\Database;
use App\Core\Session;
use App\Services\Installer;

Config::load($ROOT);
Config::set('app.debug', true);
Config::set('app.preview', true);
Config::set('app.env', 'preview');
Config::set('storage.path', '/preview/storage');
Config::set('db', ['DB_HOST' => 'sqlite', 'DB_PORT' => 0, 'DB_NAME' => 'sn-preview', 'DB_USER' => '', 'DB_PASS' => '', 'DB_PREFIX' => 'sn_', 'TEST_KEY' => 'preview', 'DEBUG' => true]);
Config::set('app.url', 'https://' . (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));

// ---- درخواست: php-wasm در حالت run() خودش $_GET/$_POST را از relativeUri و body پر می‌کند ----
$uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

// ---- نشست پایدار (ذخیره روی دیسک میزبان) ----
@mkdir('/preview/sessions', 0775, true);
ini_set('session.save_path', '/preview/sessions');
Session::start();
$path = '/' . trim((string)(parse_url($uri, PHP_URL_PATH) ?? '/'), '/');
if (in_array($path, ['/', '/login', '/register', '/offline', '/pwa-diag'], true) || ($method === 'POST' && $path === '/auth/login')) {
    Session::destroy(); Session::start();   // صفحات مهمان در پیش‌نمایش هم قابل دیدن باشند
}

// ---- دیتابیس ----
$pdo = new PDO('sqlite:/preview/sn-preview.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
Database::setPdo($pdo, 'sn_');
Installer::ensureSchema();

// ---- دادهٔ نمونه و ورود خودکار ----
$demo = \App\Models\User::findByUsername('demo');
if ($demo === null) {
    Database::insert('users', ['id' => 'u_demo', 'username' => 'demo', 'name' => 'نمونهٔ کاربر', 'pass_hash' => password_hash('Demo1234pass', PASSWORD_DEFAULT), 'grade' => 'دوازدهم', 'school' => '', 'city' => 'تهران', 'email' => '', 'phone' => '', 'avatar_json' => '{}', 'daily_goal_min' => 180, 'is_sample' => 1, 'last_day_seen' => null, 'created_at' => Database::now(), 'last_login' => null, 'role' => 'admin', 'avatar_path' => '', 'exam_date' => null, 'bio' => '', 'last_seen_at' => Database::now(), 'pass_updated_at' => Database::now()]);
    foreach ([['sara', 'سارا'], ['reza', 'رضا'], ['mina', 'مینا']] as $i => [$un, $nm]) {
        Database::insert('users', ['id' => 'u_' . $un, 'username' => $un, 'name' => $nm, 'pass_hash' => password_hash('Demo1234pass', PASSWORD_DEFAULT), 'grade' => 'یازدهم', 'school' => '', 'city' => '', 'email' => '', 'phone' => '', 'avatar_json' => '{}', 'daily_goal_min' => 120, 'is_sample' => 1, 'last_day_seen' => null, 'created_at' => Database::now(), 'last_login' => null, 'role' => 'user', 'avatar_path' => '', 'exam_date' => null, 'bio' => '', 'last_seen_at' => gmdate('Y-m-d H:i:s', time() - $i * 120), 'pass_updated_at' => Database::now()]);
    }
    $room = \App\Services\RoomService::create('u_demo', ['name' => 'شب‌امتحان ریاضی', 'description' => 'تمرین فصل ۳ و ۴ — مشتق و کاربرد آن', 'theme' => 'gold', 'is_public' => 1, 'require_approval' => 0, 'min_daily_min' => 60, 'max_break_min' => 15, 'focus_mode' => 0]);
    foreach (['sara', 'reza'] as $un) { \App\Services\RoomService::join($room, \App\Models\User::findByUsername($un), true); }
    \App\Services\RoomService::create('u_sara', ['name' => 'مطالعهٔ فیزیک', 'description' => 'حرکت‌شناسی و دینامیک', 'theme' => 'blue', 'is_public' => 1, 'require_approval' => 1, 'min_daily_min' => 45, 'max_break_min' => 10, 'focus_mode' => 0]);
    foreach (['u_demo', 'u_sara', 'u_reza'] as $k => $uid) {
        for ($d = 0; $d < 6; $d++) {
            $day = \App\Core\Jalali::addDays(\App\Core\Jalali::today(), -$d);
            \App\Services\Stats::logEntry($uid, $day, 'study', 40 + (($k + $d) % 4) * 25, 0, '');
            if ($d % 2 === 0) { \App\Services\Stats::logEntry($uid, $day, 'test', 30, 20 + $d * 5, ''); }
        }
    }
    \App\Models\Message::post((string)$room->id, 'u_sara', 'سلام! امشب فصل ۴ را می‌خونیم؟');
    \App\Models\Message::post((string)$room->id, 'u_reza', 'بله، من ۸ می‌آیم.');
}
// ---- مقالات نمونه (فقط پیش‌نمایش؛ idempotent): فهرست/جست‌وجو/فیلتر/صفحه‌بندی/جزئیات/مرتبط + یک پیش‌نویس (۴۰۴) ----
if (\App\Models\Article::count() === 0) {
    foreach (require __DIR__ . '/sample-articles.php' as $i => $s) {
        \App\Models\Article::create(['title' => $s['title'], 'slug' => $s['slug'], 'summary' => $s['summary'], 'body_html' => $s['body'], 'category' => $s['category'],
            'cover_path' => $s['cover_path'], 'author_id' => $i % 3 === 1 ? 'u_sara' : 'u_demo', 'status' => $s['status'],
            'published_at' => gmdate('Y-m-d H:i:s', time() - (int)$s['days_ago'] * 86400 - $i * 600)]);
    }
}
// توجه: اینجا Auth::check() را صدا نمی‌زنیم تا کش Auth قبل از خواندن نشست پر نشود
if (!Session::has('uid') && !in_array($path, ['/', '/login', '/register', '/offline', '/pwa-diag'], true)) {
    $demo = \App\Models\User::findByUsername('demo');
    if ($demo !== null) {
        Database::run('INSERT OR REPLACE INTO {t:user_sessions} (sid_hash, user_id, ip, user_agent, created_at, last_seen_at, revoked_at) VALUES (?, ?, ?, ?, ?, ?, NULL)', ['preview-session', (string)$demo->id, '127.0.0.1', 'preview', Database::now(), Database::now()]);
        Session::set('uid', (string)$demo->id);
        Session::set('sid_hash', 'preview-session');
        Session::set('login_at', time());
    }
}

require $ROOT . '/index.php';
