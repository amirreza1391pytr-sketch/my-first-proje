<?php
if (!defined('SN_API')) { http_response_code(403); exit('Forbidden'); }
/**
 * Study Nest — فیلتر فحش/توهین سمت سرور (پشتیبانی برای فیلتر کلاینت در desk.js)
 * همان الگوریتم: توکن‌محور + پسوندهای فارسی + فهرست کلمه‌های بی‌گناه. فهرست‌ها با desk.js همگام هستند.
 */

const SN_BAD = ['کس', 'کص', 'کیر', 'کون', 'جنده', 'جاکش', 'مادرجنده', 'پدرسگ', 'مادرسگ', 'حرومزاده', 'حرامزاده', 'کونی', 'کسکش', 'کصدای', 'کیرم', 'کیرتو', 'لاشی', 'خنگ', 'احمق', 'عقده‌ای', 'داف', 'جیف', 'جف', 'جفیر', 'ممه', 'پستان', 'دونفری', 'دوصد', 'سیصد', 'شاشید', 'شاش', 'گوه', 'گوهی', 'خر', 'حیوان', 'کثافت', 'کثیف', 'بی‌شعور', 'بی‌شرف', 'بی‌آبرو', 'لعنتی', 'ملعون', 'فاحشه', 'روسپی', 'کونی‌تو', 'کسمه', 'کیرم تو', 'مادرتو', 'پدرتو'];
const SN_ALLOW = ['کسی', 'کسب', 'خروس', 'خرید', 'خرداد', 'کثیفی'];

/** نرمال‌سازی متن (بدون حذف فاصله‌ها) — معادل U.normalize */
function sn_normalize_text(string $s): string
{
    $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $s) ?? $s;
    $s = str_replace(['ي', 'ى', 'ك', 'ة', 'ؤ', 'إ', 'أ', 'آ'], ['ی', 'ی', 'ک', 'ه', 'و', 'ا', 'ا', 'ا'], $s);
    $s = str_replace("\u{200C}", ' ', $s);
    $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
    $s = preg_replace('/^\s+|\s+$/u', '', $s) ?? $s;
    return mb_strtolower($s, 'UTF-8');
}

/** اگر متن فحش/توهین دارد، کلمهٔ آن را برمی‌گرداند؛ وگرنه null */
function sn_profanity_word(string $text): ?string
{
    $norm = sn_normalize_text($text);
    if ($norm === '') return null;
    $tokens = preg_split('/[\s.,!?،؛:()\"\'«»\-_\/\\\\|*]+/u', $norm, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    foreach (SN_BAD as $w) {
        $nw = sn_normalize_text($w);
        if (mb_strpos($nw, ' ') !== false) { if (mb_strpos($norm, $nw) !== false) return $w; continue; }
        $len = mb_strlen($nw);
        foreach ($tokens as $tok) {
            if (in_array($tok, SN_ALLOW, true)) continue;
            if ($tok === $nw) return $w;
            $tl = mb_strlen($tok);
            if ($tl > $len && mb_strpos($tok, $nw) === 0 && ($tl - $len) <= 4
                && preg_match('/^(?:ی|م|ش|تو|ام|ات|اش|ها|های|هایی|یی|تر|ترین|ون|ین|ان|مو|شو|مون|تون|شون|ه|ست)?$/u', mb_substr($tok, $len))) return $w;
        }
    }
    return null;
}
