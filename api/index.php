<?php
/**
 * Study Nest — نقطهٔ ورود API
 *   GET  api/ping   (یا api/index.php?a=ping)       → وضعیت (کلاینت با آن تشخیص می‌دهد دیتابیس فعال است)
 *   POST api/<action>   body: JSON   (یا api/index.php?a=<action>) → {"ok":true, …} | {"ok":false,"error":"…"}
 *   GET  api/  در مرورگر                             → صفحهٔ وضعیت (HTML؛ فقط نمایش)
 * آدرس‌های بدون پسوند با api/.htaccess (mod_rewrite) کار می‌کنند؛ بدون آن هم آدرس‌های .php?a= معتبرند.
 * احراز هویت: کوکی HttpOnly «sn_token» یا هدر «Authorization: Bearer <token>»
 */
define('SN_API', true);
if (PHP_SAPI !== 'cli' && function_exists('header_remove')) { header_remove('X-Powered-By'); }   // نسخهٔ PHP را به بازدیدکننده نگو
// اگر این فایل اشتباهاً در ریشهٔ سایت کنار index.html قرار گرفته و مرورگر مستقیم آن را باز کرده باشد → به سایت برو
if (PHP_SAPI !== 'cli' && empty($_GET['a']) && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && is_file(__DIR__ . '/index.html')
    && isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'text/html') !== false) {
    header('Location: ./index.html'); exit;
}
require __DIR__ . '/lib/bootstrap.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
}

$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string)$_SERVER['REQUEST_METHOD']) : 'GET';
if ($method === 'OPTIONS') { http_response_code(204); exit; }

// ---- ورودی: بدنهٔ JSON (POST) + کوئری‌استرینگ
$in = [];
if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    if (is_string($raw) && $raw !== '') {
        $dec = json_decode($raw, true);
        if (is_array($dec)) $in = $dec;
        else { sn_json_out(sn_fail('bad-json', 400)); }
    }
}
foreach ($_GET as $k => $v) if (is_string($v) && !array_key_exists($k, $in)) $in[$k] = $v;
// نرمال‌سازی (در lib/actions.php): کاراکترهای غیرمجاز حذف می‌شوند و اگر سرور پیشوند پوشه را فرستاده باشد («api/ping» به‌جای «ping» — LiteSpeed) گرفته می‌شود
$action = sn_action_normalize(is_string($in['a'] ?? null) ? (string)$in['a'] : '');
$isHtml = strpos((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'text/html') !== false;
if ($action === '' && $method === 'GET' && $isHtml) {
    // آدرس تمیز: اگر مرورگر مستقیم /api/index.php را باز کرده → /api/ (صفحهٔ وضعیت همان‌جا نمایش داده می‌شود)
    $uriPath = parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (PHP_SAPI !== 'cli' && is_string($uriPath) && substr($uriPath, -10) === '/index.php') { header('Location: ./', true, 301); exit; }
    // GET بدون ?a= در مرورگر → صفحهٔ وضعیت (فقط نمایش؛ هیچ داده‌ای تغییر نمی‌کند)
    $ping = null; $code = null; $hint = ''; $server = '';
    try { $ping = sn_dispatch(null, 'ping', [], null, ['method' => 'GET']); } catch (Throwable $e) { $ping = ['ok' => false, 'error' => 'exception']; }
    $dbOk = !empty($ping['ok']); $server = (string)($ping['server'] ?? ''); $code = $ping['code'] ?? null; $hint = (string)($ping['hint'] ?? ($ping['error'] ?? ''));
    $base = rtrim(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/api/index.php')), '/');
    header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store');
    ?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>Study Nest API — وضعیت</title>
    <style>body{font-family:Tahoma,sans-serif;background:#0f172a;color:#e2e8f0;padding:24px;line-height:1.9;max-width:720px;margin:auto}h1{font-size:19px}code{background:#1e293b;padding:2px 8px;border-radius:6px;direction:ltr;display:inline-block}.ok{color:#34d399}.bad{color:#f87171}.muted{color:#94a3b8}a{color:#67e8f9}li{margin:4px 0}</style></head><body>
    <h1>🔌 Study Nest API</h1>
    <p>PHP <code><?= htmlspecialchars(PHP_VERSION) ?></code> · نسخهٔ API <code><?= htmlspecialchars(SN_VERSION) ?></code><?= $server ? ' · MySQL <code>' . htmlspecialchars($server) . '</code>' : '' ?></p>
    <p>اتصال به دیتابیس: <b class="<?= $dbOk ? 'ok' : 'bad' ?>"><?= $dbOk ? 'برقرار است ✅' : 'برقرار نشد ❌' ?></b>
    <?php if (!$dbOk): ?><br><span class="muted">کد: <code><?= htmlspecialchars((string)$code) ?></code> — <?= htmlspecialchars($hint, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?></p>
    <h2>مراحل بعدی</h2><ol>
      <li>ساخت جداول: <code><?= htmlspecialchars($base) ?>/install/?key=TEST_KEY</code> (کلیدی که در config.php گذاشته‌ای)</li>
      <li>تست کامل: <code><?= htmlspecialchars($base) ?>/test/?key=TEST_KEY</code></li>
      <li>سایت را باز کن؛ خودش از این API استفاده می‌کند (برنامه <code><?= htmlspecialchars($base) ?>/ping</code> را می‌سنجد).</li>
    </ol>
    <p class="muted">این صفحه فقط برای مرورگر است؛ برنامه همیشه JSON می‌گیرد. (اگر آدرس‌های بدون پسوند کار نکردند، شکل قدیمی <code>install.php?key=…</code> هم معتبر است.)</p></body></html><?php
    exit;
}
if ($action === '' && $method === 'GET') $action = 'ping';   // کلاینت (fetch) بدون ?a= → وضعیت JSON (به‌جای خطای action-missing)

// ---- محافظت CSRF تدافعی: درخواست‌های تغییردهنده باید هم‌مبدأ باشند
if ($method === 'POST') {
    $origin = isset($_SERVER['HTTP_ORIGIN']) ? parse_url((string)$_SERVER['HTTP_ORIGIN'], PHP_URL_HOST) : null;
    if (is_string($origin) && $origin !== '' && isset($_SERVER['HTTP_HOST']) && strcasecmp($origin, (string)$_SERVER['HTTP_HOST']) !== 0) {
        sn_json_out(sn_fail('cross-origin-blocked', 403));
    }
}

// ---- توکن
$token = isset($_COOKIE['sn_token']) ? (string)$_COOKIE['sn_token'] : '';
$authHeader = isset($_SERVER['HTTP_AUTHORIZATION']) ? (string)$_SERVER['HTTP_AUTHORIZATION'] : (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION']) ? (string)$_SERVER['REDIRECT_HTTP_AUTHORIZATION'] : '');
if ($token === '' && preg_match('/^Bearer\s+([A-Za-z0-9._-]+)$/i', $authHeader, $m)) $token = $m[1];

$ctx = ['method' => $method, 'token' => $token, 'ip' => (string)($_SERVER['REMOTE_ADDR'] ?? ''), 'ua' => (string)($_SERVER['HTTP_USER_AGENT'] ?? '')];

try {
    $db = $action === 'ping' ? null : sn_db();          // ping خودش اتصال را می‌آزماید و خطای دقیق برمی‌گرداند
    $user = $db ? sn_user_by_token($db, $token) : null;
    $res = sn_dispatch($db, $action, $in, $user, $ctx);
} catch (PDOException $e) {
    error_log('Study Nest DB error [' . $action . ']: ' . $e->getMessage());
    $res = sn_fail(sn_config('DEBUG') ? ('DB: ' . $e->getMessage()) : 'خطای اتصال به دیتابیس. لطفاً دوباره تلاش کن.', 500);
} catch (Throwable $e) {
    error_log('Study Nest error [' . $action . ']: ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    $res = sn_fail(sn_config('DEBUG') ? ($e->getMessage()) : 'خطای داخلی سرور.', 500);
}

if (!empty($res['_token']) && is_string($res['_token'])) {
    $raw = $res['_token'];   // توکن در کوکی HttpOnly می‌نشیند؛ نسخهٔ JSON هم می‌ماند تا کلاینت بتواند Bearer بفرستد (اگر کوکی بسته باشد)
    if (!headers_sent()) {
        $exp = time() + max(1, (int)sn_config('TOKEN_DAYS', 30)) * 86400;
        $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        if (PHP_VERSION_ID >= 70300) {
            setcookie('sn_token', $raw, ['expires' => $exp, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
        } else {   // PHP < 7.3: امضای قدیمی + SameSite از مسیر (ترفند رایج)
            setcookie('sn_token', $raw, $exp, '/; SameSite=Lax', '', $secure, true);
        }
    }
}
if (!empty($res['_clear_token']) && !headers_sent()) {   // خروج: کوکی HttpOnly توکن را هم منقضی کن (رکوردش در DB قبلاً حذف شده)
    $exp = time() - 3600;
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    if (PHP_VERSION_ID >= 70300) setcookie('sn_token', '', ['expires' => $exp, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    else setcookie('sn_token', '', $exp, '/; SameSite=Lax', '', $secure, true);
    unset($res['_clear_token']);
}
$status = (int)($res['_status'] ?? 200); unset($res['_status']);
sn_json_out($res, $status);
