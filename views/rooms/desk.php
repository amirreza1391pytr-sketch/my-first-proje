<?php /** @var \App\Models\StudySession|null $running @var int $today_minutes @var int $goal @var string $today_jalali @var array $tasks @var array $events @var \App\Models\BreakRequest|null $break_active */
$me = current_user(); $pct = min(100, (int)round(100 * $today_minutes / max(1, $goal))); ?>
<div class="page desk-page" data-page="desk" data-server-time="<?= (int)$server_time ?>" data-running-since="<?= e($running !== null ? (string)$running->started_at : '') ?>">
  <section class="hero-row">
    <div class="hero-text"><span class="eyebrow"><?= e($today_jalali) ?></span><h2>میز شخصی</h2><p class="muted">مطالعهٔ فردی با زمان سروری؛ حتی اگر صفحه را ببندی، جلسه باز می‌ماند و درست ثبت می‌شود.</p></div>
    <div class="hero-actions"><a class="btn btn-ghost" href="<?= e(url('/rooms')) ?>"><?= icon('users') ?> اتاق‌های گروهی</a></div>
  </section>

  <section class="desk-grid">
    <div class="card desk-timer" id="deskTimer">
      <div class="timer-display"><span class="timer-big" data-since="<?= e($running !== null ? (string)$running->started_at : '') ?>"><?= $running !== null ? '۰۰:۰۰:۰۰' : '۰۰:۰۰:۰۰' ?></span>
        <span class="timer-state" data-study-state><?= $running !== null ? 'در حال مطالعه — از ' . e(jdatetime((string)$running->started_at)) : 'آماده‌ای؟' ?></span></div>
      <div class="timer-actions">
        <form method="post" action="<?= e(url('/study/start')) ?>" class="inline-form" data-ajax="1" data-study="start" <?= $running !== null ? 'hidden' : '' ?>"><?= csrf_field() ?><button class="btn btn-accent btn-lg pressable" type="submit"><?= icon('play') ?> شروع مطالعه</button></form>
        <form method="post" action="<?= e(url('/study/stop')) ?>" class="inline-form" data-ajax="1" data-study="stop" <?= $running === null ? 'hidden' : '' ?>><?= csrf_field() ?><button class="btn btn-dark btn-lg pressable" type="submit"><?= icon('stop') ?> پایان مطالعه</button></form>
        <a class="btn btn-ghost" href="<?= e(url('/tools/lab?w=timer')) ?>"><?= icon('timer') ?> پومودورو</a>
      </div>
      <div class="timer-foot">
        <div class="progress" role="progressbar" aria-valuenow="<?= $pct ?>"><span style="width: <?= $pct ?>%"></span></div>
        <div class="goal-row"><span>امروز: <strong data-my-today><?= e(minutes_fmt($today_minutes)) ?></strong></span><span class="muted small">هدف: <?= e(minutes_fmt($goal)) ?></span>
          <a class="link-btn" href="<?= e(url('/settings?s=account')) ?>">تغییر هدف</a></div>
      </div>
    </div>

    <div class="card desk-tasks">
      <div class="card-head"><h3><?= icon('check-circle') ?> کارهای امروز <span class="tab-count"><?= e(fa(count($tasks))) ?></span></h3><a class="link-btn" href="<?= e(url('/calendar?day=' . $today)) ?>">تقویم</a></div>
      <form method="post" action="<?= e(url('/calendar/tasks')) ?>" class="inline-row task-add"><?= csrf_field() ?><input type="hidden" name="day" value="<?= e($today) ?>"><input name="title" placeholder="کار جدید…" maxlength="120" required><button class="btn btn-primary btn-sm" type="submit"><?= icon('plus') ?> افزودن</button></form>
      <?php if ($tasks === []): ?><p class="empty-inline">بدون داده — هنوز کاری اضافه نکرده‌ای.</p><?php else: ?>
      <ul class="task-list"><?php foreach ($tasks as $t): ?>
        <li class="<?= (int)$t->is_done === 1 ? 'is-done' : '' ?>"><form method="post" action="<?= e(url('/calendar/tasks/' . $t->id . '/toggle')) ?>" class="inline-form" data-ajax="1" data-toggle="1"><?= csrf_field() ?><button class="check-box" type="submit" aria-pressed="<?= (int)$t->is_done === 1 ? 'true' : 'false' ?>" aria-label="انجام شد"><?= icon('check') ?></button></form>
          <span class="task-title"><?= e($t->title) ?></span><span class="muted small"><?= e($t->subject) ?> · <?= e(fa((int)$t->minutes)) ?> دقیقه</span>
          <form method="post" action="<?= e(url('/calendar/tasks/' . $t->id . '/delete')) ?>" class="inline-form" data-confirm="حذف کار؟"><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="حذف"><?= icon('trash') ?></button></form></li>
      <?php endforeach; ?></ul><?php endif; ?>
    </div>

    <div class="card desk-events">
      <div class="card-head"><h3><?= icon('calendar') ?> رویدادهای امروز</h3><a class="link-btn" href="<?= e(url('/calendar')) ?>">همه</a></div>
      <?php if ($events === []): ?><p class="empty-inline">بدون داده — رویدادی برای امروز نیست.</p><?php else: ?>
      <ul class="event-list"><?php foreach ($events as $ev): ?><li class="<?= $ev->done_at !== null ? 'is-done' : '' ?>"><span class="ev-type ev-<?= e($ev->type) ?>"><?= e(\App\Models\CalendarEvent::TYPES[(string)$ev->type] ?? $ev->type) ?></span><span class="ev-title"><?= e($ev->title) ?></span><span class="muted small" dir="ltr"><?= e((string)($ev->start_time ?? '')) ?><?= $ev->end_time ? '–' . e((string)$ev->end_time) : '' ?></span>
        <form method="post" action="<?= e(url('/calendar/events/' . $ev->id . '/toggle')) ?>" class="inline-form" data-ajax="1" data-toggle="1"><?= csrf_field() ?><button class="check-box" type="submit" aria-label="انجام شد"><?= icon('check') ?></button></form></li><?php endforeach; ?></ul><?php endif; ?>
    </div>
  </section>
</div>
