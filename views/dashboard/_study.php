<?php
/**
 * کارت «وضعیت مطالعه» در خانه: جلسهٔ جاری (تایمر زنده + پایان) یا دکمهٔ شروع؛ چند واقعیت کلیدی روز
 * @var \App\Models\StudySession|null $running @var int $today_minutes @var int $streak @var array $level @var array|null $best @var \App\Models\Room|null $runRoom
 */
$roomName = $running !== null ? ($runRoom !== null ? $runRoom->name : 'میز شخصی') : '';
?>
<article class="card study-status glass" aria-labelledby="studyTitle">
  <div class="card-head">
    <h3 id="studyTitle"><?= icon('book') ?> وضعیت مطالعه</h3>
    <span class="chip <?= $running !== null ? 'chip-live' : 'chip-soft' ?>" data-study-state><?= $running !== null ? 'در حال مطالعه' : 'آماده‌ای؟' ?></span>
  </div>
  <div class="study-body">
    <div class="study-timer">
      <?php if ($running !== null): ?>
        <span class="timer-big live-timer" data-since="<?= e((string)$running->started_at) ?>">۰۰:۰۰:۰۰</span>
        <small class="muted">از <?= e(fa(\App\Core\Jalali::explainUtc((string)$running->started_at)['time'])) ?> · <?= e($roomName) ?></small>
      <?php else: ?>
        <span class="timer-big is-idle">—:—</span>
        <small class="muted"><?= $today_minutes > 0 ? 'امروز ' . e(minutes_fmt($today_minutes)) . ' مطالعه کرده‌ای.' : 'امروز هنوز جلسه‌ای شروع نکرده‌ای.' ?></small>
      <?php endif; ?>
    </div>
    <div class="study-actions">
      <form method="post" action="<?= e(url('/study/start')) ?>" class="inline-form" data-ajax="1" data-study="start" <?= $running !== null ? 'hidden' : '' ?>><?= csrf_field() ?><button class="btn btn-accent btn-lg pressable" type="submit"><?= icon('play') ?> شروع مطالعه</button></form>
      <form method="post" action="<?= e(url('/study/stop')) ?>" class="inline-form" data-ajax="1" data-study="stop" <?= $running === null ? 'hidden' : '' ?>><?= csrf_field() ?><button class="btn btn-dark btn-lg pressable" type="submit"><?= icon('stop') ?> پایان جلسه</button></form>
      <a class="btn btn-ghost" href="<?= e(url('/rooms')) ?>"><?= icon('users') ?> اتاق‌های مطالعه</a>
    </div>
  </div>
  <ul class="fact-row" aria-label="خلاصهٔ امروز">
    <li><strong><?= e(fa($today_minutes)) ?> <small>دقیقه</small></strong><span>امروز</span></li>
    <li><strong><?= e(fa($streak)) ?> <small>روز</small></strong><span>پیاپی</span></li>
    <li><strong><?= e($level['title']) ?></strong><span>سطح <?= e(fa((int)$level['level'] + 1)) ?></span></li>
    <li><strong><?= $best !== null ? e(minutes_fmt((int)$best['minutes'])) : '—' ?></strong><span>بهترین روز</span></li>
  </ul>
</article>
