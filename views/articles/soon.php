<?php
/**
 * مقالات — صفحهٔ «به‌زودی» (همان زبان بصری ابزارک‌ها: عنوان بزرگ + نوارهای مایل با نام موضوع‌ها؛ tools.css در چیدمان برنامه بارگذاری می‌شود).
 * تا پیاده‌سازی سیستم مقالات هیچ فهرست/مقالهٔ ساختگی نشان داده نمی‌شود؛ فقط موضوع‌های در دست ساخت.
 * @var array $topics
 */
$topics = is_array($topics ?? null) && $topics !== [] ? $topics : ['برنامه‌ریزی درسی', 'تکنیک‌های مطالعه', 'مدیریت زمان'];
$half = static function () use ($topics): string { $out = ''; foreach ($topics as $t) { $out .= '<span class="soon-item">' . e($t) . '</span>'; } return $out; };
?>
<div class="page soon-page" data-page="articles" data-soon="1">
  <section class="soon-hero">
    <span class="soon-badge">در دست ساخت</span>
    <h2 class="soon-title">به‌زودی</h2>
    <p class="muted soon-sub">بخش مقالات درس باکس در راه است: برنامه‌ریزی درسی، تکنیک‌های مطالعه، مدیریت زمان و آمادگی کنکور — کوتاه، کاربردی و هماهنگ با ابزارهای همین‌جا.</p>
  </section>

  <div class="soon-stage" role="img" aria-label="به‌زودی: <?= e(implode('، ', $topics)) ?>">
    <?php for ($i = 0; $i < 3; $i++): $h = $half(); ?>
      <div class="soon-strip" style="--i: <?= $i ?>"><div class="soon-track"><span class="soon-half"><?= $h ?></span><span class="soon-half" aria-hidden="true"><?= $h ?></span></div></div>
    <?php endfor; ?>
  </div>

  <p class="soon-foot muted small">تا آن موقع برنامه‌ات را در <a href="<?= e(url('/calendar')) ?>">تقویم</a> بچین و مطالعه‌ات را در <a href="<?= e(url('/rooms')) ?>">اتاق‌های مطالعه</a> ادامه بده.</p>
</div>
