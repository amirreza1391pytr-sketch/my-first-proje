<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

/** Study Nest — صفحات خطا (۴۰۴ / ۴۰۵ / ۴۰۳ / ۵۰۰) */
final class ErrorController
{
    private static function layout(): string { return Auth::check() ? 'layouts/app' : 'layouts/bare'; }

    public function notFound(Request $r): Response
    {
        if ($r->wantsJson()) { return Response::json(['ok' => false, 'error' => 'not-found'], 404); }
        return Response::view('errors/error', ['title' => 'صفحه پیدا نشد', 'code' => 404, 'message' => 'صفحه‌ای که دنبالش بودی وجود ندارد یا جابه‌جا شده است.'], self::layout(), 404);
    }

    public function methodNotAllowed(Request $r): Response
    {
        if ($r->wantsJson()) { return Response::json(['ok' => false, 'error' => 'method-not-allowed'], 405); }
        return Response::view('errors/error', ['title' => 'متد مجاز نیست', 'code' => 405, 'message' => 'این آدرس با متد درخواستی پشتیبانی نمی‌شود.'], self::layout(), 405);
    }

    public function forbidden(Request $r): Response
    {
        if ($r->wantsJson()) { return Response::json(['ok' => false, 'error' => 'forbidden'], 403); }
        return Response::view('errors/error', ['title' => 'دسترسی نداری', 'code' => 403, 'message' => 'اجازهٔ ورود به این بخش را نداری.'], self::layout(), 403);
    }

    public function serverError(Request $r, ?\Throwable $e = null): Response
    {
        if ($r->wantsJson()) { return Response::json(['ok' => false, 'error' => 'server-error'], 500); }
        return Response::view('errors/error', ['title' => 'خطای سرور', 'code' => 500, 'message' => 'مشکلی در پردازش درخواست پیش آمد. لطفاً دوباره تلاش کن.', 'debug' => (bool)\App\Core\Config::get('app.debug', false) && $e !== null ? $e->getMessage() : null], self::layout(), 500);
    }
}
