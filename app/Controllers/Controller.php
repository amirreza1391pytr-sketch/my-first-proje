<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/** DarsBox — پایهٔ کنترلرها: پاسخ‌های رایج */
abstract class Controller
{
    /** مسیر داخلیِ «بازگشت» (فقط مسیرهای نسبی) */
    protected function back(Request $r, string $default = '/dashboard'): string
    {
        $to = (string)($r->post['back'] ?? $r->query['back'] ?? '');
        $to = \App\Controllers\AuthController::safeNext($to);
        return $to !== '' ? $to : $default;
    }

    /** فلش + بازگشت (برای فرم‌های معمولی) یا JSON خطا (برای AJAX؛ با «redirect» = آدرس صفحهٔ مقصد) */
    protected function fail(Request $r, string $message, string $back, array $extra = []): Response
    {
        if ($r->wantsJson()) { return Response::json(['ok' => false, 'error' => $message, 'redirect' => url($back)] + $extra, 422); }
        Session::flash('error', $message);
        return Response::redirect(url($back));
    }

    protected function done(Request $r, string $message, string $back, array $extra = []): Response
    {
        if ($r->wantsJson()) { return Response::json(['ok' => true, 'message' => $message, 'redirect' => url($back)] + $extra); }
        Session::flash('success', $message);
        return Response::redirect(url($back));
    }

    protected function user(): \App\Models\User { return \App\Core\Auth::user() ?? new \App\Models\User([]); }
}
