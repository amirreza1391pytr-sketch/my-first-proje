<?php
/**
 * مقالات — فهرست منتشرشده‌ها: جست‌وجو + فیلتر دسته + کارت‌ها + صفحه‌بندی + وضعیت خالی
 * داده‌ها از ArticleController::index (Article::published — صفحه‌بندی‌شده، Prepared). nav_active_key → /articles
 * @var \App\Models\Article[] $items @var int $total @var int $page @var int $pages @var int $per
 * @var string $q @var string $cat @var array<int, array{name: string, count: int}> $categories @var bool $guest
 */
use App\Core\View;

/** لینک فهرست با حفظ فیلترها (q/cat) و صفحهٔ دلخواه؛ مقادیر خالی حذف می‌شوند */
$listUrl = static function (array $over = []) use ($q, $cat, $page): string {
    $p = ['q' => (string)($over['q'] ?? $q), 'cat' => (string)($over['cat'] ?? $cat), 'page' => (int)($over['page'] ?? $page)];
    $p = array_filter($p, static fn($v): bool => $v !== '' && $v !== 1);   // مقدار خالی و page=1 در URL نمی‌آیند (canonical تمیز)
    $qs = http_build_query($p);
    return url('/articles') . ($qs !== '' ? '?' . $qs : '');
};
$filtered = $q !== '' || $cat !== '';
?>
<div class="page articles-page" data-page="articles" data-articles="list">
  <?php if (!empty($guest)): ?><?= View::partial('articles/_guest_bar') ?><?php endif; ?>

  <header class="articles-head">
    <div class="articles-head-text">
      <span class="eyebrow"><?= icon('file') ?> مقالات درس باکس</span>
      <h1 class="articles-h1"><?= $q !== '' ? 'نتایج جست‌وجو' : 'مقالات آموزشی' ?></h1>
      <p class="muted articles-sub"><?= $q !== '' ? 'چیزی که دنبال «' . e($q) . '» پیدا کردیم — اگر نبود، عبارت کوتاه‌تر را امتحان کن.' : 'برنامه‌ریزی درسی، تکنیک‌های مطالعه، مدیریت زمان و آمادگی کنکور — کوتاه، کاربردی و هماهنگ با ابزارهای همین‌جا.' ?></p>
    </div>
    <form class="articles-search" action="<?= e(url('/articles')) ?>" method="get" role="search" aria-label="جست‌وجوی مقالات">
      <?= icon('search') ?>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="جست‌وجو در عنوان و متن مقالات…" aria-label="جست‌وجوی مقالات" maxlength="80" autocomplete="off">
      <?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?>
      <?php if ($q !== ''): ?><a class="articles-search-clear" href="<?= e($listUrl(['q' => '', 'page' => 1])) ?>" aria-label="پاک‌کردن جست‌وجو" title="پاک‌کردن"><?= icon('x') ?></a><?php endif; ?>
      <button type="submit" class="btn btn-primary btn-sm articles-search-btn">جست‌وجو</button>
    </form>
  </header>

  <?php if ($categories !== []): ?>
    <nav class="articles-cats" aria-label="دسته‌بندی مقالات">
      <a class="chip-btn<?= $cat === '' ? ' is-active' : '' ?>" href="<?= e($listUrl(['cat' => '', 'page' => 1])) ?>"<?= $cat === '' ? ' aria-current="true"' : '' ?>>همه</a>
      <?php foreach ($categories as $c): $on = $cat === $c['name']; ?>
        <a class="chip-btn<?= $on ? ' is-active' : '' ?>" href="<?= e($listUrl(['cat' => $c['name'], 'page' => 1])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><?= e($c['name']) ?><span class="chip-count"><?= e(fa((string)$c['count'])) ?></span></a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>

  <?php if ($filtered && $total > 0): ?><p class="muted small articles-result" role="status"><?= e(fa((string)$total)) ?> مقاله پیدا شد<?php if ($cat !== ''): ?> در «<?= e($cat) ?>»<?php endif; ?></p><?php endif; ?>

  <?php if ($items === []): ?>
    <div class="empty-state articles-empty">
      <div class="empty-icon"><?= icon($q !== '' ? 'search' : 'file') ?></div>
      <?php if ($q !== ''): ?>
        <h3>مقاله‌ای برای «<?= e($q) ?>» پیدا نشد</h3>
        <p>عبارت دیگری را امتحان کن یا بین همهٔ دسته‌ها بگرد.</p>
        <a class="btn btn-primary" href="<?= e(url('/articles')) ?>">همهٔ مقالات</a>
      <?php elseif ($cat !== ''): ?>
        <h3>هنوز مقاله‌ای در «<?= e($cat) ?>» منتشر نشده</h3>
        <p>به‌زودی اولین مقالهٔ این دسته را این‌جا می‌بینیم.</p>
        <a class="btn btn-primary" href="<?= e(url('/articles')) ?>">همهٔ مقالات</a>
      <?php else: ?>
        <h3>هنوز مقاله‌ای منتشر نشده</h3>
        <p>اولین مقاله‌های آموزشی درس باکس به‌زودی این‌جا منتشر می‌شوند.</p>
        <a class="btn btn-ghost" href="<?= e(url('/dashboard')) ?>"><?= icon('home') ?> بازگشت به خانه</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="articles-grid">
      <?php foreach ($items as $a): ?><?= View::partial('articles/_card', ['a' => $a]) ?><?php endforeach; ?>
    </div>

    <?php if ($pages > 1): $win = 1; $nums = array_unique(array_merge([1, $pages], range(max(1, $page - $win), min($pages, $page + $win)))); sort($nums); ?>
      <nav class="pager" aria-label="صفحه‌بندی مقالات">
        <?php if ($page > 1): ?><a class="pager-link pager-prev" href="<?= e($listUrl(['page' => $page - 1])) ?>" rel="prev"><?= icon('chevron-right') ?><span>قبلی</span></a><?php else: ?><span class="pager-link is-disabled" aria-hidden="true"><?= icon('chevron-right') ?></span><?php endif; ?>
        <ul class="pager-nums">
          <?php $prev = 0; foreach ($nums as $n): if ($n - $prev > 1): ?><li class="pager-gap" aria-hidden="true">…</li><?php endif; $prev = $n; ?>
            <li><?php if ($n === $page): ?><span class="pager-num is-active" aria-current="page"><?= e(fa((string)$n)) ?></span><?php else: ?><a class="pager-num" href="<?= e($listUrl(['page' => $n])) ?>"><?= e(fa((string)$n)) ?></a><?php endif; ?></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($page < $pages): ?><a class="pager-link pager-next" href="<?= e($listUrl(['page' => $page + 1])) ?>" rel="next"><span>بعدی</span><?= icon('chevron-left') ?></a><?php else: ?><span class="pager-link is-disabled" aria-hidden="true"><?= icon('chevron-left') ?></span><?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>
