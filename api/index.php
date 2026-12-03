<?php
/**
 * Study Nest — نقطهٔ ورود API
 *   GET  api/index.php?a=ping                       → وضعیت (کلاینت با آن تشخیص می‌دهد دیتابیس فعال است)
 *   POST api/index.php?a=<action>   body: JSON      → {"ok":true, …} | {"ok":false,"error":"…"}
 * احراز هویت: کوکی HttpOnly «sn_token» یا هدر «Authorization: Bearer <token>»
 */
define('SN_API', true);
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
$action = is_string($in['a'] ?? null) ? preg_replace('/[^a-z\/_-]/', '', $in['a']) : '';
$action = is_string($action) ? $action : '';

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
$status = (int)($res['_status'] ?? 200); unset($res['_status']);
sn_json_out($res, $status);
