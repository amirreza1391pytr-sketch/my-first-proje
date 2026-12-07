<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Models\Article;

/**
 * DarsBox — مقالات (بخش عمومی/خواندن). مسیر پنجم ناوبری اصلی (مرحلهٔ سوم) را همان‌جا و با همان کلید /articles نگه می‌دارد.
 *   GET /articles            فهرست منتشرشده‌ها: کارت، جست‌وجو (q)، فیلتر دسته (cat)، صفحه‌بندی (page)، وضعیت خالی
 *   GET /articles/{slug}     جزئیات: محتوای کامل (پاک‌سازی‌شده)، فهرست مطالب، نویسنده، تاریخ، زمان مطالعه، مرتبط‌ها، اشتراک‌گذاری
 * • عمومی برای خواندن (کاربران مهمان هم می‌بینند؛ مثل الگوی ErrorController: چیدمان برنامه برای کاربر، چیدمان ساده برای مهمان)
 * • پیش‌نویس/ناموجود/زمان‌دارِ آینده → ۴۰۴ + X-Robots-Tag: noindex (هرگز ایندکس نمی‌شود)
 * • SEO سمت سرور: title/description/canonical/Open Graph/Twitter/JSON-LD؛ نتیجهٔ جست‌وجو noindex,follow
 * • ناوبری بدون رفرش (nav.js): هر دو صفحه در پاکت X-DarsBox-Partial هم رندر می‌شوند (nav=/articles)
 */
final class ArticleController extends Controller
{
    private const DESC = 'مقالات آموزشی درس باکس: برنامه‌ریزی درسی، تکنیک‌های مطالعه، مدیریت زمان و آمادگی کنکور — کوتاه، کاربردی و همراه ابزارهای همین‌جا.';

    public function index(Request $r): Response
    {
        $q = mb_substr(trim($r->string('q')), 0, 80);
        $cat = mb_substr(trim($r->string('cat')), 0, 60);
        $res = Article::published(['q' => $q, 'cat' => $cat, 'page' => max(1, $r->int('page', 1))]);
        $page = (int)$res['page']; $pages = (int)$res['pages'];
        $guest = !Auth::check();

        $title = $q !== '' ? 'جست‌وجو در مقالات' : 'مقالات';
        if ($page > 1) { $title .= ' — صفحهٔ ' . fa((string)$page); }
        $desc = $q !== '' ? 'نتایج جست‌وجوی «' . $q . '» در مقالات درس باکس.' : ($cat !== '' ? 'مقالات دستهٔ «' . $cat . '» در درس باکس.' : self::DESC);
        $canonical = self::abs(url('/articles')) . ($cat !== '' || $page > 1 ? '?' . http_build_query(array_filter(['cat' => $cat, 'page' => $page > 1 ? $page : null], static fn($v): bool => $v !== null && $v !== '')) : '');
        $robots = $q !== '' ? 'noindex, follow' : '';

        $data = [
            'title' => $title, 'page_heading' => 'مقالات', 'page_js' => ['assets/js/articles.js'],
            'items' => $res['items'], 'total' => (int)$res['total'], 'page' => $page, 'pages' => $pages, 'per' => (int)$res['per'],
            'q' => $q, 'cat' => $cat, 'categories' => Article::categories(), 'guest' => $guest,
        ];
        $data['extra_css'] = self::head($title, $desc, $canonical, $robots, 'website', self::abs(url('/assets/img/icons/icon-512.png')), '');
        return Response::view('articles/index', $data, self::layout());
    }

    /** @param array<string, string> $p */
    public function show(Request $r, array $p): Response
    {
        $a = Article::findBySlug((string)($p['slug'] ?? ''));
        if ($a === null) {
            // پیش‌نویس، ناموجود یا زمان‌دارِ آینده: همان ۴۰۴ عمومی + noindex (هیچ نشانی از وجود مقاله داده نمی‌شود)
            return (new ErrorController())->notFound($r)->with('X-Robots-Tag', 'noindex');
        }
        $guest = !Auth::check();
        $title = (string)$a->title;
        $desc = $a->metaDescription();
        $canonical = self::abs($a->permalink());
        $cover = $a->coverUrl();
        $image = $cover !== '' ? self::abs($cover) : self::abs(url('/assets/img/icons/icon-512.png'));
        $publishedIso = $a->publishedIso();
        $data = [
            'title' => $title, 'page_heading' => $title, 'page_js' => ['assets/js/articles.js'],
            'a' => $a, 'author' => $a->author(), 'toc' => $a->toc(), 'related' => Article::related($a, 3), 'guest' => $guest,
        ];
        $data['extra_css'] = self::head($title, $desc, $canonical, '', 'article', $image, $publishedIso)
            . self::jsonLd($a, $canonical, $image, $publishedIso);
        return Response::view('articles/show', $data, self::layout());
    }

    /** چیدمان: کاربر → پوستهٔ برنامه (سایدبار/نوار پایین)؛ مهمان → چیدمان ساده (الگوی ErrorController) */
    private static function layout(): string { return Auth::check() ? 'layouts/app' : 'layouts/bare'; }

    /** آدرس مطلق اگر app.url تنظیم شده باشد (برای canonical/OG)؛ وگرنه نسبی */
    private static function abs(string $path): string { $base = rtrim((string)Config::get('app.url', ''), '/'); return $base !== '' ? $base . $path : $path; }

    /** متاهای SEO/Open Graph/Twitter — به‌عنوان extra_head به چیدمان (کلید پیشین extra_css در چیدمان‌ها) */
    private static function head(string $title, string $desc, string $canonical, string $robots, string $ogType, string $image, string $publishedIso): string
    {
        $h = '<meta name="description" content="' . e(mb_substr($desc, 0, 200)) . '">'
            . '<link rel="canonical" href="' . e($canonical) . '">';
        if ($robots !== '') { $h .= '<meta name="robots" content="' . e($robots) . '">'; }
        $h .= '<meta property="og:type" content="' . e($ogType) . '"><meta property="og:site_name" content="' . e(brand()) . '"><meta property="og:locale" content="fa_IR">'
            . '<meta property="og:title" content="' . e($title) . '"><meta property="og:description" content="' . e(mb_substr($desc, 0, 200)) . '">'
            . '<meta property="og:url" content="' . e($canonical) . '"><meta property="og:image" content="' . e($image) . '">';
        if ($ogType === 'article' && $publishedIso !== '') { $h .= '<meta property="article:published_time" content="' . e($publishedIso) . '">'; }
        $h .= '<meta name="twitter:card" content="' . ($image !== '' ? 'summary_large_image' : 'summary') . '"><meta name="twitter:title" content="' . e($title) . '"><meta name="twitter:description" content="' . e(mb_substr($desc, 0, 200)) . '">';
        if ($image !== '') { $h .= '<meta name="twitter:image" content="' . e($image) . '">'; }
        return $h;
    }

    /** دادهٔ ساختاریافتهٔ schema.org/Article (بلوک داده؛ اجرا نمی‌شود؛ برای موتورهای جست‌وجو) */
    private static function jsonLd(Article $a, string $canonical, string $image, string $publishedIso): string
    {
        $updated = (string)($a->updated_at ?? '');
        $ld = [
            '@context' => 'https://schema.org', '@type' => 'Article',
            'headline' => mb_substr((string)$a->title, 0, 110),
            'description' => $a->metaDescription(),
            'datePublished' => $publishedIso,
            'dateModified' => $updated !== '' ? gmdate('Y-m-d\TH:i:s\Z', (int)\App\Core\Jalali::explainUtc($updated)['ts']) : $publishedIso,
            'mainEntityOfUrl' => $canonical,
            'image' => [$image],
            'inLanguage' => 'fa-IR',
            'author' => ['@type' => 'Person', 'name' => $a->authorName() !== '' ? $a->authorName() : brand('fa')],
            'publisher' => ['@type' => 'Organization', 'name' => brand('fa'), 'url' => self::abs(url('/'))],
        ];
        if ((string)$a->category !== '') { $ld['articleSection'] = (string)$a->category; }
        if ($a->words() > 0) { $ld['wordCount'] = $a->words(); }
        // JSON_HEX_TAG/AMP: «<» هرگز در خروجی نمی‌آید → بلوک داده حتی با CSP سخت‌گیرانه هم امن است
        return '<script type="application/ld+json">' . (json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?: '{}') . '</script>';
    }
}
