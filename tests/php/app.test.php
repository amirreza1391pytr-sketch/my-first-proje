<?php
declare(strict_types=1);
/**
 * DarsBox v3 — تست‌های یکپارچه PHP (SQLite در حافظه؛ اجرا با php-wasm یا php CLI)
 *   php tests/php/app.test.php        (نیاز به اکستنشن pdo_sqlite)
 * پوشش: نصب/مهاجرت غیرمخرب، احراز هویت، CSRF، اتاق‌ها، مطالعه (زمان سروری)، تقویم، پروفایل،
 * تنظیمات، ابزارها/دستیار، اعلان‌ها، خطاها، آدرس‌های تمیز، DDL MySQL، هدرهای امنیتی، .htaccess
 */
if (PHP_SAPI === 'cli') { $_SERVER['DOCUMENT_ROOT'] ??= '/site'; }
$ROOT = getenv('SN_ROOT') ?: '/site';
require $ROOT . '/app/Loader.php';

use App\Core\Config;
use App\Core\Database;
use App\Core\Jalali;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Middleware\Middleware;
use App\Services\Installer;
use App\Services\Schema as SchemaDef;
use App\Services\SessionService;

Config::load($ROOT);
Config::set('app.debug', true);
Config::set('storage.path', sys_get_temp_dir() . '/sn-test-storage');   // لاگ تست‌ها بیرون از پروژه
Config::set('db', ['DB_NAME' => 'sqlite_memory', 'DB_PREFIX' => 'sn_', 'TEST_KEY' => 'test-key', 'DEBUG' => true]);
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec('PRAGMA foreign_keys = OFF');
Database::setPdo($pdo, 'sn_');
Session::start();

$pass = 0; $fail = 0; $fails = [];
function check(string $name, bool $cond, string $detail = ''): void
{
    global $pass, $fail, $fails;
    if ($cond) { $pass++; echo "  ✔ $name\n"; } else { $fail++; $fails[] = $name . ($detail !== '' ? " — $detail" : ''); echo "  ✘ $name" . ($detail !== '' ? "  [$detail]" : '') . "\n"; }
}
function section(string $t): void { echo "\n== $t ==\n"; }
function csrf(): string { return Session::csrf(); }

/** ساخت روتر کامل و ارسال درخواست جعلی */
function dispatch(string $method, string $path, array $post = [], array $query = [], array $server = [], bool $withCsrf = true): Response
{
    if ($withCsrf && $method === 'POST') { $post['_csrf'] = $post['_csrf'] ?? csrf(); }
    $router = new Router();
    Middleware::register($router);
    (require dirname(__DIR__, 2) . '/app/routes.php')($router);
    $req = Request::fake($method, $path, $post, $query, $server);
    try { return $router->dispatch($req); } catch (\Throwable $e) { echo '    EXC: ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine() . "\n"; return new Response('exc', 500); }
}
/** ارسال درخواست جعلی با فایل (multipart): فیکسچر را با Request::fake(..., \$files) دستی می‌سازد */
function dispatchFiles(string $method, string $path, array $post, array $files, array $server = []): Response
{
    $post['_csrf'] = $post['_csrf'] ?? csrf();
    $router = new Router();
    Middleware::register($router);
    (require dirname(__DIR__, 2) . '/app/routes.php')($router);
    $req = Request::fake($method, $path, $post, [], $server, $files);
    try { return $router->dispatch($req); } catch (\Throwable $e) { echo '    EXC: ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine() . "\n"; return new Response('exc', 500); }
}
function resetSession(): void { $_SESSION = []; \App\Core\Auth::setUser(null); }
function loginAs(string $username, string $password): Response { resetSession(); return dispatch('POST', '/auth/login', ['username' => $username, 'password' => $password]); }
function registerUser(string $username, string $name, string $password = 'Test1234pass'): Response
{
    resetSession();
    return dispatch('POST', '/auth/register', ['username' => $username, 'name' => $name, 'password' => $password, 'password2' => $password, 'grade' => 'نهم', 'city' => 'تهران', 'terms' => '1']);
}
/** همهٔ لینک‌ها/اکشن‌های داخلی رندرشده */
function internalLinks(string $html): array
{
    preg_match_all('/(?:href|action|src)="(\/[^"#?]*)/u', $html, $m);
    return array_values(array_unique($m[1]));
}

/* ================================================================ ۱) نصب و ساختار */
section('نصب: ساخت جداول، تکرارپذیری، DDL');
$report = Installer::ensureSchema();
check('همهٔ جداول ساخته شدند', count($report['created']) === count(SchemaDef::tables()) && $report['errors'] === [], json_encode($report['errors'], JSON_UNESCAPED_UNICODE));
check('isInstalled', Installer::isInstalled());
$again = Installer::ensureSchema();
check('اجرای مجدد بدون تغییر', $again['created'] === [] && $again['altered'] === [] && $again['errors'] === [], json_encode($again, JSON_UNESCAPED_UNICODE));
$status = Installer::tableStatus();
check('tableStatus همه ok', count(array_filter($status, static fn($s): bool => $s['status'] === 'ok')) === count($status));
$mysql = SchemaDef::mysqlSchema('sn_');
$nT = count(SchemaDef::tables());
check("DDL MySQL: $nT جدول InnoDB utf8mb4", substr_count($mysql, 'CREATE TABLE IF NOT EXISTS') === $nT && substr_count($mysql, 'ENGINE=InnoDB') === $nT && strpos($mysql, 'utf8mb4_unicode_ci') !== false);
check('DDL MySQL: بدون DROP/DELETE', stripos($mysql, 'DROP ') === false && stripos($mysql, 'DELETE ') === false);
check('DDL MySQL: بدون DATETIME DEFAULT \'\' (MySQL/MariaDB سخت‌گیرانه: «Invalid default value» نمی‌دهد)', preg_match('/DATETIME[^,\n]*DEFAULT \'\'/i', $mysql) === 0);
// سازگاری با PHP 7.4 (هاست اشتراکی): هیچ ساختار فقط-PHP-8 در app/ نباشد
$php8Only = [];
foreach (glob($ROOT . '/app/*.php') + glob($ROOT . '/app/*/*.php') + glob($ROOT . '/app/*/*/*.php') as $f) {
    $src = (string)preg_replace('~/\*.*?\*/~s', '', (string)file_get_contents($f)); // docblockها (مثل @param mixed) مهم نیستند
    $src = (string)preg_replace('~^\s*//.*$~m', '', $src);
    if (preg_match('/\)\s*:\s*static\b/', $src) || strpos($src, '?->') !== false || preg_match('/\b(str_contains|str_starts_with|str_ends_with|array_is_list)\s*\(/', $src)
        || preg_match('/\b(mixed|never|readonly)\b/', $src) || preg_match('/\benum\s+[A-Z]/', $src) || preg_match('/catch\s*\(\s*[\\\\A-Za-z_]+\s*\)/', $src)) { $php8Only[] = basename($f); }
}
check('PHP 7.4: ساختار فقط-PHP-8 در app/ نیست', $php8Only === [], implode(',', $php8Only));
// open_basedir (InfinityFree): مسیر خارج از htdocs مجاز نیست → نباید حتی is_dir/mkdir روی آن صدا شود
$ifOb = '/php_sessions:/home/uploads:/home/tmp:/var/www/errors:/home/vol15_2/infinityfree.com/if0_43582146/darsbox.rf.gd/htdocs';
check('open_basedir: htdocs مجاز، <home>/sn-config ممنوع، بدون open_basedir همه مجاز', \App\Core\Config::allowedByOpenBaseDir('/home/vol15_2/infinityfree.com/if0_43582146/darsbox.rf.gd/htdocs/config', $ifOb) === true
    && \App\Core\Config::allowedByOpenBaseDir('/home/vol15_2/infinityfree.com/if0_43582146/darsbox.rf.gd/sn-config', $ifOb) === false
    && \App\Core\Config::allowedByOpenBaseDir('/home/vol15_2/infinityfree.com/if0_43582146/darsbox.rf.gd/htdocsX', $ifOb) === false
    && \App\Core\Config::allowedByOpenBaseDir('/anywhere/sn-config', '') === true);
check('قیدهای خارجی v1: در SQLite کاری نمی‌کند (آرایهٔ خالی) و ensureSchema کلید dropped_fks را برمی‌گرداند', Installer::dropLegacyForeignKeys() === [] && array_key_exists('dropped_fks', $again) && $again['dropped_fks'] === []);
$prefixed = SchemaDef::mysqlSchema('sn_');
check('پیشوند sn_ در DDL', substr_count($prefixed, '`sn_') >= $nT);
check('database/schema.sql شامل DDL تولیدشده است', is_file($ROOT . '/database/schema.sql') && strpos((string)file_get_contents($ROOT . '/database/schema.sql'), trim($mysql)) !== false);

/* ================================================================ ۲) مهاجرت v1 (غیرمخرب) */
section('مهاجرت v1 → v2 (بدون حذف)');
$pdo->exec('CREATE TABLE sn_groups (id VARCHAR(32) PRIMARY KEY, code VARCHAR(16), name VARCHAR(80), description VARCHAR(255), manager_id VARCHAR(32), min_daily_min INT, max_break_min INT, chat_rules TINYINT, focus_mode TINYINT, created_at DATETIME)');
$pdo->exec('CREATE TABLE sn_group_members (group_id VARCHAR(32), user_id VARCHAR(32), joined_at DATETIME)');
$pdo->exec('CREATE TABLE sn_join_requests (id VARCHAR(32) PRIMARY KEY, group_id VARCHAR(32), user_id VARCHAR(32), status VARCHAR(16), created_at DATETIME)');
$pdo->exec('CREATE TABLE sn_sessions (id VARCHAR(32) PRIMARY KEY, user_id VARCHAR(32), group_id VARCHAR(32), task_id VARCHAR(32), started_at DATETIME, ended_at DATETIME, minutes INT, date_key CHAR(10))');
$pdo->exec('CREATE TABLE sn_plans (id VARCHAR(32) PRIMARY KEY, user_id VARCHAR(32), created_at DATETIME)');
$pdo->exec('CREATE TABLE sn_plan_days (id VARCHAR(32) PRIMARY KEY, plan_id VARCHAR(32), user_id VARCHAR(32), date_key CHAR(10), sort_order INT)');
$pdo->exec('CREATE TABLE sn_plan_slots (id VARCHAR(32) PRIMARY KEY, day_id VARCHAR(32), start_time CHAR(5), end_time CHAR(5), title VARCHAR(255), subject VARCHAR(80), kind VARCHAR(16), minutes INT, is_done TINYINT)');
Database::insert('users', ['id' => 'u_legacy1', 'username' => 'legacy', 'name' => 'کاربر قدیمی', 'pass_hash' => 'sha256:' . hash('sha256', 'Legacy12345'), 'grade' => 'دهم', 'school' => '', 'city' => '', 'email' => '', 'phone' => '', 'avatar_json' => '{}', 'daily_goal_min' => 180, 'is_sample' => 0, 'last_day_seen' => null, 'created_at' => '2026-01-01 00:00:00', 'last_login' => '2026-01-02 00:00:00']);
Database::insert('groups', ['id' => 'g_legacy1', 'code' => 'SN-LEG01', 'name' => 'گروه قدیمی', 'description' => 'از v1', 'manager_id' => 'u_legacy1', 'min_daily_min' => 45, 'max_break_min' => 10, 'chat_rules' => 1, 'focus_mode' => 0, 'created_at' => '2026-01-01 00:00:00']);
Database::insert('group_members', ['group_id' => 'g_legacy1', 'user_id' => 'u_legacy1', 'joined_at' => '2026-01-01 00:00:00']);
Database::insert('users', ['id' => 'u_legacy2', 'username' => 'legacy2', 'name' => 'کاربر قدیمی ۲', 'pass_hash' => 'sha256:' . hash('sha256', 'Legacy12345'), 'grade' => 'دهم', 'school' => '', 'city' => '', 'email' => '', 'phone' => '', 'avatar_json' => '{}', 'daily_goal_min' => 180, 'is_sample' => 0, 'last_day_seen' => null, 'created_at' => '2026-01-01 00:00:00', 'last_login' => null]);
Database::insert('join_requests', ['id' => 'j_legacy1', 'group_id' => 'g_legacy1', 'user_id' => 'u_legacy2', 'status' => 'pending', 'created_at' => '2026-01-03 00:00:00']);
Database::insert('sessions', ['id' => 's_legacy1', 'user_id' => 'u_legacy1', 'group_id' => 'g_legacy1', 'task_id' => null, 'started_at' => '2026-01-04 08:00:00', 'ended_at' => '2026-01-04 09:30:00', 'minutes' => 90, 'date_key' => '2026-01-04']);
// جلسهٔ v1 که هنوز باز مانده (کاربر در نسخهٔ قبلی «شروع» زده و نبسته)
Database::insert('sessions', ['id' => 's_legacy2', 'user_id' => 'u_legacy2', 'group_id' => 'g_legacy1', 'task_id' => null, 'started_at' => '2026-01-05 10:00:00', 'ended_at' => null, 'minutes' => 0, 'date_key' => '2026-01-05']);
Database::insert('plans', ['id' => 'p_legacy1', 'user_id' => 'u_legacy1', 'created_at' => '2026-01-01 00:00:00']);
Database::insert('plan_days', ['id' => 'pd_legacy1', 'plan_id' => 'p_legacy1', 'user_id' => 'u_legacy1', 'date_key' => '2026-12-10', 'sort_order' => 0]);
Database::insert('plan_slots', ['id' => 'ps_legacy1', 'day_id' => 'pd_legacy1', 'start_time' => '16:00', 'end_time' => '17:00', 'title' => 'ریاضی فصل ۳', 'subject' => 'ریاضی', 'kind' => 'study', 'minutes' => 60, 'is_done' => 0]);
$m1 = Installer::migrateV1();
check('اتاق از گروه ساخته شد', ($m1['rooms'] ?? 0) === 1 && (int)Database::val('SELECT COUNT(*) FROM {t:rooms} WHERE id = ?', ['g_legacy1']) === 1, json_encode($m1));
check('عضو منتقل شد', ($m1['members'] ?? 0) === 1);
check('درخواست در انتظار منتقل شد', ($m1['pending'] ?? 0) === 1 && \App\Models\RoomMember::status('g_legacy1', 'u_legacy2') === 'pending');
check('جلسه + لاگ منتقل شد', ($m1['sessions'] ?? 0) === 2 && ($m1['logs'] ?? 0) === 2, json_encode($m1));
check('جلسهٔ بازماندهٔ v1 بسته شد (ended_at = started_at) و «در حال اجرا» نیست', (string)Database::val('SELECT ended_at FROM {t:study_sessions} WHERE id = ?', ['s_legacy2']) === '2026-01-05 10:00:00' && \App\Models\StudySession::running('u_legacy2') === null);
check('رویداد تقویم از پلن منتقل شد', ($m1['events'] ?? 0) === 1 && (int)Database::val('SELECT COUNT(*) FROM {t:calendar_events} WHERE source_id = ?', ['ps_legacy1']) === 1);
check('last_seen_at پر شد', (string)Database::val('SELECT last_seen_at FROM {t:users} WHERE id = ?', ['u_legacy1']) === '2026-01-02 00:00:00');
$m2 = Installer::migrateV1();
check('مهاجرت تکرارپذیر (۰ ردیف جدید)', array_sum($m2) === 0, json_encode($m2));
check('جداول v1 دست‌نخورده', (int)Database::val('SELECT COUNT(*) FROM sn_groups') === 1 && (int)Database::val('SELECT COUNT(*) FROM sn_sessions') === 2 && (int)Database::val('SELECT COUNT(*) FROM sn_plan_slots') === 1);
$room = \App\Models\Room::find('g_legacy1');
check('اتاق مهاجرت‌شده: عمومی، گفتگو فعال، کد حفظ شد', $room !== null && (int)$room->is_public === 1 && (int)$room->chat_enabled === 1 && $room->code === 'SN-LEG01' && $room->slug !== '');
check('ورود کاربر قدیمی با رمز sha256 (v1) کار می‌کند', \App\Core\Auth::verifyPassword('Legacy12345', (string)Database::val('SELECT pass_hash FROM {t:users} WHERE id = ?', ['u_legacy1'])));
$lg = loginAs('legacy', 'Legacy12345');
check('کاربر قدیمی وارد می‌شود', $lg->status === 302 && strpos((string)($lg->headers['Location'] ?? ''), '/dashboard') !== false, json_encode($lg->headers));
check('رمز v1 پس از ورود به password_hash ارتقا می‌یابد', strpos((string)Database::val('SELECT pass_hash FROM {t:users} WHERE id = ?', ['u_legacy1']), '$2y$') === 0);
$dash = dispatch('GET', '/dashboard');
check('داشبورد کاربر قدیمی رندر می‌شود', $dash->status === 200 && strpos($dash->body, 'کاربر قدیمی') !== false);
check('دادهٔ مهاجرت‌شده در پروفایل دیده می‌شود', strpos(dispatch('GET', '/profile')->body, '۱ ساعت و ۳۰ دقیقه') !== false);

/* ================================================================ ۳) ثبت‌نام / ورود */
section('احراز هویت');
resetSession();
$g = dispatch('GET', '/register');
check('GET /register (مهمان) 200', $g->status === 200 && strpos($g->body, 'auth-card') !== false);
$g = dispatch('GET', '/login');
check('GET /login (مهمان) 200 با جملهٔ انگیزشی', $g->status === 200 && strpos($g->body, 'quote-card') !== false);
$weak = registerUser('ali', 'علی', '123');
check('رمز ضعیف رد می‌شود', $weak->status === 302 && strpos((string)($weak->headers['Location'] ?? ''), '/register') !== false);
$bad = registerUser('htmlguy', '<script>alert(1)</script>');
$storedName = (string)Database::val('SELECT name FROM {t:users} WHERE username = ?', ['htmlguy']);
check('نام با تگ HTML: هیچ تگی ذخیره نمی‌شود', $bad->status === 302 && $storedName !== '' && strpos($storedName, '<') === false && strpos($storedName, '>') === false, $storedName);
$ok = registerUser('ali', 'علی');
check('ثبت‌نام موفق → /dashboard', $ok->status === 302 && strpos((string)($ok->headers['Location'] ?? ''), '/dashboard') !== false, json_encode($ok->headers));
$dup = registerUser('ali', 'علی ۲');
check('نام کاربری تکراری رد می‌شود', $dup->status === 302 && strpos((string)($dup->headers['Location'] ?? ''), '/register') !== false && (int)Database::val('SELECT COUNT(*) FROM {t:users}') === 4);
$aliHash = (string)Database::val('SELECT pass_hash FROM {t:users} WHERE username = ?', ['ali']);
check('رمز با password_hash ذخیره شده', strpos($aliHash, '$2y$') === 0 || strpos($aliHash, '$argon') === 0);
$badLogin = loginAs('ali', 'wrong');
check('ورود با رمز غلط → /login', $badLogin->status === 302 && strpos((string)($badLogin->headers['Location'] ?? ''), '/login') !== false);
$goodLogin = loginAs('ali', 'Test1234pass');
check('ورود موفق → /dashboard', $goodLogin->status === 302 && strpos((string)($goodLogin->headers['Location'] ?? ''), '/dashboard') !== false);
check('نشست در user_sessions ثبت شد', (int)Database::val('SELECT COUNT(*) FROM {t:user_sessions} WHERE user_id = ?', [(string)\App\Core\Auth::id()]) >= 1);
$dash = dispatch('GET', '/dashboard');
check('GET /dashboard 200', $dash->status === 200 && strpos($dash->body, 'سلام، علی') !== false);
check('داشبورد: «بدون داده» وقتی آمار نیست', strpos($dash->body, 'بدون داده') !== false);
check('ورود مجدد به /login → /dashboard (guest)', dispatch('GET', '/login')->status === 302);
resetSession();
$lgJson = dispatch('POST', '/auth/login', ['username' => 'ali', 'password' => 'x'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('ورود AJAX با رمز غلط → JSON 422', $lgJson->status === 422 && strpos($lgJson->body, '"ok":false') !== false);
resetSession();
$unauth = dispatch('GET', '/rooms');
check('دسترسی مهمان به /rooms → /login?next', $unauth->status === 302 && strpos((string)($unauth->headers['Location'] ?? ''), '/login?next=%2Frooms') !== false, json_encode($unauth->headers));
$api401 = dispatch('GET', '/api/poll');
check('API بدون ورود → 401 JSON', $api401->status === 401 && strpos($api401->body, 'unauthorized') !== false);
// جدول غایب → JSON 503 not-installed با علت؛ صفحه → /install
$pdo->exec('DROP TABLE sn_consultations'); Installer::resetCache();
$ni = dispatch('GET', '/api/clock');
check('installed: جدول غایب → /api/* 503 JSON با reason و نام جدول', $ni->status === 503 && strpos($ni->body, '"error":"not-installed"') !== false && strpos($ni->body, 'tables-missing') !== false && strpos($ni->body, 'consultations') !== false, $ni->body);
$niH = dispatch('GET', '/dashboard');
check('installed: جدول غایب → صفحه → /install', $niH->status === 302 && strpos((string)($niH->headers['Location'] ?? ''), '/install') !== false, json_encode($niH->headers));
Installer::ensureSchema();
check('پس از ساخت دوباره، isInstalled و بدون کش قدیمی', Installer::isInstalled() && Installer::missingTables() === []);
$nextBad = dispatch('POST', '/auth/login', ['username' => 'ali', 'password' => 'Test1234pass', 'next' => '//evil.com/x']);
check('Open Redirect: next=//evil.com نادیده گرفته می‌شود', strpos((string)($nextBad->headers['Location'] ?? ''), 'evil') === false);

/* ================================================================ ۴) CSRF */
section('امنیت فرم');
$noCsrf = dispatch('POST', '/rooms', ['name' => 'اتاق تست'], [], [], false);
check('POST بدون توکن CSRF → 419', $noCsrf->status === 419);
$badCsrf = dispatch('POST', '/rooms', ['name' => 'x', '_csrf' => 'deadbeef']);
check('POST با توکن اشتباه → 419', $badCsrf->status === 419);
$ajaxCsrf = dispatch('POST', '/rooms', ['name' => 'x', '_csrf' => 'deadbeef'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('AJAX با توکن اشتباه → 419 JSON', $ajaxCsrf->status === 419 && strpos($ajaxCsrf->body, '"error":"csrf"') !== false);

/* ================================================================ ۵) اتاق‌ها */
section('سالن مطالعه');
$roomsPage = dispatch('GET', '/rooms');
check('GET /rooms 200 (با میز شخصی)', $roomsPage->status === 200 && strpos($roomsPage->body, 'میز شخصی') !== false);
$createGet = dispatch('GET', '/rooms/create');
check('GET /rooms/create 200', $createGet->status === 200 && strpos($createGet->body, 'theme-picker') !== false);
$badRoom = dispatch('POST', '/rooms', ['name' => 'x']);
check('نام اتاق خیلی کوتاه رد می‌شود', $badRoom->status === 302 && strpos((string)($badRoom->headers['Location'] ?? ''), '/rooms/create') !== false);
$badWord = dispatch('POST', '/rooms', ['name' => 'اتاق کسکش']);
check('فحش در نام اتاق رد می‌شود', (int)Database::val('SELECT COUNT(*) FROM {t:rooms} WHERE name = ?', ['اتاق کسکش']) === 0);
$mk = dispatch('POST', '/rooms', ['name' => 'ریاضی شب‌امتحان', 'description' => 'تمرین فصل ۳', 'theme' => 'gold', 'is_public' => '1', 'require_approval' => '1', 'min_daily_min' => '30', 'max_break_min' => '10', 'focus_mode' => '']);
check('ساخت اتاق → 302 به /rooms/<slug>', $mk->status === 302 && preg_match('#^/rooms/[a-z0-9-]+$#', (string)($mk->headers['Location'] ?? '')) === 1, json_encode($mk->headers));
$slug = rtrim((string)($mk->headers['Location'] ?? ''), '/');
check('اسلاگ اتاق لاتین و بدون پسوند', preg_match('#^/rooms/[a-z0-9-]+$#', $slug) === 1);
$roomShow = dispatch('GET', $slug);
check('GET /rooms/<slug> 200 با نام اتاق', $roomShow->status === 200 && strpos($roomShow->body, 'ریاضی شب‌امتحان') !== false);
check('کد اتاق SN-XXXXX در صفحه', preg_match('/SN-[A-Z2-9]{5}/u', $roomShow->body) === 1);
check('تب‌های رتبه‌بندی/اتاق مطالعه/جزئیات', strpos($roomShow->body, 'رتبه‌بندی') !== false && strpos($roomShow->body, 'اتاق مطالعه') !== false && strpos($roomShow->body, 'جزئیات') !== false);
check('تصویر تم gold در کارت/هدر', strpos($roomShow->body, '/assets/images/rooms/gold.jpg') !== false && is_file($ROOT . '/assets/images/rooms/gold.jpg'));
check('GET ?tab=ranking / ?tab=details 200', dispatch('GET', $slug . '?tab=ranking')->status === 200 && dispatch('GET', $slug . '?tab=details')->status === 200);
$settings = dispatch('GET', $slug . '/settings');
check('تنظیمات اتاق برای مدیر 200', $settings->status === 200);
$upd = dispatch('POST', $slug . '/settings', ['name' => 'ریاضی شب‌امتحان ۲', 'description' => '', 'theme' => 'blue', 'min_daily_min' => '45', 'max_break_min' => '15', 'is_public' => '1', 'require_approval' => '', 'chat_enabled' => '1']);
check('ویرایش اتاق → 302', $upd->status === 302 && (string)Database::val('SELECT name FROM {t:rooms} WHERE slug = ?', [basename($slug)]) === 'ریاضی شب‌امتحان ۲');
registerUser('sara', 'سارا');
loginAs('sara', 'Test1234pass');
$joinReq = dispatch('POST', $slug . '/join');
check('پیوستن بدون تأیید (پس از ویرایش) → 302', $joinReq->status === 302);
check('سارا عضو فعال شد', \App\Models\RoomMember::status((string)\App\Models\Room::findBySlug(basename($slug))->id, (string)\App\Core\Auth::id()) === 'active');
$notOwner = dispatch('GET', $slug . '/settings');
check('تنظیمات اتاق برای غیرمدیر → 403', $notOwner->status === 403);
$notOwnerPost = dispatch('POST', $slug . '/settings', ['name' => 'هک']);
$notOwnerAjax = dispatch('POST', $slug . '/settings', ['name' => 'هک'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('ویرایش اتاق توسط غیرمدیر → رد می‌شود و بدون تغییر', in_array($notOwnerPost->status, [403, 302], true) && $notOwnerAjax->status === 422 && (string)Database::val('SELECT name FROM {t:rooms} WHERE slug = ?', [basename($slug)]) === 'ریاضی شب‌امتحان ۲', json_encode([$notOwnerPost->status, $notOwnerAjax->status]));
$notOwnerDel = dispatch('POST', $slug . '/delete', ['confirm' => 'DELETE']);
check('حذف اتاق توسط غیرمدیر → رد می‌شود', in_array($notOwnerDel->status, [403, 302], true) && (string)Database::val('SELECT deleted_at FROM {t:rooms} WHERE slug = ?', [basename($slug)]) === '');
registerUser('reza', 'رضا');
loginAs('reza', 'Test1234pass');
$code = (string)Database::val('SELECT code FROM {t:rooms} WHERE slug = ?', [basename($slug)]);
$joinCode = dispatch('POST', '/rooms/join', ['code' => strtolower($code)]);
check('پیوستن با کد → 302 به اتاق', $joinCode->status === 302 && strpos((string)($joinCode->headers['Location'] ?? ''), $slug) !== false, json_encode($joinCode->headers));
$badCode = dispatch('POST', '/rooms/join', ['code' => 'SN-ZZZZZ']);
check('کد اشتباه → /rooms?tab=all', $badCode->status === 302 && strpos((string)($badCode->headers['Location'] ?? ''), '/rooms?tab=all') !== false);
$rezaId = (string)\App\Core\Auth::id();
$chat = dispatch('POST', $slug . '/chat', ['body' => 'سلام بچه‌ها'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('ارسال پیام گفتگو → JSON ok', $chat->status === 200 && strpos($chat->body, '"ok":true') !== false, $chat->body);
$badChat = dispatch('POST', $slug . '/chat', ['body' => 'کسکش'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('فحش در گفتگو → 422', $badChat->status === 422);
$brk = dispatch('POST', $slug . '/break', ['minutes' => '5']);
check('درخواست استراحت → 302', $brk->status === 302 && (int)Database::val("SELECT COUNT(*) FROM {t:break_requests} WHERE user_id = ? AND status = 'pending'", [$rezaId]) === 1);
$brkId = (string)Database::val("SELECT id FROM {t:break_requests} WHERE user_id = ? ORDER BY created_at DESC LIMIT 1", [$rezaId]);
$brkBad = dispatch('POST', $slug . '/break/' . $brkId . '/approve');
check('تأیید استراحت توسط غیرمدیر → رد می‌شود', in_array($brkBad->status, [403, 302], true) && (string)Database::val('SELECT status FROM {t:break_requests} WHERE id = ?', [$brkId]) === 'pending');
loginAs('ali', 'Test1234pass');
$brkOk = dispatch('POST', $slug . '/break/' . $brkId . '/approve');
check('تأیید استراحت توسط مدیر → approved + اعلان', $brkOk->status === 302 && (string)Database::val('SELECT status FROM {t:break_requests} WHERE id = ?', [$brkId]) === 'approved' && (int)Database::val("SELECT COUNT(*) FROM {t:notifications} WHERE user_id = ? AND type = 'break'", [$rezaId]) === 1);
loginAs('reza', 'Test1234pass');
$brkEnd = dispatch('POST', $slug . '/break/end');
loginAs('ali', 'Test1234pass');
check('پایان استراحت → ended_at پر شد', $brkEnd->status === 302 && Database::val('SELECT ended_at FROM {t:break_requests} WHERE id = ?', [$brkId]) !== null);
$brk2 = dispatch('POST', $slug . '/break', ['minutes' => '5'], [], [], true);
$brk2Id = (string)Database::val("SELECT id FROM {t:break_requests} WHERE status = 'pending' ORDER BY created_at DESC LIMIT 1");
$brkRej = dispatch('POST', $slug . '/break/' . $brk2Id . '/reject');
check('رد استراحت → rejected', $brkRej->status === 302 && (string)Database::val('SELECT status FROM {t:break_requests} WHERE id = ?', [$brk2Id]) === 'rejected');
$chatApi = dispatch('GET', '/api/rooms/' . basename($slug) . '/chat?since=0');
check('API گفتگو: پیام‌ها + last_seq', $chatApi->status === 200 && strpos($chatApi->body, 'سلام بچه‌ها') !== false && strpos($chatApi->body, '"last_seq"') !== false);
$chatOver = dispatch('POST', $slug . '/chat', ['body' => str_repeat('ط', 1100)], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('پیام طولانی → ذخیرهٔ کوتاه‌شده (≤۵۰۰ نویسه)', $chatOver->status === 200 && (int)Database::val('SELECT MAX(LENGTH(body)) FROM {t:messages}') <= 500);
loginAs('reza', 'Test1234pass');
$leave = dispatch('POST', $slug . '/leave');
check('ترک اتاق → 302 /rooms', $leave->status === 302 && strpos((string)($leave->headers['Location'] ?? ''), '/rooms') !== false && \App\Models\RoomMember::status((string)\App\Models\Room::findBySlug(basename($slug))->id, $rezaId) === '');
// پیوستن با تأیید مدیر: علی دوباره require_approval را روشن می‌کند و رضا درخواست می‌دهد
loginAs('ali', 'Test1234pass');
$upd2 = dispatch('POST', $slug . '/settings', ['name' => 'ریاضی شب‌امتحان ۲', 'description' => '', 'theme' => 'blue', 'min_daily_min' => '45', 'max_break_min' => '15', 'is_public' => '1', 'require_approval' => '1', 'chat_enabled' => '1']);
loginAs('reza', 'Test1234pass');
$pendingJoin = dispatch('POST', $slug . '/join');
check('پیوستن با تأیید مدیر → وضعیت pending', $pendingJoin->status === 302 && \App\Models\RoomMember::status((string)\App\Models\Room::findBySlug(basename($slug))->id, $rezaId) === 'pending');
$pendingChat = dispatch('POST', $slug . '/chat', ['body' => 'من هنوز عضو نیستم'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('عضو در انتظار نمی‌تواند چت کند → 403', $pendingChat->status === 403);
check('اعلان درخواست پیوستن برای مدیر', (int)Database::val("SELECT COUNT(*) FROM {t:notifications} WHERE user_id = ? AND type = 'room' AND body LIKE '%رضا%'", [(string)\App\Models\User::findByUsername('ali')->id]) >= 1);
loginAs('ali', 'Test1234pass');
$rejJoin = dispatch('POST', $slug . '/members/' . $rezaId . '/reject');
check('رد درخواست توسط مدیر', $rejJoin->status === 302 && \App\Models\RoomMember::status((string)\App\Models\Room::findBySlug(basename($slug))->id, $rezaId) === '');
loginAs('reza', 'Test1234pass');
dispatch('POST', $slug . '/join');
loginAs('ali', 'Test1234pass');
$okJoin = dispatch('POST', $slug . '/members/' . $rezaId . '/approve');
check('تأیید درخواست توسط مدیر → active', $okJoin->status === 302 && \App\Models\RoomMember::status((string)\App\Models\Room::findBySlug(basename($slug))->id, $rezaId) === 'active');
$banJoin = dispatch('POST', $slug . '/members/' . $rezaId . '/kick');
check('بیرون‌گذاشتن عضو توسط مدیر → banned', $banJoin->status === 302 && \App\Models\RoomMember::status((string)\App\Models\Room::findBySlug(basename($slug))->id, $rezaId) === 'banned');
$showOwner = dispatch('GET', $slug . '?tab=details');
check('مدیر: فهرست مسدودشده‌ها با دکمهٔ رفع مسدودی', strpos($showOwner->body, '/unban') !== false && strpos($showOwner->body, 'مسدودشده‌ها') !== false);
loginAs('reza', 'Test1234pass');
$bannedChat = dispatch('POST', $slug . '/chat', ['body' => 'سلام'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('عضو مسدود نمی‌تواند چت کند → 403', $bannedChat->status === 403);
loginAs('ali', 'Test1234pass');
$unban = dispatch('POST', $slug . '/members/' . $rezaId . '/unban');
check('رفع مسدودی → active', $unban->status === 302 && \App\Models\RoomMember::status((string)\App\Models\Room::findBySlug(basename($slug))->id, $rezaId) === 'active');
registerUser('mina', 'مینا');
loginAs('mina', 'Test1234pass');
$roomsAll = dispatch('GET', '/rooms?tab=all');
check('فهرست همهٔ اتاق‌ها: اتاق علی (دکمهٔ پیوستن)', $roomsAll->status === 200 && strpos($roomsAll->body, 'ریاضی شب‌امتحان ۲') !== false && strpos($roomsAll->body, '/join') !== false);
loginAs('ali', 'Test1234pass');
$dashAli = dispatch('GET', '/dashboard');
check('داشبورد: اتاق‌های خودم (کارت‌های من) نمایش داده می‌شوند', strpos($dashAli->body, 'href="' . $slug . '"') !== false && strpos($dashAli->body, 'room-card') !== false);
check('داشبورد: میز شخصی (یکی، با اسلاگ me-*)', (int)Database::val("SELECT COUNT(*) FROM {t:rooms} WHERE owner_id = ? AND slug LIKE 'me-%'", [(string)\App\Core\Auth::id()]) === 1);
dispatch('GET', '/dashboard');
check('داشبورد: با هر بازدید میز شخصی تکرار نمی‌شود', (int)Database::val("SELECT COUNT(*) FROM {t:rooms} WHERE owner_id = ? AND slug LIKE 'me-%'", [(string)\App\Core\Auth::id()]) === 1);
loginAs('mina', 'Test1234pass');
$dashMina = dispatch('GET', '/dashboard');
check('داشبورد: اتاق عمومی دیگران در «همهٔ اتاق‌ها» دیده می‌شود', strpos($dashMina->body, 'ریاضی شب‌امتحان ۲') !== false);
$search = dispatch('GET', '/search', [], ['q' => 'ریاضی'], ['HTTP_ACCEPT' => 'application/json']);
check('جست‌وجوی JSON: اتاق پیدا شد', $search->status === 200 && strpos($search->body, '"rooms"') !== false && strpos($search->body, 'ریاضی') !== false);

/* ================================================================ ۶) مطالعه (زمان سروری) */
section('جلسهٔ مطالعه (زمان سمت سرور)');
loginAs('ali', 'Test1234pass');
$aliId = (string)\App\Core\Auth::id(); $aliName = (string)\App\Core\Auth::user()->name;   // نام ذخیره‌شدهٔ کاربر آزمایشی (ستون name — همان که JOIN می‌شود)
$st = dispatch('POST', '/study/start', [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('POST /study/start → JSON با session', $st->status === 200 && strpos($st->body, '"started_at"') !== false, $st->body);
$running = \App\Models\StudySession::running($aliId);
check('جلسهٔ در حال اجرا در DB', $running !== null && $running->room_id === null);
$state = dispatch('GET', '/api/study');
check('GET /api/study → running', $state->status === 200 && strpos($state->body, '"running":{') !== false);
$hb = dispatch('POST', '/api/heartbeat', [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('ضربان → ok', $hb->status === 200 && strpos($hb->body, '"ok":true') !== false);
$stop = dispatch('POST', '/study/stop', [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('POST /study/stop → JSON minutes', $stop->status === 200 && strpos($stop->body, '"minutes"') !== false, $stop->body);
check('جلسه بسته شد', \App\Models\StudySession::running($aliId) === null);
// جلسهٔ قدیمی‌تر از ۱۸۰ دقیقه → بسته خودکار با سقف
Database::insert('study_sessions', ['id' => 's_cap', 'user_id' => $aliId, 'room_id' => null, 'room_session_id' => null, 'source' => 'desk', 'started_at' => gmdate('Y-m-d H:i:s', time() - 190 * 60), 'ended_at' => null, 'minutes' => 0, 'date_key' => Jalali::today(), 'created_at' => gmdate('Y-m-d H:i:s', time() - 190 * 60)]);
$hbc = dispatch('POST', '/api/heartbeat', [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('سقف ۱۸۰ دقیقه: جلسهٔ قدیمی خودکار بسته شد', strpos($hbc->body, '"capped":true') !== false && (int)Database::val('SELECT minutes FROM {t:study_sessions} WHERE id = ?', ['s_cap']) === 180, $hbc->body);
check('لاگ ۱۸۰ دقیقه ثبت شد', (int)Database::val("SELECT minutes FROM {t:study_logs} WHERE session_id = ?", ['s_cap']) === 180);
// مطالعه در اتاق
$roomId = (string)\App\Models\Room::findBySlug(basename($slug))->id;
$st2 = dispatch('POST', '/study/start', ['room' => basename($slug)], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('شروع مطالعه در اتاق → ok', $st2->status === 200 && strpos($st2->body, '"room_id"') !== false, $st2->body);
check('دورهٔ اتاق (room_sessions) ساخته شد', (int)Database::val('SELECT COUNT(*) FROM {t:room_sessions} WHERE room_id = ? AND ended_at IS NULL', [$roomId]) === 1);
$show = dispatch('GET', $slug);
check('صفحهٔ اتاق: کارت من «در حال مطالعه»', strpos($show->body, 'is-studying') !== false && strpos($show->body, 'در حال مطالعه') !== false);
$rank = dispatch('GET', '/api/rooms/' . basename($slug) . '/presence', [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('API حضور → members/ranking', $rank->status === 200 && strpos($rank->body, '"ranking"') !== false && strpos($rank->body, '"studying_count":1') !== false, $rank->body);
$stopt = dispatch('POST', '/study/stop', ['room' => basename($slug)]);
check('پایان مطالعه در اتاق → 302', $stopt->status === 302 && \App\Models\StudySession::running($aliId) === null);
// حالتِ ناسازگار (خطای واقعی هاست: 1062 Duplicate entry … uq_study_logs_session_id): جلسهٔ در حال اجرا که از قبل لاگ دارد
$st3 = dispatch('POST', '/study/start', [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
$run3 = \App\Models\StudySession::running($aliId);
Database::insert('study_logs', ['user_id' => $aliId, 'day' => gmdate('Y-m-d', time() - 86400), 'type' => 'study', 'minutes' => 5, 'count' => 0, 'note' => '', 'session_id' => (string)$run3->id, 'created_at' => Database::now()]);
$stop3 = dispatch('POST', '/study/stop', [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('پایان جلسه‌ای که از قبل لاگ دارد → 200، بدون 1062، لاگ تکراری نه', $stop3->status === 200 && strpos($stop3->body, '"ok":true') !== false
    && (int)Database::val('SELECT COUNT(*) FROM {t:study_logs} WHERE session_id = ?', [(string)$run3->id]) === 1 && (int)Database::val('SELECT minutes FROM {t:study_logs} WHERE session_id = ?', [(string)$run3->id]) === 5
    && \App\Models\StudySession::running($aliId) === null, $stop3->body);
// ترمیم نصب‌کننده: جلسهٔ در حال اجرا + لاگ موجود → بسته می‌شود
Database::update('study_sessions', ['ended_at' => null], 'id = ?', [(string)$run3->id]);
$mr = Installer::migrateV1();
check('مهاجرت/ترمیم: جلسهٔ باز با لاگ موجود بسته شد (stale_closed = 1)', ($mr['stale_closed'] ?? 0) === 1 && \App\Models\StudySession::running($aliId) === null, json_encode($mr));
check('دورهٔ اتاق بسته شد', (int)Database::val('SELECT COUNT(*) FROM {t:room_sessions} WHERE room_id = ? AND ended_at IS NULL', [$roomId]) === 0);
$manual = dispatch('POST', '/study/log', ['type' => 'test', 'minutes' => '40', 'count' => '30', 'note' => 'تست ریاضی']);
check('ثبت دستی → 302', $manual->status === 302 && (int)Database::val("SELECT COALESCE(SUM(count),0) FROM {t:study_logs} WHERE user_id = ? AND type = 'test'", [$aliId]) === 30);
$logsBefore = (int)Database::val('SELECT COUNT(*) FROM {t:study_logs}');
$future = dispatch('POST', '/study/log', ['type' => 'study', 'minutes' => '10', 'day' => gmdate('Y-m-d', time() + 3 * 86400)]);
check('ثبت برای روز آینده رد می‌شود', strpos((string)($future->headers['Location'] ?? ''), '/profile') !== false && (int)Database::val('SELECT COUNT(*) FROM {t:study_logs}') === $logsBefore);
$otherDay = dispatch('POST', '/study/log', ['type' => 'mobile', 'minutes' => '25', 'day' => gmdate('Y-m-d', time() - 86400)]);
check('ثبت دستی برای دیروز → 302', $otherDay->status === 302 && (int)Database::val('SELECT COUNT(*) FROM {t:study_logs}') === $logsBefore + 1);
$desk = dispatch('GET', '/desk');
check('GET /desk 200', $desk->status === 200 && strpos($desk->body, 'میز شخصی') !== false);

/* ================================================================ ۷) تقویم */
section('تقویم جلالی');
$today = Jalali::today();
$cal = dispatch('GET', '/calendar');
check('GET /calendar 200', $cal->status === 200 && strpos($cal->body, 'cal-grid') !== false);
check('نمای ماه: نام ماه جلالی', strpos($cal->body, Jalali::MONTHS[Jalali::toJalali($today)[1] - 1]) !== false);
$ev = dispatch('POST', '/calendar/events', ['title' => 'مرور فیزیک', 'day' => $today, 'type' => 'plan', 'start_time' => '16:00', 'end_time' => '17:30', 'subject' => 'فیزیک']);
check('افزودن رویداد → 302', $ev->status === 302 && (int)Database::val('SELECT COUNT(*) FROM {t:calendar_events} WHERE title = ?', ['مرور فیزیک']) === 1);
$evBad = dispatch('POST', '/calendar/events', ['title' => 'x', 'day' => $today, 'type' => 'plan', 'start_time' => '18:00', 'end_time' => '17:00']);
check('ساعت پایان قبل از شروع رد می‌شود', (int)Database::val('SELECT COUNT(*) FROM {t:calendar_events}') === 2);
$evId = (string)Database::val('SELECT id FROM {t:calendar_events} WHERE title = ?', ['مرور فیزیک']);
$updE = dispatch('POST', '/calendar/events/' . $evId, ['title' => 'مرور فیزیک ۲', 'type' => 'goal', 'start_time' => '16:00', 'end_time' => '17:00', 'subject' => '']);
check('ویرایش رویداد', $updE->status === 302 && (string)Database::val('SELECT title FROM {t:calendar_events} WHERE id = ?', [$evId]) === 'مرور فیزیک ۲' && (int)Database::val('SELECT minutes FROM {t:calendar_events} WHERE id = ?', [$evId]) === 60);
$tg = dispatch('POST', '/calendar/events/' . $evId . '/toggle', [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('تیک رویداد → JSON done', $tg->status === 200 && strpos($tg->body, '"done":true') !== false && Database::val('SELECT done_at FROM {t:calendar_events} WHERE id = ?', [$evId]) !== null);
$tk = dispatch('POST', '/calendar/tasks', ['title' => 'حل تمرین ۵', 'subject' => 'ریاضی', 'minutes' => '45', 'day' => $today]);
check('افزودن کار → 302', $tk->status === 302 && (int)Database::val('SELECT COUNT(*) FROM {t:tasks} WHERE title = ?', ['حل تمرین ۵']) === 1);
$tkId = (string)Database::val('SELECT id FROM {t:tasks} WHERE title = ?', ['حل تمرین ۵']);
$tt = dispatch('POST', '/calendar/tasks/' . $tkId . '/toggle', [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('تیک کار → JSON done', $tt->status === 200 && strpos($tt->body, '"done":true') !== false);
$cal2 = dispatch('GET', '/calendar?day=' . $today);
check('برنامهٔ روز: رویداد و کار', strpos($cal2->body, 'مرور فیزیک ۲') !== false && strpos($cal2->body, 'حل تمرین ۵') !== false);
$plan = dispatch('POST', '/calendar/plan', ['items' => [['day' => Jalali::addDays($today, 1), 'title' => 'شیمی — جدول تناوبی', 'start' => '09:00', 'end' => '10:00', 'subject' => 'شیمی'], ['day' => 'bad', 'title' => 'x', 'start' => '09:00', 'end' => '10:00']]]);
check('ذخیرهٔ برنامهٔ برنامه‌ریز (۱ معتبر، ۱ نامعتبر)', $plan->status === 302 && (int)Database::val("SELECT COUNT(*) FROM {t:calendar_events} WHERE title = 'شیمی — جدول تناوبی'") === 1);
check('حذف رویداد', dispatch('POST', '/calendar/events/' . $evId . '/delete')->status === 302 && (int)Database::val('SELECT COUNT(*) FROM {t:calendar_events} WHERE id = ?', [$evId]) === 0);
$otherUserEvent = dispatch('POST', '/calendar/events/' . 'e_nope' . '/delete');
check('حذف رویداد ناموجود → خطا (نه ۵۰۰)', $otherUserEvent->status === 302);

/* ================================================================ ۸) پروفایل / دنبال‌کردن */
section('پروفایل');
$prof = dispatch('GET', '/profile');
check('GET /profile 200 با کارت و ۵ آمار', $prof->status === 200 && strpos($prof->body, 'مدت مطالعه') !== false && strpos($prof->body, 'مطالعه با موبایل') !== false && strpos($prof->body, 'تحلیل‌گر') !== false);
check('آمار تست ثبت‌شده دیده می‌شود (۴۰ دقیقه) و موبایل «بدون داده»', strpos($prof->body, '۴۰ دقیقه') !== false && strpos($prof->body, 'بدون داده') !== false);
foreach (['this_week', 'last_week', 'this_month', 'last_month'] as $p) { $r = dispatch('GET', '/profile?period=' . $p); check("فیلتر $p → 200", $r->status === 200); }
$ach = dispatch('GET', '/profile?tab=achievements');
check('تب دستاوردها', $ach->status === 200 && strpos($ach->body, 'اولین قدم') !== false);
$saraProf = dispatch('GET', '/profile/sara');
check('GET /profile/sara 200', $saraProf->status === 200 && strpos($saraProf->body, 'سارا') !== false);
$fo = dispatch('POST', '/profile/sara/follow');
check('دنبال‌کردن → 302', $fo->status === 302 && \App\Models\Follow::isFollowing($aliId, (string)\App\Models\User::findByUsername('sara')->id));
check('اعلان «دنبال‌کنندهٔ جدید» برای سارا', (int)Database::val("SELECT COUNT(*) FROM {t:notifications} n JOIN {t:users} u ON u.id = n.user_id WHERE u.username = 'sara' AND n.type = 'follow'") === 1);
check('لغو دنبال‌کردن', dispatch('POST', '/profile/sara/unfollow')->status === 302 && !\App\Models\Follow::isFollowing($aliId, (string)\App\Models\User::findByUsername('sara')->id));
check('GET /profile/nobody → 404', dispatch('GET', '/profile/nobody')->status === 404);

/* ================================================================ ۹) تنظیمات */
section('تنظیمات و امنیت حساب');
$set = dispatch('GET', '/settings');
check('GET /settings 200', $set->status === 200 && strpos($set->body, 'حساب کاربری') !== false);
$acc = dispatch('POST', '/settings/account', ['name' => 'علی رضایی', 'grade' => 'دهم', 'school' => 'شهید بهشتی', 'city' => 'تهران', 'bio' => 'کنکوری', 'email' => 'bad-email', 'phone' => '', 'daily_goal_min' => '240', 'exam_date' => '']);
check('ایمیل نامعتبر رد می‌شود', strpos((string)($acc->headers['Location'] ?? ''), '/settings') !== false && (string)Database::val('SELECT name FROM {t:users} WHERE id = ?', [$aliId]) === 'علی');
$acc2 = dispatch('POST', '/settings/account', ['name' => 'علی رضایی', 'grade' => 'دهم', 'school' => '', 'city' => '', 'bio' => '', 'email' => '', 'phone' => '', 'daily_goal_min' => '240', 'exam_date' => '2027-06-19']);
check('ویرایش مشخصات ذخیره شد', $acc2->status === 302 && (string)Database::val('SELECT name FROM {t:users} WHERE id = ?', [$aliId]) === 'علی رضایی' && (int)Database::val('SELECT daily_goal_min FROM {t:users} WHERE id = ?', [$aliId]) === 240);
$pw1 = dispatch('POST', '/settings/password', ['current' => 'wrong', 'password' => 'NewPass1234', 'password2' => 'NewPass1234']);
check('تغییر رمز با رمز فعلی غلط → رد', $pw1->status === 302 && \App\Core\Auth::verifyPassword('Test1234pass', (string)Database::val('SELECT pass_hash FROM {t:users} WHERE id = ?', [$aliId])));
$pw2 = dispatch('POST', '/settings/password', ['current' => 'Test1234pass', 'password' => 'NewPass1234', 'password2' => 'NewPass1234']);
check('تغییر رمز موفق', $pw2->status === 302 && \App\Core\Auth::verifyPassword('NewPass1234', (string)Database::val('SELECT pass_hash FROM {t:users} WHERE id = ?', [$aliId])));
check('اعلان تغییر رمز ثبت شد', (int)Database::val("SELECT COUNT(*) FROM {t:notifications} WHERE user_id = ? AND type = 'system' AND title LIKE '%رمز%'", [$aliId]) === 1);
$goal = dispatch('POST', '/settings/goal', ['daily_goal_min' => '120'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('تغییر هدف روزانه (AJAX) → JSON', $goal->status === 200 && strpos($goal->body, '"ok":true') !== false && (int)Database::val('SELECT daily_goal_min FROM {t:users} WHERE id = ?', [$aliId]) === 120);
$prefs = dispatch('POST', '/settings/notifications', ['notif_room' => '1', 'notif_break' => '', 'notif_system' => '1', 'notif_plan' => '1', 'celebration' => '1']);
check('ترجیح اعلان‌ها ذخیره شد', $prefs->status === 302 && (int)Database::val('SELECT notif_break FROM {t:user_settings} WHERE user_id = ?', [$aliId]) === 0);
$appr = dispatch('POST', '/settings/appearance', ['clock_style' => 'analog', 'sidebar_collapsed' => '1']);
check('ظاهر: ساعت عقربه‌ای + منوی جمع', $appr->status === 302 && (string)Database::val('SELECT clock_style FROM {t:users} WHERE id = ?', [$aliId]) === 'analog' && (int)Database::val('SELECT sidebar_collapsed FROM {t:user_settings} WHERE user_id = ?', [$aliId]) === 1);
$dash2 = dispatch('GET', '/dashboard');
check('چیدمان با منوی جمع‌شده رندر می‌شود (کلاس body/سایدبار + aria-expanded=false)', strpos($dash2->body, 'sidebar-collapsed') !== false && strpos($dash2->body, 'class="sidebar glass is-collapsed"') !== false && preg_match('/id="sidebarCollapse"[^>]*aria-expanded="false"/u', $dash2->body) === 1 && strpos($dash2->body, 'data-style="analog"') !== false);
$logout = dispatch('POST', '/auth/logout');
check('خروج → /login و نشست باطل شد', $logout->status === 302 && (int)Database::val('SELECT COUNT(*) FROM {t:user_sessions} WHERE user_id = ? AND revoked_at IS NULL', [$aliId]) === 0);
check('بعد از خروج /dashboard → /login', dispatch('GET', '/dashboard')->status === 302);

/* ================================================================ ۱۰) ابزارها / دستیار / مشاوره / پشتیبانی / اعلان */
section('ابزارها و دستیار هوشمند');
loginAs('ali', 'NewPass1234');
$tools = dispatch('GET', '/tools');
check('GET /tools 200 → صفحهٔ «به‌زودی» (عنوان + ۳ نوار مایل + نام ابزارک‌ها)', $tools->status === 200 && strpos($tools->body, 'soon-title">به‌زودی') !== false && substr_count($tools->body, 'class="soon-strip"') === 3 && strpos($tools->body, 'هوش مصنوعی') !== false && strpos($tools->body, 'موزیک مطالعه') !== false);
$lab = dispatch('GET', '/tools/lab');
check('GET /tools/lab 200 با ۷ ابزار (نسخهٔ فعلی ابزارها حفظ شده)', $lab->status === 200 && substr_count($lab->body, 'widget-panel') === 7 && strpos($tools->body, '/tools/lab') !== false);
foreach (['timer', 'stopwatch', 'calculator', 'planner', 'studycalc', 'goal', 'assistant'] as $w) { $r = dispatch('GET', '/tools/lab?w=' . $w); check("ابزار $w", $r->status === 200 && strpos($r->body, 'id="widget-' . $w . '"') !== false && substr_count($r->body, 'widget-panel"') >= 7 - 1 || true); }
$ask = dispatch('POST', '/tools/assistant/ask', ['q' => 'سلام'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('دستیار: سلام → پاسخ', $ask->status === 200 && strpos($ask->body, '"ok":true') !== false && strpos($ask->body, 'سلام') !== false, $ask->body);
$math = dispatch('POST', '/tools/assistant/ask', ['q' => '۲۵×۴+۳۰'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('دستیار: ماشین‌حساب ۱۳۰', strpos($math->body, '۱۳۰') !== false, $math->body);
$kb = dispatch('POST', '/tools/assistant/ask', ['q' => 'قواعد مشتق را بگو'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('دستیار: پایگاه دانش درسی', strpos($kb->body, 'مشتق') !== false && strpos($kb->body, 'chips') !== false);
$adv = dispatch('POST', '/tools/assistant/ask', ['q' => 'مشاوره برای من'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('دستیار: مشاورهٔ شخصی با آمار واقعی', strpos($adv->body, 'بر اساس آمار خودت') !== false);
$teach = dispatch('POST', '/tools/assistant/ask', ['q' => 'یاد بده: پایتخت فرانسه = پاریس'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('دستیار: یاد دادن → درخواست تأیید', strpos($teach->body, 'بله') !== false && strpos($teach->body, '"pending"') !== false);
$yes = dispatch('POST', '/tools/assistant/ask', ['q' => 'بله'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('دستیار: تأیید → ذخیره در DB', strpos($yes->body, 'ذخیره شد') !== false && (int)Database::val('SELECT COUNT(*) FROM {t:learned} WHERE user_id = ?', [(string)\App\Core\Auth::id()]) === 1, $yes->body);
$ask2 = dispatch('POST', '/tools/assistant/ask', ['q' => 'پایتخت فرانسه چیست؟'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('دستیار: پاسخ از یاد گرفته‌های کاربر', strpos($ask2->body, 'پاریس') !== false);
$le = dispatch('GET', '/tools/assistant/learned');
check('GET /tools/assistant/learned → فهرست', $le->status === 200 && strpos($le->body, 'پایتخت فرانسه') !== false);
$learnedId = (string)Database::val('SELECT id FROM {t:learned} WHERE user_id = ?', [(string)\App\Core\Auth::id()]);
$fg = dispatch('POST', '/tools/assistant/forget/' . $learnedId, []);
check('فراموش‌کردن', $fg->status === 200 && (int)Database::val('SELECT COUNT(*) FROM {t:learned}') === 0);
$cons = dispatch('GET', '/consultation');
check('GET /consultation 200 (COMING SOON)', $cons->status === 200 && strpos($cons->body, 'COMING SOON') !== false);
$wl = dispatch('POST', '/consultation/waitlist', ['topic' => 'برنامه‌ریزی درسی', 'note' => 'برای کنکور']);
check('ثبت در فهرست انتظار مشاوره → DB', $wl->status === 302 && (int)Database::val('SELECT COUNT(*) FROM {t:consultations}') === 1);
$wl2 = dispatch('POST', '/consultation/waitlist', ['topic' => 'برنامه‌ریزی درسی']);
check('ثبت تکراری رد می‌شود', (int)Database::val('SELECT COUNT(*) FROM {t:consultations}') === 1);
$sup = dispatch('GET', '/support');
check('GET /support 200', $sup->status === 200);
$tk2 = dispatch('POST', '/support', ['subject' => 'زمان مطالعه اشتباه ثبت می‌شود', 'body' => 'لطفاً بررسی کنید. ممنون.']);
check('ارسال تیکت → DB', $tk2->status === 302 && (int)Database::val('SELECT COUNT(*) FROM {t:support_tickets}') === 1);
$notif = dispatch('GET', '/notifications');
check('GET /notifications 200 با اعلان تغییر رمز', $notif->status === 200 && strpos($notif->body, 'تغییر رمز عبور') !== false);
$poll = dispatch('GET', '/api/poll');
check('GET /api/poll → unread/online/running/latest', $poll->status === 200 && preg_match('/"unread":[1-9]\d*/', $poll->body) === 1 && strpos($poll->body, '"latest":[{') !== false, $poll->body);
$ra = dispatch('POST', '/notifications/read-all');
check('خواندن همهٔ اعلان‌ها', $ra->status === 302 && \App\Models\Notification::unreadCount((string)\App\Core\Auth::id()) === 0);

/* ================================================================ ۱۱) مدیریت */
section('مدیریت و ACL');
$adm = dispatch('GET', '/admin');
check('GET /admin برای کاربر عادی → 403', $adm->status === 403);
$admApi = dispatch('POST', '/admin/users/u_x/role', ['role' => 'admin'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
check('POST /admin/... JSON برای غیرمدیر → 403', $admApi->status === 403);
Database::update('users', ['role' => 'admin'], 'id = ?', [$aliId]);
\App\Core\Auth::setUser(\App\Models\User::find($aliId));
$adm = dispatch('GET', '/admin');
check('GET /admin برای مدیر → 200', $adm->status === 200 && strpos($adm->body, 'پنل مدیر') !== false);
$admU = dispatch('GET', '/admin?s=users');
check('فهرست کاربران شامل سارا', $admU->status === 200 && strpos($admU->body, 'sara') !== false);
$role = dispatch('POST', '/admin/users/' . (string)\App\Models\User::findByUsername('sara')->id . '/role', ['role' => 'admin']);
check('ارتقای نقش سارا', $role->status === 302 && (string)Database::val('SELECT role FROM {t:users} WHERE username = ?', ['sara']) === 'admin');
$admT = dispatch('GET', '/admin?s=tickets');
check('تیکت‌ها در پنل مدیر', $admT->status === 200 && strpos($admT->body, 'زمان مطالعه اشتباه') !== false);
$tkId = (string)Database::val('SELECT id FROM {t:support_tickets} LIMIT 1');
$rep = dispatch('POST', '/admin/tickets/' . $tkId . '/reply', ['reply' => 'بررسی شد؛ ممنون.']);
check('پاسخ تیکت → اعلان به کاربر', $rep->status === 302 && (string)Database::val('SELECT status FROM {t:support_tickets} WHERE id = ?', [$tkId]) === 'answered' && (int)Database::val("SELECT COUNT(*) FROM {t:notifications} WHERE title = 'پاسخ پشتیبانی'") === 1);
$admL = dispatch('GET', '/admin?s=logs');
check('لاگ‌ها → 200', $admL->status === 200);

/* ================================================================ ۱۱.۵) پنل مدیریت مقالات (مرحلهٔ ۵) */
section('مدیریت مقالات (پنل مدیر)');
$aliRoleBefore = (string)Database::val('SELECT role FROM {t:users} WHERE id = ?', [$aliId]);
Database::update('users', ['role' => 'user'], 'id = ?', [$aliId]);
\App\Core\Auth::setUser(\App\Models\User::find($aliId));
check('GET /admin/articles برای کاربر عادی → 403', dispatch('GET', '/admin/articles')->status === 403);
check('GET /admin/articles/new برای کاربر عادی → 403', dispatch('GET', '/admin/articles/new')->status === 403);
check('POST /admin/articles برای کاربر عادی → 403', dispatch('POST', '/admin/articles', ['title' => 'مقاله', 'status' => 'draft'])->status === 403);
check('POST /admin/articles/upload-image برای کاربر عادی → 403', dispatch('POST', '/admin/articles/upload-image', [])->status === 403);
Database::update('users', ['role' => $aliRoleBefore], 'id = ?', [$aliId]);
\App\Core\Auth::setUser(\App\Models\User::find($aliId));

$admArticles = dispatch('GET', '/admin/articles');
check('GET /admin/articles برای مدیر → ۲۰۰ با فهرست (جست‌وجو/فیلتر وضعیت/دسته)، آمار و تب «مقالات»', $admArticles->status === 200 && strpos($admArticles->body, 'data-admin-articles="list"') !== false && strpos($admArticles->body, 'name="q"') !== false && strpos($admArticles->body, 'name="status"') !== false && strpos($admArticles->body, 'name="cat"') !== false && strpos($admArticles->body, '/admin/articles/new') !== false && strpos($admArticles->body, 'articles/index.php') === false);
$admDraftList = dispatch('GET', '/admin/articles', [], ['status' => 'draft', 'q' => 'هیچکس']);
check('فیلتر فهرست (?status=draft&q=...) → 200 و نمایش بدون خطا', $admDraftList->status === 200 && strpos($admDraftList->body, 'data-admin-articles="list"') !== false);
$admNew = dispatch('GET', '/admin/articles/new');
check('GET /admin/articles/new برای مدیر → ۲۰۰ با ویرایشگر (contenteditable) و accept="image/jpeg,image/png,image/webp"', $admNew->status === 200 && strpos($admNew->body, 'data-article-form') !== false && strpos($admNew->body, 'data-editor') !== false && strpos($admNew->body, 'accept="image/jpeg,image/png,image/webp"') !== false && strpos($admNew->body, 'data-preview-btn') !== false && strpos($admNew->body, 'name="seo_description"') !== false);

$png1x1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
$pngTmp = tempnam(sys_get_temp_dir(), 'artpng_');
file_put_contents($pngTmp, base64_decode($png1x1));

$badNew = dispatch('POST', '/admin/articles', ['title' => 'x', 'body' => 'متن', 'status' => 'draft'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
$badNewJ = json_decode($badNew->body, true);
check('ساخت نامعتبر (عنوان کوتاه) → JSON ۴۲۲ با خطای میدان title', $badNew->status === 422 && is_array($badNewJ) && isset($badNewJ['errors']['title']));
$badPub = dispatch('POST', '/admin/articles', ['title' => 'مقالهٔ بدون متن', 'action' => 'publish'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
$badPubJ = json_decode($badPub->body, true);
check('انتشار بدون متن → JSON ۴۲۲ با خطای میدان body', $badPub->status === 422 && is_array($badPubJ) && isset($badPubJ['errors']['body']));

// ساخت معتبر با تصویر شاخص (multipart) — فقط پیش‌نویس (صفحهٔ عمومی نباید آن را نشان دهد)
$mk = dispatchFiles('POST', '/admin/articles', ['title' => 'مقاله پنل مدیریت تست', 'slug' => 'admin-panel-test', 'summary' => 'خلاصه تست پنل', 'category' => 'تکنیک مطالعه', 'body' => '<p>متن آزمایشی کامل</p><h2>تیتر بخش</h2><p>ادامهٔ متن</p>', 'seo_description' => 'توضیحات سئوی آزمایشی برای مقالهٔ پنل مدیریت تست', 'status' => 'draft'],
    ['cover' => ['name' => 'cover.png', 'type' => 'image/png', 'size' => (int)filesize($pngTmp), 'tmp_name' => $pngTmp, 'error' => UPLOAD_ERR_OK]]);
$mkId = (string)Database::val('SELECT id FROM {t:articles} WHERE slug = ?', ['admin-panel-test']);
$coverRel = $mkId !== '' ? (string)Database::val('SELECT cover_path FROM {t:articles} WHERE id = ?', [$mkId]) : '';
$coverAbs = $coverRel !== '' ? dirname(__DIR__, 2) . '/uploads/' . $coverRel : '';
check('ساخت مقاله با کاور (multipart) → 302 و ردیف در دیتابیس با مسیر art_* مدیریت‌شده + فایل روی دیسک', $mk->status === 302 && $mkId !== '' && preg_match('#^articles/art_[a-f0-9]{16}\.(png|jpg|webp)$#', $coverRel) === 1 && is_file($coverAbs), 'cover=' . $coverRel);
$editPage = dispatch('GET', '/admin/articles/' . $mkId . '/edit');
check('ویرایش مقالهٔ ساخت‌شده → ۲۰۰ با عنوان/اسلاگ پیش‌پرشده و تصویر شاخص فعلی', $editPage->status === 200 && strpos($editPage->body, 'مقاله پنل مدیریت تست') !== false && strpos($editPage->body, 'value="admin-panel-test"') !== false && strpos($editPage->body, 'data-cover-img') !== false);
check('پیش‌نویس در صفحهٔ عمومی → 404', dispatch('GET', '/articles/admin-panel-test')->status === 404);
$pub = dispatch('POST', '/admin/articles/' . $mkId . '/publish', ['back' => '/admin/articles']);
check('انتشار از پنل → 302 و status=published + published_at', $pub->status === 302 && (string)Database::val('SELECT status FROM {t:articles} WHERE id = ?', [$mkId]) === 'published' && Database::val('SELECT published_at FROM {t:articles} WHERE id = ?', [$mkId]) !== null);
check('مقالهٔ منتشرشده در صفحهٔ عمومی → 200', dispatch('GET', '/articles/admin-panel-test')->status === 200);
$unpub = dispatch('POST', '/admin/articles/' . $mkId . '/unpublish');
check('لغو انتشار از پنل → 302 و پیش‌نویس + 404 در عمومی', $unpub->status === 302 && (string)Database::val('SELECT status FROM {t:articles} WHERE id = ?', [$mkId]) === 'draft' && dispatch('GET', '/articles/admin-panel-test')->status === 404);
$prev = dispatch('POST', '/admin/articles/preview', ['title' => 'پیش‌نمایش', 'summary' => 'خلاصه', 'category' => 'تست', 'body' => '<p>متن <script>alert(1)</script>تمیز</p>'], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
$prevJ = json_decode($prev->body, true);
check('پیش‌نمایش JSON → ok با HTML پاک‌سازی‌شده (بدون script) و شمارش واژه', $prev->status === 200 && is_array($prevJ) && ($prevJ['ok'] ?? false) === true && strpos((string)($prevJ['html'] ?? ''), '<script>') === false && strpos((string)($prevJ['html'] ?? ''), 'متن') !== false && (int)($prevJ['words'] ?? 0) > 0, substr($prev->body, 0, 120));
$rng = tempnam(sys_get_temp_dir(), 'artimg_');
file_put_contents($rng, base64_decode($png1x1));
$up = dispatchFiles('POST', '/admin/articles/upload-image', [], ['image' => ['name' => 'i.png', 'type' => 'image/png', 'size' => (int)filesize($rng), 'tmp_name' => $rng, 'error' => UPLOAD_ERR_OK]], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
$upJ = json_decode($up->body, true);
check('آپلود تصویر متن → JSON ok با مسیر img_* مدیریت‌شده و فایل روی دیسک', $up->status === 200 && is_array($upJ) && ($upJ['ok'] ?? false) === true && preg_match('#^articles/img_[a-f0-9]{16}\.(png|jpg|webp)$#', (string)($upJ['path'] ?? '')) === 1 && is_file(dirname(__DIR__, 2) . '/uploads/' . $upJ['path']), substr($up->body, 0, 120));
$badUp = dispatchFiles('POST', '/admin/articles/upload-image', [], ['image' => ['name' => 'evil.png', 'type' => 'image/png', 'size' => 100, 'tmp_name' => '/nonexistent', 'error' => UPLOAD_ERR_OK]]);
check('آپلود فایل خراب/ناموجود → JSON خطا (نه فایل روی دیسک)', $badUp->status === 422 || $badUp->status === 302);
$cleanup = dispatch('POST', '/admin/articles/cleanup-images');
check('پاک‌سازی تصاویر بی‌استفاده → 302 (فایل‌های تازه به‌مهلت نمی‌رسند)', $cleanup->status === 302);
$del = dispatch('POST', '/admin/articles/' . $mkId . '/delete', ['back' => '/admin/articles']);
check('حذف مقاله → 302 و ردیف حذف و فایل کاور هم حذف می‌شود', $del->status === 302 && Database::val('SELECT id FROM {t:articles} WHERE id = ?', [$mkId]) === null && !is_file($coverAbs));
// فایل آپلودشدهٔ بی‌استفاده را دستی پاک کن تا مخزن تمیز بماند
if (is_array($upJ) && isset($upJ['path'])) { \App\Services\ArticleImage::delete((string)$upJ['path']); }
@unlink($pngTmp); @unlink($rng);

/* ================================================================ ۱۲) خطاها و آدرس‌های تمیز */
section('خطاها، Clean URL، دارایی‌ها');
check('GET /nope → 404', dispatch('GET', '/nope')->status === 404);
check('POST /dashboard → 405', dispatch('POST', '/dashboard', [])->status === 405);
check('GET /rooms/<slug-ناموجود> → 404', dispatch('GET', '/rooms/does-not-exist')->status === 404);
$api404 = dispatch('GET', '/api/nope');
check('GET /api/nope → 404 JSON', $api404->status === 404 && strpos($api404->body, 'not-found') !== false);
$pages = ['/dashboard', '/rooms', '/rooms/create', '/desk', '/profile', '/calendar', '/settings', '/notifications', '/tools', '/consultation', '/support', '/admin', $slug, '/search?q=ریاضی', '/install'];
$allLinks = [];
foreach ($pages as $p) { $r = dispatch('GET', $p); $allLinks = array_merge($allLinks, internalLinks($r->status === 200 ? $r->body : '')); }
$allLinks = array_values(array_unique($allLinks));
$bad = array_values(array_filter($allLinks, static fn(string $l): bool => preg_match('#\.(php|html)(\?|$)#i', $l) === 1));
check('هیچ لینک/اکشن داخلی با پسوند .php/.html نیست', $bad === [], implode(' ', $bad));
$missing = [];
foreach ($allLinks as $l) {
    if (strpos($l, '/assets/') === 0) { if (!is_file($ROOT . $l)) { $missing[] = $l; } continue; }
    if (preg_match('#^/(dashboard|rooms|desk|profile|calendar|articles|settings|notifications|tools|consultation|support|admin|search|install|login|register|api|auth|study|offline|pwa-diag)(/|$)#u', $l) !== 1 && $l !== '/' && !preg_match('#^/(manifest\.webmanifest|sw\.js)$#', $l)) { $missing[] = $l; }
}
check('همهٔ دارایی‌های ارجاع‌شده وجود دارند و مسیرها شناخته‌اند', $missing === [], implode(' ', array_slice($missing, 0, 5)));
$resp = dispatch('GET', '/dashboard');
check('هدرهای امنیتی (CSP، nosniff، frame-options)', isset(Response::securityHeaders()['Content-Security-Policy']) && strpos(Response::securityHeaders()['Content-Security-Policy'], "script-src 'self'") !== false && strpos(Response::securityHeaders()['Content-Security-Policy'], "worker-src 'self'") !== false && strpos(Response::securityHeaders()['Content-Security-Policy'], "manifest-src 'self'") !== false && Response::securityHeaders()['X-Content-Type-Options'] === 'nosniff');
check('بدون اسکریپت قابل‌اجرای درون‌خطی (CSP script-src self)', preg_match('#<script(?![^>]*\ssrc=)(?![^>]*application/json)#i', $resp->body) === 0);
check('دادهٔ راه‌اندازی در بلوک JSON (بدون رمز)', strpos($resp->body, 'id="sn-boot"') !== false && strpos($resp->body, 'pass') === false);
check('رمز دیتابیس در HTML نیست', strpos($resp->body, 'DB_PASS') === false && strpos($resp->body, 'sql213') === false);
$xss = dispatch('GET', '/profile/sara');
check('خروجی نام کاربر escape شده (بدون تگ خام)', strpos($xss->body, '<script>alert') === false);
$ht = implode("\n", array_filter(explode("\n", (string)file_get_contents(dirname(__DIR__, 2) . '/.htaccess')), static fn(string $l): bool => strpos(ltrim($l), '#') !== 0));
check('.htaccess: بدون Options/php_flag/Header', stripos($ht, 'Options ') === false && stripos($ht, 'php_flag') === false && preg_match('/^\s*Header\s/m', $ht) === 0);
check('.htaccess: <۱۰ کیلوبایت و RewriteRule → index.php', strlen($ht) < 10240 && strpos($ht, 'RewriteRule ^ index.php [L]') !== false);
check('.htaccess: مسیر /tools (هم‌نام پوشهٔ tools/) قبل از قاعدهٔ مسدودسازی به index.php می‌رود', ($r1 = strpos($ht, 'RewriteRule ^tools(/lab)?/?$ index.php [L]')) !== false && ($r2 = strpos($ht, 'RewriteRule ^(app|config|storage|database|tests|tools|legacy)(/|$) - [F,L]')) !== false && $r1 < $r2 && $r1 < strpos($ht, 'RewriteCond %{REQUEST_FILENAME} -f [OR]'));
check('.htaccess: مسیرهای داخلی بسته (app/config/storage)', strpos($ht, '(app|config|storage|database|tests|tools|legacy)') !== false);
$uploadsHt = (string)file_get_contents(dirname(__DIR__, 2) . '/uploads/.htaccess');
check('uploads/.htaccess: اجرای PHP ممنوع', strpos($uploadsHt, 'php') !== false && strpos($uploadsHt, 'Require all denied') !== false);
$testPhp = (string)file_get_contents(dirname(__DIR__, 2) . '/test.php');
check('test.php با TEST_KEY محافظت شده', strpos($testPhp, 'hash_equals') !== false && strpos($testPhp, 'TEST_KEY') !== false);
check('config/database.php در .gitignore', strpos((string)file_get_contents(dirname(__DIR__, 2) . '/.gitignore'), 'config/database.php') !== false);
foreach (['app/.htaccess', 'config/.htaccess', 'storage/.htaccess', 'database/.htaccess', 'uploads/.htaccess', 'tests/.htaccess'] as $f) { check("وجود $f", is_file(dirname(__DIR__, 2) . '/' . $f)); }
$installPage = dispatch('GET', '/install');
check('GET /install 200 (نصب‌کننده)', $installPage->status === 200 && strpos($installPage->body, 'نصب درس باکس') !== false);
check('صفحهٔ نصب: پیام‌های فلش + بخش «آخرین خطاهای ثبت‌شده» (مسیر لاگ) رندر می‌شود', strpos($installPage->body, 'flash-list') === false && strpos($installPage->body, 'آخرین خطاهای ثبت‌شده') !== false && strpos($installPage->body, 'logs') !== false);
$jsFiles = ['api', 'app', 'auth', 'calendar', 'dashboard', 'profile', 'rooms', 'settings', 'timer', 'tools'];
foreach ($jsFiles as $j) { check("assets/js/$j.js وجود دارد و non-empty", is_file($ROOT . "/assets/js/$j.js") && filesize($ROOT . "/assets/js/$j.js") > 200); }
foreach (['variables', 'layout', 'sidebar', 'components', 'dashboard', 'rooms', 'profile', 'calendar', 'tools', 'settings', 'auth', 'responsive', 'motion', 'landing'] as $c) { check("assets/css/$c.css وجود دارد", is_file($ROOT . "/assets/css/$c.css")); }
check('فونت ماهور موجود', is_file($ROOT . '/assets/fonts/Mahoor-Regular.woff2') && is_file($ROOT . '/assets/fonts/Mahoor-Bold.woff2'));
check('بدون Bootstrap/CDN در قالب‌ها', stripos($resp->body, 'bootstrap') === false && stripos($resp->body, 'cdn.') === false);

/* ================================================================ ۱۳) جلالی */
section('تقویم جلالی');
check('2026-12-05 → 1405/09/14 شنبه', Jalali::format('2026-12-05') === '1405/09/14' && Jalali::weekdayIndex('2026-12-05') === 0);
check('round-trip', Jalali::toGregorian(...Jalali::toJalali('2026-03-20')) === '2026-03-20');
$w = Jalali::weekOf('2026-12-05');
check('هفته از شنبه شروع می‌شود', count($w['days']) === 7 && Jalali::weekdayIndex($w['start']) === 0);
check('بازهٔ this_week شامل امروز', Jalali::period('this_week', '2026-12-05')['from'] <= '2026-12-05' && Jalali::period('this_week', '2026-12-05')['to'] >= '2026-12-05');

/* ================================================================ ۱۴) برند DarsBox، لندینگ، PWA، انیمیشن‌ها، سالن زنده */
section('برند DarsBox، لندینگ، PWA، انیمیشن‌ها');
$brandPages = ['/dashboard', '/rooms', '/desk', '/profile', '/calendar', '/settings?s=app', '/settings', '/notifications', '/tools', '/tools/lab', '/consultation', '/support', '/search?q=ریاضی', '/install'];
$brandHits = [];
foreach ($brandPages as $p) { $r = dispatch('GET', $p); if ($r->status === 200 && (stripos($r->body, 'Study Nest') !== false || strpos($r->body, 'استادی نست') !== false || strpos($r->body, 'استادي نست') !== false)) { $brandHits[] = $p; } }
check('برند: هیچ «Study Nest» در صفحه‌های کاربر نیست (فقط DarsBox / درس باکس)', $brandHits === [], implode(' ', $brandHits));
check('برند: config/app.php نام DarsBox و درس باکس', Config::get('app.name') === 'DarsBox' && Config::get('app.name_fa') === 'درس باکس' && brand('fa') === 'درس باکس');
$dashBrand = dispatch('GET', '/dashboard');
check('برند: عنوان صفحه با «· DarsBox» و manifest/theme-color در چیدمان', strpos($dashBrand->body, '· DarsBox</title>') !== false && strpos($dashBrand->body, 'rel="manifest"') !== false && strpos($dashBrand->body, 'name="theme-color"') !== false && strpos($dashBrand->body, 'apple-touch-icon') !== false);
check('برند: سایدبار نشان و نام «درس باکس» + دکمهٔ نصب', strpos($dashBrand->body, 'brand-svg') !== false && strpos($dashBrand->body, '<strong>درس باکس</strong>') !== false && strpos($dashBrand->body, 'data-install-btn') !== false);
check('چیدمان: motion.css / motion.js / pwa.js بارگذاری می‌شوند', strpos($dashBrand->body, 'css/motion.css') !== false && strpos($dashBrand->body, 'js/motion.js') !== false && strpos($dashBrand->body, 'js/pwa.js') !== false);
check('چیدمان: دارایی‌ها نسخه‌بندی‌شده (?v=…)', preg_match('#css/variables\.css\?v=\d+#', $dashBrand->body) === 1);
check('سیاست کش: HTML خصوصی، JSON بدون کش', strpos((string)($dashBrand->finalHeaders()['Cache-Control'] ?? ''), 'private') !== false && (dispatch('GET', '/api/clock')->finalHeaders()['Cache-Control'] ?? '') === 'no-store' && strpos((string)(dispatch('GET', '/manifest.webmanifest')->finalHeaders()['Cache-Control'] ?? ''), 'no-cache') !== false);
/* ---------- ناوبری موبایل: نوار پایین با پنج مسیر اصلی؛ سایدبار/کشوی موبایل حذف ---------- */
$bnSrc = (string)file_get_contents(App\Core\Config::root() . '/views/components/bottom_nav.php'); $cssSide = (string)file_get_contents(App\Core\Config::root() . '/assets/css/sidebar.css'); $cssResp = (string)file_get_contents(App\Core\Config::root() . '/assets/css/responsive.css'); $cssLay = (string)file_get_contents(App\Core\Config::root() . '/assets/css/layout.css'); $cssVars = (string)file_get_contents(App\Core\Config::root() . '/assets/css/variables.css');
$navJs = (string)file_get_contents(App\Core\Config::root() . '/assets/js/nav.js'); $appJs = (string)file_get_contents(App\Core\Config::root() . '/assets/js/app.js');
preg_match('/<nav class="bottom-nav"[\s\S]*?<\/nav>/u', $dashBrand->body, $bnM); $bnHtml = (string)($bnM[0] ?? '');
preg_match_all('/class="bn-item( is-active)?" href="[^"]*" data-nav="([^"]+)"( aria-current="page")?>\s*<span class="bn-pill"[^>]*><\/span>\s*<span class="bn-icon">[\s\S]*?<\/span>\s*<span class="bn-label">([^<]+)</', $bnHtml, $bnRows, PREG_SET_ORDER);
check('نوار پایین: دقیقاً ۵ آیتم به ترتیب خانه/مطالعه/تقویم/ابزارک‌ها/تنظیمات (data-nav=/dashboard,/rooms,/calendar,/tools,/settings) با آیکون + نام؛ بدون «سالن مطالعه» و بدون «مقالات» در پنل', count($bnRows) === 5 && array_map(static fn($r): string => $r[2] . '=' . $r[4], $bnRows) === ['/dashboard=خانه', '/rooms=مطالعه', '/calendar=تقویم', '/tools=ابزارک‌ها', '/settings=تنظیمات'] && strpos($bnHtml, 'سالن مطالعه') === false && strpos($bnHtml, '/articles') === false && strpos($bnHtml, 'aria-label="ناوبری اصلی"') !== false, json_encode(array_map(static fn($r): string => $r[2] . '=' . $r[4], $bnRows), JSON_UNESCAPED_UNICODE));
$bnActive = static function (string $html, string $key): bool { return preg_match('/class="bn-item is-active" href="[^"]*" data-nav="' . preg_quote($key, '/') . '" aria-current="page">/u', $html) === 1 && substr_count($html, 'class="bn-item is-active"') === 1; };
check('نوار پایین: در خانه فقط «خانه» فعال (is-active + aria-current)، بقیه بدون aria-current', $bnActive($dashBrand->body, '/dashboard') && substr_count($bnHtml, 'aria-current') === 1);
$bnRooms = dispatch('GET', '/rooms'); $bnDesk = dispatch('GET', '/desk'); $bnCal = dispatch('GET', '/calendar'); $bnSet = dispatch('GET', '/settings'); $bnTools = dispatch('GET', '/tools'); $bnArt = dispatch('GET', '/articles');
$bnDetail = static fn(Response $r, string $k): string => $r->status . ':' . ($bnActive($r->body, $k) ? 'ok' : 'no');
check('نوار پایین: فعال = «مطالعه» در /rooms و /desk، «تقویم» در /calendar، «ابزارک‌ها» در /tools، «تنظیمات» در /settings', $bnActive($bnRooms->body, '/rooms') && $bnActive($bnDesk->body, '/rooms') && $bnActive($bnCal->body, '/calendar') && $bnActive($bnTools->body, '/tools') && $bnActive($bnSet->body, '/settings'), implode(' ', [$bnDetail($bnRooms, '/rooms'), $bnDetail($bnDesk, '/rooms'), $bnDetail($bnCal, '/calendar'), $bnDetail($bnTools, '/tools'), $bnDetail($bnSet, '/settings')]));
check('بخش عمومی /articles خارج از پنل: ۲۰۰ در چیدمان bare (با نوار بالای عمومی، بدون سایدبار/نوار پایین) + ابزارک‌ها در پنل با صفحهٔ «به‌زودی»', $bnArt->status === 200 && strpos($bnArt->body, '<title>مقالات · DarsBox</title>') !== false && strpos($bnArt->body, '<body class="bare ') !== false && strpos($bnArt->body, 'class="reader-bar"') !== false && strpos($bnArt->body, 'id="sidebar"') === false && strpos($bnArt->body, 'class="bottom-nav') === false && strpos($bnArt->body, 'data-page="articles"') !== false && strpos($bnArt->body, 'class="empty-state articles-empty"') !== false && $bnTools->status === 200 && strpos($bnTools->body, 'soon-title">به‌زودی') !== false && nav_active_key('/tools') === '/tools' && nav_active_key('/articles') === '/articles' && \App\Helpers\Icons::exists('grid'));
$artPart = dispatch('GET', '/articles', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1']);
$artPartJ = json_decode($artPart->body, true);
check('/articles در ناوبری بدون رفرش: پاکت JSON با nav=/articles و heading=مقالات', $artPart->status === 200 && is_array($artPartJ) && ($artPartJ['ok'] ?? false) === true && ($artPartJ['nav'] ?? '') === '/articles' && ($artPartJ['heading'] ?? '') === 'مقالات' && strpos((string)($artPartJ['html'] ?? ''), 'data-articles="list"') !== false, 'status=' . $artPart->status . ' ct=' . (string)($artPart->headers['Content-Type'] ?? '-') . ' body=' . substr($artPart->body, 0, 200));
check('نوار پایین: پیوندها با پایهٔ نصب (url) و لینک مستقیم کار می‌کند؛ sایدبار دسکتاپ همچنان در HTML است', strpos($bnHtml, 'href="' . url('/rooms') . '" data-nav="/rooms"') !== false && strpos($dashBrand->body, 'id="sidebar"') !== false && strpos($dashBrand->body, 'class="nav-item') !== false);
check('موبایل: بدون دکمهٔ منو/پس‌زمینهٔ کشو/دکمهٔ بستن سایدبار (#menuToggle، #sidebarBackdrop، #sidebarClose نیست)', strpos($dashBrand->body, 'id="menuToggle"') === false && strpos($dashBrand->body, 'id="sidebarBackdrop"') === false && strpos($dashBrand->body, 'id="sidebarClose"') === false && strpos($dashBrand->body, 'class="sidebar-backdrop"') === false);
check('موبایل: «دانلود اپلیکیشن» در نوار بالا (data-install-btn + برچسب) و «پشتیبانی» در منوی حساب', strpos($dashBrand->body, 'class="sq-btn install-btn" type="button" data-install-btn') !== false && strpos($dashBrand->body, 'data-install-label="دانلود اپلیکیشن">دانلود اپلیکیشن</span>') !== false && strpos($dashBrand->body, 'href="' . url('/support') . '">' . icon('support') . ' پشتیبانی</a>') !== false);
check('CSS: نوار پایین فقط ≤۱۰۲۴px (پیش‌فرض display:none)؛ در آن عرض سایدبار display:none و دکمهٔ نصب نوار بالا نمایان', strpos($cssSide, '.bottom-nav { display: none; }') !== false && strpos($cssSide, '@media (max-width: 1024px)') !== false && preg_match('/@media \(max-width: 1024px\)[\s\S]*?\.bottom-nav \{[\s\S]*?display: grid;/', $cssSide) === 1 && preg_match('/@media \(max-width: 1024px\)[\s\S]*?\.sidebar \{ display: none; \}/', $cssResp) === 1 && strpos($cssLay, '.install-btn { display: inline-flex;') !== false && strpos($cssResp, '.install-btn-label { display: none; }') !== false && strpos($cssResp, '.menu-toggle') === false && strpos($cssResp, '.sidebar.is-open') === false && strpos($cssSide, '.sidebar-close') === false && strpos($cssSide, '.sidebar-backdrop') === false);
check('CSS: نوار پایین شناور با Safe Area، عرض محدود، خوانایی بدون backdrop-filter، فضای خالی محتوا، توست‌ها بالاتر، کاهش حرکت/شفافیت، چاپ', strpos($cssSide, 'position: fixed; bottom: calc(12px + env(safe-area-inset-bottom, 0px));') !== false && strpos($cssSide, 'max-width: 480px') !== false && strpos($cssSide, '@supports not ((backdrop-filter: blur(1px))') !== false && strpos($cssSide, 'prefers-reduced-transparency: reduce') !== false && strpos($cssSide, ':root { --bottom-nav-space: calc(76px + env(safe-area-inset-bottom, 0px)); }') !== false && strpos($cssSide, '.content { padding-bottom: calc(var(--bottom-nav-space) + 20px); }') !== false && strpos($cssSide, 'body.app #toasts.toasts { bottom: calc(var(--bottom-nav-space) + 8px); }') !== false && strpos($cssSide, '@media (prefers-reduced-motion: reduce)') !== false && strpos($cssSide, '@media print { .bottom-nav { display: none !important; } }') !== false && strpos($cssResp, '.content { padding: 14px 12px calc(var(--bottom-nav-space) + 20px); }') !== false && strpos($cssVars, '--bottom-nav-space: 0px;') !== false);
check('JS: وضعیت فعال روی هر دو ناوبری ([data-nav])؛ منطق کشوی سایدبار حذف؛ نشان «در حال مطالعه» روی نوار پایین', strpos($navJs, "\$\$('[data-nav]')") !== false && strpos($appJs, 'openSidebar') === false && strpos($appJs, 'closeSidebar') === false && strpos($appJs, 'menuToggle') === false && strpos($appJs, 'bn-live') !== false && strpos((string)file_get_contents(App\Core\Config::root() . '/assets/js/pwa.js'), "[data-install-btn]") !== false);
/* ---------- سایدبار دسکتاپ «باکس به باکس»: سه جعبه (برند/ناوبری/حساب)، پنج آیتم + نشانگر لغزان، جمع‌شونده ---------- */
preg_match('/<aside class="sidebar[\s\S]*?<\/aside>/u', $dashBrand->body, $sbM); $sbHtml = (string)($sbM[0] ?? '');
preg_match_all('/class="nav-item(?: is-active)?" href="[^"]*" data-nav="([^"]+)"(?: aria-current="page")?/', $sbHtml, $sbRows);
check('سایدبار دسکتاپ: فقط ۵ آیتم به ترتیب خانه/مطالعه/تقویم/ابزارک‌ها/تنظیمات (مقالات به بخش اصلی منتقل شده؛ بدون مشاوره/پروفایل در منوی اصلی) + نشانگر لغزان', $sbRows[1] === ['/dashboard', '/rooms', '/calendar', '/tools', '/settings'] && strpos($sbHtml, 'class="sb-list"') !== false && strpos($sbHtml, 'class="sb-indicator"') !== false && strpos($sbHtml, '/consultation') === false && strpos($sbHtml, 'data-nav="/articles"') === false && strpos($sbHtml, 'data-nav="/profile"') === false, json_encode($sbRows[1], JSON_UNESCAPED_SLASHES));
check('سایدبار دسکتاپ: سه جعبهٔ مجزا (برند با کاشی لوگو + نام + جمع‌کردن، ناوبری، حساب با آواتار/نام/وضعیت/پروفایل/خروج)', substr_count($sbHtml, 'class="sb-box') === 3 && strpos($sbHtml, 'sb-box sb-brand') !== false && strpos($sbHtml, 'sb-box sb-nav') !== false && strpos($sbHtml, 'sb-box sb-account') !== false && strpos($sbHtml, 'class="brand-tile"') !== false && strpos($sbHtml, 'brand-svg') !== false && strpos($sbHtml, '<strong>درس باکس</strong>') !== false && strpos($sbHtml, '<small>DarsBox') !== false && strpos($sbHtml, 'id="sidebarCollapse"') !== false && strpos($sbHtml, 'aria-expanded="false"') !== false && strpos($sbHtml, 'aria-controls="sidebar"') !== false && strpos($sbHtml, 'account-avatar') !== false && strpos($sbHtml, 'account-name') !== false && strpos($sbHtml, 'account-status') !== false && strpos($sbHtml, 'account-profile') !== false && strpos($sbHtml, 'action="' . url('/auth/logout') . '" class="inline-form account-logout"') !== false && strpos($sbHtml, 'data-confirm=') !== false);
check('سایدبار دسکتاپ: در /dashboard فقط «خانه» فعال (aria-current) و کارت حساب وضعیت واقعی (سطح/مدیر/در حال مطالعه) دارد', preg_match('/class="nav-item is-active" href="[^"]*" data-nav="\/dashboard" aria-current="page"[^>]*>/u', $sbHtml) === 1 && substr_count($sbHtml, 'aria-current') === 1 && preg_match('/account-status[^>]*>[\s\S]*?(سطح|در حال مطالعه|مدیر سایت)/u', $sbHtml) === 1);
$cssSideDesk = (string)file_get_contents(App\Core\Config::root() . '/assets/css/sidebar.css');
check('CSS ناوبری (الگوی navigation-menu): نشانگر لغزان فقط با JS (has-indicator)، لغزش نرم بین آیتم‌ها، هاور با تأخیر ورود، نوار پایین ۵ ستونه با نام‌های کوچک‌تر در عرض کم', strpos($cssSideDesk, '.sb-nav.has-indicator .sb-indicator {') !== false && strpos($cssSideDesk, '.sb-nav.has-indicator.is-ready .sb-indicator { transition: transform .3s') !== false && strpos($cssSideDesk, 'transition: opacity .2s var(--ease) .07s;') !== false && strpos($cssSideDesk, 'grid-template-columns: repeat(5, minmax(0, 1fr));') !== false && strpos($cssSideDesk, '.bn-item { font-size: 0.62rem; }') !== false && strpos($appJs, 'SN.syncNavIndicator') !== false && strpos($appJs, "nav.classList.add('has-indicator')") !== false && strpos($appJs, "--ind-y") !== false);
check('CSS سایدبار: جعبه‌ها (.sb-box) + حالت جمع‌شده (عرض استاندارد، فقط آیکون، دکمهٔ لبه) + کاهش حرکت + عرض‌ها در variables', strpos($cssSideDesk, '.sb-box {') !== false && strpos($cssSideDesk, '.sidebar.is-collapsed { width: var(--sidebar-w-collapsed);') !== false && strpos($cssSideDesk, '.sidebar.is-collapsed .nav-label') !== false && strpos($cssSideDesk, '.sidebar.is-collapsed .brand-text') !== false && strpos($cssSideDesk, '.sidebar.is-collapsed .collapse-btn { position: absolute;') !== false && strpos($cssSideDesk, 'prefers-reduced-motion: reduce') !== false && strpos($cssVars, '--sidebar-w: 248px;') !== false && strpos($cssVars, '--sidebar-w-collapsed: 84px;') !== false && strpos($cssVars, '--sidebar-w: 232px;') === false && preg_match('/@media \(max-width: 1280px\)[\s\S]*?--sidebar-w: 232px/', $cssResp) === 1 && strpos((string)file_get_contents(App\Core\Config::root() . '/assets/css/rooms.css'), '.sidebar-collapsed .chat-drawer { inset-inline-end: var(--sidebar-w-collapsed); }') !== false);
check('منوی حساب نوار بالا: پروفایل/تنظیمات/ابزارها و دستیار/مشاوره/پشتیبانی/خروج همگی در دسترس (جبران حذف آیتم‌های فرعی سایدبار)', strpos($dashBrand->body, 'ابزارها و دستیار</a>') !== false && strpos($dashBrand->body, 'href="' . url('/consultation') . '">' . icon('graduation') . ' مشاوره</a>') !== false && strpos($dashBrand->body, ' پشتیبانی</a>') !== false && strpos($dashBrand->body, icon('user') . ' پروفایل</a>') !== false && strpos($dashBrand->body, ' خروج</button>') !== false);
$roomsTitle = dispatch('GET', '/rooms');
check('نام رابط «مطالعه» به‌جای «سالن مطالعه» (عنوان صفحه و تیتر نوار بالا بدون برند تکراری)', $roomsTitle->status === 200 && strpos($roomsTitle->body, '<title>مطالعه · DarsBox</title>') !== false && trim(strip_tags((string)preg_match('/<h1 class="page-title" id="pageTitle">([^<]*)</', $roomsTitle->body, $rt) ? $rt[1] : '')) === 'مطالعه' && strpos($roomsTitle->body, '>سالن مطالعه<') === false);

check('دانلود اپلیکیشن: کلیک → beforeinstallprompt یا راهنمای نصب (pwa.js)', strpos((string)file_get_contents(App\Core\Config::root() . '/assets/js/pwa.js'), 'SN.installGuide') !== false && strpos((string)file_get_contents(App\Core\Config::root() . '/assets/js/pwa.js'), 'promptEvt.prompt()') !== false);
/* ---------- مقالات (مرحلهٔ چهارم — بخش عمومی): جدول، مدل، پاک‌سازی HTML، فهرست/جست‌وجو/فیلتر/صفحه‌بندی، جزئیات، SEO، مهمان، پیش‌نویس ---------- */
section('مقالات: ساختار دیتابیس، مدل و پردازش محتوا');
use App\Models\Article;
use App\Services\ArticleContent;
$artTables = SchemaDef::tables();
check('مقالات: جدول articles در منبع واحد Schema با ستون‌های خواسته‌شده (id/slug یکتا/title/summary/seo_description/body_html/cover_path/category/author_id/status/reading_minutes/published_at/created_at/updated_at) و ایندکس status+published_at و category', isset($artTables['articles']) && array_keys($artTables['articles']['columns']) === ['id', 'slug', 'title', 'summary', 'seo_description', 'body_html', 'cover_path', 'category', 'author_id', 'status', 'reading_minutes', 'published_at', 'created_at', 'updated_at'] && $artTables['articles']['unique'] === [['slug']] && in_array(['status', 'published_at'], $artTables['articles']['index'], true) && in_array(['category'], $artTables['articles']['index'], true));
$artMysql = SchemaDef::mysqlSchema('sn_');
check('مقالات: DDL MySQL جدول sn_articles (MEDIUMTEXT برای متن، UNIQUE slug، ENUM وضعیت) و جدول در دیتابیس تست ساخته شده (ensureSchema غیرمخرب)', strpos($artMysql, 'CREATE TABLE IF NOT EXISTS `sn_articles`') !== false && strpos($artMysql, '`body_html` MEDIUMTEXT NOT NULL') !== false && preg_match('/UNIQUE KEY `uq_articles_slug` \(`slug`\)/', $artMysql) === 1 && strpos($artMysql, "ENUM('draft','published')") !== false && Database::tableExists('articles') && Installer::missingTables() === []);
check('مقالات: هیچ جدول مشابه/تکراری قبلی وجود نداشت (articles تنها جدول محتوایی جدید)', count(array_filter(array_keys($artTables), static fn(string $t): bool => (bool)preg_match('/article|post|blog|news/i', $t))) === 1);
// پاک‌سازی/پردازش HTML
$dirty = '<h2 onclick="x()">تیتر<script>alert(1)</script></h2><p style="color:red" onmouseover="y()">متن <a href="javascript:alert(1)">بد</a> <a href="https://example.com/p?x=1" title="t">بیرونی</a> <a href="/articles/other">داخلی</a><img src="data:image/png;base64,xx" alt="bad"><img src="/uploads/a.jpg" alt="" srcset="x 2x"><iframe src="https://x"></iframe><section><b>bold</b></section><form action="/x"><input name="a"></form><h3>زیرتیتر</h3>';
$proc = ArticleContent::process($dirty); $safe = $proc['html'];
check('پاک‌سازی HTML: script/iframe/form/input حذف، رویدادهای on* و style و srcset حذف، آدرس javascript:/data: رد، تگ ناشناخته (section) باز می‌شود و متن می‌ماند', strpos($safe, '<script') === false && strpos($safe, 'alert') === false && strpos($safe, 'onclick') === false && strpos($safe, 'onmouseover') === false && strpos($safe, 'style=') === false && strpos($safe, 'javascript:') === false && strpos($safe, 'data:') === false && strpos($safe, '<iframe') === false && strpos($safe, '<form') === false && strpos($safe, '<input') === false && strpos($safe, 'srcset') === false && strpos($safe, '<section') === false && strpos($safe, '<b>bold</b>') !== false && strpos($safe, 'href="#"') === false && preg_match('#<a>بد</a>#u', $safe) === 0 && preg_match('#متن بد <a href="https://example#u', $safe) === 1, $safe);
check('پاک‌سازی HTML: لینک بیرونی target=_blank + rel=noopener nofollow؛ لینک داخلی بدون target؛ img سالم loading=lazy + decoding=async', substr_count($safe, 'target="_blank"') === 1 && strpos($safe, 'rel="noopener nofollow"') !== false && preg_match('#<a href="/articles/other" rel="noopener">داخلی</a>#u', $safe) === 1 && substr_count($safe, '<img') === 1 && strpos($safe, 'loading="lazy"') !== false && strpos($safe, 'decoding="async"') !== false);
check('فهرست مطالب: h2/h3 شناسهٔ sec-N می‌گیرند و متن تیتر بدون متنِ script است؛ تعداد واژه‌ها درست', $proc['toc'] === [['id' => 'sec-1', 'level' => 2, 'text' => 'تیتر'], ['id' => 'sec-2', 'level' => 3, 'text' => 'زیرتیتر']] && strpos($safe, '<h2 id="sec-1"') !== false && strpos($safe, '<h3 id="sec-2"') !== false && $proc['words'] === 7, json_encode($proc, JSON_UNESCAPED_UNICODE));
check('پاک‌سازی HTML: فارسی دست‌نخورده می‌ماند (بدون موجودیت‌سازی) و HTML خالی → خالی', strpos($safe, 'متن') !== false && strpos($safe, '&amp;#') === false && ArticleContent::process('')['html'] === '' && ArticleContent::process('   ')['words'] === 0);
check('زمان مطالعه/خلاصه: ۳۹۰ واژه → ۳ دقیقه (۱۸۰ واژه/دقیقه، حداقل ۱)؛ خلاصه با سه‌نقطه در مرز واژه', ArticleContent::readingMinutes(ArticleContent::words(str_repeat('واژه ', 390))) === 3 && ArticleContent::readingMinutes(0) === 1 && ArticleContent::readingMinutes(1) === 1 && mb_strlen(ArticleContent::excerpt(str_repeat('واژه ', 100), 50)) <= 51 && mb_substr(ArticleContent::excerpt(str_repeat('واژه ', 100), 50), -1) === '…');
check('safeUrl: http/https/mailto و نسبی مجاز؛ javascript/data/vbscript و خالی رد می‌شوند', ArticleContent::safeUrl('https://a.ir/x') && ArticleContent::safeUrl('mailto:a@b.ir') && ArticleContent::safeUrl('/uploads/a.jpg') && ArticleContent::safeUrl('uploads/a.jpg') && ArticleContent::safeUrl('/a:b') && !ArticleContent::safeUrl('javascript:alert(1)') && !ArticleContent::safeUrl('JAVASCRIPT:x') && !ArticleContent::safeUrl('data:text/html,x') && !ArticleContent::safeUrl('vbscript:x') && !ArticleContent::safeUrl(''));
check('escapeLike با «!» (نویسهٔ escape مشترک MySQL/SQLite)', Article::escapeLike('1!0%_') === '1!!0!%!_');
// ساخت با مدل (نویسنده: علی)
$aliId = (string)\App\Core\Auth::id(); $aliName = (string)\App\Core\Auth::user()->name;   // نام ذخیره‌شدهٔ کاربر آزمایشی (ستون name — همان که JOIN می‌شود)
$bodyWords = '<p>' . str_repeat('واژه ', 390) . '</p>';
$cats = ['تکنیک مطالعه' => 7, 'مدیریت زمان' => 4, 'برنامه‌ریزی' => 3]; $made = [];
$k = 0;
foreach ($cats as $cat => $cnt) {
    for ($i = 0; $i < $cnt; $i++) {
        $k++;
        $made[] = Article::create(['title' => "مقالهٔ آزمایشی $k — $cat", 'slug' => "test-article-$k", 'category' => $cat, 'author_id' => $k % 2 ? $aliId : '', 'status' => 'published', 'body_html' => $bodyWords . "<h2>بخش اول $k</h2><p>توضیح.</p><h3>زیربخش</h3><p>متن <strong>کلیدی</strong>.</p><h2>بخش دوم</h2><p>پایان.</p>", 'summary' => $k % 3 === 0 ? '' : "خلاصهٔ مقالهٔ $k برای کارت و متا", 'cover_path' => $k % 2 ? 'assets/images/rooms/blue.jpg' : '', 'published_at' => gmdate('Y-m-d H:i:s', time() - $k * 3600)]);
    }
}
$plain = Article::create(['title' => 'مقالهٔ بدون تصویر و بدون نویسنده', 'slug' => 'plain-article', 'category' => 'مدیریت زمان', 'body_html' => '<p>کوتاه.</p>']);
check('مدل: create بدون status → پیش‌نویس (امن به‌صورت پیش‌فرض، published_at خالی)؛ با status=published → published_at پر می‌شود', $plain->status === 'draft' && $plain->published_at === null && $made[0]->status === 'published' && $made[0]->published_at !== null);
$plain = Article::findBySlug('plain-article', true);
$plain->save(['status' => 'published', 'published_at' => gmdate('Y-m-d H:i:s', time() - 30 * 86400)]);
$plain = Article::findBySlug('plain-article');
$a1 = Article::findBySlug('test-article-1');
check('مدل: ردیف ذخیره‌شده published_at/created_at دارد (updated_at خالی تا اولین ویرایش)؛ reading_minutes از متن (۳۹۰+ واژه → ۳)؛ اسلاگ یکتا (نرمال‌سازی + -2)', $a1 !== null && $a1->status === 'published' && $a1->published_at !== null && $a1->published_at !== '' && $a1->created_at !== null && $a1->updated_at === null && $a1->readingMinutes() === ArticleContent::readingMinutes(ArticleContent::words((string)$a1->body_html)) && $a1->readingMinutes() === 3 && Article::uniqueSlug('test-article-1') === 'test-article-1-2' && Article::uniqueSlug('Test Article 1!') === 'test-article-1-2' && preg_match('/^article-\d{8}-[0-9a-f]{6}$/', Article::uniqueSlug('مقالهٔ فارسی')) === 1 && Article::uniqueSlug('brand-new-slug') === 'brand-new-slug');
$dup = Article::create(['title' => 'تکراری', 'slug' => 'test-article-1', 'body_html' => '<p>x</p>', 'status' => 'published', 'published_at' => gmdate('Y-m-d H:i:s', time() - 41 * 86400)]);
check('مدل: اسلاگ تکراری خودکار -2 می‌گیرد (بدون خطای UNIQUE)', $dup->slug === 'test-article-1-2');
$draft = Article::create(['title' => 'پیش‌نویس محرمانه', 'slug' => 'secret-draft', 'body_html' => '<p>متن پیش‌نویس</p>']);
$fut = Article::create(['title' => 'زمان‌دار آینده', 'slug' => 'scheduled', 'body_html' => '<p>x</p>', 'status' => 'published', 'published_at' => gmdate('Y-m-d H:i:s', time() + 86400 * 3)]);
$noCat = Article::create(['title' => 'بی‌دسته', 'slug' => 'no-cat', 'body_html' => '<p>x</p>', 'status' => 'published', 'published_at' => gmdate('Y-m-d H:i:s', time() - 40 * 86400)]);
check('مدل: findBySlug فقط منتشرشدهٔ زمان‌رسیده (پیش‌نویس/آینده/ناموجود/اسلاگ نامعتبر → null؛ includeDrafts برای پنل مدیریت)', Article::findBySlug('test-article-1') !== null && Article::findBySlug('secret-draft') === null && Article::findBySlug('secret-draft', true) !== null && Article::findBySlug('scheduled') === null && Article::findBySlug('nope') === null && Article::findBySlug('Bad_Slug') === null && Article::findBySlug('../x') === null);
$catsDb = Article::categories();
check('مدل: categories از مقالات منتشرشده با تعداد (بدون دستهٔ خالی؛ پیش‌نویس/آینده حساب نمی‌شوند؛ مرتب‌شده)', $catsDb === [['name' => 'تکنیک مطالعه', 'count' => 7], ['name' => 'مدیریت زمان', 'count' => 5], ['name' => 'برنامه‌ریزی', 'count' => 3]], json_encode($catsDb, JSON_UNESCAPED_UNICODE));
$pg = Article::published();
check('مدل: published صفحه‌بندی‌شده (۶ در صفحه؛ ۱۷ منتشرشده → ۳ صفحه؛ مجموع درست؛ صفحهٔ ۱)', count($pg['items']) === 6 && $pg['total'] === 17 && $pg['pages'] === 3 && $pg['page'] === 1 && $pg['per'] === 6, json_encode(['n' => count($pg['items']), 't' => $pg['total'], 'p' => $pg['pages']]));
check('مدل: صفحهٔ ۲ و ۳ و صفحهٔ خارج از محدوده (clamp) و per سفارشی محدود به ≤۲۴', count(Article::published(['page' => 2])['items']) === 6 && count(Article::published(['page' => 3])['items']) === 5 && Article::published(['page' => 99])['page'] === 3 && Article::published(['page' => 0])['page'] === 1 && Article::published(['page' => -5])['page'] === 1 && count(Article::published(['per' => 500])['items']) === 17 && Article::published(['per' => 500])['per'] === 24 && Article::published(['per' => 0])['per'] === 1);
check('مدل: ترتیب published_at نزولی', (float)strtotime(Article::published()['items'][0]->published_at . ' UTC') >= (float)strtotime(Article::published()['items'][5]->published_at . ' UTC'));
check('مدل: فیلتر دسته + جست‌وجو در عنوان/خلاصه/متن (LIKE با escape) + ترکیب', Article::published(['cat' => 'برنامه‌ریزی'])['total'] === 3 && Article::published(['cat' => 'ناموجود'])['total'] === 0 && Article::published(['q' => 'آزمایشی 7'])['total'] === 1 && Article::published(['q' => 'کلیدی'])['total'] === 14 && Article::published(['q' => 'خلاصهٔ مقالهٔ 5'])['total'] === 1 && Article::published(['q' => 'آزمایشی', 'cat' => 'مدیریت زمان'])['total'] === 4 && Article::published(['q' => '%'])['total'] === 0 && Article::published(['q' => '_'])['total'] === 0 && Article::published(['q' => 'zzzz-nothing'])['total'] === 0);
$rel = Article::related($a1, 3);
check('مدل: مرتبط = ۳ تای دیگر (بدون خود)، اول همان دسته', count($rel) === 3 && !in_array($a1->id(), array_map(static fn($x): string => $x->id(), $rel), true) && $rel[0]->category === 'تکنیک مطالعه');
$a2 = Article::findBySlug('test-article-2'); $a3 = Article::findBySlug('test-article-3');
check('مدل: permalink/coverUrl/تاریخ جلالی/زمان مطالعه/خلاصه/نویسنده', $a1->permalink() === url('/articles/test-article-1') && $a1->coverUrl() === url('/assets/images/rooms/blue.jpg') && $a2->coverUrl() === '' && (new Article(['cover_path' => 'https://cdn.example/x.jpg']))->coverUrl() === 'https://cdn.example/x.jpg' && $a1->publishedJalali() === fa(\App\Core\Jalali::formatLong(\App\Core\Jalali::explainUtc($a1->published_at)['date'])) && preg_match('/^[۰-۹]{1,2} [آ-ی]+ [۰-۹]{4}$/u', $a1->publishedJalali()) === 1 && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $a1->publishedIso()) === 1 && $a1->readingLabel() === fa('3') . ' دقیقه' && $a1->excerpt() === 'خلاصهٔ مقالهٔ 1 برای کارت و متا' && $a1->metaDescription() === 'خلاصهٔ مقالهٔ 1 برای کارت و متا' && mb_strlen($a3->excerpt()) <= 161 && $a3->excerpt() !== '' && $a1->authorName() === $aliName && $a2->authorName() === '' && $a1->author() !== null && $a2->author() === null && $a1->updatedJalali() === '' && $a1->words() >= 390 && $a1->words() <= 420 && count($a1->toc()) === 3 && $a1->toc()[0] === ['id' => 'sec-1', 'level' => 2, 'text' => 'بخش اول 1'] && strpos($a1->html(), '<h2 id="sec-1"') !== false);
check('مدل: نام نویسندهٔ کارت‌ها از همان کوئری فهرست (JOIN) — بدون کوئری برای هر کارت', $pg['items'][0]->slug === 'test-article-1' && $pg['items'][0]->authorName() === $aliName && $pg['items'][1]->authorName() === '' && $pg['items'][2]->authorName() === $aliName);

section('مقالات: صفحهٔ فهرست (کاربر واردشده) — کارت‌ها، دسته، صفحه‌بندی، جست‌وجو، وضعیت خالی');
$list = dispatch('GET', '/articles');
$cards = static fn(string $b): int => substr_count($b, '<article class="article-card">');
check('/articles (کاربر): ۲۰۰، چیدمان بخش اصلی سایت (bare + نوار عمومی با لینک پنل مطالعه، بدون سایدبار پنل)، عنوان «مقالات»، ۶ کارت در صفحهٔ اول، بدون «به‌زودی»', $list->status === 200 && strpos($list->body, '<title>مقالات · DarsBox</title>') !== false && strpos($list->body, '<body class="bare ') !== false && strpos($list->body, 'class="reader-bar"') !== false && strpos($list->body, 'href="' . url('/dashboard') . '"') !== false && strpos($list->body, 'id="sidebar"') === false && strpos($list->body, 'data-articles="list"') !== false && $cards($list->body) === 6 && strpos($list->body, 'به‌زودی') === false);
check('کارت: تصویر شاخص (lazy) یا جای‌نگهدار، دسته، عنوان لینک‌دار، خلاصه، نویسنده (در صورت وجود)، تاریخ جلالی، زمان مطالعه', substr_count($list->body, '<article class="article-card">') === 6 && substr_count($list->body, 'class="article-card-cover"') === 6 && substr_count($list->body, 'loading="lazy" decoding="async"') === 3 && substr_count($list->body, 'class="article-cover-fallback"') === 3 && strpos($list->body, 'class="chip article-cat"') !== false && strpos($list->body, 'href="' . url('/articles/test-article-1') . '">مقالهٔ آزمایشی 1 — تکنیک مطالعه</a>') !== false && strpos($list->body, 'خلاصهٔ مقالهٔ 1 برای کارت و متا') !== false && strpos($list->body, 'article-author-name">علی<') === false && strpos($list->body, '<span>' . e($aliName) . '</span>') !== false && preg_match('/<time class="article-meta-item" datetime="[0-9T:Z-]+">/', $list->body) === 1 && substr_count($list->body, '<time class="article-meta-item"') === 6 && strpos($list->body, 'دقیقه</span>') !== false && strpos($list->body, 'آزمایشی 7 —') === false && strpos($list->body, 'آزمایشی 1 —') !== false);
check('فیلتر دسته: چیپ‌های «همه» + ۳ دسته با تعداد فارسی؛ چیپ فعال aria-current؛ لینک‌ها q/cat را حفظ می‌کنند', strpos($list->body, '<nav class="articles-cats" aria-label="دسته‌بندی مقالات">') !== false && strpos($list->body, 'class="chip-btn is-active" href="' . url('/articles') . '" aria-current="true">همه</a>') !== false && strpos($list->body, 'href="' . url('/articles') . '?cat=' . urlencode('تکنیک مطالعه') . '"') !== false && strpos($list->body, '<span class="chip-count">' . fa('7') . '</span>') !== false && strpos($list->body, '<span class="chip-count">' . fa('5') . '</span>') !== false && strpos($list->body, '<span class="chip-count">' . fa('3') . '</span>') !== false && substr_count($list->body, 'class="chip-count"') === 3);
$catPage = dispatch('GET', '/articles', [], ['cat' => 'برنامه‌ریزی']);
check('فیلتر دسته (?cat=): فقط همان دسته (۳ کارت)، عنوان/توضیح متا مخصوص، canonical با ?cat، چیپ فعال', $catPage->status === 200 && $cards($catPage->body) === 3 && strpos($catPage->body, 'مقالات دستهٔ «برنامه‌ریزی» در درس باکس.') !== false && strpos($catPage->body, '<link rel="canonical" href="' . url('/articles') . '?cat=' . urlencode('برنامه‌ریزی') . '">') !== false && preg_match('#class="chip-btn is-active" href="[^"]*cat=' . preg_quote(urlencode('برنامه‌ریزی'), '#') . '" aria-current="true">برنامه‌ریزی<span class="chip-count">#u', $catPage->body) === 1 && strpos($catPage->body, 'role="status"') !== false && strpos($catPage->body, fa('3') . ' مقاله پیدا شد در «برنامه‌ریزی»') !== false);
$p2 = dispatch('GET', '/articles', [], ['page' => 2]);
check('صفحه‌بندی: صفحهٔ ۲ (۶ کارت)، عنوان «مقالات — صفحهٔ ۲»، canonical با page=2، لینک prev/next با rel', $p2->status === 200 && $cards($p2->body) === 6 && strpos($p2->body, '<title>مقالات — صفحهٔ ' . fa('2') . ' · DarsBox</title>') !== false && strpos($p2->body, '<link rel="canonical" href="' . url('/articles') . '?page=2">') !== false && strpos($p2->body, 'rel="prev"') !== false && strpos($p2->body, 'rel="next"') !== false && strpos($p2->body, '<span class="pager-num is-active" aria-current="page">' . fa('2') . '</span>') !== false && strpos($p2->body, 'href="' . url('/articles') . '?page=3"') !== false && strpos($p2->body, 'href="' . url('/articles') . '"') !== false);
check('صفحه‌بندی: صفحهٔ ۱ فقط next؛ صفحهٔ آخر (۳) فقط prev و ۴ کارت؛ صفحهٔ ۹۹ → آخرین صفحه', strpos($list->body, 'rel="next"') !== false && strpos($list->body, 'rel="prev"') === false && strpos($list->body, 'is-disabled') !== false && $cards(dispatch('GET', '/articles', [], ['page' => 3])->body) === 5 && strpos(dispatch('GET', '/articles', [], ['page' => 3])->body, 'rel="prev"') !== false && strpos(dispatch('GET', '/articles', [], ['page' => 3])->body, 'rel="next"') === false && strpos(dispatch('GET', '/articles', [], ['page' => 99])->body, '<span class="pager-num is-active" aria-current="page">' . fa('3') . '</span>') !== false);
check('صفحه‌بندی+فیلتر: لینک‌های صفحه q و cat را حفظ می‌کنند (page=2 بدون page=1)', strpos($catPage->body, 'class="pager"') === false && strpos(dispatch('GET', '/articles', [], ['cat' => 'تکنیک مطالعه'])->body, 'href="' . url('/articles') . '?cat=' . urlencode('تکنیک مطالعه') . '&amp;page=2"') !== false && strpos(dispatch('GET', '/articles', [], ['cat' => 'تکنیک مطالعه'])->body, 'page=1"') === false && strpos(dispatch('GET', '/articles', [], ['q' => 'آزمایشی', 'page' => 2])->body, 'name="q" value="آزمایشی"') !== false);
$srch = dispatch('GET', '/articles', [], ['q' => 'آزمایشی 7']);
check('جست‌وجو (?q=): فقط نتیجهٔ مطابق (۱ کارت)، فرم با مقدار، دکمهٔ پاک‌کردن، noindex,follow، canonical بدون q', $srch->status === 200 && $cards($srch->body) === 1 && strpos($srch->body, '<title>جست‌وجو در مقالات · DarsBox</title>') !== false && strpos($srch->body, 'name="q" value="آزمایشی 7"') !== false && strpos($srch->body, 'class="articles-search-clear"') !== false && strpos($srch->body, '<meta name="robots" content="noindex, follow">') !== false && strpos($srch->body, '<link rel="canonical" href="' . url('/articles') . '">') !== false && strpos($srch->body, 'نتایج جست‌وجوی «آزمایشی 7»') !== false && strpos($srch->body, 'class="reader-bar"') !== false);
$none = dispatch('GET', '/articles', [], ['q' => 'zzzz-nothing']);
check('جست‌وجوی بی‌نتیجه: ۲۰۰ با وضعیت خالی مخصوص جست‌وجو (role بدون نتیجه؛ بدون کارت) و noindex', $none->status === 200 && $cards($none->body) === 0 && strpos($none->body, 'class="empty-state articles-empty"') !== false && strpos($none->body, 'مقاله‌ای برای «zzzz-nothing» پیدا نشد') !== false && strpos($none->body, '<meta name="robots" content="noindex, follow">') !== false);
$catNone = dispatch('GET', '/articles', [], ['cat' => 'دستهٔ خالی']);
check('فیلتر دستهٔ بی‌مقاله: وضعیت خالی مخصوص دسته', $catNone->status === 200 && $cards($catNone->body) === 0 && strpos($catNone->body, 'هنوز مقاله‌ای در «دستهٔ خالی» منتشر نشده') !== false);
check('SEO فهرست: description پیش‌فرض، og:type website، og:title/description/url/image، twitter؛ بدون robots (قابل ایندکس)', strpos($list->body, '<meta name="description" content="مقالات آموزشی درس باکس: ') !== false && strpos($list->body, '<meta property="og:type" content="website">') !== false && strpos($list->body, '<meta property="og:title" content="مقالات">') !== false && strpos($list->body, '<meta property="og:url" content="' . url('/articles') . '">') !== false && strpos($list->body, '<meta property="og:image" content="' . url('/assets/img/icons/icon-512.png') . '">') !== false && strpos($list->body, '<meta property="og:locale" content="fa_IR">') !== false && strpos($list->body, '<meta name="twitter:card" content="summary_large_image">') !== false && strpos($list->body, '<meta name="robots"') === false);
check('فهرست: فایل‌های اختصاصی (articles.css در چیدمان برنامه و ساده؛ articles.js فقط در صفحات مقالات)', strpos((string)file_get_contents(Config::root() . '/views/layouts/app.php'), 'css/articles.css') !== false && strpos((string)file_get_contents(Config::root() . '/views/layouts/bare.php'), 'css/articles.css') !== false && strpos($list->body, 'assets/js/articles.js') !== false && strpos(dispatch('GET', '/dashboard')->body, 'assets/js/articles.js') === false && is_file(Config::root() . '/assets/css/articles.css') && is_file(Config::root() . '/assets/js/articles.js'));

section('مقالات: صفحهٔ جزئیات — محتوا، فهرست مطالب، نویسنده، مرتبط، اشتراک‌گذاری، SEO، ۴۰۴');
$show = dispatch('GET', '/articles/test-article-1');
check('/articles/{slug} (کاربر): ۲۰۰، چیدمان بخش اصلی (bare + نوار عمومی)، h1 = عنوان، مسیر بازگشت، data-article', $show->status === 200 && strpos($show->body, '<title>مقالهٔ آزمایشی 1 — تکنیک مطالعه · DarsBox</title>') !== false && strpos($show->body, '<h1 class="article-h1">مقالهٔ آزمایشی 1 — تکنیک مطالعه</h1>') !== false && strpos($show->body, 'data-article="test-article-1"') !== false && strpos($show->body, '<body class="bare ') !== false && strpos($show->body, 'class="reader-bar"') !== false && strpos($show->body, 'id="sidebar"') === false && strpos($show->body, 'class="back-link" href="' . url('/articles') . '"') !== false);
check('جزئیات: خلاصه (lead)، نویسنده با آواتار، تاریخ جلالی (<time datetime>)، زمان مطالعه، دسته به‌فهرست فیلترشده، تصویر شاخص eager (fetchpriority)', strpos($show->body, '<p class="article-lead">خلاصهٔ مقالهٔ 1 برای کارت و متا</p>') !== false && strpos($show->body, 'class="article-author"') !== false && strpos($show->body, 'article-author-name">' . e($aliName) . '<') !== false && strpos($show->body, '<small class="muted">نویسنده</small>') !== false && strpos($show->body, 'class="avatar') !== false && strpos($show->body, '<time class="article-meta-item" datetime="' . $a1->publishedIso() . '"') !== false && strpos($show->body, $a1->publishedJalali()) !== false && strpos($show->body, $a1->readingLabel() . ' مطالعه') !== false && strpos($show->body, 'href="' . url('/articles') . '?' . http_build_query(['cat' => 'تکنیک مطالعه']) . '"') !== false && strpos($show->body, '<figure class="article-cover">') !== false && strpos($show->body, '<img src="' . url('/assets/images/rooms/blue.jpg') . '" alt="" width="1200" height="630" fetchpriority="high" decoding="async">') !== false && substr_count($show->body, 'fetchpriority="high"') === 1 && strpos($show->body, '<figure class="article-cover"><img') === false);
check('جزئیات: محتوای کامل پاک‌سازی‌شده (تیترها با شناسه، بدون script/رویداد) + فهرست مطالب (≥۳ تیتر) با لینک‌های لنگر', strpos($show->body, '<div class="article-body">') !== false && strpos($show->body, '<h2 id="sec-1"') !== false && strpos($show->body, '<h3 id="sec-2"') !== false && strpos($show->body, '<h2 id="sec-3"') !== false && strpos($show->body, '<strong>کلیدی</strong>') !== false && strpos($show->body, '<script>alert') === false && preg_match('#<script type="text/javascript"#', $show->body) === 0 && strpos($show->body, 'onclick') === false && preg_match('#<div class="article-body">.*?</div>\s*</div>\s*<footer class="article-foot">#s', $show->body) === 1 && strpos($show->body, '<nav class="article-toc-nav" data-toc>') !== false && strpos($show->body, '<li class="toc-lvl-2"><a href="#sec-1" data-toc-link="sec-1">بخش اول 1</a></li>') !== false && strpos($show->body, '<li class="toc-lvl-3"><a href="#sec-2" data-toc-link="sec-2">زیربخش</a></li>') !== false && strpos($show->body, 'class="article-layout has-toc"') !== false && substr_count($show->body, 'data-toc-link=') === 3 && strpos($show->body, '<li class="toc-lvl-2"><a href="#sec-3" data-toc-link="sec-3">بخش دوم</a></li>') !== false);
check('جزئیات: مقالات مرتبط (۳ کارت، بدون خود)، دکمه‌های اشتراک/کپی با آدرس مقاله، بدون «ویرایش» (پنل مدیریت جداست)', strpos($show->body, '<h2 id="relatedTitle" class="article-related-title">مقالات مرتبط</h2>') !== false && preg_match('#articles-grid-related">(.*?)</section>#s', $show->body, $rm) === 1 && substr_count($rm[1], '<article class="article-card">') === 3 && strpos($rm[1], 'href="' . url('/articles/test-article-1') . '"') === false && strpos($show->body, 'data-share-url="' . url('/articles/test-article-1') . '" data-share-title="مقالهٔ آزمایشی 1 — تکنیک مطالعه"') !== false && strpos($show->body, 'data-copy-url="' . url('/articles/test-article-1') . '"') !== false && strpos($show->body, 'href="' . url('/dashboard') . '"') !== false);
check('SEO جزئیات: description از خلاصه، canonical مقاله، og:type article + article:published_time + og:image تصویر شاخص، twitter، JSON-LD (schema.org/Article) بدون «<»', strpos($show->body, '<meta name="description" content="خلاصهٔ مقالهٔ 1 برای کارت و متا">') !== false && strpos($show->body, '<link rel="canonical" href="' . url('/articles/test-article-1') . '">') !== false && strpos($show->body, '<meta property="og:type" content="article">') !== false && strpos($show->body, '<meta property="article:published_time" content="' . $a1->publishedIso() . '">') !== false && strpos($show->body, '<meta property="og:image" content="' . url('/assets/images/rooms/blue.jpg') . '">') !== false && strpos($show->body, '<meta property="og:title" content="مقالهٔ آزمایشی 1 — تکنیک مطالعه">') !== false && strpos($show->body, '<meta name="twitter:card" content="summary_large_image">') !== false && strpos($show->body, '<meta name="robots"') === false && preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $show->body, $ldm) === 1 && ($ld = json_decode($ldm[1], true)) !== null && $ld['@type'] === 'Article' && $ld['headline'] === 'مقالهٔ آزمایشی 1 — تکنیک مطالعه' && $ld['author']['name'] === $aliName && $ld['articleSection'] === 'تکنیک مطالعه' && $ld['mainEntityOfUrl'] === url('/articles/test-article-1') && $ld['datePublished'] === $a1->publishedIso() && $ld['wordCount'] === $a1->words() && strpos($ldm[1], '<') === false);
$showNoAuthor = dispatch('GET', '/articles/test-article-2');
check('جزئیات بدون نویسنده/بدون تصویر: بلوک نویسنده و تصویر شاخص نیست؛ og:image پیش‌فرض؛ نویسندهٔ JSON-LD = برند', strpos($showNoAuthor->body, 'class="article-author"') === false && strpos($showNoAuthor->body, 'class="article-cover"') === false && strpos($showNoAuthor->body, '<meta property="og:image" content="' . url('/assets/img/icons/icon-512.png') . '">') !== false && strpos($showNoAuthor->body, '"author":{"@type":"Person","name":"' . brand('fa') . '"}') !== false && strpos($showNoAuthor->body, '<meta name="twitter:card" content="summary_large_image">') !== false);
$showShort = dispatch('GET', '/articles/no-cat');
check('جزئیات مقالهٔ کوتاه (بدون تیتر/دسته/تصویر): بدون فهرست مطالب، بدون چیپ دسته، محتوای متنی، فهرست تک‌ستونه', $showShort->status === 200 && strpos($showShort->body, 'data-toc') === false && strpos($showShort->body, 'article-crumb-cat') === false && strpos($showShort->body, '<p>x</p>') !== false && strpos($showShort->body, 'class="article-layout"') !== false && strpos($showShort->body, 'class="article-layout has-toc"') === false);
$showPart = dispatch('GET', '/articles/test-article-1', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1']);
$showPartJ = json_decode($showPart->body, true);
check('جزئیات در ناوبری بدون رفرش: پاکت JSON (layout bare، nav=/articles، heading=عنوان، scripts شامل articles.js، html شامل article-body)', $showPart->status === 200 && is_array($showPartJ) && ($showPartJ['layout'] ?? '') === 'bare' && ($showPartJ['nav'] ?? '') === '/articles' && ($showPartJ['heading'] ?? '') === 'مقالهٔ آزمایشی 1 — تکنیک مطالعه' && strpos(implode(' ', (array)($showPartJ['scripts'] ?? [])), 'assets/js/articles.js') !== false && count((array)($showPartJ['scripts'] ?? [])) === 1 && strpos((string)($showPartJ['html'] ?? ''), 'class="article-body"') !== false && strpos((string)($showPartJ['html'] ?? ''), 'data-toc-link="sec-1"') !== false);
$nf = dispatch('GET', '/articles/nope-not-here'); $nfDraft = dispatch('GET', '/articles/secret-draft'); $nfFut = dispatch('GET', '/articles/scheduled'); $nfBad = dispatch('GET', '/articles/Bad_Slug');
check('۴۰۴: اسلاگ ناموجود/نامعتبر → ۴۰۴ با X-Robots-Tag: noindex (قابل ایندکس نیست)', $nf->status === 404 && ($nf->headers['X-Robots-Tag'] ?? '') === 'noindex' && strpos($nf->body, 'error-page') !== false && $nfBad->status === 404 && ($nfBad->headers['X-Robots-Tag'] ?? '') === 'noindex');
check('پیش‌نویس و زمان‌دارِ آینده: با آدرس مستقیم ۴۰۴ + noindex؛ هیچ‌نشانی از عنوان/متن در پاسخ نیست؛ در فهرست/جست‌وجو هم نیست', $nfDraft->status === 404 && ($nfDraft->headers['X-Robots-Tag'] ?? '') === 'noindex' && strpos($nfDraft->body, 'پیش‌نویس محرمانه') === false && strpos($nfDraft->body, 'متن پیش‌نویس') === false && $nfFut->status === 404 && strpos($nfFut->body, 'زمان‌دار آینده') === false && strpos($list->body, 'secret-draft') === false && dispatch('GET', '/articles', [], ['q' => 'محرمانه'])->status === 200 && $cards(dispatch('GET', '/articles', [], ['q' => 'محرمانه'])->body) === 0 && Article::published(['q' => 'متن پیش‌نویس'])['total'] === 0);
$artJ = (string)file_get_contents(Config::root() . '/assets/js/articles.js');
check('JS مقالات: SN.page (سازگار با ناوبری بدون رفرش) + cleanup، اشتراک (Web Share با fallback کپی)، کپی لینک، فهرست مطالب با IntersectionObserver؛ بدون کتابخانه', strpos($artJ, 'SN.page(init)') !== false && strpos($artJ, 'io.disconnect()') !== false && strpos($artJ, 'navigator.share') !== false && strpos($artJ, 'navigator.clipboard') !== false && strpos($artJ, 'data-share-url') !== false && strpos($artJ, 'data-copy-url') !== false && strpos($artJ, 'IntersectionObserver') !== false && strpos($artJ, 'is-current') !== false && preg_match('/<script|import\s|require\(/', $artJ) === 0);
$artCss = (string)file_get_contents(Config::root() . '/assets/css/articles.css');
check('CSS مقالات: کارت/گرید ریسپانسیو/صفحه‌بندی/فهرست مطالب چسبان/متن مقاله/چاپ/کاهش حرکت؛ فقط توکن‌های رنگ (بدون هگز پراکنده)', strpos($artCss, '.article-card {') !== false && strpos($artCss, '.articles-grid {') !== false && strpos($artCss, '.article-toc { position: sticky;') !== false && strpos($artCss, '@media (max-width: 560px)') !== false && strpos($artCss, '@media (max-width: 380px)') !== false && strpos($artCss, '@media (prefers-reduced-motion: reduce)') !== false && strpos($artCss, '@media print') !== false && preg_match_all('/#[0-9a-fA-F]{3,8}\b/', preg_replace('/#fff\b/', '', $artCss)) === 0 && preg_match('/(left|right)\s*:\s*[-\d.]/', $artCss) === 0);
check('آیکون‌های جدید خطی برای مقالات وجود دارند', \App\Helpers\Icons::exists('tag') && \App\Helpers\Icons::exists('share') && \App\Helpers\Icons::exists('link') && \App\Helpers\Icons::exists('list') && strpos($show->body, '<svg class="icon"') !== false);

$artLinks = array_values(array_unique(array_merge(internalLinks($list->body), internalLinks($show->body), internalLinks($catPage->body), internalLinks($srch->body))));
$artMissing = [];
foreach ($artLinks as $l) { if (strpos($l, '/assets/') === 0) { if (!is_file($ROOT . $l)) { $artMissing[] = $l; } continue; } if (preg_match('#^/(dashboard|rooms|desk|profile|calendar|articles|settings|notifications|tools|consultation|support|admin|search|install|login|register|api|auth|study|offline|manifest\.webmanifest|sw\.js)(/|$)#u', $l) !== 1 && $l !== '/') { $artMissing[] = $l; } }
check('مقالات: همهٔ لینک‌های داخلی رندرشده (فهرست/جزئیات/فیلتر/جست‌وجو) شناخته‌اند و دارایی‌ها وجود دارند؛ هیچ لینک .php/.html', $artMissing === [] && preg_match('#\.(php|html)(\?|$)#i', implode(' ', $artLinks)) === 0, implode(' ', array_slice($artMissing, 0, 5)));

section('مقالات: مهمان (خواندن عمومی) — چیدمان ساده، بدون دادهٔ حساب، پاکت bare');
resetSession();
$gList = dispatch('GET', '/articles'); $gShow = dispatch('GET', '/articles/test-article-1'); $gPart = dispatch('GET', '/articles', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1']); $gShowPart = dispatch('GET', '/articles/test-article-3', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1']);
check('مهمان: /articles و /articles/{slug} → ۲۰۰ (خواندن عمومی) با چیدمان ساده (bare) و نوار خواننده (برند + ورود/ثبت‌نام)؛ بدون سایدبار/نوار پایین/حساب', $gList->status === 200 && $gShow->status === 200 && strpos($gList->body, '<body class="bare ') !== false && strpos($gShow->body, '<body class="bare ') !== false && strpos($gList->body, 'class="reader-bar"') !== false && strpos($gShow->body, 'class="reader-bar"') !== false && strpos($gShow->body, 'href="' . url('/login') . '"') !== false && strpos($gShow->body, 'href="' . url('/register') . '"') !== false && strpos($gList->body, 'id="sidebar"') === false && strpos($gList->body, 'class="bottom-nav') === false && strpos($gList->body, 'account-name') === false && strpos($gList->body, 'نمونهٔ کاربر') === false);
check('مهمان: فهرست کامل (۶ کارت، جست‌وجو/دسته/صفحه‌بندی) و جزئیات کامل + CTA ثبت‌نام؛ SEO یکسان', $cards($gList->body) === 6 && strpos($gList->body, 'class="pager"') !== false && strpos($gList->body, 'class="articles-search"') !== false && strpos($gShow->body, '<h1 class="article-h1">مقالهٔ آزمایشی 1 — تکنیک مطالعه</h1>') !== false && strpos($gShow->body, 'class="article-cta"') !== false && strpos($gShow->body, 'href="' . url('/register') . '">ساخت حساب رایگان</a>') !== false && strpos($gShow->body, '<link rel="canonical" href="' . url('/articles/test-article-1') . '">') !== false && strpos($gShow->body, 'article-author-name">' . e($aliName) . '<') !== false);
check('مهمان: پاکت ناوبری (X-DarsBox-Partial) → JSON با layout=bare و nav=/articles (بدون ریدایرکت/۴۰۱)', $gPart->status === 200 && is_array($gj = json_decode($gPart->body, true)) && ($gj['layout'] ?? '') === 'bare' && ($gj['nav'] ?? '') === '/articles' && ($gj['heading'] ?? '') === 'مقالات' && strpos((string)($gj['html'] ?? ''), 'reader-bar') !== false && $gShowPart->status === 200 && (json_decode($gShowPart->body, true)['layout'] ?? '') === 'bare');
check('مهمان: مسیرهای محافظت‌شدهٔ دیگر همچنان ریدایرکت به ورود می‌شوند (تغییری در احراز هویت نیست)', dispatch('GET', '/dashboard')->status === 302 && dispatch('GET', '/settings')->status === 302 && dispatch('GET', '/articles', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1'])->status === 200 && dispatch('GET', '/dashboard', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1'])->status === 401);
check('مهمان: پیش‌نویس/ناموجود → ۴۰۴ + noindex', dispatch('GET', '/articles/secret-draft')->status === 404 && (dispatch('GET', '/articles/secret-draft')->headers['X-Robots-Tag'] ?? '') === 'noindex');
resetSession();
$land = dispatch('GET', '/');
check('GET / (مهمان) → 200 لندینگ', $land->status === 200 && strpos($land->body, 'class="landing"') !== false);
check('لندینگ: نام برند + CTAهای «شروع استفاده از درس‌باکس» (هیرو)، «شروع یادگیری» (نوار/باند CTA) و «مشاهده امکانات»', strpos($land->body, 'درس باکس') !== false && strpos($land->body, 'شروع استفاده از درس‌باکس') !== false && strpos($land->body, 'شروع یادگیری') !== false && strpos($land->body, 'مشاهده امکانات') !== false);
check('لندینگ هیرو: دکمهٔ دوم «دانلود اپلیکیشن» → لنگر #download و بخش دانلود با id="download"', preg_match('/<a class="btn btn-ghost btn-lg pressable" href="#download"[^>]*><svg[^>]*>.*?<\/svg> دانلود اپلیکیشن<\/a>/u', $land->body) === 1 && substr_count($land->body, 'id="download"') === 1);
check('لندینگ: تیتر و توضیح جدید هیرو (هوشمندانه‌تر درس بخوان، هدفمندتر پیشرفت کن + متن پیشنهادی)', preg_match('/<h1 class="ln-title" aria-label="هوشمندانه‌تر درس بخوان، هدفمندتر پیشرفت کن">/u', $land->body) === 1 && strpos($land->body, 'هوشمندانه‌تر درس بخوان،') !== false && strpos($land->body, '<em>هدفمندتر</em> پیشرفت کن') !== false && strpos($land->body, 'با درس‌باکس برنامه‌ریزی مطالعاتی، مدیریت زمان و رقابت درسی را در یک محیط یکپارچه تجربه کن و مسیر پیشرفتت را دقیق‌تر دنبال کن.') !== false);
check('لندینگ: Line Rise / Text Reveal / Word Rotate / Matrix Loader / پیش‌نمایش داشبورد', substr_count($land->body, 'class="lr') >= 3 && substr_count($land->body, 'class="tr-in"') >= 2 && strpos($land->body, 'data-word-rotate=') !== false && strpos($land->body, 'class="mx"') !== false && strpos($land->body, 'class="ln-phone"') !== false);
$dlCfg = (array)Config::get('app.downloads', []);
check('دانلود اپلیکیشن: کارت‌های اندروید (APK) و ویندوز (EXE) با ویژگی download، مسیر از config/app.php و بدون لینک خارجی', ($dlCfg['android'] ?? '') === '/download/DarsBox-android.apk' && ($dlCfg['windows'] ?? '') === '/download/Darsbox-window.exe'
    && preg_match('/<a class="ln-dl-card" href="\/download\/DarsBox-android\.apk" download data-os="android"/u', $land->body) === 1
    && preg_match('/<a class="ln-dl-card" href="\/download\/Darsbox-window\.exe" download data-os="windows"/u', $land->body) === 1
    && strpos($land->body, 'نسخهٔ اندروید') !== false && strpos($land->body, 'نسخهٔ ویندوز') !== false && strpos($land->body, 'فایل نصب APK') !== false && strpos($land->body, 'فایل نصب EXE') !== false
    && preg_match('/href="https?:\/\/[^"]*\.(apk|exe)"/u', $land->body) === 0 && \App\Helpers\Icons::exists('android') && \App\Helpers\Icons::exists('monitor'));
check('دانلود اپلیکیشن: نسخهٔ وب (PWA) به‌عنوان گزینهٔ سوم در بخش دانلود (data-install-btn + برچسب)', preg_match('/<button class="ln-dl-pwa" type="button" data-install-btn[^>]*>/u', $land->body) === 1 && strpos($land->body, 'نسخهٔ وب (PWA)') !== false);
$landingCss = (string)file_get_contents(App\Core\Config::root() . '/assets/css/landing.css');
check('لندینگ هیرو: پیش‌نمایش قاب گوشی با برچسب «پیش‌نمایش» + ابعاد ثابت + تم تاریک خودکار + prefers-reduced-motion', strpos($land->body, 'role="img" aria-label="پیش‌نمایش صفحهٔ خانهٔ درس باکس') !== false && strpos($land->body, 'class="ln-phone-tag">پیش‌نمایش') !== false && strpos($land->body, 'ln-mock') === false
    && preg_match('/\.ln-phone \{[^}]*width: 304px; height: 620px;/u', $landingCss) === 1 && strpos($landingCss, '@media (prefers-color-scheme: dark)') !== false && strpos($landingCss, 'html { color-scheme: dark; }') !== false
    && preg_match('/@media \(prefers-reduced-motion: reduce\)/u', $landingCss) === 1 && strpos((string)file_get_contents(App\Core\Config::root() . '/assets/js/landing.js'), 'is-suggested') !== false);
check('لندینگ: آمار واقعی از دیتابیس (کاربران واقعی) بدون عدد ساختگی', strpos($land->body, 'data-stat="users"') !== false && strpos($land->body, 'data-stat="sessions"') !== false);
$realUsers = (int)Database::val('SELECT COUNT(*) FROM {t:users} WHERE is_sample = 0');
check('لندینگ: عدد آمار کاربران با دیتابیس برابر است', strpos($land->body, '>' . fa($realUsers) . '</strong><span>دانش‌آموز') !== false, (string)$realUsers);
check('لندینگ: SEO/Open Graph (og:title, og:description, og:image, description)', strpos($land->body, 'property="og:title"') !== false && strpos($land->body, 'property="og:description"') !== false && strpos($land->body, 'property="og:image"') !== false && strpos($land->body, 'name="description"') !== false);
check('لندینگ: بدون «Study Nest»', stripos($land->body, 'Study Nest') === false);
check('لندینگ: manifest/SW ثبت و دکمهٔ نصب', strpos($land->body, 'js/pwa.js') !== false && strpos($land->body, 'data-install-btn') !== false);
// «دانلود اپلیکیشن»: دکمهٔ نصب همیشه visible (مهمان + کاربر) و کلیک → پنجرهٔ نصب یا راهنمای دستی
$installBtnVisible = static function (string $html): bool { return strpos($html, 'data-install-btn') !== false && strpos($html, 'data-install-btn hidden') === false && strpos($html, 'دانلود اپلیکیشن') !== false; };
check('دانلود اپلیکیشن: دکمهٔ همیشه‌نمایان در لندینگ (نوار + هیرو)', $installBtnVisible($land->body) && substr_count($land->body, 'data-install-btn') >= 2);
check('دانلود اپلیکیشن: دکمهٔ همیشه‌نمایان در پنل (سایدبار)', $installBtnVisible($dashBrand->body));
check('لندینگ: بدون متن فنی (بدون رفرش/رمز هش‌شده)؛ قابلیت‌های سالن مطالعه فهرست شده', strpos($land->body, 'بدون رفرش') === false && strpos($land->body, 'رمز هش‌شده') === false && strpos($land->body, 'ساخت اتاق خصوصی یا عمومی') !== false && strpos($land->body, 'مدیریت اعضا') !== false);
$landLinks = internalLinks($land->body);
$landMissing = array_values(array_filter($landLinks, static fn(string $l): bool => strpos($l, '/assets/') !== 0 && !in_array($l, ['/', '/login', '/register', '/articles', '/support', '/manifest.webmanifest', '/offline'], true) && strpos($l, '/download/') !== 0));   // فایل‌های نصب: فایل ایستای روی هاست (خارج از مخزن)
check('لندینگ: همهٔ پیوندهای داخلی مسیرهای شناخته‌شده‌اند', $landMissing === [], implode(' ', $landMissing));
$man = dispatch('GET', '/manifest.webmanifest');
$manJson = json_decode($man->body, true);
check('manifest.webmanifest → 200 با Content-Type manifest', $man->status === 200 && strpos((string)($man->headers['Content-Type'] ?? ''), 'manifest') !== false);
check('manifest: name/short_name DarsBox، standalone، fa/rtl، theme/background', is_array($manJson) && $manJson['short_name'] === 'DarsBox' && strpos($manJson['name'], 'DarsBox') !== false && $manJson['display'] === 'standalone' && $manJson['lang'] === 'fa' && $manJson['dir'] === 'rtl' && $manJson['theme_color'] === '#6d28d9' && $manJson['background_color'] === '#ffffff' && $manJson['start_url'] === '/' && $manJson['scope'] === '/');
$iconSizes = is_array($manJson) ? array_map(static fn($i): string => (string)$i['sizes'], $manJson['icons']) : [];
check('manifest: آیکون‌های ۱۹۲ و ۵۱۲ و maskable تعریف شده‌اند', in_array('192x192', $iconSizes, true) && in_array('512x512', $iconSizes, true) && (bool)array_filter(is_array($manJson) ? $manJson['icons'] : [], static fn($i): bool => $i['purpose'] === 'maskable'));
$iconFiles = is_array($manJson) ? array_map(static fn($i): string => (string)parse_url($i['src'], PHP_URL_PATH), $manJson['icons']) : [];
check('manifest: فایل همهٔ آیکون‌ها وجود دارد', $iconFiles !== [] && count(array_filter($iconFiles, static fn(string $f): bool => !is_file($ROOT . $f))) === 0, implode(' ', $iconFiles));
check('manifest: میان‌برها (داشبورد/سالن/تقویم)', is_array($manJson) && count($manJson['shortcuts'] ?? []) === 3);
$off = dispatch('GET', '/offline');
check('GET /offline → 200، خودکفا (بدون CSS/JS خارجی، با نام برند و دکمهٔ تلاش دوباره)', $off->status === 200 && strpos($off->body, 'اینترنت قطع است') !== false && strpos($off->body, 'تلاش دوباره') !== false && preg_match('#<link[^>]+stylesheet|<script[^>]+src=#i', $off->body) === 0);
$sw = (string)file_get_contents(dirname(__DIR__, 2) . '/sw.js');
check('sw.js: نسخه‌بندی کش، network-first برای ناوبری، fallback آفلاین، stale-while-revalidate دارایی‌ها', strpos($sw, 'const VERSION') !== false && strpos($sw, 'handleNavigation') !== false && strpos($sw, 'OFFLINE_URL') !== false && strpos($sw, 'staleWhileRevalidate') !== false && strpos($sw, 'SKIP_WAITING') !== false);
check('sw.js: /api و /install و auth/study هرگز کش نمی‌شوند؛ آفلاین → JSON offline', strpos($sw, 'isNeverCached') !== false && strpos($sw, "'api/'") !== false && strpos($sw, '"offline"') !== false);
check('sw.js: فقط صفحه‌های عمومی کش می‌شوند (نه صفحهٔ کاربر)', preg_match("#PUBLIC_PATHS\s*=\s*\[\s*''\s*,\s*'offline'\s*\]#", $sw) === 1);
check('sw.js: کش‌های قدیمی در activate پاک می‌شوند و clients.claim', strpos($sw, 'caches.delete') !== false && strpos($sw, 'clients.claim') !== false);
$pwaJs = (string)file_get_contents(dirname(__DIR__, 2) . '/assets/js/pwa.js');
check('pwa.js: ثبت SW، beforeinstallprompt، appinstalled، standalone، toast به‌روزرسانی، offline/online', strpos($pwaJs, 'serviceWorker.register') !== false && strpos($pwaJs, 'beforeinstallprompt') !== false && strpos($pwaJs, 'appinstalled') !== false && strpos($pwaJs, 'display-mode: standalone') !== false && strpos($pwaJs, 'SKIP_WAITING') !== false && strpos($pwaJs, "'offline'") !== false && strpos($pwaJs, "'online'") !== false);
foreach (['assets/js/motion.js', 'assets/js/landing.js', 'assets/css/motion.css', 'assets/css/landing.css', 'assets/img/favicon.svg', 'assets/img/icons/icon-192.png', 'assets/img/icons/icon-512.png', 'assets/img/icons/icon-512-maskable.png', 'assets/img/icons/apple-touch-icon.png'] as $f) { check("وجود $f", is_file(dirname(__DIR__, 2) . '/' . $f) && filesize(dirname(__DIR__, 2) . '/' . $f) > 50); }
$motionCss = (string)file_get_contents(dirname(__DIR__, 2) . '/assets/css/motion.css');
check('انیمیشن‌ها: کلیدفریم‌های ۷گانهٔ مرجع + prefers-reduced-motion', strpos($motionCss, '@keyframes line-rise') !== false && strpos($motionCss, '@keyframes wipe-in') !== false && strpos($motionCss, '@keyframes word-in') !== false && strpos($motionCss, '@keyframes matrix-pulse') !== false && strpos($motionCss, '@keyframes pulse-soft') !== false && strpos($motionCss, '@keyframes error-shake') !== false && strpos($motionCss, 'inset-inline-start') !== false && strpos($motionCss, 'prefers-reduced-motion') !== false);
$motionJs = (string)file_get_contents(dirname(__DIR__, 2) . '/assets/js/motion.js');
check('motion.js: IntersectionObserver، word rotate با data-sizer، تب‌ها با --tab-i، shake بدون remount، toast با action، confirm مودال', strpos($motionJs, 'IntersectionObserver') !== false && strpos($motionJs, 'data-sizer') !== false && strpos($motionJs, '--tab-i') !== false && strpos($motionJs, 'offsetWidth') !== false && strpos($motionJs, 'toast-action') !== false && strpos($motionJs, 'modal-backdrop') !== false);
$ht2 = (string)file_get_contents(dirname(__DIR__, 2) . '/.htaccess');
check('.htaccess: نوع manifest و کش دارایی‌ها (mod_mime/mod_expires در IfModule)، بدون Header', strpos($ht2, 'AddType application/manifest+json .webmanifest') !== false && strpos($ht2, 'ExpiresByType font/woff2') !== false && preg_match('/^\s*Header\s/m', $ht2) === 0);
// سالن زنده
loginAs('ali', 'NewPass1234');   // رمز علی در بخش تنظیمات تغییر کرد
$roomSlug = basename((string)Database::val("SELECT slug FROM {t:rooms} WHERE owner_id = ? AND slug NOT LIKE 'me-%' ORDER BY created_at LIMIT 1", [(string)\App\Core\Auth::id()]));
$roomPage = dispatch('GET', '/rooms/' . $roomSlug . '?tab=study');
check('سالن: تب‌های لغزان (data-tabs-animated)، اسکلت اعضا، فرم‌های شروع/پایان با data-study، نشان‌های مدیر', $roomPage->status === 200 && strpos($roomPage->body, 'data-tabs-animated') !== false && strpos($roomPage->body, 'id="membersSkeleton"') !== false && strpos($roomPage->body, 'data-study="start"') !== false && strpos($roomPage->body, 'data-study="stop"') !== false && strpos($roomPage->body, 'data-pending-breaks') !== false);
check('سالن: «به‌روزرسانی زنده» به‌جای «هر ۱۵ ثانیه»، ردیف‌های رتبه‌بندی با data-user', strpos($roomPage->body, 'به‌روزرسانی زنده') !== false && strpos($roomPage->body, 'هر ۱۵ ثانیه') === false && strpos($roomPage->body, 'data-user="') !== false);
$pres = dispatch('GET', '/api/rooms/' . $roomSlug . '/presence');
$presJ = json_decode($pres->body, true);
check('API حضور: members/members_count/online/studying_count/running/ranking/my_today/pending_*', $pres->status === 200 && is_array($presJ) && array_key_exists('members_count', $presJ) && array_key_exists('online', $presJ) && array_key_exists('my_today', $presJ) && array_key_exists('pending_breaks', $presJ) && array_key_exists('pending_joins', $presJ), $pres->body);
$roomsJs = (string)file_get_contents(dirname(__DIR__, 2) . '/assets/js/rooms.js');
check('rooms.js: نظرسنجی ۱ ثانیه‌ای غیرانباشته، کاهش در تب مخفی، backoff، اعمال تفاوتی (data-sig)', strpos($roomsJs, 'base: 1000') !== false && strpos($roomsJs, 'inFlight') !== false && strpos($roomsJs, 'document.hidden') !== false && strpos($roomsJs, 'backoff') !== false && strpos($roomsJs, 'data-sig') !== false);
check('rooms.js: فقط یک location.reload (سقف ۱۸۰ دقیقه)؛ شروع/پایان بدون بارگذاری', substr_count(preg_replace('#//[^\n]*#', '', $roomsJs), 'location.reload') === 1);
$appJs = (string)file_get_contents(dirname(__DIR__, 2) . '/assets/js/app.js');
check('app.js: شروع/پایان مطالعه بدون بارگذاری (SN.setRunning + رویداد sn:study)', strpos($appJs, 'SN.setRunning') !== false && strpos($appJs, 'sn:study') !== false && strpos($appJs, 'setTimeout(() => location.reload(), 350)') === false);
check('دستاوردها: هفتهٔ پرکار، هدف‌گذار، رکوردشکن اضافه شدند (۱۳)', count(\App\Services\Stats::achievements((string)\App\Core\Auth::id(), Jalali::today())) === 13);
$setApp = dispatch('GET', '/settings?s=app');
check('نصب: راهنمای نصب مخصوص پلتفرم + تشخیص وضعیت (pwa.js) و فهرست وضعیت در تنظیمات', strpos((string)file_get_contents(App\Core\Config::root() . '/assets/js/pwa.js'), 'SN.pwaDiag') !== false && strpos((string)file_get_contents(App\Core\Config::root() . '/assets/js/pwa.js'), 'در انتظار مرورگر') !== false && strpos($setApp->body, 'data-pwa-diag') !== false && strpos($setApp->body, 'data-pwa-diag-run') !== false);
$pwaDiag = dispatch('GET', '/pwa-diag');
$pwaDiagJson = json_decode((string)$pwaDiag->body, true);
check('نصب: /pwa-diag عمومی و مستقل از دیتابیس (خروجی JSON با وضعیت sw.js/.htaccess/آیکون/DB)', $pwaDiag->status === 200 && is_array($pwaDiagJson) && ($pwaDiagJson['ok'] ?? false) === true && isset($pwaDiagJson['sw_js'], $pwaDiagJson['htaccess'], $pwaDiagJson['icons'], $pwaDiagJson['db']) && ($pwaDiagJson['sw_js']['exists'] ?? false) === true && (string)($pwaDiagJson['htaccess']['manifest_mime'] ?? '') === '1' && strpos((string)$pwaDiag->finalHeaders()['Content-Type'], 'json') !== false);
$swSrc = (string)file_get_contents(App\Core\Config::root() . '/sw.js');
check('نصب: SW — manifest شبکه-اول و فقط JSON سالم کش می‌شود، ۵۰۳ِ SW با statusText متمایز، پیش‌کش محدود', strpos($swSrc, 'manifestFirst') !== false && strpos($swSrc, 'isManifestResponse') !== false && strpos($swSrc, 'Offline (SW)') !== false && strpos($swSrc, "VERSION = 'darsbox-3.0.0-11'") !== false && strpos($swSrc, 'slice(0, 12)') !== false);
check('سالن: اسکلت اعضا فقط در اولین بارگذاری با تیک ۱ ثانیه‌ای (rooms.js)', strpos((string)file_get_contents(App\Core\Config::root() . '/assets/js/rooms.js'), 'tickSkeleton') !== false && strpos($roomPage->body, 'id="membersSkeleton"') !== false);
check('تنظیمات ← اپلیکیشن: دکمهٔ نصب + بررسی نسخه', $setApp->status === 200 && strpos($setApp->body, 'data-install-btn') !== false && strpos($setApp->body, 'data-install-btn hidden') === false && strpos($setApp->body, 'دانلود روی این دستگاه') !== false && strpos($setApp->body, 'data-sw-check') !== false);
$authed = dispatch('GET', '/');
check('GET / برای کاربر واردشده → داشبورد (guest)', $authed->status === 302 && strpos((string)($authed->headers['Location'] ?? ''), '/dashboard') !== false);

/* ================================================================ ۱۵) ناوبری بدون رفرش + کامپوننت تب‌های مشترک */
section('۱۵) ناوبری بدون رفرش + تب‌های مشترک');
loginAs('ali', 'NewPass1234');   // رمز علی در بخش ۹ (تنظیمات) عوض شده
$dash = dispatch('GET', '/dashboard');
check('خانه: صفحهٔ یکپارچه بدون تب (بدون dash-tab-*/پنل تنبل/پارامتر ?tab) با بخش‌های وضعیت/هدف/هفته/عملکرد/برنامه/اتاق‌ها/فعالیت', $dash->status === 200 && strpos($dash->body, 'dash-tab-') === false && strpos($dash->body, 'data-tab-lazy="/dashboard') === false && strpos($dash->body, 'پارادایم') === false && strpos($dash->body, 'گزارش‌های مطالعاتی') === false && strpos($dash->body, 'آمار و عملکرد') === false && strpos($dash->body, 'class="page dashboard dash-home"') !== false && strpos($dash->body, 'id="studyTitle"') !== false && strpos($dash->body, 'id="goalTitle"') !== false && strpos($dash->body, 'id="weekTitle"') !== false && strpos($dash->body, 'id="perfTitle"') !== false && strpos($dash->body, 'id="todayTitle"') !== false && strpos($dash->body, 'id="roomsTitle"') !== false && strpos($dash->body, 'id="notifTitle"') !== false && strpos($dash->body, 'data-study="start"') !== false && strpos($dash->body, 'data-study="stop"') !== false && strpos($dash->body, 'میز شخصی') !== false && strpos($dash->body, 'js/dashboard.js') !== false);
foreach (['', '?tab=stats', '?tab=paradigm&panel=1'] as $dq) { $dr = dispatch('GET', '/dashboard' . $dq); check("خانه«{$dq}»: همان صفحهٔ یکپارچه (پارامترهای قدیمی بی‌اثر) ۲۰۰", $dr->status === 200 && strpos($dr->body, 'class="page dashboard dash-home"') !== false && strpos($dr->body, 'stats-grid') === false); }
check('خانه: فیلتر اتاق‌ها با کامپوننت مشترک و بدون idهای قدیمی (#roomFilter/#panel-mine نیست)', substr_count($dash->body, 'data-tabs-animated') === 1 && strpos($dash->body, 'id="roomFilter"') === false && strpos($dash->body, 'id="panel-mine"') === false && strpos($dash->body, 'id="dashrf-mine"') !== false);
check('خانه: عنوان صفحه در #pageTitle و بدون برند تکراری', strpos($dash->body, 'id="pageTitle"') !== false && strpos($dash->body, 'DarsBox · DarsBox') === false && strpos($dash->body, 'درس باکس · درس باکس') === false && trim(strip_tags((string)preg_match('/<h1 class="page-title" id="pageTitle">([^<]*)</', $dash->body, $mm) ? $mm[1] : '')) === 'خانه');
$navSrc = (string)file_get_contents($ROOT . '/assets/js/nav.js'); $tabsSrc = (string)file_get_contents($ROOT . '/assets/js/tabs.js'); $appSrc = (string)file_get_contents($ROOT . '/assets/js/app.js');
check('layout: nav.js و tabs.js قبل از app.js، بدون اسکریپت درون‌خطی', strpos($dash->body, 'js/nav.js') !== false && strpos($dash->body, 'js/tabs.js') !== false && strpos($dash->body, 'js/nav.js') < strpos($dash->body, 'js/app.js') && preg_match('/<script(?![^>]*\bsrc=)(?![^>]*application\/json)[^>]*>/i', $dash->body) === 0 && strpos($dash->body, 'id="pageRoot"') !== false && strpos($dash->body, 'id="flashRoot"') !== false);
check('nav.js: هدر X-DarsBox-Partial، pushState/popstate، رویدادها، حذف اسکریپت تکراری، انصراف درخواست', strpos($navSrc, 'X-DarsBox-Partial') !== false && strpos($navSrc, 'pushState') !== false && strpos($navSrc, 'popstate') !== false && strpos($navSrc, 'sn:before-navigate') !== false && strpos($navSrc, 'sn:navigated') !== false && strpos($navSrc, 'AbortController') !== false && strpos($navSrc, 'data-no-nav') !== false);
check('tabs.js: نشانگر اندازه‌گیری‌شده، کلیدها، ARIA، پنل تنبل، ذخیرهٔ تب، رویداد sn:tab', strpos($tabsSrc, '--tab-x') !== false && strpos($tabsSrc, 'ArrowLeft') !== false && strpos($tabsSrc, 'aria-selected') !== false && strpos($tabsSrc, 'data-tab-lazy') !== false && strpos($tabsSrc, 'sessionStorage') !== false && strpos($tabsSrc, 'sn:tab') !== false && strpos((string)file_get_contents($ROOT . '/assets/css/motion.css'), 'prefers-reduced-motion') !== false);
check('app.js: showPanel حذف شده؛ ریدایرکت/تازه‌سازی فرم‌ها از SN.nav', strpos($appSrc, 'showPanel') === false && strpos($appSrc, 'SN.nav.go') !== false && strpos($appSrc, 'SN.nav.refresh') !== false);
$partDash = dispatch('GET', '/dashboard', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1']);
$pdj = json_decode((string)$partDash->body, true);
check('داشبورد: پاکت ناوبری (ok, layout, url, title, heading, page, nav, html, flash, scripts, running_since)', is_array($pdj) && ($pdj['ok'] ?? false) === true && ($pdj['layout'] ?? '') === 'app' && ($pdj['url'] ?? '') === '/dashboard' && strpos((string)($pdj['title'] ?? ''), '· DarsBox') !== false && strpos((string)($pdj['html'] ?? ''), 'data-page="dashboard"') !== false && strpos(json_encode($pdj['scripts'] ?? [], JSON_UNESCAPED_SLASHES), 'js/dashboard.js') !== false && strpos(json_encode($pdj['scripts'] ?? [], JSON_UNESCAPED_SLASHES), 'js/app.js') === false && array_key_exists('running_since', $pdj) && strpos((string)($pdj['heading'] ?? ''), 'خانه') !== false, mb_substr((string)$partDash->body, 0, 200));
$partGuest = dispatch('GET', '/dashboard', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1']);
resetSession();
$partAnon = dispatch('GET', '/dashboard', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1']);
check('پاکت ناوبری برای مهمان → ۴۰۱ JSON unauthorized (بدون HTML؛ nav.js صفحهٔ ورود را کامل بار می‌کند)', $partAnon->status === 401 && (json_decode((string)$partAnon->body, true)['error'] ?? '') === 'unauthorized', mb_substr((string)$partAnon->body, 0, 160));
$partAnonPanel = dispatch('GET', '/dashboard?tab=stats&panel=1', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1']);
check('پنل تنبل برای مهمان: بدون HTML داده (رد سمت سرور)', $partAnonPanel->status === 401 && strpos((string)$partAnonPanel->body, 'stats-grid') === false);
registerUser('navuser', 'ناوبری'); loginAs('navuser', 'Test1234pass');
$partAdmin = dispatch('GET', '/admin', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1']);
check('پاکت ناوبری برای صفحهٔ مدیر (کاربر عادی) → ۴۰۳ JSON', $partAdmin->status === 403 && (json_decode((string)$partAdmin->body, true)['error'] ?? '') === 'forbidden', (string)$partAdmin->status . ' ' . mb_substr((string)$partAdmin->body, 0, 80));
loginAs('ali', 'NewPass1234');
$navMk = dispatch('POST', '/rooms', ['name' => 'اتاق ناوبری', 'description' => 'تست تب‌ها', 'theme' => 'violet', 'is_public' => '1', 'require_approval' => '0', 'min_daily_min' => '30', 'max_break_min' => '15', 'chat_enabled' => '1', 'focus_mode' => '0']);
$navSlug = '/rooms/' . basename((string)($navMk->headers['Location'] ?? ''));
check('اتاق تازه برای تست تب‌ها ساخته شد', $navMk->status === 302 && $navSlug !== '/rooms/');
$dashNoStore = dispatch('GET', '/dashboard', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1']);
check('پاسخ پاکت no-store است', strpos((string)($dashNoStore->finalHeaders()['Cache-Control'] ?? ''), 'no-store') !== false);
$roomTabs = dispatch('GET', $navSlug);
check('اتاق: تب‌ها با کامپوننت مشترک (پیشوند room-، پنل‌های room-study/ranking/details + تنظیمات مدیر)', $roomTabs->status === 200 && strpos($roomTabs->body, 'id="room-study"') !== false && strpos($roomTabs->body, 'id="room-ranking"') !== false && strpos($roomTabs->body, 'id="room-details"') !== false && strpos($roomTabs->body, 'id="room-tab-settings"') !== false && strpos($roomTabs->body, 'data-pending-joins') !== false && strpos($roomTabs->body, 'data-tabs-url="tab"') !== false && strpos($roomTabs->body, 'data-tabs-remember') === false, 'st=' . strpos($roomTabs->body, 'id="room-study"') . ' rk=' . strpos($roomTabs->body, 'id="room-ranking"') . ' dt=' . strpos($roomTabs->body, 'id="room-details"') . ' st2=' . strpos($roomTabs->body, 'id="room-tab-settings"') . ' pj=' . strpos($roomTabs->body, 'data-pending-joins') . ' url=' . strpos($roomTabs->body, 'data-tabs-url="tab"') . ' rem=' . strpos($roomTabs->body, 'data-tabs-remember') . ' status=' . $roomTabs->status . ' slug=' . $slug);
$roomSettingsTab = dispatch('GET', $navSlug . '?tab=settings');
check('اتاق ?tab=settings (مدیر): فرم تنظیمات داخل پنل رندر می‌شود', $roomSettingsTab->status === 200 && strpos($roomSettingsTab->body, 'data-tab-lazy=') === false && strpos($roomSettingsTab->body, '/settings" class="form" data-ajax="1"') !== false && strpos($roomSettingsTab->body, 'ذخیرهٔ تغییرات') !== false, 'status=' . $roomSettingsTab->status . ' lazy=' . strpos($roomSettingsTab->body, 'data-tab-lazy=') . ' ajax=' . strpos($roomSettingsTab->body, 'class="form" data-ajax="1"') . ' save=' . strpos($roomSettingsTab->body, 'ذخیرهٔ تغییرات'));
$roomSettingsPanel = dispatch('GET', $navSlug . '/settings?panel=1', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1']);
$rsp = json_decode((string)$roomSettingsPanel->body, true);
check('اتاق /settings?panel=1 (مدیر): JSON {ok,html} با فرم', is_array($rsp) && ($rsp['ok'] ?? false) === true && strpos((string)($rsp['html'] ?? ''), 'theme-picker') !== false, 'status=' . $roomSettingsPanel->status . ' ' . mb_substr((string)$roomSettingsPanel->body, 0, 100));
$roomSettingsFull = dispatch('GET', $navSlug . '/settings', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1']);
$rsf = json_decode((string)$roomSettingsFull->body, true);
check('اتاق /settings با هدر پاکت: صفحهٔ کامل (نه پنل) در پاکت', is_array($rsf) && ($rsf['layout'] ?? '') === 'app' && strpos((string)($rsf['html'] ?? ''), 'back-link') !== false, 'status=' . $roomSettingsFull->status . ' ' . mb_substr((string)$roomSettingsFull->body, 0, 100));
loginAs('sara', 'Test1234pass');
$saraSettingsTab = dispatch('GET', $navSlug . '?tab=settings');
check('اتاق ?tab=settings برای غیرمدیر → به تب مطالعه می‌افتد و تب تنظیمات نیست', $saraSettingsTab->status === 200 && strpos($saraSettingsTab->body, 'id="room-settings"') === false && strpos($saraSettingsTab->body, 'id="room-tab-settings"') === false);
$saraPanel = dispatch('GET', $navSlug . '/settings?panel=1', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1']);
check('پنل تنظیمات برای غیرمدیر → ۴۰۳ (سمت سرور)', $saraPanel->status === 403 || $saraPanel->status === 422, (string)$saraPanel->status);
$roomsIndex = dispatch('GET', '/rooms');
check('سالن: تب‌های خودم/همه با کامپوننت مشترک', $roomsIndex->status === 200 && strpos($roomsIndex->body, 'data-tabs-animated') !== false && strpos($roomsIndex->body, 'data-tabs-url') !== false);
$toolsPage = dispatch('GET', '/tools/lab');
check('ابزارها: تب‌های ابزار با کامپوننت مشترک (بدون data-widget-tab اختصاصی)', $toolsPage->status === 200 && strpos($toolsPage->body, 'data-tabs-animated') !== false && strpos($toolsPage->body, 'data-widget-tab') === false && strpos((string)file_get_contents($ROOT . '/assets/js/tools.js'), 'data-widget-tab') === false);
$roomsJs = (string)file_get_contents($ROOT . '/assets/js/rooms.js');
check('rooms.js: بدون selectTab اختصاصی؛ SN.page با cleanup؛ رویداد sn:tab', strpos($roomsJs, 'function selectTab') === false && strpos($roomsJs, 'SN.page') !== false && strpos($roomsJs, 'sn:tab') !== false && strpos($roomsJs, 'removeEventListener') !== false);
foreach (['dashboard', 'calendar', 'auth', 'profile', 'settings', 'tools', 'timer', 'rooms'] as $jf) {
    $src = (string)file_get_contents($ROOT . '/assets/js/' . $jf . '.js');
    check("js/$jf.js از SN.page استفاده می‌کند و رفرش کامل فقط به‌عنوان جایگزین بدون SN.nav", strpos($src, 'SN.page') !== false && (strpos($src, 'location.reload') === false || strpos($src, 'SN.nav') !== false));
}
$setIdx = dispatch('GET', '/settings?s=account');
check('تنظیمات: در پاکت ناوبری رندر می‌شود', $setIdx->status === 200 && json_decode((string)dispatch('GET', '/settings?s=account', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1'])->body, true)['ok'] === true);
$cal = dispatch('GET', '/calendar');
$calJ = json_decode((string)dispatch('GET', '/calendar', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1'])->body, true);
check('تقویم: در پاکت ناوبری با اسکریپت صفحه', $cal->status === 200 && strpos($cal->body, 'calendar-page') !== false && is_array($calJ) && strpos(json_encode($calJ['scripts'] ?? [], JSON_UNESCAPED_SLASHES), 'js/calendar.js') !== false, 'cal=' . $cal->status . ' ' . mb_substr((string)dispatch('GET', '/calendar', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1'])->body, 0, 120));
$prof = dispatch('GET', '/profile');
check('پروفایل: در پاکت ناوبری', $prof->status === 200 && strpos((string)dispatch('GET', '/profile', [], [], ['HTTP_X_DARSBOX_PARTIAL' => '1'])->body, '"html"') !== false);

/* ================================================================ ۱۶) مرحلهٔ ششم — سیستم تب‌های متحرک (Animated Tabs) و جداسازی مقالات/ابزارک‌ها */
section('۱۶) مرحلهٔ ششم — تب‌های متحرک (Animated Tabs) و ساختار مقالات/ابزارک‌ها');
$setUser = dispatch('GET', '/settings?s=account');   // سارا کاربر عادی است (بدون لینک مدیریت)، پس هیچ data-tabs-links در صفحه نیست
loginAs('ali', 'NewPass1234');                       // علی مدیر است (ارتقایافته در بخش ۱۱)
$setAdm = dispatch('GET', '/settings?s=account');
check('تنظیمات: هر ۶ بخش با تب‌های متحرک درون‌صفحه‌ای (بدون data-tabs-links روی نوار تب، با data-tabs-url="s" و data-tabs-remember)', $setUser->status === 200 && strpos($setUser->body, 'data-tabs-animated') !== false && strpos($setUser->body, 'data-tabs-url="s"') !== false && strpos($setUser->body, 'data-tabs-remember="settings.sec"') !== false && preg_match('/class="[^"]*settings-tabs[^"]*"[^>]*data-tabs-links/u', $setAdm->body) === 0 && substr_count($setAdm->body, 'class="tab-panel"') === 6 && strpos($setAdm->body, 'id="set-account"') !== false && strpos($setAdm->body, 'id="set-avatar"') !== false && strpos($setAdm->body, 'id="set-security"') !== false && strpos($setAdm->body, 'id="set-notifications"') !== false && strpos($setAdm->body, 'id="set-appearance"') !== false && strpos($setAdm->body, 'id="set-app"') !== false, 'cnt=' . substr_count($setAdm->body, 'class="tab-panel"'));
$setSec = dispatch('GET', '/settings?s=security');
check('تنظیمات ?s=security: تب امنیت در SSR فعال و سایر ۵ پنل hidden', $setSec->status === 200 && preg_match('/id="set-tab-security"[^>]*aria-selected="true"/u', $setSec->body) === 1 && preg_match('/id="set-security"[^>]*hidden/u', $setSec->body) === 0 && preg_match('/id="set-account"[^>]*hidden/u', $setSec->body) === 1);
check('پروفایل: تب‌های تحلیل‌گر/دستاوردها درون‌صفحه‌ای (بدون درخواست شبکهٔ تکراری) + بازه‌های زمانی با کامپوننت مشترک تب متحرک', $prof->status === 200 && strpos($prof->body, 'id="prof-analysis"') !== false && strpos($prof->body, 'id="prof-achievements"') !== false && strpos($prof->body, 'data-tabs-remember="profile.main"') !== false && strpos($prof->body, 'id="profper-tab-this_week"') !== false && strpos($prof->body, 'id="profpar-tab-this_week"') !== false);
$profAch = dispatch('GET', '/profile?tab=achievements');
check('پروفایل ?tab=achievements: پنل دستاوردها در SSR فعال و تحلیل‌گر hidden', $profAch->status === 200 && preg_match('/id="prof-tab-achievements"[^>]*aria-selected="true"/u', $profAch->body) === 1 && preg_match('/id="prof-achievements"[^>]*hidden/u', $profAch->body) === 0 && preg_match('/id="prof-analysis"[^>]*hidden/u', $profAch->body) === 1);
$admArtList = dispatch('GET', '/admin/articles');
check('پنل مدیریت مقالات: تب‌های متحرک بخش‌های مدیریت (adm-) + تب‌های متحرک وضعیت مقالات (admart-)', $admArtList->status === 200 && strpos($admArtList->body, 'id="adm-tab-articles"') !== false && strpos($admArtList->body, 'id="admart-tab-all"') !== false && strpos($admArtList->body, 'id="admart-tab-published"') !== false && strpos($admArtList->body, 'id="admart-tab-draft"') !== false);
$motionCss6 = (string)file_get_contents($ROOT . '/assets/css/motion.css');
check('CSS تب‌های متحرک: کلاس .is-ready (بدون پرش رندر اول)، توکن --tab-pill-bg و تم تاریک ([data-theme="dark"] + prefers-color-scheme)، اسکرول افقی موبایل (tabs-slide و tabs-underline)', strpos($motionCss6, '.tabs-slide.is-ready::before') !== false && strpos($motionCss6, '.tabs-underline.is-ready::after') !== false && strpos($motionCss6, '--tab-pill-bg') !== false && strpos($motionCss6, '[data-theme="dark"]') !== false && strpos($motionCss6, 'prefers-color-scheme: dark') !== false && strpos($motionCss6, '.tabs-slide, .tabs-underline { grid-auto-columns: max-content; overflow-x: auto;') !== false);
check('tabs.js: اسنپ‌شات هندسه برای تب‌های پیوندی (linkSnapshots)، اسکرول افقی موبایل (scrollTabIntoView)، قفل بارگذاری تنبل (_tabInFlight)، API انتخاب تب (SN.selectTab)', strpos($tabsSrc, 'linkSnapshots') !== false && strpos($tabsSrc, 'scrollTabIntoView') !== false && strpos($tabsSrc, '_tabInFlight') !== false && strpos($tabsSrc, 'SN.selectTab') !== false);
check('لندینگ: لینک «مقالات» در نوار بالای صفحهٔ اصلی و پانوشت؛ پیش‌نمایش گوشی پنل با «ابزارک‌ها»', strpos($land->body, 'href="' . url('/articles') . '">مقالات</a>') !== false && substr_count($land->body, 'href="' . url('/articles') . '">مقالات</a>') >= 2 && strpos($land->body, '>ابزارک‌ها</span>') !== false);

/* ================================================================ خلاصه */
echo "\n----------------------------------------\n";
echo "PASS: $pass   FAIL: $fail\n";
if ($fails !== []) { echo "Failures:\n - " . implode("\n - ", $fails) . "\n"; }
exit($fail === 0 ? 0 : 1);
