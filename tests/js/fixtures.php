<?php
declare(strict_types=1);
/**
 * DarsBox v3 — تست‌های یکپارچه PHP (SQLite در حافظه؛ اجرا با php-wasm یا php CLI)
 *   php tests/php/app.test.php        (نیاز به اکستنشن pdo_sqlite)
 * پوشش: نصب/مهاجرت غیرمخرب، احراز هویت، CSRF، اتاق‌ها، مطالعه (زمان سروری)، تقویم، پروفایل،
 * تنظیمات، ابزارها/دستیار، اعلان‌ها، خطاها، آدرس‌های تمیز، DDL MySQL، هدرهای امنیتی، .htaccess
 */
if (PHP_SAPI === 'cli') { $_SERVER['DOCUMENT_ROOT'] ??= '/site'; }
$ROOT = getenv('SN_ROOT') ?: dirname(__DIR__, 2);   // ریشهٔ پروژه (پیش‌فرض: دو سطح بالاتر از این فایل)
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

/** مولد فیکسچر تست jsdom (tests/js/nav-tabs.test.mjs): صفحات/پاکت‌های واقعی رندرشده با SQLite در حافظه
 *  اجرا: cd /tmp/phpwasm && node cli.mjs /site/tests/js/fixtures.php   → خروجی در tests/js/fixtures/ (gitignore) */
$rep = \App\Services\Installer::ensureSchema();
registerUser('demo', 'دمو'); loginAs('demo', 'Test1234pass');
// مقالهٔ آزمایشی (برای فیکسچر فهرست/جزئیات در تست jsdom — فقط دیتابیس در حافظه)
\App\Models\Article::create(['title' => 'مقالهٔ آزمایشی jsdom — پومودورو', 'slug' => 'jsdom-article', 'category' => 'تکنیک مطالعه', 'status' => 'published', 'author_id' => (string)\App\Core\Auth::id(), 'summary' => 'خلاصهٔ مقالهٔ آزمایشی برای تست jsdom',
    'body_html' => '<p>متن اول مقاله با <strong>تأکید</strong> و <a href="https://example.com/x">لینک بیرونی</a>.</p><h2>تیتر اول</h2><p>متن زیر تیتر اول.</p><h2>تیتر دوم</h2><p>متن زیر تیتر دوم.</p><h3>زیرتیتر</h3><p>متن زیر زیرتیتر.</p><script>alert(1)</script><p onclick="x()">پایان.</p>']);
$mk = dispatch('POST', '/rooms', ['name' => 'اتاق آزمایش', 'description' => 'تست', 'theme' => 'blue', 'is_public' => '1', 'require_approval' => '0', 'min_daily_min' => '30', 'max_break_min' => '15', 'chat_enabled' => '1', 'focus_mode' => '0']);
$slug = '/rooms/' . basename((string)($mk->headers['Location'] ?? ''));
$out = rtrim($ROOT, '/') . '/tests/js/fixtures/';
if (!is_dir($out)) { mkdir($out, 0775, true); }
file_put_contents($out . 'dash.html', (string)dispatch('GET', '/dashboard')->body);
file_put_contents($out . 'room.html', (string)dispatch('GET', $slug)->body);
file_put_contents($out . 'articles.html', (string)dispatch('GET', '/articles')->body);
file_put_contents($out . 'settings.html', (string)dispatch('GET', '/settings')->body);
file_put_contents($out . 'profile.html', (string)dispatch('GET', '/profile')->body);
$P = ['HTTP_X_DARSBOX_PARTIAL' => '1'];
file_put_contents($out . 'room_settings_panel.json', (string)dispatch('GET', $slug . '/settings?panel=1', [], [], $P)->body);
foreach (['rooms' => '/rooms', 'settings' => '/settings?s=account', 'dash' => '/dashboard', 'profile' => '/profile', 'calendar' => '/calendar', 'tools' => '/tools', 'articles' => '/articles'] as $k => $u) { file_put_contents($out . "env_$k.json", (string)dispatch('GET', $u, [], [], $P)->body); }
file_put_contents($out . 'env_article_detail.json', (string)dispatch('GET', '/articles/jsdom-article', [], [], $P)->body);
// فیکسچر پنل مدیریت مقالات: مدیر لازم است
Database::update('users', ['role' => 'admin'], 'username = ?', ['demo']);
\App\Core\Auth::setUser(\App\Models\User::findByUsername('demo'));
file_put_contents($out . 'admin_articles.html', (string)dispatch('GET', '/admin/articles')->body);
file_put_contents($out . 'admin_article_form.html', (string)dispatch('GET', '/admin/articles/new')->body);
echo "fixtures → $out (slug=$slug)\n";
