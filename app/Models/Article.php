<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use App\Core\Jalali;
use App\Services\ArticleContent;

/**
 * DarsBox — مقالهٔ آموزشی (sn_articles). فقط بخش عمومی/خواندن در این مرحله؛ نوشتن از طریق پنل مدیریت (مرحلهٔ بعد)
 * با همان Article::create() انجام می‌شود (اسلاگ یکتا، زمان مطالعه، زمان‌ها و وضعیت را خودش کامل می‌کند).
 * همهٔ کوئری‌ها Prepared؛ فهرست‌ها همیشه صفحه‌بندی‌شده (هرگز همهٔ مقالات در یک درخواست).
 */
final class Article extends Model
{
    protected static string $table = 'articles';

    public const PER_PAGE = 6;
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_DRAFT = 'draft';

    /** @var array{html: string, toc: array<int, array{id: string, level: int, text: string}>, words: int}|null  پردازش محتوای هر ردیف یک بار در هر درخواست */
    private $processed = null;

    /**
     * مقالات منتشرشده با فیلتر/جست‌وجو/صفحه‌بندی.
     * @param array{q?: string, cat?: string, page?: int, per?: int} $f
     * @return array{items: array<int, self>, total: int, page: int, pages: int, per: int}
     */
    public static function published(array $f = []): array
    {
        $q = mb_substr(trim((string)($f['q'] ?? '')), 0, 80);
        $cat = mb_substr(trim((string)($f['cat'] ?? '')), 0, 60);
        $per = max(1, min(24, (int)($f['per'] ?? self::PER_PAGE)));
        $where = ['a.status = ?']; $args = [self::STATUS_PUBLISHED];
        $where[] = '(a.published_at IS NULL OR a.published_at <= ?)'; $args[] = Database::now();
        if ($q !== '') {
            $like = '%' . self::escapeLike($q) . '%';
            // نویسهٔ escape مشترک MySQL/SQLite: «!» (بک‌اسلش در SQLite دو نویسه و در MySQL رشتهٔ نابسته است)
            $where[] = "(a.title LIKE ? ESCAPE '!' OR a.summary LIKE ? ESCAPE '!' OR a.body_html LIKE ? ESCAPE '!')";
            array_push($args, $like, $like, $like);
        }
        if ($cat !== '') { $where[] = 'a.category = ?'; $args[] = $cat; }
        $w = implode(' AND ', $where);
        $total = (int)Database::val('SELECT COUNT(*) FROM {t:articles} a WHERE ' . $w, $args);
        $pages = max(1, (int)ceil($total / $per));
        $page = min($pages, max(1, (int)($f['page'] ?? 1)));
        $offset = ($page - 1) * $per;
        // LIMIT/OFFSET فقط از int سخت‌گیرانه (بدون ورودی کاربر خام)
        $rows = Database::all('SELECT a.*, u.name AS author_name FROM {t:articles} a LEFT JOIN {t:users} u ON u.id = a.author_id WHERE ' . $w
            . ' ORDER BY a.published_at DESC, a.created_at DESC LIMIT ' . $per . ' OFFSET ' . $offset, $args);
        return ['items' => array_map(static function (array $row): self { return new self($row); }, $rows), 'total' => $total, 'page' => $page, 'pages' => $pages, 'per' => $per];
    }

    /** مقالهٔ منتشرشده با اسلاگ (پیش‌نویس و زمان‌دارِ آینده → null؛ یعنی ۴۰۴ و ایندکس‌شدنی نیست) */
    public static function findBySlug(string $slug, bool $includeDrafts = false): ?self
    {
        $slug = mb_substr(trim($slug), 0, 140);
        if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) { return null; }
        $sql = 'SELECT a.*, u.name AS author_name FROM {t:articles} a LEFT JOIN {t:users} u ON u.id = a.author_id WHERE a.slug = ?';
        $args = [$slug];
        if (!$includeDrafts) { $sql .= ' AND a.status = ? AND (a.published_at IS NULL OR a.published_at <= ?)'; $args[] = self::STATUS_PUBLISHED; $args[] = Database::now(); }
        $row = Database::one($sql . ' LIMIT 1', $args);
        return $row === null ? null : new self($row);
    }

    /** دسته‌های مقالات منتشرشده با تعداد (برای فیلتر) @return array<int, array{name: string, count: int}> */
    public static function categories(): array
    {
        $rows = Database::all("SELECT a.category AS name, COUNT(*) AS cnt FROM {t:articles} a WHERE a.status = ? AND a.category <> '' AND (a.published_at IS NULL OR a.published_at <= ?) GROUP BY a.category ORDER BY cnt DESC, a.category ASC LIMIT 24", [self::STATUS_PUBLISHED, Database::now()]);
        return array_map(static fn(array $r): array => ['name' => (string)$r['name'], 'count' => (int)$r['cnt']], $rows);
    }

    /** مقالات مرتبط: اول همان دسته، بعد بقیه؛ بدون خود مقاله @return array<int, self> */
    public static function related(self $a, int $limit = 3): array
    {
        $limit = max(1, min(6, $limit));
        $now = Database::now();
        $rows = Database::all('SELECT a.*, u.name AS author_name FROM {t:articles} a LEFT JOIN {t:users} u ON u.id = a.author_id'
            . ' WHERE a.status = ? AND (a.published_at IS NULL OR a.published_at <= ?) AND a.id <> ?'
            . ' ORDER BY CASE WHEN (a.category <> \'\' AND a.category = ?) THEN 0 ELSE 1 END, a.published_at DESC LIMIT ' . $limit,
            [self::STATUS_PUBLISHED, $now, $a->id(), (string)$a->category]);
        return array_map(static function (array $row): self { return new self($row); }, $rows);
    }

    /**
     * ساخت مقاله (پنل مدیریت/ابزار): اسلاگ یکتا، زمان مطالعه از متن، زمان‌ها و وضعیت را کامل می‌کند.
     * @param array<string, mixed> $data  title, body_html, summary?, category?, cover_path?, author_id?, slug?, status?, published_at?
     */
    public static function create(array $data): self
    {
        $now = Database::now();
        $title = mb_substr(trim((string)($data['title'] ?? '')), 0, 200);
        $body = trim((string)($data['body_html'] ?? ''));
        $status = ($data['status'] ?? self::STATUS_DRAFT) === self::STATUS_PUBLISHED ? self::STATUS_PUBLISHED : self::STATUS_DRAFT;
        $words = ArticleContent::words($body);
        $row = [
            'id' => (string)($data['id'] ?? new_id('a')),
            'slug' => self::uniqueSlug((string)($data['slug'] ?? ''), $title),
            'title' => $title,
            'summary' => mb_substr(trim((string)($data['summary'] ?? '')), 0, 500),
            'body_html' => $body,
            'cover_path' => mb_substr(trim((string)($data['cover_path'] ?? '')), 0, 255),
            'category' => mb_substr(trim((string)($data['category'] ?? '')), 0, 60),
            'author_id' => (string)($data['author_id'] ?? '') !== '' ? mb_substr((string)$data['author_id'], 0, 32) : null,
            'status' => $status,
            'reading_minutes' => (int)($data['reading_minutes'] ?? 0) > 0 ? (int)$data['reading_minutes'] : ArticleContent::readingMinutes($words),
            'published_at' => $status === self::STATUS_PUBLISHED ? (string)($data['published_at'] ?? $now) : null,
            'created_at' => $now,
            'updated_at' => null,
        ];
        Database::insert('articles', $row);
        return new self($row);
    }

    /** اسلاگ یکتا: اسلاگ داده‌شده (نرمال‌شده) وگرنه «article-<تاریخ>-<بخشی از id>»؛ در تکرار -2، -3، … */
    public static function uniqueSlug(string $slug, string $title = ''): string
    {
        $slug = strtolower(trim($slug));
        $slug = (string)preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        if ($slug === '') { $slug = 'article-' . gmdate('Ymd') . '-' . substr(bin2hex(random_bytes(3)), 0, 6); }
        $slug = mb_substr($slug, 0, 140);
        $base = $slug; $i = 2;
        while (self::count('slug = ?', [$slug]) > 0) {
            $suffix = '-' . $i++; $slug = mb_substr($base, 0, 140 - strlen($suffix)) . $suffix;
        }
        return $slug;
    }

    /* ------------------------------------------------------------ نمایش */

    public function permalink(): string { return url('/articles/' . (string)$this->slug); }

    /** آدرس تصویر شاخص ('' = ندارد) — مسیر نسبی (uploads/… یا /assets/…) یا آدرس کامل http(s) */
    public function coverUrl(): string
    {
        $p = trim((string)($this->attrs['cover_path'] ?? ''));
        if ($p === '') { return ''; }
        if (preg_match('#^https?://#i', $p) === 1) { return $p; }
        return url('/' . ltrim($p, '/'));
    }

    public function hasCover(): bool { return $this->coverUrl() !== ''; }

    public function authorName(): string { return trim((string)($this->attrs['author_name'] ?? '')); }
    public function author(): ?User { $id = (string)($this->attrs['author_id'] ?? ''); return $id === '' ? null : User::find($id); }

    /** «۱۱ آذر ۱۴۰۵» به وقت تهران از published_at (UTC دیتابیس) */
    public function publishedJalali(): string
    {
        $ex = Jalali::explainUtc($this->attrs['published_at'] ?? null);
        return fa(Jalali::formatLong($ex['date']));
    }

    /** <time datetime> معتبر (ISO ۸۶۰۱ UTC) */
    public function publishedIso(): string { $ex = Jalali::explainUtc($this->attrs['published_at'] ?? null); return gmdate('Y-m-d\TH:i:s\Z', (int)$ex['ts']); }

    public function updatedJalali(): string
    {
        $u = $this->attrs['updated_at'] ?? null;
        return $u === null || $u === '' ? '' : fa(Jalali::formatLong(Jalali::explainUtc((string)$u)['date']));
    }

    /** «۷ دقیقه» / «۱ دقیقه» */
    public function readingLabel(): string { return fa((string)max(1, (int)$this->attrs['reading_minutes'])) . ' دقیقه'; }

    public function readingMinutes(): int { return max(1, (int)($this->attrs['reading_minutes'] ?? 1)); }

    /** خلاصه برای کارت/متا: summary؛ اگر خالی، از متن */
    public function excerpt(int $max = 160): string
    {
        $s = trim((string)($this->attrs['summary'] ?? ''));
        return $s !== '' ? $s : ArticleContent::excerpt((string)$this->attrs['body_html'], $max);
    }

    /** توضیحات متا (≈۱۵۵ نویسه) */
    public function metaDescription(): string
    {
        $d = $this->excerpt(155);
        return mb_substr($d, 0, 155);
    }

    /** محتوای پاک‌سازی‌شدهٔ آمادهٔ چاپ (یک بار به ازای هر ردیف) */
    public function html(): string { return $this->processed()['html']; }
    /** @return array<int, array{id: string, level: int, text: string}> */
    public function toc(): array { return $this->processed()['toc']; }
    public function words(): int { return $this->processed()['words']; }

    /** @return array{html: string, toc: array<int, array{id: string, level: int, text: string}>, words: int} */
    private function processed(): array
    {
        if ($this->processed === null) { $this->processed = ArticleContent::process((string)($this->attrs['body_html'] ?? '')); }
        return $this->processed;
    }

    /** escape کاراکترهای LIKE با «!» (همان نویسهٔ ESCAPE در کوئری) */
    public static function escapeLike(string $s): string { return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s); }
}
