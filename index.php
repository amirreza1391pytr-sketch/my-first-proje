<?php
declare(strict_types=1);
/**
 * Study Nest — Front Controller (تنها نقطهٔ ورود صفحات؛ همهٔ آدرس‌ها از app/routes.php)
 */
define('SN_START', microtime(true));
require __DIR__ . '/app/Loader.php';

use App\Controllers\ErrorController;
use App\Core\Config;
use App\Core\Logger;
use App\Core\Request;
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
Config::set('app.url', (isset($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off' ? 'https' : 'http') . '://' . (string)($request->server['HTTP_HOST'] ?? 'localhost'));

$router = new Router();
Middleware::register($router);
(require __DIR__ . '/app/routes.php')($router);

try {
    $response = $router->dispatch($request);
} catch (\Throwable $e) {
    Logger::error('unhandled exception', ['e' => $e->getMessage(), 'path' => $request->path, 'file' => basename($e->getFile()) . ':' . $e->getLine()]);
    try { $response = (new ErrorController())->serverError($request, $e); }
    catch (\Throwable $e2) { $response = new \App\Core\Response('Internal Server Error', 500, ['Content-Type' => 'text/plain; charset=utf-8']); }
}
$response->send();
