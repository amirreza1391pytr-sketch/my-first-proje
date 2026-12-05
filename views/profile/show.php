<?php
/**
 * پروفایل: کارت کاربر + تحلیل‌گر / دستاوردها
 * @var \App\Models\User $profile @var bool $is_me @var string $tab @var string $period @var array $level @var int $total
 * @var int $followers @var int $following @var bool $is_following @var int $streak @var array $report @var array $achievements @var array $rooms @var array $recent_sessions
 */
$types = $report['types']; $periods = ['this_week' => 'این هفته', 'last_week' => 'هفتهٔ قبل', 'this_month' => 'این ماه', 'last_month' => 'ماه قبل'];
$tabLink = static function (string $t) use ($profile, $period): string { return url('/profile' . ($is_me ? '' : '/' . $profile->username) . '?tab=' . $t . '&period=' . $period); };
$unlockedCount = count(array_filter($achievements, static fn($a): bool => $a['unlocked']));
// نمودار روند ۱۴ روزه (SVG درون‌خطی)
$trend = $report['trend']; $maxTrend = max(1, max(array_column($trend, 'minutes')));
$W = 560; $H = 120; $n = count($trend); $pts = [];
foreach ($trend as $i => $d) { $x = $n > 1 ? ($W * $i / ($n - 1)) : 0; $y = $H - 8 - (($H - 24) * $d['minutes'] / $maxTrend); $pts[] = sprintf('%.1f,%.1f', $x, $y); }
$maxWeek = max(1, max(array_column($report['chart'], 'minutes')));
?>
<div class="page profile-page" data-page="profile">
  <section class="profile-hero card">
    <div class="profile-avatar"><?= avatar_html($profile, 96) ?></div>
    <div class="profile-id">
      <h2><?= e($profile->displayName()) ?> <?php if ($is_me): ?><span class="chip chip-soft">تو</span><?php endif; ?></h2>
      <span class="muted" dir="ltr">@<?= e($profile->username) ?></span>
      <?php if (trim((string)($profile->bio ?? '')) !== ''): ?><p class="profile-bio"><?= e($profile->bio) ?></p><?php endif; ?>
      <div class="profile-meta">
        <span class="chip chip-purple"><?= icon('star') ?> سطح <?= e(fa($level['level'])) ?> · <?= e($level['title']) ?></span>
        <span class="chip chip-soft"><?= icon('flame') ?> <?= e(fa($streak)) ?> روز پیاپی</span>
        <span class="chip chip-soft"><?= icon('users') ?> <?= e(fa($followers)) ?> دنبال‌کننده · <?= e(fa($following)) ?> دنبال‌شونده</span>
        <span class="chip chip-soft"><?= icon('book') ?> <?= e($profile->grade) ?></span>
      </div>
      <div class="level-progress" title="<?= e($level['next'] !== null ? minutes_fmt((int)$level['next_minutes']) . ' تا سطح «' . $level['next'] . '»' : 'بالاترین سطح') ?>">
        <div class="progress" role="progressbar" aria-valuenow="<?= (int)$level['progress'] ?>"><span style="width: <?= (int)$level['progress'] ?>%"></span></div>
        <span class="muted small"><?= $level['next'] !== null ? e(minutes_fmt((int)$level['next_minutes'])) . ' تا «' . e($level['next']) . '»' : 'بالاترین سطح' ?></span>
      </div>
    </div>
    <div class="profile-actions">
      <?php if ($is_me): ?>
        <a class="btn btn-primary" href="<?= e(url('/settings?s=account')) ?>"><?= icon('edit') ?> ویرایش پروفایل</a>
        <a class="btn btn-ghost" href="<?= e(url('/desk')) ?>"><?= icon('play') ?> شروع مطالعه</a>
      <?php else: ?>
        <?php if ($is_following): ?><form method="post" action="<?= e(url('/profile/' . $profile->username . '/unfollow')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-ghost" type="submit"><?= icon('user-check') ?> دنبال می‌کنی</button></form>
        <?php else: ?><form method="post" action="<?= e(url('/profile/' . $profile->username . '/follow')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-accent" type="submit"><?= icon('user-plus') ?> دنبال کردن</button></form><?php endif; ?>
      <?php endif; ?>
    </div>
  </section>

  <nav class="tabs profile-tabs">
    <a class="tab <?= $tab === 'analysis' ? 'is-active' : '' ?>" href="<?= e($tabLink('analysis')) ?>"><?= icon('chart') ?> تحلیل‌گر</a>
    <a class="tab <?= $tab === 'achievements' ? 'is-active' : '' ?>" href="<?= e($tabLink('achievements')) ?>"><?= icon('award') ?> دستاوردها <span class="tab-count"><?= e(fa($unlockedCount)) ?>/<?= e(fa(count($achievements))) ?></span></a>
  </nav>

  <?php if ($tab === 'achievements'): ?>
  <section class="achievements-grid">
    <?php foreach ($achievements as $a): ?>
      <div class="achievement card <?= $a['unlocked'] ? 'is-unlocked' : 'is-locked' ?>">
        <div class="ach-icon"><?= icon($a['unlocked'] ? 'trophy' : 'lock') ?></div>
        <div><strong><?= e($a['title']) ?></strong><p class="muted small"><?= e($a['desc']) ?></p></div>
        <span class="chip <?= $a['unlocked'] ? 'chip-live' : 'chip-muted' ?>"><?= $a['unlocked'] ? 'باز شد' : 'قفل' ?></span>
      </div>
    <?php endforeach; ?>
  </section>
  <?php else: ?>
  <div class="section-head">
    <div class="segmented"><?php foreach ($periods as $k => $lab): ?><a class="seg <?= $period === $k ? 'is-active' : '' ?>" href="<?= e(url('/profile' . ($is_me ? '' : '/' . $profile->username) . '?tab=analysis&period=' . $k)) ?>"><?= e($lab) ?></a><?php endforeach; ?></div>
    <span class="muted small">مجموع کل مطالعه: <strong><?= $total > 0 ? e(minutes_fmt($total)) : 'بدون داده' ?></strong></span>
  </div>

  <section class="stats-grid">
    <?= \App\Core\View::partial('components/stat_card', ['label' => 'مدت مطالعه', 'minutes' => (int)$types['study'], 'icon' => 'book', 'highlight' => true]) ?>
    <?= \App\Core\View::partial('components/stat_card', ['label' => 'تست', 'minutes' => (int)$types['test'], 'icon' => 'zap']) ?>
    <?= \App\Core\View::partial('components/stat_card', ['label' => 'تشریحی', 'minutes' => (int)$types['descriptive'], 'icon' => 'edit']) ?>
    <?= \App\Core\View::partial('components/stat_card', ['label' => 'کلاس', 'minutes' => (int)$types['class'], 'icon' => 'graduation']) ?>
    <?= \App\Core\View::partial('components/stat_card', ['label' => 'مطالعه با موبایل', 'minutes' => (int)$types['mobile'], 'icon' => 'dashboard']) ?>
  </section>

  <div class="dash-columns analytics-columns">
    <section class="card chart-card">
      <div class="card-head"><h3>مطالعهٔ هفتگی</h3><span class="muted small"><?= e($report['label']) ?></span></div>
      <div class="bar-chart" role="img" aria-label="نمودار ستونی مطالعهٔ هفتگی">
        <?php foreach ($report['chart'] as $c): ?><div class="bar-col <?= $c['future'] ? 'is-future' : '' ?>" title="<?= e($c['label']) ?>: <?= e(minutes_fmt($c['minutes'])) ?>"><span class="bar-val"><?= $c['minutes'] > 0 ? e(fa(intdiv($c['minutes'], 60)) . 'س ' . fa($c['minutes'] % 60) . 'د') : '' ?></span><div class="bar" style="height: <?= (int)round(100 * $c['minutes'] / $maxWeek) ?>%"></div><span class="bar-label"><?= e(mb_substr($c['label'], 0, 1)) ?></span></div><?php endforeach; ?>
      </div>
      <?php if (array_sum(array_column($report['chart'], 'minutes')) === 0): ?><p class="empty-inline">بدون داده — این هفته هنوز مطالعه‌ای ثبت نشده.</p><?php endif; ?>
    </section>

    <section class="card consistency-card">
      <div class="card-head"><h3>پیوستگی</h3></div>
      <div class="cons-grid">
        <div><span class="muted small">زنجیرهٔ پیاپی</span><strong><?= $streak > 0 ? e(fa($streak)) . ' روز' : 'بدون داده' ?></strong></div>
        <div><span class="muted small">روزهای فعال</span><strong><?= $report['active_days'] > 0 ? e(fa($report['active_days'])) . ' از ' . e(fa($report['span_days'])) : 'بدون داده' ?></strong></div>
        <div><span class="muted small">میانگین هر روز فعال</span><strong><?= $report['avg_per_active_day'] > 0 ? e(minutes_fmt((int)$report['avg_per_active_day'])) : 'بدون داده' ?></strong></div>
        <div><span class="muted small">نسبت به قبل</span>
          <strong class="<?= $report['change_pct'] >= 0 ? 'up' : 'down' ?>"><?= $report['total'] > 0 || $report['previous_total'] > 0 ? ($report['change_pct'] >= 0 ? '▲ ' : '▼ ') . e(fa(abs((int)$report['change_pct']))) . '٪' : 'بدون داده' ?></strong>
          <span class="muted small">(<?= e(minutes_fmt((int)$report['previous_total'])) ?> در بازهٔ قبل)</span></div>
        <div><span class="muted small">پرکارترین روز هفته</span><strong><?= e(\App\Services\Stats::bestWeekDay((string)$profile->id, $today) ?? 'بدون داده') ?></strong></div>
      </div>
    </section>
  </div>

  <section class="card trend-card">
    <div class="card-head"><h3>روند ۱۴ روز اخیر</h3><span class="muted small">بیشینه: <?= e(minutes_fmt($maxTrend)) ?></span></div>
    <?php if (array_sum(array_column($trend, 'minutes')) === 0): ?><p class="empty-inline">بدون داده</p><?php else: ?>
    <svg viewBox="0 0 <?= $W ?> <?= $H ?>" class="trend-svg" role="img" aria-label="نمودار روند ۱۴ روزه" preserveAspectRatio="none">
      <defs><linearGradient id="trendFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#6d28d9" stop-opacity=".25"/><stop offset="1" stop-color="#6d28d9" stop-opacity="0"/></linearGradient></defs>
      <polygon points="0,<?= $H ?> <?= implode(' ', $pts) ?> <?= $W ?>,<?= $H ?>" fill="url(#trendFill)"/>
      <polyline points="<?= implode(' ', $pts) ?>" fill="none" stroke="#6d28d9" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>
      <?php foreach ($trend as $i => $d): if ($i % 2 === 1) continue; $x = $n > 1 ? ($W * $i / ($n - 1)) : 0; ?><circle cx="<?= sprintf('%.1f', $x) ?>" cy="<?= sprintf('%.1f', $H - 8 - (($H - 24) * $d['minutes'] / $maxTrend)) ?>" r="3" fill="#f97316"><title><?= e(\App\Core\Jalali::format($d['day'])) ?>: <?= e(minutes_fmt($d['minutes'])) ?></title></circle><?php endforeach; ?>
    </svg>
    <div class="trend-axis"><?php foreach ($trend as $i => $d): if ($i % 2 === 1) continue; ?><span><?= e(fa(\App\Core\Jalali::toJalali($d['day'])[2] . '/' . \App\Core\Jalali::toJalali($d['day'])[1])) ?></span><?php endforeach; ?></div>
    <?php endif; ?>
  </section>

  <div class="dash-columns">
    <section class="card">
      <div class="card-head"><h3>ثبت دستی مطالعه</h3></div>
      <form method="post" action="<?= e(url('/study/log')) ?>" class="form">
        <?= csrf_field() ?>
        <div class="grid-2">
          <?= \App\Core\View::partial('components/form_field', ['name' => 'type', 'label' => 'نوع', 'type' => 'select', 'options' => ['study' => 'مطالعه', 'test' => 'تست', 'descriptive' => 'تشریحی', 'class' => 'کلاس', 'mobile' => 'مطالعه با موبایل'], 'value' => 'study', 'errors' => []]) ?>
          <?= \App\Core\View::partial('components/form_field', ['name' => 'minutes', 'label' => 'مدت (دقیقه)', 'type' => 'number', 'value' => '30', 'required' => true, 'errors' => [], 'extra' => 'min="1" max="600"']) ?>
        </div>
        <div class="grid-2">
          <?= \App\Core\View::partial('components/form_field', ['name' => 'day', 'label' => 'روز (میلادی؛ خالی = امروز)', 'type' => 'date', 'value' => '', 'errors' => [], 'extra' => 'max="' . e(\App\Core\Jalali::today()) . '"']) ?>
          <?= \App\Core\View::partial('components/form_field', ['name' => 'count', 'label' => 'تعداد (برای تست)', 'type' => 'number', 'value' => '', 'errors' => [], 'extra' => 'min="0" max="2000"']) ?>
        </div>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'note', 'label' => 'یادداشت (اختیاری)', 'value' => '', 'errors' => [], 'extra' => 'maxlength="120"']) ?>
        <button class="btn btn-primary" type="submit">ثبت</button>
      </form>
    </section>
    <section class="card">
      <div class="card-head"><h3>آخرین جلسه‌ها</h3></div>
      <?php if ($recent_sessions === []): ?><p class="empty-inline">بدون داده — هنوز جلسه‌ای ثبت نشده.</p><?php else: ?>
      <ul class="session-list"><?php foreach ($recent_sessions as $s): ?><li><span class="muted small"><?= e(jdatetime((string)$s['ended_at'])) ?></span><span><?= $s['room_name'] !== null ? e($s['room_name']) : 'میز شخصی' ?></span><strong><?= e(minutes_fmt((int)$s['minutes'])) ?></strong></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if (!$is_me && $rooms !== []): ?><p class="muted small">اتاق‌های مشترک: <?= e(implode('، ', array_map(static fn($rm): string => (string)$rm->name, $rooms))) ?></p><?php endif; ?>
    </section>
  </div>
  <?php endif; ?>
</div>
