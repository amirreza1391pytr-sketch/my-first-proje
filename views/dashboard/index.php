<?php
/**
 * خانه — داشبورد شخصی یکپارچه (بدون تب): خوشامد/تاریخ، کارت وضعیت مطالعه، هدف و پیشرفت روزانه، برنامهٔ پیش رو،
 * خلاصهٔ عملکرد، اتاق‌های من، فعالیت‌های اخیر. همهٔ اعداد واقعی و از پایگاه داده.
 * @var \App\Models\User $user @var string $name @var string $today @var string $today_jalali @var string $quote
 * @var int $today_minutes @var int $goal @var int $online @var int $streak @var \App\Models\StudySession|null $running
 */
$pct = min(100, (int)round(100 * $today_minutes / max(1, $goal)));
$runRoom = $running !== null && $running->room_id !== null ? \App\Models\Room::find((string)$running->room_id) : null;
$resumeUrl = $running !== null ? ($runRoom !== null ? '/rooms/' . $runRoom->slug : '/desk') : '/desk';
?>
<div class="page dashboard dash-home" data-page="dashboard" data-server-time="<?= (int)$server_time ?>" data-running-since="<?= e($running !== null ? (string)$running->started_at : '') ?>">
  <header class="dash-hello">
    <div class="dash-hello-text">
      <span class="eyebrow"><?= e($today_jalali) ?></span>
      <h2>سلام، <?= e($name) ?> <span class="wave" aria-hidden="true">👋</span></h2>
      <p class="muted"><?= icon('sparkles') ?> «<?= e($quote) ?>»</p>
    </div>
    <div class="dash-hello-actions">
      <a class="btn btn-accent" href="<?= e(url($resumeUrl)) ?>"><?= icon($running !== null ? 'play' : 'book') ?> <?= $running !== null ? 'ادامهٔ مطالعه' : 'اتاق یک‌نفره' ?></a>
      <a class="btn btn-ghost" href="<?= e(url('/rooms/create')) ?>"><?= icon('plus') ?> ایجاد اتاق جدید</a>
    </div>
  </header>

  <section class="dash-columns dash-top">
    <?= \App\Core\View::partial('dashboard/_study', get_defined_vars()) ?>
    <article class="card goal-card" aria-labelledby="goalTitle">
      <div class="card-head"><h3 id="goalTitle"><?= icon('target') ?> هدف امروز</h3><span class="muted small"><?= e(minutes_fmt($today_minutes)) ?> از <?= e(minutes_fmt($goal)) ?></span></div>
      <div class="goal-ring" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pct ?>" aria-label="پیشرفت هدف امروز">
        <svg viewBox="0 0 120 120" aria-hidden="true"><circle class="ring-bg" cx="60" cy="60" r="52"/><circle class="ring-fg" cx="60" cy="60" r="52" style="--pct: <?= $pct ?>"/></svg>
        <div class="ring-label"><strong data-goal-pct><?= e(fa($pct)) ?>٪</strong><small><?= e(minutes_fmt($today_minutes)) ?></small></div>
      </div>
      <p class="goal-note <?= $today_minutes >= $goal ? 'is-done' : '' ?>"><?= $today_minutes >= $goal ? icon('check-circle') . ' هدف امروز کامل شد؛ عالی بود!' : ($today_minutes > 0 ? e(minutes_fmt($goal - $today_minutes)) . ' تا هدف امروز مانده.' : 'امروز هنوز مطالعه‌ای ثبت نشده؛ با یک جلسهٔ کوتاه شروع کن.') ?></p>
      <div class="goal-meta">
        <span><?= icon('flame') ?> <?= e(fa($streak)) ?> روز پیاپی</span>
        <span><?= icon('users') ?> <span data-online><?= e(fa($online)) ?></span> نفر آنلاین</span>
        <a class="link-btn" href="<?= e(url('/settings?s=account')) ?>">تغییر هدف</a>
      </div>
    </article>
  </section>

  <section class="dash-columns-3 dash-mid">
    <article class="card week-card" aria-labelledby="weekTitle">
      <div class="card-head"><h3 id="weekTitle"><?= icon('calendar') ?> پیشرفت این هفته</h3><span class="muted small"><?= $week_total > 0 ? e(minutes_fmt($week_total)) : 'بدون داده' ?></span></div>
      <?= \App\Core\View::partial('dashboard/_week_bars', ['week' => $week, 'today' => $today]) ?>
    </article>
    <article class="card perf-card" aria-labelledby="perfTitle">
      <div class="card-head"><h3 id="perfTitle"><?= icon('trend') ?> خلاصهٔ عملکرد</h3><a class="link-btn" href="<?= e(url('/profile')) ?>">تحلیل کامل</a></div>
      <ul class="perf-list">
        <li><span class="perf-ic"><?= icon('award') ?></span><span>سطح</span><strong><?= e(fa((int)$level['level'])) ?> · <?= e($level['title']) ?></strong></li>
        <?php if ($level['next'] !== null): ?><li class="perf-sub"><span><?= e(minutes_fmt((int)$level['next_minutes'])) ?> تا سطح <?= e(fa((int)$level['level'] + 1)) ?> («<?= e($level['next']) ?>»)</span><span class="level-mini" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int)$level['progress'] ?>" aria-label="پیشرفت تا سطح بعد"><i style="width: <?= (int)$level['progress'] ?>%"></i></span></li><?php endif; ?>
        <li><span class="perf-ic"><?= icon('clock') ?></span><span>مجموع مطالعه</span><strong><?= $total > 0 ? e(minutes_fmt($total)) : 'بدون داده' ?></strong></li>
        <li><span class="perf-ic"><?= icon('calendar') ?></span><span>این ماه</span><strong><?= $month_total > 0 ? e(minutes_fmt($month_total)) : 'بدون داده' ?></strong></li>
        <li><span class="perf-ic"><?= icon('trophy') ?></span><span>بهترین روز</span><strong><?= $best !== null ? e(minutes_fmt((int)$best['minutes'])) : 'بدون داده' ?></strong></li>
      </ul>
      <?php $trendTotal = (int)array_sum(array_column($trend, 'minutes')); if ($trendTotal > 0): ?>
      <div class="sparkline" aria-hidden="true"><?php $n = count($trend); $maxT = max(1, max(array_column($trend, 'minutes'))); $pts = []; foreach ($trend as $i => $d) { $pts[] = sprintf('%.1f,%.1f', 100 * $i / max(1, $n - 1), 30 - 26 * $d['minutes'] / $maxT); } ?><svg viewBox="0 0 100 32" preserveAspectRatio="none"><polyline points="<?= implode(' ', $pts) ?>" fill="none" stroke="#6d28d9" stroke-width="1.6" stroke-linejoin="round" vector-effect="non-scaling-stroke"/></svg><span class="muted small">روند ۱۴ روز اخیر</span></div>
      <?php endif; ?>
    </article>
    <article class="card today-card" aria-labelledby="todayTitle">
      <div class="card-head"><h3 id="todayTitle"><?= icon('check-circle') ?> برنامهٔ امروز <span class="tab-count"><?= e(fa(count($tasks) + count($events))) ?></span></h3><a class="link-btn" href="<?= e(url('/calendar?day=' . $today)) ?>">تقویم</a></div>
      <?= \App\Core\View::partial('dashboard/_today', ['tasks' => $tasks, 'events' => $events, 'upcoming' => $upcoming, 'today' => $today]) ?>
    </article>
  </section>

  <?= \App\Core\View::partial('dashboard/_rooms', ['cards' => $cards, 'others' => $others, 'personal' => $personal]) ?>

  <section class="dash-columns dash-bottom">
    <article class="card" aria-labelledby="notifTitle">
      <div class="card-head"><h3 id="notifTitle"><?= icon('bell') ?> فعالیت‌های اخیر</h3><a class="link-btn" href="<?= e(url('/notifications')) ?>">همه</a></div>
      <?php if ($notifications === []): ?><p class="empty-inline">بدون داده — هنوز اعلانی نداری.</p><?php else: ?>
      <ul class="activity-list"><?php foreach ($notifications as $n): $unreadItem = $n['read_at'] === null; ?>
        <li class="activity-row <?= $unreadItem ? 'is-unread' : '' ?>">
          <a class="activity-main" href="<?= e(url($n['link'] !== '' ? $n['link'] : '/notifications')) ?>"><span class="notif-ic"><?= icon(['room' => 'users', 'break' => 'coffee', 'follow' => 'user-plus', 'system' => 'shield', 'plan' => 'calendar'][$n['type']] ?? 'bell') ?></span><span class="activity-body"><strong><?= e($n['title']) ?></strong><span class="muted small"><?= e($n['body']) ?></span><small class="muted"><?= e(time_ago((string)$n['created_at'])) ?></small></span></a>
          <?php if ($unreadItem): ?><form method="post" action="<?= e(url('/notifications/' . $n['id'] . '/read')) ?>" class="inline-form" data-ajax="1" data-reload="1"><?= csrf_field() ?><button class="link-btn" type="submit">خواندم</button></form><?php endif; ?>
        </li>
      <?php endforeach; ?></ul>
      <?php endif; ?>
    </article>
    <article class="card" aria-labelledby="sessTitle">
      <div class="card-head"><h3 id="sessTitle"><?= icon('history') ?> آخرین جلسه‌های مطالعه</h3><a class="link-btn" href="<?= e(url('/profile')) ?>">گزارش‌ها</a></div>
      <?php if ($sessions === []): ?><p class="empty-inline">بدون داده — هنوز جلسه‌ای ثبت نشده. با «شروع مطالعه» اولین جلسه را بساز.</p><?php else: ?>
      <ul class="session-list"><?php foreach ($sessions as $s): ?><li><span class="muted small"><?= e(jdatetime((string)$s['ended_at'])) ?></span><span><?= $s['room_name'] !== null ? e($s['room_name']) : 'میز شخصی' ?></span><strong><?= e(minutes_fmt((int)$s['minutes'])) ?></strong></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </article>
  </section>
</div>
