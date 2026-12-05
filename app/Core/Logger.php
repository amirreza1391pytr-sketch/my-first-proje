<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Study Nest — لاگ خطاها در فایل (خارج از خروجی صفحه)
 * مسیر: <storage>/logs/app-YYYY-MM-DD.log  (storage = پوشهٔ خارج از ریشهٔ عمومی اگر موجود باشد، وگرنه storage/ پروژه)
 */
final class Logger
{
    public static function dir(): string
    {
        $dir = rtrim((string)(Config::get('storage.path') ?? Config::storagePath(Config::root())), '/') . '/logs';
        if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
        return $dir;
    }

    public static function write(string $level, string $message, array $context = []): void
    {
        $line = gmdate('Y-m-d H:i:s') . " [$level] " . $message;
        if ($context !== []) { $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); }
        $line .= "\n";
        @file_put_contents(self::dir() . '/app-' . gmdate('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }

    public static function error(string $message, array $context = []): void { self::write('error', $message, $context); }
    public static function info(string $message, array $context = []): void { self::write('info', $message, $context); }

    /** ثبت خطاهای PHP به‌جای نمایش به کاربر */
    public static function installHandlers(): void
    {
        ini_set('display_errors', Config::get('app.debug', false) ? '1' : '0');
        ini_set('log_errors', '1');
        ini_set('error_reporting', (string)E_ALL);
        set_exception_handler(static function (\Throwable $e): void {
            self::error('uncaught ' . get_class($e) . ': ' . $e->getMessage(), ['file' => $e->getFile(), 'line' => $e->getLine()]);
            if (Config::get('app.debug', false)) { return; }
            if (!headers_sent()) { http_response_code(500); }
            echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>خطا</title><body style="font-family:Tahoma,sans-serif;background:#f7f7fb;color:#222;padding:40px;text-align:center"><h1>مشکلی پیش آمد</h1><p>خطا ثبت شد. کمی بعد دوباره تلاش کن.</p><p><a href="/">بازگشت</a></p></body></html>';
            exit;
        });
        set_error_handler(static function (int $no, string $str, string $file = '', int $line = 0): bool {
            if (!(error_reporting() & $no)) { return false; }
            self::error("php[$no] $str", ['file' => basename($file), 'line' => $line]);
            return true;
        });
    }
}
