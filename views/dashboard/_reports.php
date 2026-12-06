<?php
/**
 * تب «گزارش‌های مطالعاتی» داشبورد: نمودار هفته، مجموع ماه/ماه قبل، تفکیک نوع ۳۰ روزه و آخرین جلسه‌های ثبت‌شده
 * @var array $week @var array $types @var int $this_month @var int $last_month @var array $sessions
 */
$maxWeek = max(1, max(array_column($week, 'minutes')));
$weekTotal = (int)array_sum(array_column($week, 'minutes'));
$typeMax = max(1, max(array_map('intval', $types)));
?>
<div class="stack">
  <div class="dash-columns">
    <section class="card chart-card">
      <div class="card-head"><h3><?= icon('chart') ?> مطالعهٔ این هفته</h3><span class="muted small"><?= $weekTotal > 0 ? e(minutes_fmt($weekTotal)) : 'بدون داده' ?></span></div>
      <div class="bar-chart" role="img" aria-label="نمودار ستونی مطالعهٔ هفتگی">
        <?php foreach ($week as $d): $h = (int)round(100 * $d['minutes'] / $maxWeek); ?>
          <div class="bar-col <?= $d['future'] ? 'is-future' : '' ?> <?= $d['minutes'] > 0 ? 'has-value' : '' ?>" tabindex="0">
            <span class="bar-tip"><?= e($d['label']) ?> · <?= $d['minutes'] > 0 ? e(minutes_fmt((int)$d['minutes'])) : 'بدون داده' ?></span>
            <div class="bar-track"><div class="bar" style="height: <?= max($h, $d['minutes'] > 0 ? 6 : 0) ?>%"></div></div>
            <span class="bar-label"><?= e(mb_substr($d['label'], 0, 1)) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
    <section class="card">
      <div class="card-head"><h3><?= icon('calendar') ?> مجموع ماه‌ها</h3></div>
      <dl class="kv">
        <dt>این ماه</dt><dd><?= $this_month > 0 ? e(minutes_fmt($this_month)) : 'بدون داده' ?></dd>
        <dt>ماه قبل</dt><dd><?= $last_month > 0 ? e(minutes_fmt($last_month)) : 'بدون داده' ?></dd>
        <dt>تفکیک نوع (۳۰ روز)</dt><dd>
          <?php if (array_sum($types) === 0): ?><span class="muted">بدون داده</span><?php else: ?>
          <ul class="hbars">
            <?php foreach ($types as $k => $min): if ((int)$min <= 0) { continue; } ?>
              <li><span class="hbar-label"><?= e(\App\Services\Stats::typeLabel((string)$k)) ?></span><span class="hbar-track"><span class="hbar" style="width: <?= (int)round(100 * (int)$min / $typeMax) ?>%"></span></span><strong class="hbar-value"><?= e(minutes_fmt((int)$min)) ?></strong></li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </dd>
      </dl>
      <p class="muted small">نمودار روند ۱۴ روزه و بازه‌های دیگر در <a href="<?= e(url('/profile')) ?>">پروفایل</a>.</p>
    </section>
  </div>

  <section class="card">
    <div class="card-head"><h3><?= icon('clock') ?> آخرین جلسه‌های مطالعه</h3><span class="muted small">۱۵ جلسهٔ اخیر</span></div>
    <?php if ($sessions === []): ?><p class="empty-inline">بدون داده — هنوز جلسه‌ای ثبت نشده. با «شروع مطالعه» اولین جلسه را بساز.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>پایان</th><th>مکان</th><th>شروع</th><th>مدت</th></tr></thead><tbody>
      <?php foreach ($sessions as $s): ?>
        <tr><td><?= e(jdatetime((string)$s['ended_at'])) ?></td><td><?= $s['room_name'] !== null ? e($s['room_name']) : '<span class="muted">میز شخصی</span>' ?></td><td class="muted small"><?= e(jdatetime((string)$s['started_at'])) ?></td><td><strong><?= e(minutes_fmt((int)($s['minutes'] ?? 0))) ?></strong></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>
</div>
