<?php
/**
 * کارت مقاله (مشترک: فهرست + مقالات مرتبط) — تصویر شاخص (یا جای‌نگهدار)، دسته، عنوان، خلاصه، نویسنده/تاریخ/زمان مطالعه
 * @var \App\Models\Article $a
 */
$cover = $a->coverUrl(); $cat = (string)$a->category; $author = $a->authorName();
?>
<article class="article-card">
  <a class="article-card-cover" href="<?= e($a->permalink()) ?>" tabindex="-1" aria-hidden="true">
    <?php if ($cover !== ''): ?>
      <img src="<?= e($cover) ?>" alt="" loading="lazy" decoding="async" width="640" height="400">
    <?php else: ?>
      <span class="article-cover-fallback"><?= icon($cat === '' ? 'file' : 'book') ?></span>
    <?php endif; ?>
    <?php if ($cat !== ''): ?><span class="chip article-cat"><?= icon('tag') ?><?= e($cat) ?></span><?php endif; ?>
  </a>
  <div class="article-card-body">
    <h3 class="article-card-title"><a href="<?= e($a->permalink()) ?>"><?= e((string)$a->title) ?></a></h3>
    <p class="article-card-summary"><?= e($a->excerpt(150)) ?></p>
    <div class="article-meta">
      <?php if ($author !== ''): ?><span class="article-meta-item"><?= icon('user') ?><span><?= e($author) ?></span></span><?php endif; ?>
      <time class="article-meta-item" datetime="<?= e($a->publishedIso()) ?>"><?= icon('calendar') ?><span><?= e($a->publishedJalali()) ?></span></time>
      <span class="article-meta-item"><?= icon('clock') ?><span><?= e($a->readingLabel()) ?></span></span>
    </div>
  </div>
</article>
