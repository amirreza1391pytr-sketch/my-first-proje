<?php /** مدیریت مقالات — فهرست (همهٔ وضعیت‌ها) با جست‌وجو/فیلتر وضعیت/دسته/صفحه‌بندی و عملیات سریع (بدون رفرش با fetch؛ بدون JS هم کار می‌کند)
 * @var array $items @var int $total @var int $page @var int $pages @var int $per @var string $q @var string $status @var string $cat
 * @var array $categories @var array $counts @var callable $listUrl @var bool $images_dir_ok */
$from = $total === 0 ? 0 : (int)(($page - 1) * $per) + 1; $to = min($total, $page * $per);
$filtered = $q !== '' || $status !== '' || $cat !== '';
$nums = []; $start = max(1, $page - 2); $end = min($pages, $start + 4); $start = max(1, $end - 4);
for ($n = $start; $n <= $end; $n++) { $nums[] = $n; }
$back = (string)$listUrl();
?>
<div class="page admin-page admin-articles-page" data-admin-articles="list" data-list-url="<?= e($back) ?>">
  <section class="hero-row"><div class="hero-text"><span class="eyebrow">مدیریت</span><h2>پنل مدیر</h2></div>
    <?= \App\Core\View::partial('admin/_tabs', ['section' => 'articles', 'counts' => $counts]) ?>
  </section>

  <section class="card art-admin">
    <div class="card-head">
      <h3><?= icon('file') ?> مقالات <span class="chip chip-soft"><?= e(fa((string)$total)) ?></span></h3>
      <div class="inline-row art-head-actions">
        <form method="post" action="<?= e(url('/admin/articles/cleanup-images')) ?>" class="inline-row" data-ajax data-confirm="تصاویر آپلودشده‌ای که هیچ مقاله‌ای استفاده نکرده حذف شوند؟" data-back="<?= e($back) ?>">
          <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><button type="submit" class="btn btn-ghost btn-sm" title="حذف تصاویر بی‌استفاده از پوشهٔ uploads/articles"><?= icon('refresh') ?> پاک‌سازی تصاویر بی‌استفاده</button>
        </form>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/articles/new')) ?>"><?= icon('plus') ?> مقالهٔ جدید</a>
      </div>
    </div>
    <?php if (!$images_dir_ok): ?><p class="art-warn" role="alert"><?= icon('alert') ?> پوشهٔ <code dir="ltr">uploads/articles</code> قابل نوشتن نیست؛ آپلود تصویر کار نمی‌کند (مجوز ۷۷۵ بده).</p><?php endif; ?>

    <?= \App\Core\View::partial('components/tabs', [
        'tabs' => [
            ['id' => 'all', 'label' => 'همه', 'href' => $listUrl(['status' => null, 'page' => null]), 'active' => $status === '', 'count' => (int)$counts['all']],
            ['id' => 'published', 'label' => 'منتشرشده', 'href' => $listUrl(['status' => 'published', 'page' => null]), 'active' => $status === 'published', 'count' => (int)$counts['published']],
            ['id' => 'draft', 'label' => 'پیش‌نویس', 'href' => $listUrl(['status' => 'draft', 'page' => null]), 'active' => $status === 'draft', 'count' => (int)$counts['draft']],
        ],
        'prefix' => 'admart-', 'links' => true, 'label' => 'وضعیت مقالات', 'class' => 'tabs-auto tabs-sm art-status-tabs',
    ]) ?>

    <form method="get" action="<?= e(url('/admin/articles')) ?>" class="art-filters" role="search" data-admin-filter>
      <label class="sr-only" for="art-q">جست‌وجو در مقالات</label>
      <input type="search" id="art-q" name="q" value="<?= e($q) ?>" placeholder="جست‌وجو در عنوان، اسلاگ، خلاصه و متن…" maxlength="80">
      <label class="sr-only" for="art-status">فیلتر وضعیت</label>
      <select id="art-status" name="status">
        <option value="" <?= $status === '' ? 'selected' : '' ?>>همهٔ وضعیت‌ها (<?= e(fa((string)$counts['all'])) ?>)</option>
        <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>منتشرشده (<?= e(fa((string)$counts['published'])) ?>)</option>
        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>پیش‌نویس (<?= e(fa((string)$counts['draft'])) ?>)</option>
      </select>
      <label class="sr-only" for="art-cat">فیلتر دسته</label>
      <select id="art-cat" name="cat">
        <option value="">همهٔ دسته‌ها</option>
        <?php foreach ($categories as $c): ?><option value="<?= e($c['name']) ?>" <?= $cat === $c['name'] ? 'selected' : '' ?>><?= e($c['name']) ?> (<?= e(fa((string)$c['count'])) ?>)</option><?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary"><?= icon('search') ?> اعمال فیلتر</button>
      <?php if ($filtered): ?><a class="btn btn-ghost" href="<?= e(url('/admin/articles')) ?>"><?= icon('x') ?> حذف فیلترها</a><?php endif; ?>
    </form>

    <?php if ($items === []): ?>
      <div class="empty-state art-empty">
        <div class="empty-icon"><?= icon('file') ?></div>
        <h3><?= $filtered ? 'مقاله‌ای با این فیلترها پیدا نشد.' : 'هنوز مقاله‌ای ننوشته‌ای.' ?></h3>
        <p><?= $filtered ? 'عبارت جست‌وجو یا فیلترها را عوض کن.' : 'اولین مقالهٔ آموزشی درس‌باکس را بنویس و منتشر کن.' ?></p>
        <div class="inline-row">
          <?php if ($filtered): ?><a class="btn btn-ghost" href="<?= e(url('/admin/articles')) ?>"><?= icon('x') ?> حذف فیلترها</a><?php endif; ?>
          <a class="btn btn-primary" href="<?= e(url('/admin/articles/new')) ?>"><?= icon('plus') ?> مقالهٔ جدید</a>
        </div>
      </div>
    <?php else: ?>
      <div class="table-wrap">
      <table class="table art-table">
        <thead><tr><th scope="col">مقاله</th><th scope="col">دسته</th><th scope="col">نویسنده</th><th scope="col" class="art-col-created">تاریخ ایجاد</th><th scope="col">تاریخ انتشار</th><th scope="col">وضعیت</th><th scope="col" class="art-col-updated">آخرین ویرایش</th><th scope="col"><span class="sr-only">عملیات</span></th></tr></thead>
        <tbody>
        <?php foreach ($items as $a): $edit = url('/admin/articles/' . $a->id() . '/edit'); $pub = $a->isPublished(); ?>
          <tr data-article-id="<?= e($a->id) ?>" data-status="<?= e((string)$a->status) ?>">
            <td class="art-cell-title">
              <a class="art-cover<?= $a->hasCover() ? '' : ' is-empty' ?>" href="<?= e($edit) ?>" tabindex="-1" aria-hidden="true"><?php if ($a->hasCover()): ?><img src="<?= e($a->coverUrl()) ?>" alt="" width="72" height="48" loading="lazy"><?php else: ?><?= icon('image') ?><?php endif; ?></a>
              <div class="art-title-wrap">
                <a class="art-title" href="<?= e($edit) ?>"><?= e($a->title) ?></a>
                <span class="art-slug muted small" dir="ltr">/articles/<?= e($a->slug) ?></span>
              </div>
            </td>
            <td class="art-cell-cat"><?= e($a->category !== '' ? $a->category : '—') ?></td>
            <td><?= e($a->authorName() !== '' ? $a->authorName() : '—') ?></td>
            <td class="nowrap art-col-created"><?= e($a->createdJalali()) ?></td>
            <td class="nowrap"><?php if (!empty($a->published_at)): ?><time datetime="<?= e($a->publishedIso()) ?>"><?= e($a->publishedJalali()) ?></time><?php else: ?><span class="muted">—</span><?php endif; ?></td>
            <td><span class="chip <?= $pub ? 'chip-live' : 'chip-muted' ?> art-status" data-label="<?= $pub ? 'منتشرشده' : 'پیش‌نویس' ?>"><?= $pub ? 'منتشرشده' : 'پیش‌نویس' ?></span></td>
            <td class="nowrap art-col-updated"><?= e($a->updatedJalali() !== '' ? $a->updatedJalali() : '—') ?></td>
            <td class="art-actions">
              <a class="icon-btn" href="<?= e($edit) ?>" title="ویرایش" aria-label="ویرایش <?= e($a->title) ?>"><?= icon('edit') ?></a>
              <?php if ($pub): ?><a class="icon-btn" href="<?= e($a->permalink()) ?>" title="مشاهده در سایت" aria-label="مشاهدهٔ <?= e($a->title) ?> در سایت" data-no-nav><?= icon('eye') ?></a><?php endif; ?>
              <form method="post" action="<?= e(url('/admin/articles/' . $a->id . '/' . ($pub ? 'unpublish' : 'publish'))) ?>" class="inline-row" data-ajax data-back="<?= e($back) ?>"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><button type="submit" class="icon-btn" title="<?= $pub ? 'لغو انتشار (پیش‌نویس)' : 'انتشار' ?>" aria-label="<?= $pub ? 'لغو انتشار' : 'انتشار' ?> <?= e($a->title) ?>" data-toggle-status="<?= $pub ? 'unpublish' : 'publish' ?>"><?= icon($pub ? 'eye-off' : 'rocket') ?></button></form>
              <form method="post" action="<?= e(url('/admin/articles/' . $a->id() . '/delete')) ?>" class="inline-row" data-ajax data-confirm="مقالهٔ «<?= e($a->title) ?>» برای همیشه حذف شود؟ تصاویر اختصاصی آن هم پاک می‌شوند." data-back="<?= e($back) ?>"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><button type="submit" class="icon-btn is-danger" title="حذف" aria-label="حذف <?= e($a->title) ?>"><?= icon('trash') ?></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <div class="art-list-foot">
        <p class="muted small art-summary">نمایش <?= e(fa((string)$from)) ?>–<?= e(fa((string)$to)) ?> از <?= e(fa((string)$total)) ?> مقاله</p>
        <?php if ($pages > 1): ?>
        <nav class="pager" aria-label="صفحه‌بندی مقالات">
          <?php if ($page > 1): ?><a class="pager-link pager-prev" href="<?= e($listUrl(['page' => $page - 1])) ?>" rel="prev"><?= icon('chevron-right') ?><span>قبلی</span></a><?php else: ?><span class="pager-link is-disabled" aria-hidden="true"><?= icon('chevron-right') ?><span>قبلی</span></span><?php endif; ?>
          <ul class="pager-nums">
            <?php $prev = 0; foreach ($nums as $n): if ($n - $prev > 1): ?><li class="pager-gap" aria-hidden="true">…</li><?php endif; $prev = $n; ?>
              <li><?php if ($n === $page): ?><span class="pager-num is-active" aria-current="page"><?= e(fa((string)$n)) ?></span><?php else: ?><a class="pager-num" href="<?= e($listUrl(['page' => $n])) ?>"><?= e(fa((string)$n)) ?></a><?php endif; ?></li>
            <?php endforeach; ?>
          </ul>
          <?php if ($page < $pages): ?><a class="pager-link pager-next" href="<?= e($listUrl(['page' => $page + 1])) ?>" rel="next"><span>بعدی</span><?= icon('chevron-left') ?></a><?php else: ?><span class="pager-link is-disabled" aria-hidden="true"><span>بعدی</span><?= icon('chevron-left') ?></span><?php endif; ?>
        </nav>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
