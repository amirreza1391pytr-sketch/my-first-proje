<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Study Nest — خواندن تنظیمات (config/app.php ، config/security.php ، config/database.php)
 * فایل دیتابیس به‌ترتیب از این مکان‌ها خوانده می‌شود (اولین مورد موجود):
 *   1) مسیرِ تعیین‌شده در متغیر محیطی  SN_CONFIG_FILE
 *   2) پوشهٔ خارج از ریشهٔ عمومی:  <بالای htdocs>/sn-config/database.php   (اگر هاست اجازهٔ نوشتن بدهد)
 *   3) config/database.php  (داخل پروژه؛ با config/.htaccess از دسترسی مستقیم محافظت می‌شود)
 * اگر هیچ‌کدام نباشد، config('db') آرایهٔ خالی است و برنامه به نصب‌کننده (/install) راهنمایی می‌کند.
 */
final class Config
{
    /** @var array<string, mixed> */
    private static array $data = [];
    private static bool $loaded = false;

    public static function load(string $root): void
    {
        if (self::$loaded) { return; }
        self::$loaded = true;
        self::$data = [
            'root' => $root,
            'app' => self::requireArray($root . '/config/app.php'),
            'security' => self::requireArray($root . '/config/security.php'),
            'db' => self::databaseConfig($root),
        ];
    }

    /** مقدار با نقطه: config('app.name') */
    public static function get(string $key, $default = null)
    {
        $seg = self::$data;
        foreach (explode('.', $key) as $k) {
            if (!is_array($seg) || !array_key_exists($k, $seg)) { return $default; }
            $seg = $seg[$k];
        }
        return $seg;
    }

    public static function set(string $key, $value): void
    {
        $parts = explode('.', $key);
        $ref = &self::$data;
        foreach ($parts as $p) { $ref = &$ref[$p]; }
        $ref = $value;
    }

    public static function root(): string { return (string)(self::$data['root'] ?? dirname(__DIR__)); }

    /** مسیر فایل تنظیمات دیتابیس (برای نصب‌کننده) */
    public static function databaseFile(string $root): string
    {
        $env = getenv('SN_CONFIG_FILE');
        if (is_string($env) && $env !== '') { return $env; }
        $outside = self::outsideConfigFile($root);
        if ($outside !== null && is_file($outside)) { return $outside; }
        return $root . '/config/database.php';
    }

    /** پوشهٔ ذخیره‌سازی (لاگ‌ها): اول خارج از ریشهٔ عمومی، وگرنه storage/ داخل پروژه (با .htaccess بسته) */
    public static function storagePath(string $root): string
    {
        $outside = self::outsideDir($root);
        if ($outside !== null && is_dir($outside) && is_writable($outside)) { return $outside . '/storage'; }
        return $root . '/storage';
    }

    private static function databaseConfig(string $root): array
    {
        $file = self::databaseFile($root);
        if (!is_file($file)) { return []; }
        $cfg = self::requireArray($file);
        if (!is_array($cfg) || empty($cfg['DB_HOST']) || empty($cfg['DB_NAME'])) { return []; }
        return $cfg;
    }

    private static function requireArray(string $file): array
    {
        if (!is_file($file)) { return []; }
        $v = require $file;
        return is_array($v) ? $v : [];
    }

    /** <بالای DOCUMENT_ROOT>/sn-config — فقط وقتی آن پوشه وجود دارد و قابل نوشتن است */
    public static function outsideDir(string $root): ?string
    {
        $dir = self::outsideDirCandidate($root);
        if ($dir === null || !is_dir($dir)) { return null; }
        return $dir;
    }

    /**
     * مسیر پیشنهادیِ خارج از ریشهٔ عمومی؛ null اگر open_basedir (مثل InfinityFree: فقط htdocs) اجازهٔ آن مسیر را نمی‌دهد.
     * با این بررسی، قبل از هر is_dir/mkdir مطمئن می‌شویم warning «open_basedir restriction» تولید نمی‌شود.
     */
    public static function outsideDirCandidate(string $root): ?string
    {
        $docRoot = (string)($_SERVER['DOCUMENT_ROOT'] ?? '');
        $base = $docRoot !== '' ? dirname($docRoot) : dirname($root);
        $dir = rtrim($base, '/\\') . '/sn-config';
        return self::allowedByOpenBaseDir($dir) ? $dir : null;
    }

    /** آیا مسیر داخل یکی از مسیرهای مجاز open_basedir است؟ (بدون open_basedir = مجاز) */
    public static function allowedByOpenBaseDir(string $path, ?string $openBasedir = null): bool
    {
        $ob = $openBasedir ?? (string)ini_get('open_basedir');
        if ($ob === '') { return true; }
        $p = rtrim(str_replace('\\', '/', $path), '/');
        foreach (explode(PATH_SEPARATOR, $ob) as $allowed) {
            $a = rtrim(str_replace('\\', '/', trim($allowed)), '/');
            if ($a === '') { continue; }
            if ($p === $a || strpos($p . '/', $a . '/') === 0) { return true; }
        }
        return false;
    }

    private static function outsideConfigFile(string $root): ?string
    {
        $dir = self::outsideDir($root);
        return $dir === null ? null : $dir . '/database.php';
    }
}
