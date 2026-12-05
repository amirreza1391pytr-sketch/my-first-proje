<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;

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

    /** صفحهٔ آفلاین — کاملاً خودکفا (بدون CSS/JS خارجی) تا بدون کش هم درست نمایش داده شود */
    public function offline(Request $r): Response
    {
        $html = \App\Core\View::partial('errors/offline', ['brand' => brand('fa'), 'home' => url('/')]);
        return Response::html($html)->with('Cache-Control', 'no-store');
    }
}
