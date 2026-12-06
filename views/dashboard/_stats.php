<?php
/**
 * تب «آمار و عملکرد» داشبورد: کارت‌های آماری واقعی (امروز/هفته/ماه/مجموع/زنجیره/رکوردها/سطح) + تفکیک ۳۰ روز اخیر به تفکیک نوع
 * @var int $today_minutes @var int $goal @var int $week_total @var int $month_total @var int $total @var array $level
 * @var array|null $best @var string|null $best_weekday @var int $streak @var array $types
 */
$pct = min(100, (int)round(100 * $today_minutes / max(1, $goal)));
$cards = [
    ['label' => 'امروز', 'value' => $today_minutes > 0 ? minutes_fmt($today_minutes) : 'بدون داده', 'icon' => 'clock', 'highlight' => true, 'sub' => 'هدف: ' . minutes_fmt($goal)],
    ['label' => 'این هفته', 'value' => $week_total > 0 ? minutes_fmt($week_total) : 'بدون داده', 'icon' => 'calendar', 'sub' => 'شنبه تا جمعه'],
    ['label' => 'این ماه', 'value' => $month_total > 0 ? minutes_fmt($month_total) : 'بدون داده', 'icon' => 'chart', 'sub' => 'از اول ماه جلالی'],
    ['label' => 'مجموع مطالعه', 'value' => $total > 0 ? minutes_fmt($total) : 'بدون داده', 'icon' => 'trend', 'sub' => 'از روز اول'],
    ['label' => 'روزهای پیاپی', 'value' => $streak > 0 ? fa($streak) . ' روز' : 'بدون داده', 'icon' => 'flame', 'sub' => 'زنجیرهٔ فعلی'],
    ['label' => 'بهترین روز', 'value' => $best !== null ? minutes_fmt((int)$best['minutes']) : 'بدون داده', 'icon' => 'trophy', 'sub' => $best !== null ? jdate($best['day']) : '—'],
    ['label' => 'پرکارترین روز هفته', 'value' => $best_weekday ?? 'بدون داده', 'icon' => 'star', 'sub' => 'بر اساس این هفته'],
    ['label' => 'سطح', 'value' => 'LV ' . fa((int)$level['level']) . ' · ' . $level['title'], 'icon' => 'award', 'sub' => $level['next'] !== null ? minutes_fmt((int)$level['next_minutes']) . ' تا سطح بعد' : 'بالاترین سطح'],
];
$typeMax = max(1, max(array_map('intval', $types)));
?>
<div class="stack">
  <section class="stats-grid" aria-label="آمار عملکرد">
    <?php foreach ($cards as $c): ?>
      <div class="stat-card <?= !empty($c['highlight']) ? 'is-highlight' : '' ?>">
        <div class="stat-icon"><?= icon($c['icon']) ?></div>
        <div class="stat-body"><span class="stat-label"><?= e($c['label']) ?></span><strong class="stat-value <?= strpos($c['value'], 'بدون داده') !== false ? 'is-empty' : '' ?>"><?= e($c['value']) ?></strong><span class="stat-sub muted small"><?= e($c['sub']) ?></span></div>
      </div>
    <?php endforeach; ?>
  </section>

  <div class="dash-columns">
    <section class="card">
      <div class="card-head"><h3><?= icon('target') ?> پیشرفت هدف امروز</h3><span class="muted small"><?= e(fa($pct)) ?>٪</span></div>
      <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pct ?>"><span style="width: <?= $pct ?>%"></span></div>
      <p class="muted small"><?= $today_minutes >= $goal ? 'هدف امروز کامل شد.' : ($today_minutes > 0 ? minutes_fmt($goal - $today_minutes) . ' تا هدف مانده.' : 'امروز هنوز مطالعه‌ای ثبت نشده.') ?> <a class="link-btn" href="<?= e(url('/settings?s=account')) ?>">تغییر هدف</a></p>
      <div class="level-progress" title="سطح <?= e(fa((int)$level['level'])) ?> · <?= e($level['title']) ?>">
        <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int)$level['progress'] ?>"><span style="width: <?= (int)$level['progress'] ?>%"></span></div>
        <span class="muted small"><?= $level['next'] !== null ? e(minutes_fmt((int)$level['next_minutes'])) . ' تا سطح ' . e(fa((int)$level['level'] + 1)) . ' («' . e($level['next']) . '»)' : 'بالاترین سطح' ?></span>
      </div>
    </section>
    <section class="card">
      <div class="card-head"><h3><?= icon('chart') ?> تفکیک ۳۰ روز اخیر</h3><span class="muted small">به تفکیک نوع</span></div>
      <?php if (array_sum($types) === 0): ?><p class="empty-inline">بدون داده — در ۳۰ روز گذشته مطالعه‌ای ثبت نشده.</p><?php else: ?>
      <ul class="hbars">
        <?php foreach ($types as $k => $min): if ((int)$min <= 0) { continue; } ?>
          <li><span class="hbar-label"><?= e(\App\Services\Stats::typeLabel((string)$k)) ?></span><span class="hbar-track"><span class="hbar" style="width: <?= (int)round(100 * (int)$min / $typeMax) ?>%"></span></span><strong class="hbar-value"><?= e(minutes_fmt((int)$min)) ?></strong></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
  </div>
</div>
