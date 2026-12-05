<?php
declare(strict_types=1);
namespace App\Middleware;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Services\Installer;

/**
 * Study Nest — میان‌افزارها: installed ، auth ، guest ، csrf ، admin
 */
final class Middleware
{
    public static function register(Router $router): void
    {
        $router->middleware('installed', static function (Request $r, callable $next): Response {
            if (Config::get('db.DB_NAME', '') === '') {
                // تنظیمات دیتابیس نیست (مثلاً config/database.php با آپلود دوباره پاک شده)
                if ($r->wantsJson()) { return Response::json(['ok' => false, 'error' => 'not-installed', 'reason' => 'db-not-configured', 'missing' => []], 503); }
                return Response::redirect(url('/install'));
            }
            $missing = Installer::missingTables();
            if ($missing !== []) {
                if ($r->wantsJson()) { return Response::json(['ok' => false, 'error' => 'not-installed', 'reason' => 'tables-missing', 'missing' => $missing], 503); }
                return Response::redirect(url('/install'));
            }
            return $next();
        });
        $router->middleware('auth', static function (Request $r, callable $next): Response {
            if (Auth::check()) {
                $nextResp = $next();
                if (PHP_SAPI !== 'cli' && Auth::check() && random_int(1, 20) === 1) {
                    try { \App\Models\User::touchSeen((string)Auth::id()); } catch (\Throwable $e) { /* ignore */ }
                }
                return $nextResp;
            }
            if ($r->wantsJson()) { return Response::json(['ok' => false, 'error' => 'unauthorized'], 401); }
            Session::flash('info', 'برای ادامه وارد شو.');
            return Response::redirect(url('/login') . '?next=' . rawurlencode($r->path));
        });
        $router->middleware('guest', static function (Request $r, callable $next): Response {
            if (Auth::check()) { return Response::redirect(url('/dashboard')); }
            return $next();
        });
        $router->middleware('csrf', static function (Request $r, callable $next): Response {
            $token = $r->post['_csrf'] ?? $r->header('X-CSRF-Token');
            if (!Session::checkCsrf(is_string($token) ? $token : null)) {
                if ($r->wantsJson()) { return Response::json(['ok' => false, 'error' => 'csrf'], 419); }
                return Response::view('errors/message', ['title' => 'توکن امنیتی نامعتبر', 'type' => 'error', 'message' => 'نشست تو منقضی شده یا فرم از منبع ناشناخته آمده است. به صفحه برگرد و دوباره تلاش کن.'], 'layouts/bare', 419);
            }
            return $next();
        });
        $router->middleware('admin', static function (Request $r, callable $next): Response {
            $u = Auth::user();
            if ($u === null || (string)$u->role !== 'admin') {
                if ($r->wantsJson()) { return Response::json(['ok' => false, 'error' => 'forbidden'], 403); }
                return (new \App\Controllers\ErrorController())->forbidden($r);
            }
            return $next();
        });
    }
}
