<?php
declare(strict_types=1);
namespace App\Services;

/**
 * DarsBox — پردازش محتوای HTML مقاله (منبع: دیتابیس؛ پنل مدیریت در مرحلهٔ بعد)
 * --------------------------------------------------------------------------------------
 * خروجی یک‌جا از یک گذر روی DOM:
 *   • پاک‌سازی با allowlist (فقط تگ‌های مجاز محتوایی؛ بدون script/style/iframe/form/… و بدون رویدادهای on*)
 *   • فقط href/src امن (http/https/mailto یا نسبی)؛ لینک بیرونی → target=_blank + rel="noopener nofollow"
 *   • همهٔ <img> داخل متن: loading="lazy" + decoding="async" + alt (تصویر شاخص در قالب جدا و eager است)
 *   • شناسهٔ پایدار برای h2/h3 (sec-1, sec-2, …) + «فهرست مطالب» (تیتر + سطح + لنگر)
 *   • تعداد واژه‌ها → زمان تقریبی مطالعه (۱۸۰ واژه در دقیقه)
 * اگر DOM در دسترس نبود (هاست بدون ext-dom) fallback محافظه‌کارانه: strip_tags با همان allowlist.
 */
final class ArticleContent
{
    public const WORDS_PER_MINUTE = 180;

    /** تگ‌های مجاز محتوا */
    private const ALLOWED = ['p', 'br', 'hr', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins', 'sub', 'sup', 'mark', 'small',
        'blockquote', 'q', 'cite', 'a', 'img', 'figure', 'figcaption', 'code', 'pre', 'kbd', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'span', 'div', 'time', 'dl', 'dt', 'dd'];
    /** این تگ‌ها با همهٔ فرزندانشان حذف می‌شوند (خطرناک یا بی‌معنا در متن مقاله) */
    private const DROP_WITH_CHILDREN = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'option', 'link', 'meta', 'base', 'svg', 'math', 'template', 'noscript', 'applet', 'frame', 'frameset', 'video', 'audio', 'source', 'track', 'canvas', 'map', 'area'];
    /** ویژگی‌های مجاز به تفکیک تگ ('*' = همه) */
    private const ATTRS = [
        '*' => ['class'],
        'a' => ['href', 'title'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'time' => ['datetime'],
        'ol' => ['start', 'reversed'],
        'td' => ['colspan', 'rowspan'], 'th' => ['colspan', 'rowspan', 'scope'],
        'q' => ['cite'], 'blockquote' => ['cite'], 'del' => ['cite'], 'ins' => ['cite'],
    ];
    /** کلاس‌های مجاز (فقط استایل‌های محتوایی قالب؛ بقیه حذف می‌شوند) */
    private const CLASSES = ['article-body', 'is-center', 'callout', 'callout-info', 'callout-warn', 'is-rtl', 'is-ltr', 'lang-en', 'highlight'];

    /**
     * @return array{html: string, toc: array<int, array{id: string, level: int, text: string}>, words: int}
     */
    public static function process(string $html): array
    {
        $html = trim((string)$html);
        if ($html === '') { return ['html' => '', 'toc' => [], 'words' => 0]; }
        if (!class_exists('DOMDocument')) {
            $safe = self::fallback($html);
            return ['html' => $safe, 'toc' => [], 'words' => self::words($safe)];
        }
        $prev = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $dom = new \DOMDocument();
        // پیشوند encoding برای UTF-8 درست (بدون موجودیت‌سازی حروف فارسی) + ظرف ریشه برای خروجی تمیز
        $dom->loadHTML('<?xml encoding="utf-8"?><div id="dbx-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $dom->getElementById('dbx-root');
        if ($root === null) { $safe = self::fallback($html); return ['html' => $safe, 'toc' => [], 'words' => self::words($safe)]; }

        $toc = []; $n = 0;
        // گذر ۱: تگ‌های خطرناک با همهٔ فرزندانشان حذف می‌شوند (قبل از خواندن متن تیترها، تا متن script وارد فهرست نشود)
        $danger = [];
        foreach ($root->getElementsByTagName('*') as $el) { if ($el instanceof \DOMElement && in_array(strtolower($el->tagName), self::DROP_WITH_CHILDREN, true)) { $danger[] = $el; } }
        foreach ($danger as $el) { if ($el->parentNode !== null) { $el->parentNode->removeChild($el); } }
        // گذر ۲: فهرست گره‌ها را اول به آرایه تبدیل می‌کنیم چون در حین پیمایش حذف/جابه‌جایی داریم
        $nodes = [];
        foreach ($root->getElementsByTagName('*') as $el) { $nodes[] = $el; }
        foreach ($nodes as $el) {
            if (!$el instanceof \DOMElement) { continue; }
            $tag = strtolower($el->tagName);
            if (in_array($tag, self::DROP_WITH_CHILDREN, true)) { continue; }   // (پس از گذر ۱ نباید باقی مانده باشد)
            if (!in_array($tag, self::ALLOWED, true)) {
                // تگ ناشناخته/غیرمحتوایی (section, article, font, center, …): فقط پوشش باز می‌شود و متن می‌ماند
                if ($el->parentNode !== null) {
                    while ($el->firstChild !== null) { $el->parentNode->insertBefore($el->firstChild, $el); }
                    $el->parentNode->removeChild($el);
                }
                continue;
            }
            self::cleanAttributes($el, $tag);
            if ($tag === 'a') { self::hardenLink($el); }
            if ($tag === 'img') {
                if (!self::safeUrl((string)$el->getAttribute('src'))) { if ($el->parentNode !== null) { $el->parentNode->removeChild($el); } continue; }
                $el->setAttribute('loading', 'lazy');
                $el->setAttribute('decoding', 'async');
                if (trim($el->getAttribute('alt')) === '') { $el->setAttribute('alt', ''); }
            }
            if ($tag === 'h2' || $tag === 'h3') {
                $n++;
                $id = 'sec-' . $n;
                $el->setAttribute('id', $id);
                $text = trim((string)preg_replace('/\s+/u', ' ', $el->textContent) ?? '');
                if ($text !== '') { $toc[] = ['id' => $id, 'level' => $tag === 'h2' ? 2 : 3, 'text' => mb_substr($text, 0, 90)]; }
            }
        }
        $out = '';
        foreach ($root->childNodes as $child) { $out .= $dom->saveHTML($child); }
        return ['html' => $out, 'toc' => $toc, 'words' => self::words($out)];
    }

    /** فهرست مطالب فقط وقتی مفید است که حداقل ۳ تیتر داشته باشیم @param array<int, array<mixed>> $toc */
    public static function tocUsable(array $toc): bool { return count($toc) >= 3; }

    /** متن ساده از HTML: مرزهای بلوک (p، h2…h6، li، br و…) به فاصله تبدیل می‌شوند تا واژه‌ها به هم نچسبند */
    public static function plainText(string $html): string
    {
        $t = (string)preg_replace('#<(br|hr|img)\b[^>]*>#i', ' ', $html) ?? $html;
        $t = (string)preg_replace('#</(p|h[1-6]|li|ul|ol|div|td|th|tr|table|thead|tbody|blockquote|figcaption|figure|pre|dd|dt|dl|section|article|header|footer|caption)>#i', ' ', $t) ?? $t;
        return trim((string)preg_replace('/\s+/u', ' ', strip_tags($t)) ?? '');
    }

    /** تعداد واژه‌های متن ساده (فارسی/انگلیسی: تفکیک با فاصله) */
    public static function words(string $html): int
    {
        $text = self::plainText($html);
        if ($text === '') { return 0; }
        $m = preg_match_all('/\S+/u', $text);
        return $m === false ? 0 : $m;
    }

    public static function readingMinutes(int $words): int { return max(1, (int)ceil($words / self::WORDS_PER_MINUTE)); }

    /** خلاصهٔ متنی از HTML (وقتی summary خالی است) */
    public static function excerpt(string $html, int $max = 160): string
    {
        $text = self::plainText($html);
        if (mb_strlen($text) <= $max) { return $text; }
        $cut = mb_substr($text, 0, $max);
        $sp = mb_strrpos($cut, ' ');
        return ($sp !== false && $sp > $max * 0.6 ? mb_substr($cut, 0, $sp) : $cut) . '…';
    }

    /** آدرس امن برای href/src: http(s)/mailto یا نسبی (بدون scheme)؛ javascript:/data:/vbscript: رد */
    public static function safeUrl(string $url): bool
    {
        $u = trim((string)preg_replace('/[\x00-\x1F\x7F\s]+/u', '', $url) ?? $url);
        if ($u === '') { return false; }
        $colon = strpos($u, ':');
        if ($colon === false) { return true; }              // نسبی: /…، uploads/…، #…
        $scheme = strtolower(substr($u, 0, $colon));
        // «:» بعد از اولین / یا ? یا # بخشی از مسیر است نه scheme (مثل /a:b)
        $slash = strcspn($u, '/?#');
        if ($colon > $slash) { return true; }
        return in_array($scheme, ['http', 'https', 'mailto'], true);
    }

    /** @param array<string, mixed> $c */
    private static function cleanAttributes(\DOMElement $el, string $tag): void
    {
        $allowed = array_merge(self::ATTRS['*'], self::ATTRS[$tag] ?? []);
        $remove = [];
        foreach ($el->attributes as $attr) {
            $name = strtolower($attr->name);
            if (!in_array($name, $allowed, true) || strpos($name, 'on') === 0) { $remove[] = $name; continue; }
            if ($name === 'href' || $name === 'src' || $name === 'cite') {
                if (!self::safeUrl($attr->value)) { $remove[] = $name; continue; }
            }
            if ($name === 'class') {
                $keep = array_values(array_intersect(preg_split('/\s+/', trim($attr->value)) ?: [], self::CLASSES));
                if ($keep === []) { $remove[] = $name; } else { $attr->value = implode(' ', $keep); }
            }
        }
        foreach ($remove as $name) { $el->removeAttribute($name); }
    }

    private static function hardenLink(\DOMElement $a): void
    {
        $href = trim($a->getAttribute('href'));
        if ($href === '') {
            // href نامعتبر/ناامن حذف شده: لینک باز می‌شود و فقط متنش می‌ماند (نه <a> بی‌مقصد، نه href="#")
            if ($a->parentNode !== null) { while ($a->firstChild !== null) { $a->parentNode->insertBefore($a->firstChild, $a); } $a->parentNode->removeChild($a); }
            return;
        }
        // لینک داخلی (نسبی یا هم‌میزبان): بدون target؛ لینک بیرونی: تب جدید + noopener/nofollow
        $isExternal = (bool)preg_match('#^https?://#i', $href) && !(isset($_SERVER['HTTP_HOST']) && preg_match('#^https?://' . preg_quote((string)$_SERVER['HTTP_HOST'], '#') . '(/|$|\?)#i', $href) === 1);
        if ($isExternal) { $a->setAttribute('target', '_blank'); $a->setAttribute('rel', 'noopener nofollow'); }
        else { $a->removeAttribute('target'); $a->setAttribute('rel', 'noopener'); }
    }

    /** بدون ext-dom: فقط تگ‌های مجاز، بدون ویژگی‌های رویداد و آدرس‌های خطرناک */
    private static function fallback(string $html): string
    {
        $s = strip_tags($html, '<' . implode('><', self::ALLOWED) . '>');
        $s = (string)preg_replace('#\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#iu', '', $s) ?? $s;
        $s = (string)preg_replace('#(href|src)\s*=\s*(["\']?)\s*(javascript|data|vbscript)\s*:[^"\'>\s]*\2#iu', '$1="#"', $s) ?? $s;
        return $s;
    }
}
