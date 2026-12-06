<?php
declare(strict_types=1);
namespace App\Core;

/**
 * DarsBox — قالب‌های PHP ساده (بدون موتور قالب): views/<name>..php داخل layouts/<layout>.php
 */
final class View
{
    private static string $dir = '';
    /** درخواست فعال (توسط Router::dispatch تنظیم می‌شود) برای تشخیص درخواست «بخشی» */
    private static ?Request $active = null;

    public static function dir(string $root): string
    {
        if (self::$dir === '') { self::$dir = rtrim($root, '/') . '/views'; }
        return self::$dir;
    }

    public static function setActiveRequest(?Request $request): void { self::$active = $request; }

    /** مسیر داخلی درخواست فعال (بدون پایهٔ نصب و رشتهٔ پرس‌وجو)؛ بدون Router از REQUEST_URI */
    public static function activePath(): string
    {
        if (self::$active !== null) { return self::$active->path; }
        $p = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $base = rtrim((string)Config::get('app.base_path', ''), '/');
        if ($base !== '' && strpos($p, $base) === 0) { $p = substr($p, strlen($base)); }
        return '/' . trim($p, '/');
    }

    /** آیا مرورگر فقط محتوای صفحه را می‌خواهد (ناوبری بدون رفرش)؟ */
    public static function partialRequested(): bool { return self::$active !== null && self::$active->wantsPartial(); }

    /** رندر یک «پنل» (برای تب‌های تنبل): فقط HTML، یا در درخواست عادی null */
    public static function panelRequested(string $panel): bool { return $panel !== '' && self::partialRequested(); }

    /** رندر بدون چیدمان → رشته */
    public static function partial(string $template, array $data = []): string
    {
        $file = self::dir(Config::root()) . '/' . self::safeName($template) . '.php';
        if (!is_file($file)) { throw new \RuntimeException("view not found: $template"); }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string)ob_get_clean();
    }

    /** عنوان کامل صفحه (تیتر · نام برنامه) — مشترک بین چیدمان کامل و پاسخ بخشی */
    public static function fullTitle(string $title): string
    {
        return $title . ' · ' . (string)Config::get('app.name', 'DarsBox');
    }

    /** رندر با چیدمان: $content ، $title ، $page_js (آرایهٔ فایل‌ها) ، $body_class در دسترس چیدمان */
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $content = self::partial($template, $data);
        if ($layout === null || $layout === '') { return $content; }
        $data['content'] = $content;
        // تیتر نوار بالا همیشه عنوانِ کوتاه (بدون نام برنامه) است — حتی وقتی کنترلر page_heading نفرستاده؛
        // پس قبل از برند‌کردن title، همان مقدار را به‌عنوان page_heading تثبیت می‌کنیم (هم‌تراز با partialPayload).
        $data['page_heading'] = (string)($data['page_heading'] ?? $data['title'] ?? '');
        $data['title'] = self::fullTitle((string)($data['title'] ?? ''));
        $data['page_js'] = array_values(array_unique(array_merge((array)($data['page_js'] ?? []), ['assets/js/app.js'])));
        return self::partial($layout, $data);
    }

    /**
     * پاسخ «بخشی» برای ناوبری بدون رفرش: همان قالب و همان داده، بدون چیدمان.
     * خروجی JSON: html (محتوا)، flash (پیام‌های یک‌بارمصرف)، title/heading، page (data-page)،
     * scripts (فایل‌های JS اختصاصی صفحه با نسخه)، layout، url، nav (کلید منوی فعال)، running_since.
     * @return array<string, mixed>
     */
    public static function partialPayload(string $template, array $data, string $layout): array
    {
        $content = self::partial($template, $data);
        $req = self::$active;
        $isApp = $layout === 'layouts/app';
        $core = ['assets/js/app.js'];
        $scripts = array_values(array_diff(array_unique(array_merge((array)($data['page_js'] ?? []), $core)), $core));
        $payload = [
            'ok' => true,
            'layout' => $isApp ? 'app' : (($layout === 'layouts/bare' || $layout === 'layouts/auth') ? 'bare' : $layout),
            'url' => $req !== null ? $req->pathWithQuery() : '',
            'title' => self::fullTitle((string)($data['title'] ?? '')),
            'heading' => (string)($data['page_heading'] ?? $data['title'] ?? ''),
            'page' => $req !== null ? trim($req->path, '/') : '',
            'nav' => $req !== null ? nav_active_key($req->path) : '',
            'html' => $content,
            'flash' => $isApp ? self::partial('components/flash') : '',
            'scripts' => array_map(static fn(string $js): string => asset($js), $scripts),
        ];
        if ($isApp) {
            $u = \App\Core\Auth::user();
            $running = $u !== null ? \App\Models\StudySession::running((string)$u->id) : null;
            $payload['running_since'] = $running !== null ? (string)$running->started_at : null;
            $payload['avatars'] = [38 => avatar_html($u, 38), 44 => avatar_html($u, 44)];   // به‌روزرسانی آواتار پوسته (نوار بالا) بعد از تغییر عکس بدون رفرش
        }
        return $payload;
    }

    private static function safeName(string $name): string
    {
        return preg_replace('#[^A-Za-z0-9_/\-]#', '', $name) ?? '';
    }
}
