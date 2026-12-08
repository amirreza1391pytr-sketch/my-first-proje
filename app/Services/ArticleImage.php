<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Config;

/**
 * DarsBox — تصاویر مقالات (پنل مدیریت، مرحلهٔ ۵): آپلود امن، حذف و پاک‌سازی بی‌استفاده‌ها
 * --------------------------------------------------------------------------------------
 * ذخیره در uploads/articles/ با نام تصادفی امن (هرگز از نام فایلِ کاربر استفاده نمی‌شود → بدون Path Traversal):
 *   art_<16hex>.<ext>  تصویر شاخص        img_<16hex>.<ext>  تصویر داخل متن
 * اعتبارسنجی: خطای آپلود، حجم (security.article_image_max_bytes، پیش‌فرض ۳ مگابایت)، MIME واقعی با finfo
 * (فقط JPEG/PNG/WebP → فایل اجرایی/HTML با پسوند تصویر رد می‌شود)، و وقتی GD هست بازکدگذاری تصویر
 * (هر دادهٔ اضافه/پیلود حذف می‌شود؛ ابعاد حداکثر ۱۶۰۰px). پوشهٔ uploads/.htaccess اجرای هر اسکریپت را هم می‌بندد.
 * حذف: فقط مسیرهای «مدیریت‌شده» (الگوی دقیق نام‌ها) و فقط وقتی مقالهٔ دیگری به آن ارجاع نداده باشد.
 */
final class ArticleImage
{
    public const DIR = 'uploads/articles';
    public const KINDS = ['art', 'img'];
    public const MAX_SIDE = 1600;
    public const ORPHAN_GRACE = 3600;   // فایل تازه‌آپلودشده (هنوز ذخیره نشده) در پاک‌سازی عمومی دست‌نخورده می‌ماند
    private const MIME_EXT = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** مسیر مطلق پوشهٔ تصاویر (می‌سازد؛ null اگر قابل نوشتن نیست) */
    public static function dir(): ?string
    {
        $dir = Config::root() . '/' . self::DIR;
        if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
        return is_dir($dir) && is_writable($dir) ? $dir : null;
    }

    public static function maxBytes(): int { return (int)Config::get('security.article_image_max_bytes', 3 * 1024 * 1024); }

    /**
     * آپلود یک فایل تصویر (از $_FILES). @param array<string, mixed>|null $file
     * @return array{ok: true, path: string, url: string}|array{ok: false, error: string}   path = مسیر نسبی ('articles/img_….jpg')
     */
    public static function store($file, string $kind): array
    {
        if (!in_array($kind, self::KINDS, true)) { return ['ok' => false, 'error' => 'نوع تصویر نامعتبر است.']; }
        if (!is_array($file) || (int)($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
            $err = (int)($file['error'] ?? 1);
            $msg = $err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE ? 'حجم فایل از سقف مجاز سرور بیشتر است.' : 'فایلی انتخاب نشد یا آپلود ناموفق بود.';
            return ['ok' => false, 'error' => $msg];
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        $size = (int)($file['size'] ?? 0);
        $max = self::maxBytes();
        if ($size <= 0) { return ['ok' => false, 'error' => 'فایل خالی است.']; }
        if ($size > $max) { return ['ok' => false, 'error' => 'حجم تصویر باید حداکثر ' . fa((string)intdiv($max, 1024 * 1024)) . ' مگابایت باشد.']; }
        if ($tmp === '' || !is_file($tmp)) { return ['ok' => false, 'error' => 'آپلود نامعتبر است.']; }
        if (!is_uploaded_file($tmp) && PHP_SAPI !== 'cli') { return ['ok' => false, 'error' => 'آپلود نامعتبر است.']; }
        $dir = self::dir();
        if ($dir === null) { return ['ok' => false, 'error' => 'پوشهٔ uploads/articles قابل نوشتن نیست (مجوز ۷۷۵ بده).']; }
        // MIME واقعی از محتوا (نه پسوند/نه نام فایل کاربر)
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmp);
        if (!isset(self::MIME_EXT[$mime])) { return ['ok' => false, 'error' => 'فقط فایل تصویری JPEG، PNG یا WebP مجاز است.']; }
        $base = $kind . '_' . substr(hash('sha256', bin2hex(random_bytes(8)) . '|' . $tmp . '|' . microtime()), 0, 16);
        $target = $dir . '/' . $base . '.' . self::MIME_EXT[$mime];
        $i = 0;
        while (is_file($target) && $i++ < 5) { $base = $kind . '_' . substr(hash('sha256', bin2hex(random_bytes(8))), 0, 16); $target = $dir . '/' . $base . '.' . self::MIME_EXT[$mime]; }
        if (extension_loaded('gd')) {
            $img = self::load($tmp, $mime);
            if ($img === null) { return ['ok' => false, 'error' => 'تصویر قابل خواندن نیست (فایل خراب یا پشتیبانی‌نشده).']; }
            $w = imagesx($img); $h = imagesy($img);
            if ($w * $h > (int)Config::get('security.avatar_max_pixels', 40000000)) { imagedestroy($img); return ['ok' => false, 'error' => 'تصویر خیلی بزرگ است (ابعاد پیکسلی).']; }
            // کوچک‌سازی تا حداکثر ضلع؛ شفافیت PNG روی زمینهٔ سفید
            $scale = min(1, self::MAX_SIDE / max(1, max($w, $h)));
            $nw = max(1, (int)round($w * $scale)); $nh = max(1, (int)round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $ext = $mime === 'image/png' ? 'png' : ($mime === 'image/webp' && function_exists('imagewebp') ? 'webp' : 'jpg');
            $target = $dir . '/' . $base . '.' . $ext;
            if ($ext === 'png') { $ok = imagepng($dst, $target, 6); }
            elseif ($ext === 'webp') { $ok = imagewebp($dst, $target, 85); }
            else { $ok = imagejpeg($dst, $target, 85); }
            imagedestroy($dst);
            if (!$ok) { @unlink($target); return ['ok' => false, 'error' => 'ذخیرهٔ تصویر ناموفق بود.']; }
        } elseif (!move_uploaded_file($tmp, $target) && !copy($tmp, $target)) {
            return ['ok' => false, 'error' => 'ذخیرهٔ تصویر ناموفق بود.'];
        }
        @chmod($target, 0644);
        $rel = 'articles/' . basename($target);
        return ['ok' => true, 'path' => $rel, 'url' => url('/uploads/' . $rel)];
    }

    private static function load(string $path, string $mime)
    {
        switch ($mime) {
            case 'image/jpeg': return @imagecreatefromjpeg($path);
            case 'image/png': return @imagecreatefrompng($path);
            case 'image/webp': return function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : null;
        }
        return null;
    }

    /**
     * مسیر مدیریت‌شدهٔ یک src (نسبی/مطلق/با پایهٔ نصب) → 'articles/img_….jpg'؛ هر چیز دیگر (بیرون از الگو، با ..، بیرونی) → null.
     * این تنها دروازهٔ حذف است: فقط فایل‌هایی که خودِ این سرویس نام‌گذاری کرده حذف می‌شوند.
     */
    public static function managedPath(string $src): ?string
    {
        $src = html_entity_decode(trim($src), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($src === '' || strpos($src, '..') !== false) { return null; }
        $p = (string)parse_url($src, PHP_URL_PATH);
        $base = rtrim((string)parse_url(url('/'), PHP_URL_PATH), '/');   // پایهٔ نصب (مثلاً /study) یا ''
        if ($base !== '' && strpos($p, $base . '/') === 0) { $p = substr($p, strlen($base)); }
        if (preg_match('#^/?uploads/(articles/(?:art|img)_[a-f0-9]{16}\.(?:jpg|png|webp))$#', $p, $m) === 1) { return $m[1]; }
        return null;
    }

    public static function absolute(string $rel): string { return Config::root() . '/uploads/' . $rel; }

    /** حذف یک فایل مدیریت‌شده (اگر وجود داشته باشد)؛ مسیرهای دیگر هرگز حذف نمی‌شوند */
    public static function delete(string $rel): bool
    {
        if (preg_match('#^articles/(?:art|img)_[a-f0-9]{16}\.(?:jpg|png|webp)$#', $rel) !== 1) { return false; }
        $abs = self::absolute($rel);
        return is_file($abs) ? @unlink($abs) : false;
    }

    /** همهٔ مسیرهای تصویری که مقالات به آن ارجاع داده‌اند (شاخص + داخل متن) @return array<int, string> */
    public static function referencedPaths(string $exceptId = ''): array
    {
        $sql = 'SELECT id, cover_path, body_html FROM {t:articles}';
        $args = [];
        if ($exceptId !== '') { $sql .= ' WHERE id <> ?'; $args[] = $exceptId; }
        $out = [];
        foreach (\App\Core\Database::all($sql, $args) as $row) {
            $m = self::managedPath((string)($row['cover_path'] ?? ''));
            if ($m !== null) { $out[$m] = $m; }
            foreach (\App\Models\Article::imagePaths((string)($row['body_html'] ?? '')) as $p) { $out[$p] = $p; }
        }
        return array_values($out);
    }

    /** آیا مقالهٔ دیگری (غیر از $exceptId) به این تصویر ارجاع داده؟ */
    public static function usedElsewhere(string $rel, string $exceptId): bool
    {
        return in_array($rel, self::referencedPaths($exceptId), true);
    }

    /**
     * پاک‌سازی تصاویر بی‌استفاده: فایل‌های مدیریت‌شدهٔ پوشه که در هیچ مقاله‌ای (شاخص یا متن) ارجاع نشده‌اند
     * و قدیمی‌تر از مهلت ORPHAN_GRACE هستند (فایل تازه‌آپلودشده‌ای که هنوز ذخیره نشده دست‌نخورده می‌ماند).
     * @param array<int, string> $keep  مسیرهای نسبی اضافی برای نگه‌داشتن
     */
    public static function deleteOrphans(array $keep = []): int
    {
        $dir = self::dir();
        if ($dir === null) { return 0; }
        $used = array_flip(array_map('strval', $keep));
        foreach (self::referencedPaths() as $rel) { $used[$rel] = true; }
        $n = 0;
        foreach ((array)scandir($dir) as $f) {
            if (!preg_match('#^(?:art|img)_[a-f0-9]{16}\.(?:jpg|png|webp)$#', (string)$f)) { continue; }
            $abs = $dir . '/' . $f;
            if (!is_file($abs) || isset($used['articles/' . $f]) || (time() - (int)filemtime($abs)) < self::ORPHAN_GRACE) { continue; }
            if (@unlink($abs)) { $n++; }
        }
        return $n;
    }
}
