<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Data\AssistantKb;

/**
 * Study Nest — دستیار هوشمند (سمت سرور): پایگاه دانش، ماشین‌حساب امن، مشاورهٔ شخصی از آمار واقعی، یادگیری از کاربر (جدول learned)
 * پورت PHP از assistant.js (نسخهٔ v1) با همان الگوریتم امتیازدهی.
 */
final class Assistant
{
    private const GENERIC = ['گروه', 'جدول', 'زمان', 'ساعت', 'کار', 'برنامه', 'درس', 'سایت', 'چطور', 'راه', 'کد', 'مدیر', 'نفر', 'روز', 'هفته', 'تست', 'نمونه', 'سوال', 'بچه', 'میز', 'عضو', 'شیمی', 'اتاق'];
    private const PRI = ['site' => 3, 'advice' => 2, 'lesson' => 1];
    private const THANKS = ['ممنون', 'مرسی', 'تشکر', 'سپاس', 'thanks', 'thank you'];

    public static function normalize(string $s): string
    {
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $s) ?? $s;
        $s = str_replace(['ي', 'ى', 'ك', 'ة', 'ؤ', 'إ', 'أ', 'آ'], ['ی', 'ی', 'ک', 'ه', 'و', 'ا', 'ا', 'ا'], $s);
        $s = str_replace("\u{200C}", ' ', $s);
        $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
        return mb_strtolower(trim($s), 'UTF-8');
    }

    /** ارقام فارسی/عربی → لاتین */
    public static function enDigits(string $s): string
    {
        $s = preg_replace_callback('/[۰-۹]/u', static function (array $m): string { return (string)(mb_ord($m[0]) - 0x06F0); }, $s) ?? $s;
        return preg_replace_callback('/[٠-٩]/u', static function (array $m): string { return (string)(mb_ord($m[0]) - 0x0660); }, $s) ?? $s;
    }

    private static function hitsOf(array $e, string $q): array
    {
        $hits = [];
        foreach ($e['keys'] as $k) { if ($k !== '' && mb_strpos($q, $k) !== false) { $hits[] = $k; } }
        if ($hits !== [] && count(array_diff($hits, self::GENERIC)) === 0) { return ['hits' => [], 'sc' => 0]; }
        $sc = 0;
        foreach ($hits as $k) { $sc += mb_strlen($k) >= 4 ? 2 : 1; }
        return ['hits' => $hits, 'sc' => $sc];
    }

    private static function bestMatch(string $q, ?string $cat = null): ?array
    {
        $best = null; $bs = 0;
        foreach (AssistantKb::all() as $e) {
            if ($cat !== null && $e['cat'] !== $cat) { continue; }
            $sc = self::hitsOf($e, $q)['sc'];
            if ($sc > $bs) { $bs = $sc; $best = $e; }
        }
        return $bs > 0 ? $best : null;
    }

    private static function bestAny(string $q): ?array
    {
        $best = null; $bs = 0;
        foreach (AssistantKb::all() as $e) {
            $sc = self::hitsOf($e, $q)['sc'];
            if ($sc > $bs || ($sc === $bs && $sc > 0 && $best !== null && self::PRI[$e['cat']] > self::PRI[$best['cat']])) { $bs = $sc; $best = $e; }
        }
        return $best;
    }

    /** ماشین‌حساب امن: فقط ارقام و عملگرها؛ محاسبه با تجزیه‌گر بازگشتی (بدون eval) */
    public static function mathTry(string $raw): ?string
    {
        $s = self::enDigits($raw);
        $s = str_replace(['×', 'x', 'X', '÷', '^', '،'], ['*', '*', '*', '/', '**', ','], $s);
        if (preg_match('/(?:جذر|radical|sqrt)\s*(?:از)?\s*([\d.]+)/u', $s, $m)) {
            $v = sqrt((float)$m[1]);
            return '√' . self::num((float)$m[1]) . ' = <b>' . self::num($v) . '</b>';
        }
        if (preg_match('/([\d.]+)\s*(?:درصد|در\s?صد|%)\s*(?:از)?\s*([\d.]+)/u', $s, $m)) {
            $v = ((float)$m[1] / 100) * (float)$m[2];
            return self::num((float)$m[1]) . '٪ از ' . self::num((float)$m[2]) . ' = <b>' . self::num($v) . '</b>';
        }
        if (!preg_match('/-?\(*\d[\d\s+\-*\/().,]*\d|\d/', $s, $mm)) { return null; }
        $expr = $mm[0];
        if (!preg_match('/[+\-*\/]/', $expr)) { return null; }
        $e = preg_replace('/\s+/', '', $expr) ?? $expr;
        if (!preg_match('/^[\d+\-*\/().,]+$/', $e) || strlen($e) > 60) { return null; }
        $e = str_replace(',', '', $e);
        try {
            $val = self::evalArithmetic($e);
        } catch (\Throwable $ex) { return null; }
        if (!is_finite($val)) { return null; }
        $shown = fa(str_replace('**', '^', $e));
        $shown = str_replace('*', '×', $shown);
        return $shown . ' = <b>' . self::num($val) . '</b>';
    }

    /** تجزیه‌گر بازگشتی: expr := term (('+'|'-') term)* ؛ term := factor (('*'|'/') factor)* ؛ factor := unary ('**' factor)? */
    private static function evalArithmetic(string $e): float
    {
        $p = new class($e) {
            public int $i = 0; public string $s;
            public function __construct(string $s) { $this->s = $s; }
            public function peek(): string { return $this->i < strlen($this->s) ? $this->s[$this->i] : ''; }
            public function expr(): float { $v = $this->term(); while ($this->peek() === '+' || $this->peek() === '-') { $op = $this->s[$this->i++]; $r = $this->term(); $v = $op === '+' ? $v + $r : $v - $r; } return $v; }
            public function term(): float { $v = $this->factor(); while ($this->peek() === '*' || $this->peek() === '/') { $op = $this->s[$this->i++]; $r = $this->factor(); if ($op === '/') { if ($r == 0.0) { throw new \RuntimeException('div0'); } $v /= $r; } else { $v *= $r; } } return $v; }
            public function factor(): float
            {
                if ($this->peek() === '-') { $this->i++; return -$this->factor(); }
                if ($this->peek() === '+') { $this->i++; return $this->factor(); }
                $v = $this->primary();
                if (substr($this->s, $this->i, 2) === '**') { $this->i += 2; $r = $this->factor(); $v = pow($v, $r); }
                return $v;
            }
            public function primary(): float
            {
                if ($this->peek() === '(') { $this->i++; $v = $this->expr(); if ($this->peek() !== ')') { throw new \RuntimeException('paren'); } $this->i++; return $v; }
                if (!preg_match('/\d+(\.\d+)?/A', $this->s, $m, 0, $this->i)) { throw new \RuntimeException('num'); }
                $this->i += strlen($m[0]);
                return (float)$m[0];
            }
        };
        $v = $p->expr();
        if ($p->i !== strlen($e)) { throw new \RuntimeException('trailing'); }
        return $v;
    }

    private static function num(float $v): string { return fa(rtrim(rtrim(number_format($v, 4, '.', ''), '0'), '.')); }

    /** مشاورهٔ شخصی بر اساس آمار واقعی کاربر */
    public static function personalAdvice(string $userId, int $goalMin): string
    {
        $today = SessionService::todayMinutes($userId);
        $todayKey = \App\Core\Jalali::today();
        $week = Stats::periodMinutes($userId, \App\Core\Jalali::weekOf($todayKey)['start'], $todayKey);
        $sessions = Database::all('SELECT started_at, minutes FROM {t:study_sessions} WHERE user_id = ? AND ended_at IS NOT NULL AND minutes > 0 ORDER BY started_at DESC LIMIT 200', [$userId]);
        $avg = $sessions === [] ? 0 : (int)round(array_sum(array_column($sessions, 'minutes')) / count($sessions));
        $buckets = ['صبح' => 0, 'ظهر' => 0, 'عصر' => 0, 'شب' => 0];
        foreach ($sessions as $s) {
            $x = \App\Core\Jalali::explainUtc((string)$s['started_at']);
            $h = (int)substr($x['time'], 0, 2);
            $buckets[$h < 12 ? 'صبح' : ($h < 16 ? 'ظهر' : ($h < 20 ? 'عصر' : 'شب'))] += (int)$s['minutes'];
        }
        arsort($buckets);
        $bestKey = array_key_first($buckets);
        $txt = 'بر اساس آمار خودت: امروز <b>' . minutes_fmt($today) . '</b>، این هفته <b>' . minutes_fmt($week) . '</b>، میانگین هر جلسه <b>' . fa($avg) . ' دقیقه</b>.';
        if ($sessions === []) {
            $txt .= ' هنوز جلسه‌ای ثبت نکرده‌ای؛ پیشنهاد می‌کنم همین حالا در میز شخصی یک جلسهٔ ۲۵ دقیقه‌ای شروع کنی — فقط ۲۵ دقیقه.';
        } else {
            if ($avg < 30) { $txt .= ' جلسه‌هات کوتاه‌اند؛ سعی کن به ۴۵ دقیقه برسانی (با ۱۰ دقیقه استراحت بین هر جلسه).'; }
            elseif ($avg > 100) { $txt .= ' جلسه‌هات خیلی طولانی‌اند؛ بعد از ۹۰ دقیقه بازدهی می‌افتد. یک استراحت ۱۵ دقیقه‌ای بگذار.'; }
            if ($buckets[$bestKey] > 0) { $txt .= ' بیشترین بازدهی تو در بازهٔ <b>' . $bestKey . '</b> بوده؛ کارهای سخت‌تر را همان ساعت بگذار.'; }
            $goal = $goalMin > 0 ? $goalMin : 180;
            if ($today < $goal) { $txt .= ' تا هدف امروزت (' . fa($goal) . ' دقیقه) ' . minutes_fmt($goal - $today) . ' مانده.'; }
            else { $txt .= ' هدف امروزت (' . fa($goal) . ' دقیقه) را زدی!'; }
        }
        return $txt;
    }

    public static function learned(string $userId): array
    {
        return Database::all('SELECT id, question, answer, created_at FROM {t:learned} WHERE user_id = ? ORDER BY created_at DESC LIMIT 100', [$userId]);
    }

    public static function learn(string $userId, string $q, string $a): string
    {
        $id = new_id('k');
        Database::insert('learned', ['id' => $id, 'user_id' => $userId, 'question' => mb_substr($q, 0, 200), 'answer' => mb_substr($a, 0, 1000), 'created_at' => Database::now()]);
        return $id;
    }

    public static function forget(string $userId, string $id): void
    {
        Database::delete('learned', 'id = ? AND user_id = ?', [$id, $userId]);
    }

    private static function esc(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

    /**
     * پاسخ به یک پیام. @return array{ok: bool, text?: string, html?: string, chips?: array<int,string>, pending?: array{q:string,a:string}|null, error?: string}
     */
    public static function respond(string $userId, int $goalMin, string $raw): array
    {
        $raw = mb_substr(trim($raw), 0, 500);
        if ($raw === '') { return ['ok' => false, 'error' => 'متنی ننوشتی.']; }
        $q = self::normalize($raw);
        $bad = Profanity::word($raw);
        if ($bad !== null) { return ['ok' => true, 'html' => 'لطفاً با احترام بپرس؛ این‌طور سؤال‌ها را جواب نمی‌دهم.', 'chips' => ['چطور بهتر مطالعه کنم؟']]; }
        $pending = Session::get('assistant_pending');
        $pending = is_array($pending) && isset($pending['q'], $pending['a']) ? $pending : null;

        // ۱) تأیید یادگیری
        if ($pending !== null) {
            if (preg_match('/^(بله|آره|اره|ای|بلی|ok|okay|باشه|خوب|ذخیره|یاد بگیر)/u', $q)) {
                self::learn($userId, (string)$pending['q'], (string)$pending['a']);
                Session::forget('assistant_pending');
                return ['ok' => true, 'html' => 'یاد گرفتم و ذخیره شد:<br><b>' . self::esc((string)$pending['q']) . '</b> → ' . self::esc((string)$pending['a']) . '<br><small>از این به بعد وقتی این را بپرسی، همین را می‌گویم.</small>', 'chips' => ['چی یاد گرفتی؟', 'چطور بهتر مطالعه کنم؟'], 'pending' => null];
            }
            if (preg_match('/^(نه|خیر|نخیر|ولش کن|فراموش|انصراف|no)\b/u', $q)) {
                Session::forget('assistant_pending');
                return ['ok' => true, 'html' => 'باشه، فراموشش کردم. چیز دیگری هست که یادم بدهی؟', 'pending' => null];
            }
            return ['ok' => true, 'html' => 'اول جواب این را بده: این را به خاطر بسپارم؟ (بله / خیر)<br><b>' . self::esc((string)$pending['q']) . '</b> = ' . self::esc((string)$pending['a']), 'pending' => $pending];
        }

        // ۲) یاد دادن
        if (preg_match('/^\s*(?:یاد\s?بده|یاد\s?بگیر|بخوان|ثبت\s?کن|learn)\s*[:：]?\s*(.+)$/ui', $raw, $m)) {
            $parts = preg_split('/\s*(?:=|→|->|=>|:|：|یعنی|جوابش|جواب)\s*/u', trim($m[1])) ?: [];
            $qq = trim((string)($parts[0] ?? ''));
            $aa = trim(implode(' = ', array_slice($parts, 1)));
            if ($qq === '' || $aa === '') { return ['ok' => true, 'html' => 'کامل‌تر بگو. قالب درست: <b>یاد بده: پایتخت فرانسه = پاریس</b>']; }
            if (Profanity::word($qq . ' ' . $aa) !== null) { return ['ok' => true, 'html' => 'این را یاد نمی‌گیرم.']; }
            Session::set('assistant_pending', ['q' => mb_substr($qq, 0, 200), 'a' => mb_substr($aa, 0, 1000)]);
            $known = self::bestMatch(self::normalize($qq));
            $knownSc = $known === null ? 0 : self::hitsOf($known, self::normalize($qq))['sc'];
            if ($known !== null && $knownSc >= 2) {
                return ['ok' => true, 'html' => 'این را از قبل می‌دانم: <b>' . self::esc($known['q']) . '</b><br>' . $known['a'] . '<br>اگر پاسخ تو درست و کامل‌تر است بگو «بله» تا نسخهٔ تو را هم به خاطر بسپارم؛ وگرنه «خیر».<br><small>پاسخ تو: ' . self::esc($qq) . ' = ' . self::esc($aa) . '</small>', 'chips' => ['بله', 'خیر'], 'pending' => ['q' => $qq, 'a' => $aa]];
            }
            return ['ok' => true, 'html' => 'متوجه شدم. می‌خواهی این را به خاطر بسپارم؟ اگر مطمئنی درست است بگو <b>بله</b> (وگرنه <b>خیر</b>):<br><b>' . self::esc($qq) . '</b> = ' . self::esc($aa), 'chips' => ['بله', 'خیر'], 'pending' => ['q' => $qq, 'a' => $aa]];
        }
        if (preg_match('/^(چی\s?یاد\s?گرفتی|چی\s?بلدی|یاد\s?گرفته‌ها|لیست\s?یاد)/u', $q)) {
            $L = self::learned($userId);
            if ($L === []) { return ['ok' => true, 'html' => 'هنوز چیزی از تو یاد نگرفته‌ام. با «یاد بده: پرسش = پاسخ» شروع کن.']; }
            $rows = array_map(static function (array $k): string { return '• <b>' . self::esc((string)$k['question']) . '</b> = ' . self::esc((string)$k['answer']); }, $L);
            return ['ok' => true, 'html' => 'این‌ها را از تو یاد گرفته‌ام:<br>' . implode('<br>', $rows), 'chips' => ['یاد بده: … = …']];
        }

        // ۳) یاد گرفته‌های کاربر
        foreach (self::learned($userId) as $k) {
            $kq = self::normalize((string)$k['question']);
            $words = array_values(array_filter(explode(' ', $kq), static function (string $w): bool { return mb_strlen($w) > 2; }));
            $hit = 0; foreach ($words as $w) { if (mb_strpos($q, $w) !== false) { $hit++; } }
            if ($hit > 0 && ($hit >= 2 || (count($words) === 1 && $hit === 1) || ($kq !== '' && mb_strpos($q, $kq) !== false))) {
                return ['ok' => true, 'html' => self::esc((string)$k['answer']) . ' <small>(از چیزهایی که خودت یادم دادی)</small>', 'chips' => ['چی یاد گرفتی؟']];
            }
        }

        // ۴) ماشین‌حساب
        if (preg_match('/\d/', self::enDigits($raw))) {
            $m = self::mathTry($raw);
            if ($m !== null) { return ['ok' => true, 'html' => $m]; }
        }

        // ۵) احوال‌پرسی
        if (preg_match('/^(سلام|درود|hello|hi|hey)\b/u', $q) || preg_match('/^(سلام|درود|هی)$/u', $q)) {
            return ['ok' => true, 'html' => 'سلام! چی می‌خواهی بپرسی؟ دربارهٔ سایت، درس‌ها، یا مشاورهٔ مطالعه؟', 'chips' => ['چطور بهتر مطالعه کنم؟', 'اتاق مطالعه را چطور بسازم؟']];
        }
        foreach (self::THANKS as $t) { if (mb_strpos($q, self::normalize($t)) !== false) { return ['ok' => true, 'html' => 'خواهش می‌کنم! هر وقت خواستی اینجام.']; } }
        if (preg_match('/(کی هستی|چه کسی|چی هستی|اسمت|اسم تو)/u', $q)) {
            return ['ok' => true, 'html' => 'من دستیار هوشمند Study Nest هستم: راهنمای سایت، خلاصهٔ درس‌ها، مشاورهٔ مطالعه و ماشین‌حساب. از چیزهایی که یادم می‌دهی هم یاد می‌گیرم.'];
        }

        // ۶) مشاورهٔ شخصی
        if (preg_match('/(مشاوره|مشورت|پیشنهاد|برنامه\s?ریزی\s?برای\s?من|برنامه\s?بده|چطور\s?بخونم|بهتر\s?مطالعه|بهتر\s?بخونم|راهنمایی)/u', $q) && !preg_match('/(فرمول|قانون|آرایه|قاعده)/u', $q)) {
            $kb = self::bestMatch($q, 'advice');
            return ['ok' => true, 'html' => self::personalAdvice($userId, $goalMin) . '<br><br>' . ($kb !== null ? $kb['a'] : 'اگر موضوع خاصی (تمرکز، حفظ، امتحان، خواب، گوشی) را بگویی، دقیق‌تر راهنمایی می‌کنم.'), 'chips' => ['تمرکزم کم است', 'چطور حفظ کنم؟', 'برای امتحان برنامه بریز', 'برو به برنامه‌ریز']];
        }

        // ۷) پایگاه دانش
        $hit = self::bestAny($q);
        if ($hit !== null) {
            $chips = $hit['cat'] === 'site' ? ['چطور به اتاق بپیوندم؟', 'استراحت چطور است؟', 'برو به سالن مطالعه']
                : ($hit['cat'] === 'lesson' ? ['فرمول‌های مثلثاتی', 'قوانین نیوتن', 'آرایه‌های ادبی', 'قواعد مشتق'] : ['برنامه‌ریز چطور کار می‌کند؟', 'برو به برنامه‌ریز', 'چطور بهتر مطالعه کنم؟']);
            shuffle($chips);
            return ['ok' => true, 'html' => '<b>' . self::esc($hit['q']) . '</b><br>' . $hit['a'], 'chips' => array_slice($chips, 0, 3), 'link' => $hit['cat'] === 'site' ? url('/rooms') : null];
        }

        // ۸) fallback
        return ['ok' => true, 'html' => 'این را هنوز بلد نیستم. می‌توانی خودم یاد بدهی: <b>یاد بده: پرسش = پاسخ</b> (اگر درست باشد، برای همیشه یاد می‌ماند). یا یکی از این‌ها را بپرس:', 'chips' => ['چطور بهتر مطالعه کنم؟', 'اتاق مطالعه را چطور بسازم؟', 'فرمول‌های مثلثات']];
    }

    /** پیشنهادهای آغازین */
    public static function chips(): array
    {
        return ['چطور بهتر مطالعه کنم؟', 'اتاق مطالعه را چطور بسازم؟', 'قواعد مشتق را بگو', '۲۵*۴+۳۰', 'مشاوره برای من'];
    }
}
