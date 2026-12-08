<?php
/**
 * تب «پارادایم مطالعه» داشبورد: الگوی هفته (روزهای فعال/متوقف)، نمودار ستونی هفته و روند ۱۴ روز — همه از پایگاه داده
 * @var array $report @var int $total @var array|null $best @var string $today
 */
$chart = $report['chart'];
$weekTotal = (int)array_sum(array_column($chart, 'minutes'));
$maxWeek = max(1, max(array_column($chart, 'minutes')));
$active = (int)$report['active_days'];
$idle = max(0, (int)$report['span_days'] - $active);
$trend = $report['trend'];
$W = 560; $H = 120; $n = count($trend); $pts = [];
$maxTrend = max(1, max(array_column($trend, 'minutes')));
foreach ($trend as $i => $d) { $x = $n > 1 ? ($W * $i / ($n - 1)) : 0; $y = $H - 8 - (($H - 24) * $d['minutes'] / $maxTrend); $pts[] = sprintf('%.1f,%.1f', $x, $y); }
$trendTotal = (int)array_sum(array_column($trend, 'minutes'));
?>
<div class="stack">
  <section class="card paradigm-card">
    <div class="card-head"><h3><?= icon('flag') ?> پارادایم مطالعهٔ <?= e($report['label']) ?></h3>
      <span class="chip chip-accent"><?= icon('trend') ?> مجموع: <?= $total > 0 ? e(minutes_fmt($total)) : 'بدون داده' ?></span></div>
    <p class="paradigm-text"><?php if ($weekTotal > 0): ?><strong><?= e(minutes_fmt($weekTotal)) ?></strong> مطالعه در این هفته، پخش‌شده روی <strong><?= e(fa($active)) ?></strong> روز فعال؛ <strong><?= e(fa($idle)) ?></strong> روز بدون مطالعه.
      <?php else: ?><span class="muted">بدون داده — این هفته هنوز مطالعه‌ای ثبت نشده. با «شروع مطالعه» اولین روز فعال را بساز.</span><?php endif; ?></p>
    <div class="day-strip" id="dayStrip">
      <?php foreach ($chart as $c): ?>
        <div class="day-cell <?= $c['minutes'] > 0 ? '' : 'is-empty' ?> <?= !$c['future'] && $c['day'] === $today ? 'is-today' : '' ?>" title="<?= e($c['label']) ?>: <?= $c['minutes'] > 0 ? e(minutes_fmt((int)$c['minutes'])) : 'بدون داده' ?>">
          <span class="day-name"><?= $c['day'] === $today && !$c['future'] ? 'امروز' : e($c['label']) ?></span>
          <span class="day-min"><?= $c['minutes'] <= 0 ? '—' : ((int)$c['minutes'] < 60 ? e(minutes_fmt((int)$c['minutes'])) : e(hours_fmt((int)$c['minutes']))) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="paradigm-foot">
      <span class="chip chip-soft" title="میانگین هر روز فعال"><?= icon('clock') ?> میانگین روز فعال: <?= $active > 0 ? e(minutes_fmt((int)$report['avg_per_active_day'])) : 'بدون داده' ?></span>
      <span class="chip chip-soft" title="بیشترین مطالعه در یک روز"><?= icon('trophy') ?> بهترین رکورد: <?= $best !== null ? e(jdate($best['day']) . ' · ' . minutes_fmt((int)$best['minutes'])) : 'بدون داده' ?></span>
      <a class="link-btn" href="<?= e(url('/profile')) ?>">تحلیل کامل در پروفایل</a>
    </div>
  </section>

  <div class="dash-columns">
    <section class="card chart-card">
      <div class="card-head"><h3><?= icon('chart') ?> ساعت مطالعهٔ روزانهٔ هفته</h3><span class="muted small">شنبه تا جمعه</span></div>
      <div class="bar-chart" role="img" aria-label="نمودار ستونی مطالعهٔ هفتگی">
        <?php foreach ($chart as $c): $h = (int)round(100 * $c['minutes'] / $maxWeek); ?>
          <div class="bar-col <?= $c['future'] ? 'is-future' : '' ?> <?= $c['minutes'] > 0 ? 'has-value' : '' ?> <?= !$c['future'] && $c['day'] === $today ? 'is-today' : '' ?>" tabindex="0">
            <span class="bar-tip"><?= e($c['label']) ?> · <?= $c['minutes'] > 0 ? e(minutes_fmt((int)$c['minutes'])) : 'بدون داده' ?></span>
            <div class="bar-track"><div class="bar" style="height: <?= max($h, $c['minutes'] > 0 ? 6 : 0) ?>%"></div></div>
            <span class="bar-label"><?= e(mb_substr($c['label'], 0, 1)) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="muted small chart-note"><?= $weekTotal > 0 ? 'برای دیدن مقدار هر روز، نشانگر را روی ستون ببر.' : 'برای نمایش نمودار هفتگی، مطالعه کن! — این هفته هنوز داده‌ای ثبت نشده.' ?></p>
    </section>
    <section class="card trend-card">
      <div class="card-head"><h3><?= icon('trend') ?> روند ۱۴ روز اخیر</h3><span class="muted small">بیشینه: <?= e(minutes_fmt($maxTrend)) ?></span></div>
      <?php if ($trendTotal === 0): ?><p class="empty-inline">بدون داده — در ۱۴ روز گذشته مطالعه‌ای ثبت نشده.</p><?php else: ?>
      <svg viewBox="0 0 <?= $W ?> <?= $H ?>" class="trend-svg" role="img" aria-label="نمودار روند ۱۴ روزه" preserveAspectRatio="none">
        <defs><linearGradient id="dashTrendFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#6d28d9" stop-opacity=".25"/><stop offset="1" stop-color="#6d28d9" stop-opacity="0"/></linearGradient></defs>
        <polygon points="0,<?= $H ?> <?= implode(' ', $pts) ?> <?= $W ?>,<?= $H ?>" fill="url(#dashTrendFill)"/>
        <polyline points="<?= implode(' ', $pts) ?>" fill="none" stroke="#6d28d9" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>
        <?php foreach ($trend as $i => $d): if ($i % 2 === 1) continue; $x = $n > 1 ? ($W * $i / ($n - 1)) : 0; ?><circle cx="<?= sprintf('%.1f', $x) ?>" cy="<?= sprintf('%.1f', $H - 8 - (($H - 24) * $d['minutes'] / $maxTrend)) ?>" r="3" fill="#f97316"><title><?= e(\App\Core\Jalali::format($d['day'])) ?>: <?= e(minutes_fmt($d['minutes'])) ?></title></circle><?php endforeach; ?>
      </svg>
      <div class="trend-axis"><?php foreach ($trend as $i => $d): if ($i % 2 === 1) continue; $j = \App\Core\Jalali::toJalali($d['day']); ?><span><?= e(fa($j[2] . '/' . $j[1])) ?></span><?php endforeach; ?></div>
      <?php endif; ?>
    </section>
  </div>
</div>
