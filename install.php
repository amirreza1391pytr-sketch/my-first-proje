<?php
declare(strict_types=1);
/**
 * Study Nest — نصب‌کنندهٔ مستقل (همچنین از مسیر /install در دسترس است).
 * ساخت جداول غایب، افزودن ستون‌های جدید به جداول موجود و مهاجرت داده‌های نسخهٔ قبلی — بدون حذف هیچ داده‌ای؛ قابل اجرای مکرر.
 */
require __DIR__ . '/app/Loader.php';

use App\Controllers\ErrorController;
use App\Controllers\InstallController;
use App\Core\Config;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Middleware\Middleware;

Config::load(__DIR__);
date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');
Logger::installHandlers();
Session::start();
$request = Request::capture();
Config::set('app.base_path', $request->base);

$router = new Router();
Middleware::register($router);
$router->get('/install', [InstallController::class, 'show']);
$router->post('/install', [InstallController::class, 'run']);

try {
    $response = $router->dispatch(Request::fake($request->method, '/install', $request->post, $request->query, $request->server, $request->files));
} catch (\Throwable $e) {
    Logger::error('install exception', ['e' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]);
    // پیام خطا (بدون رمز) را به صفحهٔ نصب می‌بریم تا کاربر علت را همان‌جا ببیند؛ لاگ هم همان‌جا نمایش داده می‌شود
    $msg = mb_substr((string)preg_replace('/password=[^;\s]*/i', 'password=***', $e->getMessage()), 0, 300) . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
    try {
        Session::flash('error', 'اجرای نصب با خطا متوقف شد: ' . $msg);
        $response = Response::redirect(url('/install'));
    } catch (\Throwable $ignored) {
        $response = new Response('Install failed: ' . $msg, 500, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
$response->send();
