<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Study Nest — قالب‌های PHP ساده (بدون موتور قالب): views/<name>..php داخل layouts/<layout>.php
 */
final class View
{
    private static string $dir = '';

    public static function dir(string $root): string
    {
        if (self::$dir === '') { self::$dir = rtrim($root, '/') . '/views'; }
        return self::$dir;
    }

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

    /** رندر با چیدمان: $content ، $title ، $page_js (آرایهٔ فایل‌ها) ، $body_class در دسترس چیدمان */
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $content = self::partial($template, $data);
        if ($layout === null || $layout === '') { return $content; }
        $data['content'] = $content;
        $data['title'] = (string)($data['title'] ?? '') . ' · ' . (string)Config::get('app.name', 'Study Nest');
        $data['page_js'] = array_values(array_unique(array_merge((array)($data['page_js'] ?? []), ['assets/js/app.js'])));
        return self::partial($layout, $data);
    }

    private static function safeName(string $name): string
    {
        return preg_replace('#[^A-Za-z0-9_/\-]#', '', $name) ?? '';
    }
}
