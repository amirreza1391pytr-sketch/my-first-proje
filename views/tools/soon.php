<?php
/**
 * ابزارک‌ها — صفحهٔ «به‌زودی»: عنوان بزرگ + نوارهای مایلِ ۴۵ درجه با نام ابزارک‌ها که مات/تار رد می‌شوند
 * ابزارهای فعلی (پومودورو، ماشین‌حساب، دستیار و…) تا عرضهٔ نسخهٔ جدید در /tools/lab در دسترس‌اند.
 */
$widgets = is_array($widgets ?? null) && $widgets !== [] ? $widgets : ['هوش مصنوعی', 'موزیک مطالعه', 'پومودورو هوشمند', 'ماشین‌حساب', 'فلش‌کارت', 'نقشهٔ ذهنی', 'یادداشت سریع', 'تبدیل واحد', 'تایمر آزمون', 'خلاصه‌ساز جزوه', 'برنامه‌ریز هفتگی', 'کتاب‌خوان'];
$half = static function () use ($widgets): string {
    $out = '';
    foreach ($widgets as $w) { $out .= '<span class="soon-item">' . e($w) . '</span>'; }
    return $out;
};
?>
<div class="page soon-page" data-page="tools" data-soon="1">
  <section class="soon-hero">
    <span class="soon-badge">در دست ساخت</span>
    <h2 class="soon-title">به‌زودی</h2>
    <p class="muted soon-sub">ابزارک‌های هوشمند مطالعه در راه‌اند — از دستیار هوش مصنوعی و موزیک مطالعه تا فلش‌کارت و نقشهٔ ذهنی.</p>
  </section>

  <div class="soon-stage" role="img" aria-label="به‌زودی: <?= e(implode('، ', $widgets)) ?>">
    <?php for ($i = 0; $i < 3; $i++): $h = $half(); ?>
      <div class="soon-strip" style="--i: <?= $i ?>"><div class="soon-track"><span class="soon-half"><?= $h ?></span><span class="soon-half" aria-hidden="true"><?= $h ?></span></div></div>
    <?php endfor; ?>
  </div>

  <p class="soon-foot muted small">تا آن موقع، ابزارهای فعلی (پومودورو، ماشین‌حساب، دستیار هوشمند و…) هنوز کار می‌کنند: <a href="<?= e(url('/tools/lab')) ?>"><?= icon('grid') ?> نسخهٔ فعلی ابزارها</a></p>
</div>
