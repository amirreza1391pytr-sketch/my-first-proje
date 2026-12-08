<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Services\Installer;

/**
 * DarsBox — PWA: manifest پویا (با پایهٔ نصب و نسخهٔ فعلی) و صفحهٔ آفلاین خودکفا
 * هر دو مسیر بدون میان‌افزار «installed» هستند تا حتی قبل از نصب/بدون دیتابیس جواب بدهند.
 */
final class PwaController extends Controller
{
    /** manifest.webmanifest — نام/نام کوتاه DarsBox، standalone، آیکون‌های استاندارد، میان‌برها */
    public function manifest(Request $r): Response
    {
        $icons = [];
        foreach (['192' => 'icon-192.png', '512' => 'icon-512.png', 'apple-touch' => 'apple-touch-icon.png'] as $size => $file) {
            $px = $size === 'apple-touch' ? 180 : (int)$size;
            $icons[] = ['src' => url('/assets/img/icons/' . $file), 'sizes' => $px . 'x' . $px, 'type' => 'image/png', 'purpose' => 'any'];
        }
        $icons[] = ['src' => url('/assets/img/icons/icon-512-maskable.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'];
        $icons[] = ['src' => url('/assets/img/favicon.svg'), 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any'];
        $shortcuts = [
            ['name' => 'داشبورد', 'short_name' => 'داشبورد', 'url' => url('/dashboard'), 'icons' => [['src' => url('/assets/img/icons/icon-192.png'), 'sizes' => '192x192']]],
            ['name' => 'سالن مطالعه', 'short_name' => 'سالن', 'url' => url('/rooms'), 'icons' => [['src' => url('/assets/img/icons/icon-192.png'), 'sizes' => '192x192']]],
            ['name' => 'تقویم و برنامه', 'short_name' => 'تقویم', 'url' => url('/calendar'), 'icons' => [['src' => url('/assets/img/icons/icon-192.png'), 'sizes' => '192x192']]],
        ];
        $res = Response::json([
            'id' => url('/') ,
            'name' => brand() . ' · ' . brand('fa'),
            'short_name' => brand(),
            'description' => (string)Config::get('app.description', ''),
            'lang' => 'fa',
            'dir' => 'rtl',
            'start_url' => url('/'),
            'scope' => url('/'),
            'display' => 'standalone',
            'display_override' => ['standalone', 'minimal-ui'],
            'orientation' => 'any',
            'theme_color' => (string)Config::get('app.theme_color', '#6d28d9'),
            'background_color' => (string)Config::get('app.background_color', '#ffffff'),
            'categories' => ['education', 'productivity'],
            'icons' => $icons,
            'shortcuts' => $shortcuts,
        ]);
        return $res->with('Content-Type', 'application/manifest+json; charset=utf-8')->with('Cache-Control', 'no-cache');
    }

    /**
     * تشخیص نصب روی هاست (عمومی؛ بدون میان‌افزار و بدون وابستگی به دیتابیس):
     * php/https/base_path، وجود sw.js و آیکون‌ها، خطوط لازم .htaccess، وضعیت دیتابیس/جدول‌های غایب.
     * خروجی برای این است که کاربر/پشتیبانی بدون دسترسی shell بفهمد نصب PWA چرا کار نمی‌کند.
     */
    public function diag(Request $r): Response
    {
        $root = Config::root();
        $ht = is_file($root . '/.htaccess') ? (string)file_get_contents($root . '/.htaccess') : '';
        $missing = Installer::missingTables();
        $dbError = null; $missingTables = [];
        foreach ($missing as $m) { if (strpos((string)$m, '<db-error') === 0) { $dbError = mb_substr((string)$m, 0, 160); } else { $missingTables[] = (string)$m; } }
        $https = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
        $icons = [];
        foreach (['icon-192.png', 'icon-512.png', 'icon-512-maskable.png', 'apple-touch-icon.png'] as $f) {
            $p = $root . '/assets/img/icons/' . $f; $icons[$f] = is_file($p) ? (int)filesize($p) : false;
        }
        return Response::json([
            'ok' => true,
            'app' => brand() . ' ' . (string)Config::get('app.version', ''),
            'php' => PHP_VERSION,
            'server' => (string)($_SERVER['SERVER_SOFTWARE'] ?? ''),
            'scheme' => $https ? 'https' : 'http',
            'host' => (string)($_SERVER['HTTP_HOST'] ?? ''),
            'base_path' => (string)Config::get('app.base_path', ''),
            'manifest_url' => url('/manifest.webmanifest'),
            'manifest_content_type' => 'application/manifest+json; charset=utf-8',
            'sw_js' => is_file($root . '/sw.js') ? ['exists' => true, 'version' => (preg_match('/VERSION = \'([^\']+)\'/', (string)file_get_contents($root . '/sw.js'), $m) ? $m[1] : '?')] : ['exists' => false],
            'htaccess' => ['exists' => $ht !== '', 'manifest_mime' => strpos($ht, 'application/manifest+json') !== false, 'rewrite' => strpos($ht, 'RewriteRule ^ index.php [L]') !== false, 'tools_route' => strpos($ht, '^tools') !== false],
            'icons' => $icons,
            'db' => ['configured' => (string)Config::get('db.DB_NAME', '') !== '', 'missing_tables' => $missingTables, 'error' => $dbError],
            'time' => date('c'),
        ])->with('Content-Type', 'application/json; charset=utf-8')->with('Cache-Control', 'no-store');
    }

    /** صفحهٔ آفلاین — کاملاً خودکفا (بدون CSS/JS خارجی) تا بدون کش هم درست نمایش داده شود */
    public function offline(Request $r): Response
    {
        $html = \App\Core\View::partial('errors/offline', ['brand' => brand('fa'), 'home' => url('/')]);
        return Response::html($html)->with('Cache-Control', 'no-store');
    }
}
