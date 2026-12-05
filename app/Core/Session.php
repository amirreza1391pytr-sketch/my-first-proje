<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Study Nest — نشست PHP با کوکی امن، جلوگیری از Session Fixation، فلش و CSRF
 */
final class Session
{
    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) { self::$started = true; return; }
        $name = (string)Config::get('security.session_name', 'sn_sess');
        $secure = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
            || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443
            || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
        if (PHP_SAPI === 'cli') {
            // در تست: بدون کوکی؛ شناسهٔ ثابت
            @session_id('cli-test-session');
        } else {
            // بعضی هاست‌های اشتراکی مسیر پیش‌فرض نشست را قابل‌نوشتن نمی‌دهند → پوشهٔ خودمان (خارج از ریشهٔ عمومی اگر ممکن باشد)
            $savePath = (string)session_save_path();
            if ($savePath === '' || !is_dir($savePath) || !is_writable($savePath)) {
                $own = rtrim((string)Config::storagePath(Config::root()), '/') . '/sessions';
                if (!is_dir($own)) { @mkdir($own, 0775, true); }
                if (is_dir($own) && is_writable($own)) { @session_save_path($own); }
            }
            session_name($name);
            session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'domain' => '', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
        }
        ini_set('session.gc_maxlifetime', (string)(int)Config::get('security.session_lifetime', 86400 * 14));
        @session_start();
        self::$started = true;
    }

    /** @return mixed */
    public static function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    /** @param mixed $value */
    public static function set(string $key, $value): void { $_SESSION[$key] = $value; }

    public static function has(string $key): bool { return isset($_SESSION[$key]); }

    public static function forget(string $key): void { unset($_SESSION[$key]); }

    /** بعد از ورود: شناسهٔ نشست عوض می‌شود (ضد Session Fixation) */
    public static function regenerate(): void
    {
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) { @session_regenerate_id(true); }
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
            session_destroy();
        }
        self::$started = false;
    }

    public static function id(): string { return (string)session_id(); }

    public static function flash(string $type, string $message): void
    {
        $list = $_SESSION['_flash'] ?? [];
        $list[] = ['type' => $type, 'message' => $message];
        $_SESSION['_flash'] = $list;
    }

    /** @return array<int, array{type: string, message: string}> */
    public static function pullFlash(): array
    {
        $list = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($list) ? $list : [];
    }

    /** ورودی فرم قبلی (برای نمایش دوباره بعد از خطا) */
    /** مقدار را بگیر و از نشست حذف کن */
    public static function pull(string $key, $default = null)
    {
        if (!array_key_exists($key, $_SESSION)) { return $default; }
        $v = $_SESSION[$key]; unset($_SESSION[$key]); return $v;
    }

    public static function flashInput(array $input): void { $_SESSION['_old'] = $input; }

    /** @return mixed */
    public static function old(string $key, $default = '')
    {
        $old = $_SESSION['_old'] ?? [];
        return is_array($old) ? ($old[$key] ?? $default) : $default;
    }

    public static function clearOld(): void { unset($_SESSION['_old']); }

    /** همهٔ ورودی‌های قبلی (برای پرکردن دوبارهٔ فرم) */
    public static function oldInput(): array { $old = $_SESSION['_old'] ?? []; return is_array($old) ? $old : []; }

    public static function csrf(): string
    {
        if (empty($_SESSION['_csrf'])) { $_SESSION['_csrf'] = bin2hex(random_bytes(16)); }
        return (string)$_SESSION['_csrf'];
    }

    public static function checkCsrf(?string $token): bool
    {
        return is_string($token) && $token !== '' && isset($_SESSION['_csrf']) && hash_equals((string)$_SESSION['_csrf'], $token);
    }
}
