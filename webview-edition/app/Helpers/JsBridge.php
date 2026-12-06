<?php
declare(strict_types=1);
namespace App\Helpers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Session;

/** DarsBox — دادهٔ راه‌اندازی جاوااسکریپت (بدون هیچ مقدار حساس) */
final class JsBridge
{
    public static function boot(): string
    {
        $u = Auth::user();
        $data = [
            'base' => rtrim(url('/'), '/'),
            'csrf' => Session::csrf(),
            'server_time' => time(),
            'uid' => $u === null ? null : (string)$u->id,
            'name' => $u === null ? null : $u->displayName(),
            'clock_style' => $u === null ? 'digital' : (string)($u->clock_style ?? 'digital'),
            'debug' => (bool)Config::get('app.debug', false),
            'brand' => ['en' => (string)Config::get('app.name', 'DarsBox'), 'fa' => (string)Config::get('app.name_fa', 'درس باکس')],
            'version' => (string)Config::get('app.version', ''),
        ];
        return (string)json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
