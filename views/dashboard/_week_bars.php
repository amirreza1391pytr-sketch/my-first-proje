<?php
/**
 * نمودار میله‌ای هفته (شنبه…جمعه) — فقط transform برای انیمیشن؛ مقدار هر روز با title
 * @var array $week @var string $today
 */
$max = max(1, max(array_column($week, 'minutes')));
?>
<div class="week-bars" role="img" aria-label="مطالعهٔ هر روز این هفته">
  <?php foreach ($week as $c): $h = (int)round(100 * (int)$c['minutes'] / $max); $isToday = !$c['future'] && $c['day'] === $today; ?>
    <div class="wb-col <?= $c['future'] ? 'is-future' : '' ?> <?= $isToday ? 'is-today' : '' ?> <?= (int)$c['minutes'] > 0 ? 'has-value' : '' ?>" title="<?= e($c['label']) ?>: <?= (int)$c['minutes'] > 0 ? e(minutes_fmt((int)$c['minutes'])) : 'بدون داده' ?>">
      <span class="wb-val"><?= (int)$c['minutes'] > 0 ? e(fa((int)round((int)$c['minutes'] / 60 * 10) / 10)) . 'س' : '' ?></span>
      <div class="wb-track"><div class="wb-bar" style="height: <?= max($h, (int)$c['minutes'] > 0 ? 6 : 0) ?>%"></div></div>
      <span class="wb-label"><?= e(\App\Core\Jalali::WEEKDAYS_SHORT[array_search($c['label'], \App\Core\Jalali::WEEKDAYS, true)] ?? mb_substr($c['label'], 0, 1)) ?></span>
    </div>
  <?php endforeach; ?>
</div>
