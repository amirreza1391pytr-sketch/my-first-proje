<?php
/**
 * مقاله — صفحهٔ جزئیات: عنوان/خلاصه/نویسنده/تاریخ/زمان مطالعه، تصویر شاخص، فهرست مطالب (اگر ≥۳ تیتر)،
 * محتوای کامل پاک‌سازی‌شده (ArticleContent: allowlist + lazy img + لنگر تیترها)، اشتراک‌گذاری، مقالات مرتبط
 * @var \App\Models\Article $a @var \App\Models\User|null $author @var array<int, array{id: string, level: int, text: string}> $toc
 * @var \App\Models\Article[] $related @var bool $guest
 */
use App\Core\View;
use App\Services\ArticleContent;

$cover = $a->coverUrl(); $cat = (string)$a->category; $authorName = $a->authorName();
$shareUrl = $a->permalink(); $shareTitle = (string)$a->title;
$showToc = ArticleContent::tocUsable($toc);
?>
<div class="page article-page" data-page="articles" data-article="<?= e((string)$a->slug) ?>">
  <?php if (!empty($guest)): ?><?= View::partial('articles/_guest_bar') ?><?php endif; ?>

  <nav class="article-crumbs" aria-label="مسیر صفحه">
    <a class="back-link" href="<?= e(url('/articles')) ?>"><?= icon('arrow-right') ?>همهٔ مقالات</a>
    <?php if ($cat !== ''): ?><span class="article-crumb-sep" aria-hidden="true">/</span><a class="chip chip-soft article-crumb-cat" href="<?= e(url('/articles') . '?' . http_build_query(['cat' => $cat])) ?>"><?= icon('tag') ?><?= e($cat) ?></a><?php endif; ?>
  </nav>

  <article class="article-full<?= $showToc ? ' has-toc' : '' ?>">
    <header class="article-head">
      <h1 class="article-h1"><?= e((string)$a->title) ?></h1>
      <?php if (trim((string)$a->summary) !== ''): ?><p class="article-lead"><?= e((string)$a->summary) ?></p><?php endif; ?>
      <div class="article-byline">
        <?php if ($author !== null): ?>
          <span class="article-author" title="نویسنده: <?= e($authorName) ?>">
            <?= avatar_html($author, 36) ?>
            <span class="article-author-text"><span class="article-author-name"><?= e($authorName !== '' ? $authorName : $author->displayName()) ?></span><small class="muted">نویسنده</small></span>
          </span>
        <?php elseif ($authorName !== ''): ?>
          <span class="article-author"><?= icon('user') ?><span class="article-author-name"><?= e($authorName) ?></span></span>
        <?php endif; ?>
        <time class="article-meta-item" datetime="<?= e($a->publishedIso()) ?>" title="تاریخ انتشار"><?= icon('calendar') ?><span><?= e($a->publishedJalali()) ?></span></time>
        <span class="article-meta-item" title="زمان تقریبی مطالعه"><?= icon('clock') ?><span><?= e($a->readingLabel()) ?> مطالعه</span></span>
        <button type="button" class="btn btn-ghost btn-sm article-share" data-share-url="<?= e($shareUrl) ?>" data-share-title="<?= e($shareTitle) ?>" aria-label="اشتراک‌گذاری مقاله"><?= icon('share') ?><span>اشتراک‌گذاری</span></button>
      </div>
      <?php if ($a->updatedJalali() !== ''): ?><p class="muted small article-updated">آخرین ویرایش: <?= e($a->updatedJalali()) ?></p><?php endif; ?>
    </header>

    <?php if ($cover !== ''): ?>
      <figure class="article-cover">
        <img src="<?= e($cover) ?>" alt="" width="1200" height="630" fetchpriority="high" decoding="async">
      </figure>
    <?php endif; ?>

    <div class="article-layout<?= $showToc ? ' has-toc' : '' ?>">
      <?php if ($showToc): ?>
        <aside class="article-toc" aria-label="فهرست مطالب">
          <nav class="article-toc-nav" data-toc>
            <strong class="article-toc-title"><?= icon('list') ?>فهرست مطالب</strong>
            <ol>
              <?php foreach ($toc as $t): ?><li class="toc-lvl-<?= (int)$t['level'] ?>"><a href="#<?= e($t['id']) ?>" data-toc-link="<?= e($t['id']) ?>"><?= e($t['text']) ?></a></li><?php endforeach; ?>
            </ol>
          </nav>
        </aside>
      <?php endif; ?>
      <div class="article-body">
        <?= $a->html() /* پاک‌سازی‌شده در ArticleContent (allowlist) */ ?>
      </div>
    </div>

    <footer class="article-foot">
      <div class="article-foot-row">
        <span class="muted small">این مقاله برای تو مفید بود؟ لینکش را برای دوستانت بفرست.</span>
        <div class="article-foot-actions">
          <button type="button" class="btn btn-ghost btn-sm" data-copy-url="<?= e($shareUrl) ?>" data-copy-label="کپی لینک"><?= icon('link') ?><span>کپی لینک</span></button>
          <a class="btn btn-ghost btn-sm" href="<?= e(url('/articles')) ?>"><?= icon('file') ?>مقالات بیشتر</a>
        </div>
      </div>
      <?php if (!empty($guest)): ?>
        <div class="article-cta">
          <div class="article-cta-text"><strong>درس باکس</strong><span class="muted">برنامه‌ریزی درسی، تقویم، اتاق‌های مطالعه و ابزارهای تمرکز — همه در یک‌جا.</span></div>
          <a class="btn btn-primary" href="<?= e(url('/register')) ?>">ساخت حساب رایگان</a>
        </div>
      <?php endif; ?>
    </footer>
  </article>

  <?php if ($related !== []): ?>
    <section class="article-related" aria-labelledby="relatedTitle">
      <div class="section-head"><h2 id="relatedTitle" class="article-related-title">مقالات مرتبط</h2><a class="link-btn" href="<?= e(url('/articles')) ?>">همهٔ مقالات <?= icon('arrow-left') ?></a></div>
      <div class="articles-grid articles-grid-related">
        <?php foreach ($related as $rel): ?><?= View::partial('articles/_card', ['a' => $rel]) ?><?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</div>
