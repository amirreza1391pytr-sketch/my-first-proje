<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Article;
use App\Services\ArticleContent;
use App\Services\ArticleImage;

/**
 * DarsBox — مدیریت مقالات (مرحلهٔ ۵؛ فقط role=admin — در مسیرها با میان‌افزار admin).
 * ------------------------------------------------------------------------------------------
 * صفحات:  فهرست (جست‌وجو/فیلتر وضعیت/دسته/صفحه‌بندی) · فرم افزودن · فرم ویرایش · پیش‌نمایش
 * عملیات (همه POST + CSRF؛ بدون JS هم کار می‌کنند: فلش + ریدایرکت؛ با fetch → JSON ساخت‌یافته):
 *   ذخیره/ایجاد · ویرایش · حذف · انتشار / لغو انتشار · آپلود تصویر داخل متن · پاک‌سازی تصاویر بی‌استفاده
 * امنیت: ورودی متنی با clean_text و سقف طول؛ متن مقاله فقط از فیلتر allowlist مقاله (ArticleContent) عبور می‌کند؛
 * آپلود با ArticleImage (MIME واقعی، حجم، نام تصادفی، بدون نام فایل کاربر)؛ هیچ خطای داخلی به کاربر نشان داده نمی‌شود.
 */
final class AdminArticleController extends Controller
{
    public const PER_PAGE = 15;
    private const LIST_URL = '/admin/articles';

    /* ------------------------------------------------------------ صفحات */

    /** فهرست مقالات (همهٔ وضعیت‌ها) */
    public function index(Request $r): Response
    {
        $q = mb_substr(trim($r->string('q')), 0, 80);
        $status = in_array($r->string('status'), [Article::STATUS_DRAFT, Article::STATUS_PUBLISHED], true) ? $r->string('status') : '';
        $cat = mb_substr(trim($r->string('cat')), 0, 60);
        $page = max(1, $r->int('page', 1));
        $list = Article::adminList(['q' => $q, 'status' => $status, 'cat' => $cat, 'page' => $page, 'per' => self::PER_PAGE]);
        $listUrl = static function (array $over = []) use ($q, $status, $cat, $page): string {
            $p = array_filter(array_merge(['q' => $q, 'status' => $status, 'cat' => $cat, 'page' => $page], $over), static fn($v): bool => $v !== '' && $v !== 0);
            if (($p['page'] ?? 1) === 1) { unset($p['page']); }
            return url(self::LIST_URL . ($p === [] ? '' : '?' . http_build_query($p)));
        };
        return Response::view('admin/articles/index', [
            'title' => 'مدیریت مقالات', 'page_js' => ['assets/js/admin-articles.js'], 'section' => 'articles',
            'items' => $list['items'], 'total' => $list['total'], 'page' => $list['page'], 'pages' => $list['pages'], 'per' => $list['per'],
            'q' => $q, 'status' => $status, 'cat' => $cat, 'categories' => Article::allCategories(),
            'counts' => ['all' => Article::count(), 'published' => Article::countByStatus(Article::STATUS_PUBLISHED), 'draft' => Article::countByStatus(Article::STATUS_DRAFT), 'open_tickets' => $this->openTickets()],
            'listUrl' => $listUrl, 'images_dir_ok' => ArticleImage::dir() !== null,
        ]);
    }

    /** فرم مقالهٔ جدید (بعد از خطای اعتبارسنجی بدون JS: ورودی‌های قدیمی و خطاها از نشست) */
    public function create(Request $r): Response
    {
        return $this->formResponse(null, 'مقالهٔ جدید');
    }

    /** فرم ویرایش */
    public function edit(Request $r, array $p): Response
    {
        $a = Article::find((string)($p['id'] ?? ''));
        if ($a === null) { return (new ErrorController())->notFound($r); }
        return $this->formResponse($a, 'ویرایش مقاله');
    }

    private function formResponse(?Article $a, string $title): Response
    {
        $old = Session::oldInput();
        Session::clearOld();
        return Response::view('admin/articles/form', $this->formData($a, $old, $this->takeErrors()) + ['title' => $title]);
    }

    /* ------------------------------------------------------------ عملیات */

    /** ذخیرهٔ مقالهٔ جدید (پیش‌نویس یا انتشار) */
    public function store(Request $r): Response
    {
        $back = url(self::LIST_URL . '/new');
        $v = $this->validate($r, null);
        if ($v['errors'] !== []) { return $this->failForm($r, $v['errors'], $back); }
        $d = $v['data'];
        if ($v['cover'] !== null) { $d['cover_path'] = $v['cover']; }
        $a = Article::create($d);
        return $this->done($r, $d['status'] === Article::STATUS_PUBLISHED ? 'مقاله منتشر شد.' : 'پیش‌نویس ذخیره شد.', self::LIST_URL . '/' . $a->id() . '/edit');
    }

    /** ویرایش مقاله */
    public function update(Request $r, array $p): Response
    {
        $a = Article::find((string)($p['id'] ?? ''));
        if ($a === null) { return $this->fail($r, 'مقاله پیدا نشد.', self::LIST_URL); }
        $back = url(self::LIST_URL . '/' . $a->id() . '/edit');
        $v = $this->validate($r, $a);
        if ($v['errors'] !== []) { return $this->failForm($r, $v['errors'], $back); }
        $d = $v['data'];
        $oldCover = (string)($a->cover_path ?? '');
        $oldImages = $a->bodyImagePaths();
        if ($v['cover'] !== null) { $d['cover_path'] = $v['cover']; }
        elseif ($r->bool('remove_cover')) { $d['cover_path'] = ''; }
        $a->updateArticle($d);
        // تصاویر جایگزین‌شده/حذف‌شده را پاک کن — فقط اگر مقالهٔ دیگری آن‌ها را استفاده نکرده باشد
        $newCover = (string)($a->cover_path ?? '');
        if ($oldCover !== '' && $oldCover !== $newCover) { $this->dropImage($oldCover, $a->id()); }
        $keep = array_merge($a->bodyImagePaths(), $newCover !== '' ? [$newCover] : []);
        foreach (array_diff($oldImages, $keep) as $rel) { $this->dropImage($rel, $a->id()); }
        $msg = (string)($d['status'] ?? '') === Article::STATUS_PUBLISHED ? 'تغییرات ذخیره و مقاله منتشر شد.' : 'تغییرات ذخیره شد (پیش‌نویس).';
        return $this->done($r, $msg, self::LIST_URL . '/' . $a->id() . '/edit', ['id' => $a->id(), 'slug' => (string)$a->slug, 'status' => (string)$a->status]);
    }

    /** حذف مقاله (همراه با تصاویر اختصاصی آن) */
    public function delete(Request $r, array $p): Response
    {
        $a = Article::find((string)($p['id'] ?? ''));
        if ($a === null) { return $this->fail($r, 'مقاله پیدا نشد.', self::LIST_URL); }
        $back = $this->back($r, self::LIST_URL);
        $cover = trim((string)($a->cover_path ?? ''));
        $images = $a->bodyImagePaths();
        $title = (string)$a->title;
        $a->delete();
        if ($cover !== '') { $this->dropImage($cover, ''); }
        foreach ($images as $rel) { $this->dropImage($rel, ''); }
        return $this->done($r, 'مقالهٔ «' . $title . '» حذف شد.', $back, ['id' => $p['id'] ?? '']);
    }

    public function publish(Request $r, array $p): Response
    {
        return $this->setStatus($r, $p, Article::STATUS_PUBLISHED);
    }

    public function unpublish(Request $r, array $p): Response
    {
        return $this->setStatus($r, $p, Article::STATUS_DRAFT);
    }

    private function setStatus(Request $r, array $p, string $status): Response
    {
        $a = Article::find((string)($p['id'] ?? ''));
        if ($a === null) { return $this->fail($r, 'مقاله پیدا نشد.', self::LIST_URL); }
        if ((string)$a->status === $status) { return $this->done($r, $status === Article::STATUS_PUBLISHED ? 'مقاله از قبل منتشرشده است.' : 'مقاله از قبل پیش‌نویس است.', $this->back($r, self::LIST_URL)); }
        $a->updateArticle(['status' => $status]);
        return $this->done($r, $status === Article::STATUS_PUBLISHED ? 'مقاله منتشر شد.' : 'انتشار مقاله لغو شد (پیش‌نویس).', $this->back($r, self::LIST_URL), ['status' => $status]);
    }

    /** آپلود تصویر برای درج در متن (fetch → JSON با آدرس تصویر؛ بدون JS → فلش با آدرس) */
    public function uploadImage(Request $r): Response
    {
        $back = $this->back($r, self::LIST_URL);
        $res = ArticleImage::store($r->files['image'] ?? null, 'img');
        if (!$res['ok']) { return $this->fail($r, (string)$res['error'], $back); }
        return $this->done($r, 'تصویر آپلود شد: ' . (string)$res['url'], $back, ['url' => $res['url'], 'path' => $res['path']]);
    }

    /** پیش‌نمایش: fetch → JSON (HTML پاک‌سازی‌شده + زمان مطالعه)؛ بدون JS → صفحهٔ کامل پیش‌نمایش */
    public function preview(Request $r): Response
    {
        $title = clean_text($r->string('title'), 200);
        $body = trim((string)($r->post['body'] ?? ''));
        $proc = ArticleContent::process($body);
        $a = new Article(['title' => $title !== '' ? $title : 'بدون عنوان', 'body_html' => $proc['html'], 'category' => clean_text($r->string('category'), 60),
            'summary' => clean_text($r->string('summary'), 500), 'status' => 'draft', 'created_at' => Database::now(), 'reading_minutes' => ArticleContent::readingMinutes($proc['words'])]);
        if ($r->wantsJson()) {
            return Response::json(['ok' => true, 'html' => $proc['html'], 'words' => $proc['words'], 'reading_minutes' => $a->readingMinutes(), 'toc' => $proc['toc'], 'message' => 'پیش‌نمایش به‌روز شد.']);
        }
        return Response::view('admin/articles/preview', ['title' => 'پیش‌نمایش مقاله', 'article' => $a, 'toc' => $proc['toc']], 'layouts/bare');
    }

    /** حذف تصاویر بی‌استفاده از uploads/articles (فایل‌هایی که هیچ مقاله‌ای ارجاع نداده) */
    public function cleanupImages(Request $r): Response
    {
        $n = ArticleImage::deleteOrphans();
        return $this->done($r, $n === 0 ? 'تصویر بی‌استفاده‌ای پیدا نشد.' : fa((string)$n) . ' تصویر بی‌استفاده حذف شد.', $this->back($r, self::LIST_URL), ['removed' => $n]);
    }

    /* ------------------------------------------------------------ کمکی‌ها */

    /**
     * اعتبارسنجی مشترک ایجاد/ویرایش. @return array{data: array<string, mixed>, errors: array<string, string>, cover: ?string}
     */
    private function validate(Request $r, ?Article $a): array
    {
        $errors = [];
        $title = clean_text($r->string('title'), 200);
        $bodyRaw = trim((string)($r->post['body'] ?? ''));
        $action = (string)($r->post['action'] ?? '');
        $status = (string)($r->post['status'] ?? '');
        if ($action === 'publish') { $status = Article::STATUS_PUBLISHED; }
        elseif ($action === 'draft') { $status = Article::STATUS_DRAFT; }
        if (!in_array($status, [Article::STATUS_DRAFT, Article::STATUS_PUBLISHED], true)) { $status = Article::STATUS_DRAFT; }
        if (mb_strlen($title) < 3) { $errors['title'] = 'عنوان مقاله را بنویس (حداقل ۳ نویسه).'; }
        $slug = strtolower(trim((string)($r->post['slug'] ?? '')));
        if ($slug !== '' && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) { $errors['slug'] = 'اسلاگ فقط حروف کوچک انگلیسی، عدد و خط تیره (بدون فاصله).'; }
        if (mb_strlen($slug) > 140) { $errors['slug'] = 'اسلاگ خیلی طولانی است.'; }
        if ($bodyRaw === '' && $status === Article::STATUS_PUBLISHED) { $errors['body'] = 'برای انتشار، متن مقاله را بنویس.'; }
        $summary = clean_text($r->string('summary'), 500);
        $seo = Article::seoValue($r->string('seo_description'));
        $category = clean_text($r->string('category'), 60);
        $authorId = (string)($r->post['author_id'] ?? '');
        if ($authorId !== '') {
            if (Database::val('SELECT id FROM {t:users} WHERE id = ?', [$authorId]) === null) { $errors['author_id'] = 'نویسندهٔ انتخاب‌شده معتبر نیست.'; $authorId = ''; }
        }
        // تصویر شاخص (اختیاری)
        $cover = null;
        if (!empty($r->files['cover']) && (int)($r->files['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $res = ArticleImage::store($r->files['cover'], 'art');
            if (!$res['ok']) { $errors['cover'] = (string)$res['error']; } else { $cover = (string)$res['path']; }
        }
        $data = [
            'title' => $title, 'slug' => $slug, 'summary' => $summary, 'category' => $category, 'author_id' => $authorId,
            'status' => $status, 'body_html' => ArticleContent::process($bodyRaw)['html'], 'seo_description' => $seo,
        ];
        if ($a !== null && $bodyRaw === '') { unset($data['body_html']); }   // در ویرایش، متن خالی = دست‌نخورده (نه پاک‌کردن)
        return ['data' => $data, 'errors' => $errors, 'cover' => $cover];
    }

    /** حذف امن یک تصویر: فقط مدیریت‌شده و بدون ارجاع در مقالهٔ دیگر */
    private function dropImage(string $rel, string $exceptId): void
    {
        $m = ArticleImage::managedPath($rel !== '' && strpos($rel, 'uploads/') === false ? '/uploads/' . ltrim($rel, '/') : $rel);
        if ($m === null || ArticleImage::usedElsewhere($m, $exceptId)) { return; }
        ArticleImage::delete($m);
    }

    /** خطای فرم: با fetch → JSON خطاها (۴۲۲)؛ بدون JS → فلش + ورودی قدیمی + بازگشت به فرم */
    private function failForm(Request $r, array $errors, string $back): Response
    {
        $first = (string)reset($errors);
        $msg = count($errors) === 1 ? $first : 'لطفاً خطاهای فرم را برطرف کن.';
        if ($r->wantsJson()) { return $this->fail($r, $msg, $back, ['errors' => $errors]); }
        Session::flashInput($r->post);
        Session::set('_article_errors', $errors);
        return $this->fail($r, $msg, $back);
    }

    private function takeErrors(): array
    {
        $e = Session::get('_article_errors', []);
        if (is_array($e) && $e !== []) { Session::forget('_article_errors'); return $e; }
        return [];
    }

    private function openTickets(): int { return (int)Database::val("SELECT COUNT(*) FROM {t:support_tickets} WHERE status = 'open'"); }

    /** دادهٔ مشترک فرم (جدید/ویرایش) */
    private function formData(?Article $a, array $old, array $errors): array
    {
        $pick = static function (string $k, string $default = '') use ($a, $old, $errors) {
            if ($errors !== [] && array_key_exists($k, $old)) { return (string)$old[$k]; }
            return $a === null ? $default : (string)($a->{$k} ?? $default);
        };
        $users = Database::all('SELECT id, name, username FROM {t:users} ORDER BY name ASC LIMIT 500');
        return [
            'page_js' => ['assets/js/admin-articles.js'], 'section' => 'articles', 'article' => $a, 'is_new' => $a === null,
            'counts' => ['open_tickets' => $this->openTickets()],
            'v' => [
                'title' => $pick('title'), 'slug' => $pick('slug'), 'summary' => $pick('summary'), 'body' => $pick('body_html'),
                'category' => $pick('category'), 'author_id' => $pick('author_id'), 'seo_description' => $a === null ? (string)($old['seo_description'] ?? '') : ($errors !== [] && array_key_exists('seo_description', $old) ? (string)$old['seo_description'] : $a->seoDescription()),
                'status' => $pick('status', Article::STATUS_DRAFT),
            ],
            'errors' => $errors, 'users' => $users, 'categories' => Article::allCategories(), 'has_seo_column' => Article::hasColumn('seo_description'),
            'max_mb' => intdiv(ArticleImage::maxBytes(), 1024 * 1024), 'images_dir_ok' => ArticleImage::dir() !== null,
            'publicUrl' => $a !== null && $a->isPublished() ? $a->permalink() : '',
        ];
    }
}
