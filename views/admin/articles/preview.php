<?php /** پیش‌نمایش مقاله (بدون JS: تب جدید؛ با JS همین قالب به‌صورت HTML در پنل فرم نشان داده می‌شود)
 * @var \App\Models\Article $article @var array<int, array{id: string, level: int, text: string}> $toc */
use App\Services\ArticleContent;
$a = $article; $showToc = ArticleContent::tocUsable($toc);
?>
<div class="page article-page admin-article-preview" data-page="articles" data-article="preview">
  <div class="art-preview-banner" role="note"><?= icon('eye') ?> پیش‌نمایش — هنوز ذخیره نشده؛ متن با همان فیلتر صفحهٔ عمومی پاک‌سازی شده است.</div>
  <article class="article-full<?= $showToc ? ' has-toc' : '' ?>">
    <header class="article-head">
      <h1 class="article-h1"><?= e((string)$a->title) ?></h1>
      <?php if (trim((string)$a->summary) !== ''): ?><p class="article-lead"><?= e((string)$a->summary) ?></p><?php endif; ?>
      <div class="article-byline"><span class="article-reading"><?= icon('clock') ?> زمان مطالعه: <?= e($a->readingLabel()) ?></span><?php if ((string)$a->category !== ''): ?><span class="chip chip-soft"><?= e((string)$a->category) ?></span><?php endif; ?></div>
    </header>
    <div class="article-layout<?= $showToc ? ' has-toc' : '' ?>">
      <?php if ($showToc): ?>
        <aside class="article-toc" aria-label="فهرست مطالب">
          <nav class="article-toc-nav">
            <strong class="article-toc-title"><?= icon('list') ?>فهرست مطالب</strong>
            <ol><?php foreach ($toc as $t): ?><li class="toc-lvl-<?= (int)$t['level'] ?>"><a href="#<?= e($t['id']) ?>"><?= e($t['text']) ?></a></li><?php endforeach; ?></ol>
          </nav>
        </aside>
      <?php endif; ?>
      <div class="article-body"><?= $a->html() ?></div>
    </div>
  </article>
</div>
