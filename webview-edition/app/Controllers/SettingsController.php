<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\Profanity;
use App\Services\Throttle;

/** DarsBox — تنظیمات: حساب، آواتار، امنیت (رمز/نشست‌ها)، اعلان‌ها، ظاهر */
final class SettingsController extends Controller
{
    public function index(Request $r): Response
    {
        $u = $this->user();
        return Response::view('settings/index', [
            'title' => 'تنظیمات', 'page_js' => ['assets/js/settings.js'], 'user' => $u, 'grades' => AuthController::GRADES,
            'settings' => self::settings((string)$u->id), 'sessions' => Auth::sessions((string)$u->id), 'current_sid' => (string)Session::get('sid_hash', ''),
            'section' => in_array($r->string('s'), ['account', 'avatar', 'security', 'notifications', 'appearance', 'app'], true) ? $r->string('s') : 'account',
            'max_upload' => (int)Config::get('security.avatar_max_bytes', 2 * 1024 * 1024), 'gd' => extension_loaded('gd'),
        ]);
    }

    /** @return array<string, mixed> */
    public static function settings(string $userId): array
    {
        $row = Database::one('SELECT * FROM {t:user_settings} WHERE user_id = ?', [$userId]);
        if ($row !== null) { return $row; }
        Database::insert('user_settings', ['user_id' => $userId, 'notif_room' => 1, 'notif_break' => 1, 'notif_system' => 1, 'notif_plan' => 1, 'celebration' => 1, 'sidebar_collapsed' => 0, 'updated_at' => Database::now()]);
        return Database::one('SELECT * FROM {t:user_settings} WHERE user_id = ?', [$userId]) ?? [];
    }

    public function updateAccount(Request $r): Response
    {
        $u = $this->user();
        $v = new Validator($r->post, ['name' => 'required|min:2|max:40', 'grade' => 'required|in:' . implode(',', AuthController::GRADES), 'school' => 'max:120', 'city' => 'max:80', 'bio' => 'max:200', 'email' => 'email|max:120', 'phone' => 'max:30', 'daily_goal_min' => 'required|int|min:15|max:900', 'exam_date' => 'date'], ['name' => 'نام نمایشی', 'grade' => 'پایه', 'email' => 'ایمیل', 'daily_goal_min' => 'هدف روزانه', 'exam_date' => 'تاریخ آزمون']);
        $name = clean_text($r->string('name'), 40);
        if ($name !== '' && Profanity::word($name . ' ' . $r->string('bio')) !== null) { $v->errors['name'] = 'متن نامعتبر است.'; }
        if ($v->fails()) { return $this->fail($r, implode(' ', $v->errors()), '/settings?s=account'); }
        $exam = $r->string('exam_date');
        Database::update('users', ['name' => $name, 'grade' => $r->string('grade'), 'school' => clean_text($r->string('school'), 120), 'city' => clean_text($r->string('city'), 80), 'bio' => clean_text($r->string('bio'), 200), 'email' => mb_substr($r->string('email'), 0, 120), 'phone' => mb_substr($r->string('phone'), 0, 30), 'daily_goal_min' => $r->int('daily_goal_min', 180), 'exam_date' => $exam !== '' ? $exam : null], 'id = ?', [(string)$u->id]);
        Auth::setUser(\App\Models\User::find((string)$u->id));
        return $this->done($r, 'مشخصات ذخیره شد.', '/settings?s=account');
    }

    /** آواتار: اعتبارسنجی MIME واقعی + بازکدگذاری با GD (حذف هر دادهٔ اضافه) + محدودیت حجم */
    public function avatar(Request $r): Response
    {
        $u = $this->user();
        $back = '/settings?s=avatar';
        $f = $r->files['avatar'] ?? null;
        if (!is_array($f) || (int)($f['error'] ?? 1) !== UPLOAD_ERR_OK) { return $this->fail($r, 'فایلی انتخاب نشده یا آپلود ناموفق بود.', $back); }
        $size = (int)($f['size'] ?? 0);
        $max = (int)Config::get('security.avatar_max_bytes', 2 * 1024 * 1024);
        if ($size <= 0 || $size > $max) { return $this->fail($r, 'حجم عکس باید بین ۱ کیلوبایت و ' . fa(intdiv($max, 1024 * 1024)) . ' مگابایت باشد.', $back); }
        if (!is_uploaded_file((string)$f['tmp_name']) && PHP_SAPI !== 'cli') { return $this->fail($r, 'آپلود نامعتبر.', $back); }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file((string)$f['tmp_name']);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) { return $this->fail($r, 'فقط JPEG، PNG یا WebP.', $back); }
        $dir = Config::root() . '/uploads/avatars';
        if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
        if (!is_dir($dir) || !is_writable($dir)) { return $this->fail($r, 'پوشهٔ uploads/avatars قابل نوشتن نیست (مجوز ۷۷۵ بده).', $back); }
        $name = 'av_' . substr(hash('sha256', (string)$u->id . bin2hex(random_bytes(4))), 0, 16);
        if (extension_loaded('gd')) {
            $img = null;
            switch ($mime) {
                case 'image/jpeg': $img = @imagecreatefromjpeg((string)$f['tmp_name']); break;
                case 'image/png': $img = @imagecreatefrompng((string)$f['tmp_name']); break;
                case 'image/webp': $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp((string)$f['tmp_name']) : null; break;
            }
            if ($img === false || $img === null) { return $this->fail($r, 'تصویر قابل خواندن نیست.', $back); }
            $w = imagesx($img); $h = imagesy($img);
            if ($w * $h > 40_000_000) { return $this->fail($r, 'تصویر خیلی بزرگ است.', $back); }
            $side = min($w, $h); $dst = imagecreatetruecolor(256, 256);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopyresampled($dst, $img, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), 256, 256, $side, $side);
            $name .= '.jpg';
            $ok = imagejpeg($dst, $dir . '/' . $name, 88);
            imagedestroy($dst); imagedestroy($img);
            if (!$ok) { return $this->fail($r, 'ذخیرهٔ تصویر ناموفق بود.', $back); }
        } else {
            $ext = $mime === 'image/png' ? 'png' : ($mime === 'image/webp' ? 'webp' : 'jpg');
            $name .= '.' . $ext;
            if (!move_uploaded_file((string)$f['tmp_name'], $dir . '/' . $name) && !copy((string)$f['tmp_name'], $dir . '/' . $name)) { return $this->fail($r, 'ذخیرهٔ تصویر ناموفق بود.', $back); }
        }
        @chmod($dir . '/' . $name, 0644);
        $old = trim((string)($u->avatar_path ?? ''));
        if ($old !== '' && is_file(Config::root() . '/uploads/' . $old)) { @unlink(Config::root() . '/uploads/' . $old); }
        $rel = 'avatars/' . $name;
        Database::update('users', ['avatar_path' => $rel], 'id = ?', [(string)$u->id]);
        Auth::setUser(\App\Models\User::find((string)$u->id));
        return $this->done($r, 'عکس پروفایل عوض شد.', $back);
    }

    public function removeAvatar(Request $r): Response
    {
        $u = $this->user();
        $old = trim((string)($u->avatar_path ?? ''));
        if ($old !== '' && is_file(Config::root() . '/uploads/' . $old)) { @unlink(Config::root() . '/uploads/' . $old); }
        Database::update('users', ['avatar_path' => ''], 'id = ?', [(string)$u->id]);
        Auth::setUser(\App\Models\User::find((string)$u->id));
        return $this->done($r, 'عکس حذف شد.', '/settings?s=avatar');
    }

    public function changePassword(Request $r): Response
    {
        $u = $this->user();
        $back = '/settings?s=security';
        if (!Throttle::hit('pw:' . (string)$u->id, 10, 900)) { return $this->fail($r, 'تلاش زیاد؛ بعداً دوباره.', $back); }
        $v = new Validator($r->post, ['current' => 'required', 'password' => 'required|password', 'password2' => 'required|same:password'], ['current' => 'رمز فعلی', 'password' => 'رمز جدید', 'password2' => 'تکرار رمز جدید']);
        if ($v->fails()) { return $this->fail($r, implode(' ', $v->errors()), $back); }
        if (!Auth::verifyPassword((string)$r->post['current'], (string)$u->pass_hash)) { return $this->fail($r, 'رمز فعلی درست نیست.', $back); }
        Database::update('users', ['pass_hash' => password_hash((string)$r->post['password'], PASSWORD_DEFAULT), 'pass_updated_at' => Database::now()], 'id = ?', [(string)$u->id]);
        // بقیهٔ نشست‌ها باطل می‌شوند؛ نشست فعلی می‌ماند
        Auth::revokeAllSessions((string)$u->id, (string)Session::get('sid_hash', ''));
        Throttle::clear('pw:' . (string)$u->id);
        \App\Models\Notification::notify((string)$u->id, 'system', 'تغییر رمز عبور', 'رمز عبور تو تغییر کرد و سایر نشست‌ها بسته شدند.', '/settings?s=security');
        return $this->done($r, 'رمز عوض شد؛ نشست‌های دیگر بسته شدند.', $back);
    }

    public function revokeSession(Request $r): Response
    {
        $u = $this->user();
        $sid = (string)($r->post['sid'] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $sid)) { return $this->fail($r, 'نشست نامعتبر.', '/settings?s=security'); }
        if ($sid === (string)Session::get('sid_hash', '')) { return $this->fail($r, 'نشست فعلی را نمی‌توانی ببندی؛ از «خروج» استفاده کن.', '/settings?s=security'); }
        Database::update('user_sessions', ['revoked_at' => Database::now()], 'sid_hash = ? AND user_id = ?', [$sid, (string)$u->id]);
        return $this->done($r, 'نشست بسته شد.', '/settings?s=security');
    }

    public function revokeOthers(Request $r): Response
    {
        $u = $this->user();
        $n = Auth::revokeAllSessions((string)$u->id, (string)Session::get('sid_hash', ''));
        return $this->done($r, fa($n) . ' نشست دیگر بسته شد.', '/settings?s=security');
    }

    public function updateGoal(Request $r): Response
    {
        $u = $this->user();
        $v = new Validator($r->post, ['daily_goal_min' => 'required|int|min:15|max:900'], ['daily_goal_min' => 'هدف روزانه']);
        if ($v->fails()) { return $this->fail($r, implode(' ', $v->errors()), '/tools?w=goal'); }
        Database::update('users', ['daily_goal_min' => $r->int('daily_goal_min', 180)], 'id = ?', [(string)$u->id]);
        Auth::setUser(\App\Models\User::find((string)$u->id));
        return $this->done($r, 'هدف روزانه ذخیره شد.', '/tools?w=goal');
    }

    public function updatePrefs(Request $r): Response
    {
        $u = $this->user();
        self::settings((string)$u->id);
        $set = ['notif_room' => $r->bool('notif_room') ? 1 : 0, 'notif_break' => $r->bool('notif_break') ? 1 : 0, 'notif_system' => $r->bool('notif_system') ? 1 : 0, 'notif_plan' => $r->bool('notif_plan') ? 1 : 0, 'celebration' => $r->bool('celebration') ? 1 : 0, 'updated_at' => Database::now()];
        Database::update('user_settings', $set, 'user_id = ?', [(string)$u->id]);
        return $this->done($r, 'ترجیح اعلان‌ها ذخیره شد.', '/settings?s=notifications');
    }

    public function updateAppearance(Request $r): Response
    {
        $u = $this->user();
        $style = $r->string('clock_style') === 'analog' ? 'analog' : ($r->string('clock_style') === 'digital' ? 'digital' : (string)($u->clock_style ?? 'digital'));
        Database::update('users', ['clock_style' => $style], 'id = ?', [(string)$u->id]);
        self::settings((string)$u->id);
        Database::update('user_settings', ['sidebar_collapsed' => $r->bool('sidebar_collapsed') ? 1 : 0, 'updated_at' => Database::now()], 'user_id = ?', [(string)$u->id]);
        Auth::setUser(\App\Models\User::find((string)$u->id));
        return $this->done($r, 'ظاهر ذخیره شد.', '/settings?s=appearance');
    }
}
