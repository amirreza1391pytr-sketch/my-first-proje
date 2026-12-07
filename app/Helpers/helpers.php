<?php
declare(strict_types=1);
/**
 * DarsBox (درس باکس) — توابع کمکی سراسری (قالب‌ها و کنترلرها)
 */
use App\Core\Auth;
use App\Core\Config;
use App\Core\Jalali;
use App\Core\Session;

/** خروجی امن HTML */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** آدرس مطلقِ داخلی با پایهٔ نصب: url('/rooms/abc') */
function url(string $path = '/'): string
{
    $base = rtrim((string)Config::get('app.base_path', ''), '/');
    if ($base !== '' && strpos($base, '/') !== 0) { $base = '/' . $base; }
    return $base . '/' . ltrim($path, '/');
}

/**
 * آدرس فایل استاتیک، نسخه‌بندی‌شده با زمان آخرین تغییر فایل (?v=…) —
 * مرورگر/Service Worker فایل قدیمی را بعد از آپلود نسخهٔ جدید نمی‌دهد (بدون نیاز به تغییر دستی نسخه).
 */
function asset(string $path): string
{
    $p = ltrim($path, '/');
    if (strpos($p, 'assets/') !== 0) { $p = 'assets/' . $p; }
    $file = \App\Core\Config::root() . '/' . $p;
    $v = is_file($file) ? (string)filemtime($file) : (string)\App\Core\Config::get('app.version', '1');
    return url('/' . $p) . '?v=' . $v;
}

/** نام برند: brand() → «DarsBox» ، brand('fa') → «درس باکس» */
function brand(string $variant = 'en'): string
{
    return $variant === 'fa' ? (string)Config::get('app.name_fa', 'درس باکس') : (string)Config::get('app.name', 'DarsBox');
}

/**
 * نشان (لوگوی) برند — SVG درون‌خطی: کاشی گردش‌دار با گرادیان بنفش→نارنجی و کتابِ باز؛
 * در سایدبار، نوار بالا، صفحهٔ ورود، لندینگ و نصب استفاده می‌شود (بدون فایل تصویری اضافه).
 */
function brand_mark(int $size = 34, string $class = ''): string
{
    $id = 'bm' . $size . 'x' . substr(md5($class), 0, 4);
    return '<svg class="brand-svg ' . e($class) . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 64 64" aria-hidden="true" focusable="false">'
        . '<defs><linearGradient id="' . $id . '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#7c3aed"/><stop offset=".55" stop-color="#6d28d9"/><stop offset="1" stop-color="#f97316"/></linearGradient></defs>'
        . '<rect width="64" height="64" rx="16" fill="url(#' . $id . ')"/>'
        . '<path d="M14 22.5c6-2.6 11.3-2.4 18 1.6v25c-6.7-4-12-4.2-18-1.6z" fill="#fff" fill-opacity=".96"/>'
        . '<path d="M50 22.5c-6-2.6-11.3-2.4-18 1.6v25c6.7-4 12-4.2 18-1.6z" fill="#fff" fill-opacity=".82"/>'
        . '<path d="M32 24.1v25" stroke="#6d28d9" stroke-opacity=".35" stroke-width="1.6"/>'
        . '<circle cx="46" cy="15" r="5" fill="#fff" fill-opacity=".9"/>'
        . '</svg>';
}

/** @param mixed $config */
function config(string $key, $default = null) { return Config::get($key, $default); }

/** اعداد فارسی */
function fa($value): string
{
    $s = (string)($value ?? '');
    return strtr($s, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
}

/** قالب‌بندی دقیقه: ۱۲۵ → «۲ ساعت و ۵ دقیقه» */
function minutes_fmt(int $min): string
{
    if ($min <= 0) { return '۰ دقیقه'; }
    $h = intdiv($min, 60); $m = $min % 60;
    if ($h === 0) { return fa($m) . ' دقیقه'; }
    return fa($h) . ' ساعت' . ($m > 0 ? ' و ' . fa($m) . ' دقیقه' : '');
}

function hours_fmt(int $min): string { return fa(number_format($min / 60, 1)) . ' ساعت'; }

/** 'Y-m-d H:i:s' (UTC) → «۱۴۰۵/۰۹/۱۴ – ۱۸:۳۰» به وقت ایران */
function jdatetime(?string $utc): string
{
    if ($utc === null || $utc === '') { return '—'; }
    $x = Jalali::explainUtc($utc);
    return fa(Jalali::format($x['date'])) . ' – ' . fa($x['time']);
}

function jdate(?string $gregorian): string { return $gregorian ? fa(Jalali::format($gregorian)) : '—'; }

/** زمان نسبی: «۵ دقیقه پیش» */
function time_ago(?string $utc): string
{
    if ($utc === null || $utc === '') { return '—'; }
    $ts = strtotime($utc . ' UTC');
    if ($ts === false) { return '—'; }
    $diff = time() - $ts;
    if ($diff < 60) { return 'همین حالا'; }
    if ($diff < 3600) { return fa(intdiv($diff, 60)) . ' دقیقه پیش'; }
    if ($diff < 86400) { return fa(intdiv($diff, 3600)) . ' ساعت پیش'; }
    return fa(intdiv($diff, 86400)) . ' روز پیش';
}

function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(Session::csrf()) . '">'; }

function new_id(string $prefix): string { return $prefix . '_' . substr(bin2hex(random_bytes(6)), 0, 10); }

/** اسلاگ ASCII برای اتاق‌ها */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return substr($text, 0, 60);
}

function redirect(string $to): \App\Core\Response { return \App\Core\Response::redirect($to); }

function is_active(string ...$prefixes): bool
{
    $path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    foreach ($prefixes as $p) {
        if ($p === '/' ) { if ($path === '/' || $path === '/index.php') { return true; } continue; }
        if ($path === $p || strpos($path, $p . '/') === 0) { return true; }
    }
    return false;
}

/**
 * کلید آیتمِ فعالِ منوی کناری برای یک مسیر داخلی (بدون پایهٔ نصب) — مشترک بین sidebar.php و ناوبری بدون رفرش.
 * مثال: '/rooms/abc' → '/rooms'، '/desk' → '/rooms'، '/tools/lab' → '/tools'، '/profile/sara' → '/profile'، '/articles/x' → '/articles'.
 */
function nav_active_key(string $path): string
{
    $path = '/' . trim((string)parse_url($path, PHP_URL_PATH) ?: '/', '/');
    if ($path === '') { $path = '/'; }
    if ($path === '/rooms' || strpos($path, '/rooms/') === 0 || $path === '/desk' || $path === '/search') { return '/rooms'; }
    foreach (['/dashboard', '/calendar', '/articles', '/consultation', '/tools', '/profile', '/notifications', '/support', '/admin', '/settings'] as $href) {
        if ($path === $href || strpos($path, $href . '/') === 0) { return $href; }
    }
    return '';
}

function auth_check(): bool { return Auth::check(); }

/** @return \App\Models\User|null */
function current_user(): ?\App\Models\User { return Auth::user(); }

/** سطح کاربری بر اساس مجموع دقیقه‌های مطالعه */
function level_for(int $totalMinutes): array
{
    $levels = [
        [0, 'تازه‌کار', 0], [300, 'کوشا', 1], [900, 'پیگیر', 2], [1800, 'پیشرو', 3], [3600, 'مطالعه‌گر', 4],
        [6000, 'حرفه‌ای', 5], [10000, 'استاد', 6], [20000, 'افسانه', 7],
    ];
    $cur = $levels[0];
    foreach ($levels as $i => $lv) {
        if ($totalMinutes >= $lv[0]) { $cur = $lv; }
    }
    $next = null;
    foreach ($levels as $lv) { if ($lv[0] > $cur[0]) { $next = $lv; break; } }
    $pct = $next === null ? 100 : (int)round(100 * ($totalMinutes - $cur[0]) / max(1, $next[0] - $cur[0]));
    return ['title' => $cur[1], 'level' => $cur[2], 'next' => $next[1] ?? null, 'next_minutes' => $next ? $next[0] - $totalMinutes : null, 'progress' => $pct];
}

/** حذف برچسب‌ها + نیم‌فاصله برای ذخیرهٔ متن چندخطی */
function clean_text(string $text, int $max = 1000): string
{
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $text = strip_tags($text);
    $text = preg_replace('/[\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $text) ?? $text;   // کاراکترهای جهت‌دهی پنهان
    return mb_substr(trim($text), 0, $max);
}

/** آواتار: عکس آپلودشده یا حرف اول با رنگ پایدار (SVG درون‌خطی) */
function avatar_html(?App\Models\User $user, int $size = 40, string $extraClass = ''): string
{
    $name = $user === null ? '؟' : $user->displayName();
    $initial = mb_substr($name, 0, 1);
    $id = (string)($user->id ?? 'x');
    $sum = 0; foreach (str_split($id) as $ch) { $sum += ord($ch); }
    $palettes = [['#ede9fe', '#6d28d9'], ['#ffedd5', '#c2410c'], ['#dcfce7', '#15803d'], ['#e0f2fe', '#0369a1'], ['#fce7f3', '#be185d'], ['#fef9c3', '#a16207']];
    $p = $palettes[$sum % count($palettes)];
    $path = trim((string)($user->avatar_path ?? ''));
    if ($path !== '' && is_file(App\Core\Config::root() . '/uploads/' . ltrim($path, '/'))) {
        return '<img class="avatar ' . e($extraClass) . '" src="' . e(url('/uploads/' . ltrim($path, '/'))) . '" alt="' . e($name) . '" width="' . $size . '" height="' . $size . '" loading="lazy">';
    }
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="' . $size . '" height="' . $size . '"><rect width="64" height="64" rx="32" fill="' . $p[0] . '"/><text x="32" y="43" font-size="30" text-anchor="middle" font-family="Tahoma,sans-serif" fill="' . $p[1] . '">' . e($initial) . '</text></svg>';
    return '<span class="avatar avatar-initial ' . e($extraClass) . '" style="width:' . $size . 'px;height:' . $size . 'px">' . $svg . '</span>';
}

/** آیکون SVG درون‌خطی */
function icon(string $name, string $class = ''): string { return \App\Helpers\Icons::get($name, $class); }

/**
 * تگ گشایشِ پنلِ تب (جفتِ views/components/tabs.php): id="<prefix><id>"، role="tabpanel"، hidden اگر غیرفعال،
 * و data-tab-lazy="URL" برای پنل تنبل (tabs.js فقط با اولین بازدید همان پنل را از سرور می‌گیرد).
 * @param string|null $lazy
 */
function tab_panel(string $prefix, string $id, bool $active, ?string $lazy = null, string $class = 'tab-panel'): string
{
    $html = '<section class="' . e(trim('tab-panel ' . ($class !== 'tab-panel' ? $class : ''))) . '" id="' . e($prefix . $id) . '" role="tabpanel" aria-labelledby="' . e($prefix . 'tab-' . $id) . '"' . ($active ? '' : ' hidden');
    if ($lazy !== null && $lazy !== '') { $html .= ' data-tab-lazy="' . e($lazy) . '"'; }
    return $html . '>';
}

/** خلاصهٔ وضعیت آنلاین */
function online_count(): int
{
    try {
        return (int)App\Core\Database::val('SELECT COUNT(*) FROM {t:users} WHERE last_seen_at >= ?', [gmdate('Y-m-d H:i:s', time() - 300)]);
    } catch (\Throwable $e) { return 0; }
}
