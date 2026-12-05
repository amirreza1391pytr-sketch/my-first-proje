<?php
declare(strict_types=1);
/**
 * Study Nest — تست سلامت (فقط با کلید):  test.php?key=<TEST_KEY>   یا   /test?key=…
 * بررسی: PHP، افزونه‌ها، اتصال دیتابیس، جداول، مجوز نوشتن پوشه‌ها، نشست، مسیریاب، مهاجرت.
 * خروجی: HTML (پیش‌فرض) یا JSON با &format=json
 */
require __DIR__ . '/app/Loader.php';

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;
use App\Middleware\Middleware;
use App\Services\Installer;

Config::load(__DIR__);
date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');
Session::start();

$format = ($_GET['format'] ?? '') === 'json' ? 'json' : 'html';
$key = (string)($_GET['key'] ?? '');
$want = (string)(getenv('SN_TEST_KEY') ?: Config::get('db.TEST_KEY', ''));
$out = ['ok' => true, 'time' => gmdate('c'), 'checks' => []];
$check = static function (string $name, bool $ok, string $info = '') use (&$out): void { $out['checks'][] = ['name' => $name, 'ok' => $ok, 'info' => $info]; if (!$ok) { $out['ok'] = false; } };

if ($want === '' || $key === '' || !hash_equals($want, $key)) {
    $out['ok'] = false; $out['error'] = $want === '' ? 'TEST_KEY is not configured (set it in config/database.php or SN_TEST_KEY env).' : 'invalid key';
    if ($format === 'json') { header('Content-Type: application/json; charset=utf-8'); http_response_code(403); echo json_encode($out, JSON_UNESCAPED_UNICODE); exit; }
    http_response_code(403); echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>Study Nest — test</title><body style="font-family:Tahoma,sans-serif;padding:40px"><h1>۴۰۳ — کلید تست نادرست</h1><p>' . htmlspecialchars($out['error'], ENT_QUOTES) . '</p></body></html>'; exit;
}

foreach (Installer::environment() as [$name, $info, $ok]) { $check((string)$name, (bool)$ok, (string)$info); }
$check('SESSION', function_exists('session_start') && session_status() === PHP_SESSION_ACTIVE, session_id() !== '' ? 'active' : 'inactive');
$check('ROUTER', class_exists(Router::class), 'App\Core\Router loaded');
$root = Config::root();
foreach (['uploads' => '/uploads', 'storage/logs' => '/storage/logs', 'config' => '/config'] as $name => $rel) {
    $dir = $root . $rel; if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
    $check('WRITE ' . $name, is_dir($dir) && is_writable($dir), is_dir($dir) ? (is_writable($dir) ? 'writable' : 'not writable') : 'missing');
}
$cfg = Config::get('db', []);
$check('DB CONFIG', !empty($cfg['DB_HOST']) && !empty($cfg['DB_NAME']), empty($cfg['DB_NAME']) ? 'missing (' . basename(Config::databaseFile($root)) . ')' : (string)$cfg['DB_NAME'] . ' @ ' . (string)$cfg['DB_HOST']);
try {
    $pdo = Database::pdo();
    $check('DB CONNECT', true, 'mysql ' . (string)$pdo->getAttribute(PDO::ATTR_SERVER_VERSION));
    $status = Installer::tableStatus();
    $missing = array_keys(array_filter($status, static fn($s): bool => ($s['status'] ?? '') !== 'ok'));
    $check('TABLES', $missing === [], $missing === [] ? count($status) . ' tables present, ' . array_sum(array_map(static fn($s): int => (int)($s['rows'] ?? 0), $status)) . ' rows' : 'missing/error: ' . implode(',', $missing));
    $check('PREFIX', Database::prefix() !== '', Database::prefix());
} catch (\Throwable $e) {
    $check('DB CONNECT', false, Config::get('app.debug', false) ? $e->getMessage() : 'connection failed');
}
$out['elapsed_ms'] = (int)round((microtime(true) - (defined('SN_START') ? SN_START : $_SERVER['REQUEST_TIME_FLOAT']) * 1000));

if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8'); echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT); exit;
}
$rows = '';
foreach ($out['checks'] as $c) { $rows .= '<tr><td>' . htmlspecialchars($c['name'], ENT_QUOTES) . '</td><td>' . ($c['ok'] ? '✔' : '✘') . '</td><td>' . htmlspecialchars($c['info'], ENT_QUOTES) . '</td></tr>'; }
header('Content-Type: text/html; charset=utf-8');
echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>Study Nest — تست سلامت</title><style>body{font-family:Tahoma,sans-serif;background:#f6f5fb;color:#1f1b2e;padding:32px}table{border-collapse:collapse;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 10px rgba(60,40,120,.08)}td,th{padding:8px 14px;border-bottom:1px solid #eee;text-align:right}th{background:#f3f0fb}.ok{color:#15803d}.bad{color:#b91c1c}</style></head><body><h1>تست سلامت Study Nest — ' . ($out['ok'] ? '<span class="ok">سالم</span>' : '<span class="bad">مشکل دارد</span>') . '</h1><p>زمان: ' . htmlspecialchars($out['time']) . ' · ' . (int)$out['elapsed_ms'] . ' ms</p><table><tr><th>بررسی</th><th>نتیجه</th><th>اطلاعات</th></tr>' . $rows . '</table></body></html>';
