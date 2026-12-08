<?php
/**
 * پروفایل: تحلیل‌گر / دستاوردها + کارت کاربر (سمت چپ)
 * @var \App\Models\User $profile @var bool $is_me @var string $tab @var string $period @var array $level @var int $total
 * @var int $followers @var int $following @var bool $is_following @var int $streak @var array $report @var array $achievements @var array $rooms @var array $recent_sessions
 */
$types = $report['types']; $periods = ['this_week' => 'این هفته', 'this_month' => 'این ماه', 'last_month' => 'ماه قبل', 'last_week' => 'هفتهٔ قبل'];
$base = '/profile' . ($is_me ? '' : '/' . $profile->username);
$tabLink = static function (string $t) use ($base, $period): string { return url($base . '?tab=' . $t . '&period=' . $period); };
$unlockedCount = count(array_filter($achievements, static fn($a): bool => $a['unlocked']));
$trend = $report['trend']; $maxTrend = max(1, max(array_column($trend, 'minutes')));
$W = 560; $H = 120; $n = count($trend); $pts = [];
foreach ($trend as $i => $d) { $x = $n > 1 ? ($W * $i / ($n - 1)) : 0; $y = $H - 8 - (($H - 24) * $d['minutes'] / $maxTrend); $pts[] = sprintf('%.1f,%.1f', $x, $y); }
$maxWeek = max(1, max(array_column($report['chart'], 'minutes')));
$weekTotal = array_sum(array_column($report['chart'], 'minutes'));
$best = \App\Services\Stats::bestDay((string)$profile->id);
$idleDays = max(0, (int)$report['span_days'] - (int)$report['active_days']);
$statCards = [
    ['label' => 'مدت زمان مطالعه', 'minutes' => (int)$types['study']],
    ['label' => 'مدت زمان تست', 'minutes' => (int)$types['test']],
    ['label' => 'تعداد تست‌های تشریحی', 'minutes' => (int)$types['descriptive']],
    ['label' => 'مدت زمان کلاس', 'minutes' => (int)$types['class']],
    ['label' => 'مدت زمان مطالعه با موبایل', 'minutes' => (int)$types['mobile']],
];
?>
<div class="page profile-page" data-page="profile">
  <div class="profile-layout">
    <div class="profile-main">
      <div class="profile-head">
        <span class="profile-handle" dir="ltr">@<?= e($profile->username) ?></span>
        <?php if ($is_me): ?><a class="icon-btn round-soft" href="<?= e(url('/settings?s=account')) ?>" title="تنظیمات پروفایل" aria-label="تنظیمات پروفایل"><?= icon('settings') ?></a><?php endif; ?>
      </div>
      <?= \App\Core\View::partial('components/tabs', ['tabs' => [
          ['id' => 'analysis', 'label' => 'تحلیل‌گر', 'icon' => 'chart', 'active' => $tab !== 'achievements'],
          ['id' => 'achievements', 'label' => 'دستاوردها', 'icon' => 'award', 'active' => $tab === 'achievements', 'extra' => '<span class="tab-count">' . e(fa($unlockedCount)) . '/' . e(fa(count($achievements))) . '</span>'],
      ], 'variant' => 'underline', 'prefix' => 'prof-', 'url_key' => 'tab', 'remember' => $is_me ? 'profile.main' : '', 'label' => 'بخش‌های پروفایل', 'class' => 'profile-tabs']) ?>

      <div class="tab-panels">
      <?= tab_panel('prof-', 'achievements', $tab === 'achievements') ?>
        <section class="achievements-grid">
          <?php foreach ($achievements as $a): ?>
            <div class="achievement card <?= $a['unlocked'] ? 'is-unlocked' : 'is-locked' ?>">
              <div class="ach-icon"><?= icon($a['unlocked'] ? 'trophy' : 'lock') ?></div>
              <div><strong><?= e($a['title']) ?></strong><p class="muted small"><?= e($a['desc']) ?></p></div>
              <span class="chip <?= $a['unlocked'] ? 'chip-live' : 'chip-muted' ?>"><?= $a['unlocked'] ? 'باز شد' : 'قفل' ?></span>
            </div>
          <?php endforeach; ?>
        </section>
      </section>

      <?= tab_panel('prof-', 'analysis', $tab !== 'achievements') ?>
      <div class="section-head profile-section">
        <h3><?= icon('flag') ?> نمای کلی</h3>
        <span class="chip chip-accent" title="مجموع مطالعه در <?= e($report['label']) ?>"><?= icon('trend') ?> مجموع: <?= $total > 0 ? e(minutes_fmt($total)) : 'بدون داده' ?></span>
      </div>
      <div class="filter-row">
        <?= \App\Core\View::partial('components/tabs', [
            'tabs' => array_map(static fn($k, $lab): array => ['id' => $k, 'label' => $lab, 'href' => url($base . '?tab=analysis&period=' . $k), 'active' => $period === $k], array_keys($periods), $periods),
            'prefix' => 'profper-', 'links' => true, 'label' => 'بازهٔ زمانی', 'class' => 'filter-track tabs-sm',
        ]) ?>
      </div>

      <section class="pstats" aria-label="آمار بازه">
        <?php foreach ($statCards as $sc): $has = $sc['minutes'] > 0; ?>
          <div class="pstat <?= $has ? 'has-data' : '' ?>">
            <span class="pstat-label"><?= e($sc['label']) ?></span>
            <?php if ($has): ?><strong class="pstat-value"><?= e(minutes_fmt($sc['minutes'])) ?></strong>
            <?php else: ?><strong class="pstat-dash" aria-hidden="true">—</strong><span class="pstat-chip">بدون داده</span><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </section>

      <div class="section-head profile-section"><h3><?= icon('flag') ?> جدول این هفته</h3><span class="muted small"><?= e($report['label']) ?></span></div>
      <section class="card chart-card">
        <div class="card-head"><h3><?= icon('chart') ?> ساعت مطالعهٔ روزانه</h3><a class="icon-btn" href="<?= e(url($base . '?tab=analysis&period=' . $period)) ?>" title="نمودار هفتهٔ جاری (شنبه تا جمعه)" aria-label="نمودار هفتگی"><?= icon('calendar') ?></a></div>
        <div class="bar-chart" role="img" aria-label="نمودار ستونی مطالعهٔ هفتگی">
          <?php foreach ($report['chart'] as $c): $h = (int)round(100 * $c['minutes'] / $maxWeek); ?>
            <div class="bar-col <?= $c['future'] ? 'is-future' : '' ?> <?= $c['minutes'] > 0 ? 'has-value' : '' ?> <?= !$c['future'] && $c['day'] === $today ? 'is-today' : '' ?>" tabindex="0">
              <span class="bar-tip"><?= e($c['label']) ?> · <?= $c['minutes'] > 0 ? e(minutes_fmt((int)$c['minutes'])) : 'بدون داده' ?></span>
              <div class="bar-track"><div class="bar" style="height: <?= max($h, $c['minutes'] > 0 ? 6 : 0) ?>%"></div></div>
              <span class="bar-label"><?= e($c['label']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <p class="muted small chart-note"><?= $weekTotal > 0 ? 'برای دیدن مقدار هر روز، نشانگر را روی ستون ببر.' : 'برای نمایش نمودار هفتگی، مطالعه کن! — این هفته هنوز داده‌ای ثبت نشده.' ?></p>
      </section>

      <div class="section-head profile-section"><h3><?= icon('flag') ?> پارادایم مطالعه</h3></div>
      <div class="filter-row">
        <?php $parPeriods = ['this_week' => 'این هفته', 'this_month' => 'این ماه', 'last_month' => 'ماه قبل']; $parActive = isset($parPeriods[$period]) ? $period : 'this_week'; ?>
        <?= \App\Core\View::partial('components/tabs', [
            'tabs' => array_map(static fn($k, $lab): array => ['id' => $k, 'label' => $lab, 'href' => url($base . '?tab=analysis&period=' . $k), 'active' => $parActive === $k], array_keys($parPeriods), $parPeriods),
            'prefix' => 'profpar-', 'links' => true, 'label' => 'بازهٔ پارادایم', 'class' => 'filter-track tabs-sm',
        ]) ?>
      </div>
      <section class="card paradigm-card">
        <p class="paradigm-text"><?php if ($total > 0): ?><strong><?= e(minutes_fmt($total)) ?></strong> مطالعه، در طول <strong><?= e(fa((int)$report['active_days'])) ?></strong> روز؛ <strong><?= e(fa($idleDays)) ?></strong> روز متوقف
          <?php else: ?><span class="muted">بدون داده — در این بازه مطالعه‌ای ثبت نشده است.</span><?php endif; ?></p>
        <div class="day-strip" id="dayStrip">
          <?php foreach ($report['chart'] as $c): ?>
            <div class="day-cell <?= $c['minutes'] > 0 ? '' : 'is-empty' ?> <?= !$c['future'] && $c['day'] === $today ? 'is-today' : '' ?>" title="<?= e($c['label']) ?>: <?= $c['minutes'] > 0 ? e(minutes_fmt((int)$c['minutes'])) : 'بدون داده' ?>">
              <span class="day-name"><?= $c['day'] === $today && !$c['future'] ? 'امروز' : e($c['label']) ?></span>
              <span class="day-min"><?= $c['minutes'] <= 0 ? '—' : ((int)$c['minutes'] < 60 ? e(minutes_fmt((int)$c['minutes'])) : e(hours_fmt((int)$c['minutes']))) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="paradigm-foot">
          <label class="switch"><input type="checkbox" id="hideEmptyDays"><span class="switch-track"></span> فقط روزهای فعال</label>
          <span class="chip chip-soft" title="مجموع <?= e($report['label']) ?>"><?= icon('clock') ?> مدت مطالعه: <?= $total > 0 ? e(minutes_fmt($total)) : 'بدون داده' ?></span>
          <span class="chip chip-soft" title="بیشترین مطالعه در یک روز"><?= icon('trophy') ?> بهترین رکورد: <?= $best !== null ? e(jdate($best['day']) . ' · ' . minutes_fmt((int)$best['minutes'])) : 'بدون داده' ?></span>
        </div>
      </section>

      <section class="card trend-card">
        <div class="card-head"><h3><?= icon('trend') ?> روند فعالیت</h3><span class="muted small">۱۴ روز اخیر · بیشینه: <?= e(minutes_fmt($maxTrend)) ?></span></div>
        <?php if (array_sum(array_column($trend, 'minutes')) === 0): ?><p class="empty-inline">بدون داده</p><?php else: ?>
        <svg viewBox="0 0 <?= $W ?> <?= $H ?>" class="trend-svg" role="img" aria-label="نمودار روند ۱۴ روزه" preserveAspectRatio="none">
          <defs><linearGradient id="trendFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#6d28d9" stop-opacity=".25"/><stop offset="1" stop-color="#6d28d9" stop-opacity="0"/></linearGradient></defs>
          <polygon points="0,<?= $H ?> <?= implode(' ', $pts) ?> <?= $W ?>,<?= $H ?>" fill="url(#trendFill)"/>
          <polyline points="<?= implode(' ', $pts) ?>" fill="none" stroke="#6d28d9" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>
          <?php foreach ($trend as $i => $d): if ($i % 2 === 1) continue; $x = $n > 1 ? ($W * $i / ($n - 1)) : 0; ?><circle cx="<?= sprintf('%.1f', $x) ?>" cy="<?= sprintf('%.1f', $H - 8 - (($H - 24) * $d['minutes'] / $maxTrend)) ?>" r="3" fill="#f97316"><title><?= e(\App\Core\Jalali::format($d['day'])) ?>: <?= e(minutes_fmt($d['minutes'])) ?></title></circle><?php endforeach; ?>
        </svg>
        <div class="trend-axis"><?php foreach ($trend as $i => $d): if ($i % 2 === 1) continue; $j = \App\Core\Jalali::toJalali($d['day']); ?><span><?= e(fa($j[2] . '/' . $j[1])) ?></span><?php endforeach; ?></div>
        <?php endif; ?>
      </section>

      <div class="dash-columns">
        <section class="card">
          <div class="card-head"><h3><?= icon('edit') ?> ثبت دستی مطالعه</h3></div>
          <form method="post" action="<?= e(url('/study/log')) ?>" class="form" data-ajax="1">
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
          <div class="card-head"><h3><?= icon('clock') ?> آخرین جلسه‌ها</h3></div>
          <?php if ($recent_sessions === []): ?><p class="empty-inline">بدون داده — هنوز جلسه‌ای ثبت نشده.</p><?php else: ?>
          <ul class="session-list"><?php foreach ($recent_sessions as $s): ?><li><span class="muted small"><?= e(jdatetime((string)$s['ended_at'])) ?></span><span><?= $s['room_name'] !== null ? e($s['room_name']) : 'میز شخصی' ?></span><strong><?= e(minutes_fmt((int)$s['minutes'])) ?></strong></li><?php endforeach; ?></ul><?php endif; ?>
        </section>
      </div>
      </section>
      </div>
    </div>

    <aside class="profile-side">
      <div class="card user-card">
        <div class="user-card-top">
          <div class="user-stats">
            <div class="user-stat"><span class="user-stat-ic"></span><strong><?= e(fa($followers)) ?></strong><small>دنبال کننده</small></div>
            <div class="user-stat"><span class="user-stat-ic"></span><strong><?= e(fa($following)) ?></strong><small>دنبال شونده</small></div>
            <div class="user-stat is-flame"><?= icon('flame') ?><strong><?= $streak > 0 ? e(fa($streak)) : '—' ?></strong><small>روز پیاپی مطالعه</small></div>
          </div>
          <div class="user-avatar"><?= avatar_html($profile, 72) ?><span class="lv-badge" title="سطح <?= e(fa($level['level'])) ?> · <?= e($level['title']) ?>">LV <?= e(fa($level['level'])) ?></span></div>
        </div>
        <div class="user-names"><strong dir="ltr" class="user-username">@<?= e($profile->username) ?></strong><?php if ($is_me): ?><span class="chip chip-soft">تو</span><?php endif; ?>
          <span class="user-display"><?= e($profile->displayName()) ?></span></div>
        <?php if (trim((string)($profile->bio ?? '')) !== ''): ?><p class="user-bio muted small"><?= e($profile->bio) ?></p><?php endif; ?>
        <div class="user-grade">پایه: <?= e($profile->grade) ?> · <span class="chip chip-purple"><?= icon('star') ?> <?= e($level['title']) ?></span></div>
        <div class="level-progress" title="<?= $level['next'] !== null ? e(minutes_fmt((int)$level['next_minutes'])) . ' تا سطح «' . e($level['next']) . '»' : 'بالاترین سطح' ?>">
          <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int)$level['progress'] ?>"><span style="width: <?= (int)$level['progress'] ?>%"></span></div>
          <span class="muted small"><?= $level['next'] !== null ? e(minutes_fmt((int)$level['next_minutes'])) . ' تا سطح ' . e(fa((int)$level['level'] + 1)) . ' («' . e($level['next']) . '»)' : 'بالاترین سطح' ?></span>
        </div>
        <div class="profile-actions">
          <?php if ($is_me): ?>
            <a class="btn btn-primary" href="<?= e(url('/settings?s=account')) ?>"><?= icon('edit') ?> ویرایش پروفایل</a>
            <a class="btn btn-ghost" href="<?= e(url('/desk')) ?>"><?= icon('play') ?> شروع مطالعه</a>
          <?php else: ?>
            <?php if ($is_following): ?><form method="post" action="<?= e(url('/profile/' . $profile->username . '/unfollow')) ?>" class="inline-form" data-ajax="1"><?= csrf_field() ?><button class="btn btn-ghost btn-block" type="submit"><?= icon('user-check') ?> دنبال می‌کنی</button></form>
            <?php else: ?><form method="post" action="<?= e(url('/profile/' . $profile->username . '/follow')) ?>" class="inline-form" data-ajax="1"><?= csrf_field() ?><button class="btn btn-accent btn-block" type="submit"><?= icon('user-plus') ?> دنبال کردن</button></form><?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
      <?php if (!$is_me && $rooms !== []): ?>
        <div class="card"><div class="card-head"><h3><?= icon('users') ?> اتاق‌های مشترک</h3></div>
          <ul class="link-list"><?php foreach ($rooms as $rm): ?><li><a href="<?= e(url('/rooms/' . $rm->slug)) ?>"><?= icon('users') ?> <?= e($rm->name) ?></a></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>
    </aside>
  </div>
</div>
