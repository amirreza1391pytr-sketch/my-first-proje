<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Data\Quotes;
use App\Models\User;
use App\Services\Profanity;
use App\Services\Throttle;

/** Study Nest — ورود / ثبت‌نام / خروج */
final class AuthController
{
    public const GRADES = ['ششم', 'هفتم', 'هشتم', 'نهم', 'دهم', 'یازدهم', 'دوازدهم', 'فارغ‌التحصیل'];

    public function showLogin(Request $r): Response
    {
        $next = (string)($r->query['next'] ?? '');
        $safeNext = self::safeNext($next);
        return Response::view('auth/login', ['title' => 'ورود', 'page_js' => ['assets/js/auth.js'], 'quote' => Quotes::ofDay(), 'next' => $safeNext, 'grades' => self::GRADES, 'old' => ['username' => Session::old('username')]], 'layouts/auth');
    }

    public function login(Request $r): Response
    {
        $v = new Validator($r->post, ['username' => 'required|username', 'password' => 'required'], ['username' => 'نام کاربری', 'password' => 'رمز عبور']);
        $next = self::safeNext((string)($r->post['next'] ?? ''));
        if ($v->fails()) {
            if ($r->wantsJson()) { return Response::json(['ok' => false, 'error' => implode(' ', $v->errors())], 422); }
            Session::flashInput(['username' => $r->string('username')]);
            Session::flash('error', implode(' ', $v->errors()));
            return Response::redirect(url('/login') . ($next !== '' ? '?next=' . rawurlencode($next) : ''));
        }
        $res = Auth::attempt($r->string('username'), (string)($r->post['password'] ?? ''), $r);
        if (!($res['ok'] ?? false)) {
            if ($r->wantsJson()) { return Response::json(['ok' => false, 'error' => ($res['error'] ?? '') === 'too-many' ? 'تلاش‌های زیادی انجام شده؛ چند دقیقه بعد دوباره امتحان کن.' : 'نام کاربری یا رمز عبور درست نیست.'], 422); }
            Session::flashInput(['username' => $r->string('username')]);
            Session::flash('error', ($res['error'] ?? '') === 'too-many' ? 'تلاش‌های زیادی انجام شده؛ چند دقیقه بعد دوباره امتحان کن.' : 'نام کاربری یا رمز عبور درست نیست.');
            return Response::redirect(url('/login') . ($next !== '' ? '?next=' . rawurlencode($next) : ''));
        }
        Session::clearOld();
        if ($r->wantsJson()) { return Response::json(['ok' => true, 'redirect' => url($next !== '' ? $next : '/dashboard')]); }
        return Response::redirect(url($next !== '' ? $next : '/dashboard'));
    }

    public function showRegister(Request $r): Response
    {
        return Response::view('auth/register', ['title' => 'ثبت‌نام', 'page_js' => ['assets/js/auth.js'], 'quote' => Quotes::ofDay(), 'grades' => self::GRADES, 'old' => Session::oldInput()], 'layouts/auth');
    }

    public function register(Request $r): Response
    {
        $ip = $r->ip();
        if (!Throttle::hit('regip:' . $ip, (int)\App\Core\Config::get('security.register_max_per_ip', 20), 3600)) {
            Session::flash('error', 'از این اتصال ثبت‌نام زیادی انجام شده؛ بعداً دوباره امتحان کن.');
            return Response::redirect(url('/register'));
        }
        $v = new Validator($r->post, [
            'username' => 'required|username', 'name' => 'required|min:2|max:40', 'password' => 'required|password', 'password2' => 'required|same:password',
            'grade' => 'required|in:' . implode(',', self::GRADES), 'school' => 'max:120', 'city' => 'max:80', 'terms' => 'accepted',
        ], ['username' => 'نام کاربری', 'name' => 'نام نمایشی', 'password' => 'رمز عبور', 'password2' => 'تکرار رمز', 'grade' => 'پایهٔ تحصیلی', 'school' => 'مدرسه', 'city' => 'شهر', 'terms' => 'پذیرش قوانین']);
        $username = Validator::normalizeUsername($r->string('username'));
        $name = clean_text($r->string('name'), 40);
        if ($name !== '' && Profanity::word($name) !== null) { $v->errors['name'] = 'نام نمایشی مناسب نیست.'; }
        if (!isset($v->errors['username']) && User::existsUsername($username)) { $v->errors['username'] = 'این نام کاربری قبلاً گرفته شده.'; }
        if ($v->fails()) {
            if ($r->wantsJson()) { return Response::json(['ok' => false, 'errors' => array_values($v->errors())], 422); }
            Session::flashInput(['username' => $username, 'name' => $name, 'grade' => $r->string('grade'), 'school' => $r->string('school'), 'city' => $r->string('city')]);
            Session::flash('error', implode(' ', $v->errors()));
            return Response::redirect(url('/register'));
        }
        $id = new_id('u');
        Database::insert('users', [
            'id' => $id, 'username' => $username, 'name' => $name, 'pass_hash' => password_hash((string)$r->post['password'], PASSWORD_DEFAULT),
            'grade' => $r->string('grade'), 'school' => clean_text($r->string('school'), 120), 'city' => clean_text($r->string('city'), 80),
            'email' => '', 'phone' => '', 'avatar_json' => '{}', 'daily_goal_min' => 180, 'is_sample' => 0, 'last_day_seen' => null,
            'created_at' => Database::now(), 'last_login' => null, 'role' => 'user', 'avatar_path' => '', 'exam_date' => null, 'bio' => '',
            'last_seen_at' => Database::now(), 'pass_updated_at' => Database::now(),
        ]);
        $user = User::find($id);
        if ($user === null) { Session::flash('error', 'ساخت حساب ناموفق بود.'); return Response::redirect(url('/register')); }
        Throttle::clear('regip:' . $ip);
        Auth::login($user, $r);
        if ($r->wantsJson()) { return Response::json(['ok' => true, 'redirect' => url('/dashboard')]); }
        Session::flash('success', 'حسابت ساخته شد؛ به Study Nest خوش آمدی!');
        return Response::redirect(url('/dashboard'));
    }

    public function logout(Request $r): Response
    {
        Auth::logout();
        if ($r->wantsJson()) { return Response::json(['ok' => true]); }
        return Response::redirect(url('/login'));
    }

    /** فقط مسیرهای داخلی (ضد Open Redirect) */
    public static function safeNext(string $next): string
    {
        if ($next === '' || $next[0] !== '/' || strpos($next, '//') === 0 || preg_match('#^/[a-z]+:#i', $next) === 1) { return ''; }
        if (strpos($next, "\n") !== false || strpos($next, "\r") !== false) { return ''; }
        return $next;
    }
}
