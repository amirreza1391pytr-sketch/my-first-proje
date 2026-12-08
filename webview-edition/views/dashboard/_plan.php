<?php
/**
 * تب «برنامهٔ روزانه» داشبورد: کارها و رویدادهای امروز با افزودن/تیک/حذف بدون رفرش (فرم‌های data-ajax) + رویدادهای پیش رو
 * @var string $today @var array $tasks @var array $events @var array $upcoming
 */
$types = \App\Models\CalendarEvent::TYPES;
?>
<div class="stack">
  <div class="dash-columns">
    <section class="card desk-tasks">
      <div class="card-head"><h3><?= icon('check-circle') ?> کارهای امروز <span class="tab-count"><?= e(fa(count($tasks))) ?></span></h3><a class="link-btn" href="<?= e(url('/calendar?day=' . $today)) ?>">تقویم</a></div>
      <form method="post" action="<?= e(url('/calendar/tasks')) ?>" class="inline-row task-add" data-ajax="1" data-reload="1"><?= csrf_field() ?><input type="hidden" name="day" value="<?= e($today) ?>"><input name="title" placeholder="کار جدید…" maxlength="120" required aria-label="کار جدید"><input name="subject" placeholder="درس" maxlength="60" class="short" aria-label="درس"><button class="btn btn-primary btn-sm" type="submit"><?= icon('plus') ?> افزودن</button></form>
      <?php if ($tasks === []): ?><p class="empty-inline">بدون داده — هنوز کاری اضافه نکرده‌ای.</p><?php else: ?>
      <ul class="task-list"><?php foreach ($tasks as $t): ?>
        <li class="<?= (int)$t->is_done === 1 ? 'is-done' : '' ?>"><form method="post" action="<?= e(url('/calendar/tasks/' . $t->id . '/toggle')) ?>" class="inline-form" data-ajax="1" data-toggle="1"><?= csrf_field() ?><button class="check-box" type="submit" aria-pressed="<?= (int)$t->is_done === 1 ? 'true' : 'false' ?>" aria-label="انجام شد"><?= icon('check') ?></button></form>
          <span class="task-title"><?= e($t->title) ?></span><span class="muted small"><?= e($t->subject) ?> · <?= e(fa((int)$t->minutes)) ?> دقیقه</span>
          <form method="post" action="<?= e(url('/calendar/tasks/' . $t->id . '/delete')) ?>" class="inline-form" data-confirm="حذف کار؟"><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="حذف"><?= icon('trash') ?></button></form></li>
      <?php endforeach; ?></ul><?php endif; ?>
    </section>
    <section class="card desk-events">
      <div class="card-head"><h3><?= icon('calendar') ?> رویدادهای امروز <span class="tab-count"><?= e(fa(count($events))) ?></span></h3><a class="link-btn" href="<?= e(url('/calendar')) ?>">همه</a></div>
      <form method="post" action="<?= e(url('/calendar/events')) ?>" class="inline-row task-add" data-ajax="1" data-reload="1"><?= csrf_field() ?><input type="hidden" name="day" value="<?= e($today) ?>"><input type="hidden" name="type" value="plan"><input name="title" placeholder="عنوان رویداد…" maxlength="120" required aria-label="عنوان رویداد"><input type="time" name="start_time" aria-label="شروع"><input name="subject" placeholder="درس" maxlength="60" class="short" aria-label="درس"><button class="btn btn-primary btn-sm" type="submit"><?= icon('plus') ?> افزودن</button></form>
      <?php if ($events === []): ?><p class="empty-inline">بدون داده — رویدادی برای امروز نیست.</p><?php else: ?>
      <ul class="event-list"><?php foreach ($events as $ev): ?><li class="<?= $ev->done_at !== null ? 'is-done' : '' ?>"><span class="ev-type ev-<?= e($ev->type) ?>"><?= e($types[(string)$ev->type] ?? $ev->type) ?></span><span class="ev-title"><?= e($ev->title) ?></span><?php if ($ev->start_time): ?><span class="muted small" dir="ltr"><?= e(fa($ev->start_time)) ?></span><?php endif; ?>
        <form method="post" action="<?= e(url('/calendar/events/' . $ev->id . '/toggle')) ?>" class="inline-form" data-ajax="1" data-toggle="1"><?= csrf_field() ?><button class="check-box" type="submit" aria-label="انجام شد"><?= icon('check') ?></button></form></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </section>
  </div>
  <section class="card">
    <div class="card-head"><h3><?= icon('flag') ?> رویدادهای پیش رو</h3><a class="link-btn" href="<?= e(url('/calendar')) ?>">تقویم کامل</a></div>
    <?php if ($upcoming === []): ?><p class="empty-inline">بدون داده — رویداد یا امتحانی برای روزهای پیش رو ثبت نکرده‌ای.</p><?php else: ?>
    <ul class="upcoming-list"><?php foreach ($upcoming as $u): ?><li><span class="ev-date"><?= e(fa(\App\Core\Jalali::format((string)$u->day))) ?></span><span class="ev-type ev-<?= e($u->type) ?>"><?= e($types[(string)$u->type] ?? $u->type) ?></span><span><?= e($u->title) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
</div>
