<?php
/**
 * «برنامهٔ امروز» در خانه: کارها (تیک/حذف بدون رفرش)، رویدادهای امروز و رویدادهای پیش رو — فشرده
 * @var array $tasks @var array $events @var array $upcoming @var string $today
 */
$types = \App\Models\CalendarEvent::TYPES;
$shown = array_slice($tasks, 0, 5);
?>
<?php if ($tasks === [] && $events === [] && $upcoming === []): ?>
  <p class="empty-inline">برنامه‌ای برای امروز نداری. از <a class="link-btn" href="<?= e(url('/calendar?day=' . $today)) ?>">تقویم</a> کار یا رویداد اضافه کن.</p>
<?php else: ?>
  <?php if ($shown !== []): ?>
  <ul class="mini-list task-list"><?php foreach ($shown as $t): ?>
    <li class="<?= (int)$t->is_done === 1 ? 'is-done' : '' ?>"><form method="post" action="<?= e(url('/calendar/tasks/' . $t->id . '/toggle')) ?>" class="inline-form" data-ajax="1" data-toggle="1"><?= csrf_field() ?><button class="check-box" type="submit" aria-pressed="<?= (int)$t->is_done === 1 ? 'true' : 'false' ?>" aria-label="انجام شد"><?= icon('check') ?></button></form>
      <span class="mini-title"><?= e($t->title) ?></span><?php if (trim((string)$t->subject) !== '' && (string)$t->subject !== 'عمومی'): ?><span class="muted small"><?= e($t->subject) ?></span><?php endif; ?></li>
  <?php endforeach; ?></ul>
  <?php endif; ?>
  <?php if ($events !== []): ?>
  <ul class="mini-list event-list"><?php foreach ($events as $ev): ?><li class="<?= $ev->done_at !== null ? 'is-done' : '' ?>"><span class="ev-type ev-<?= e($ev->type) ?>"><?= e($types[(string)$ev->type] ?? $ev->type) ?></span><span class="mini-title"><?= e($ev->title) ?></span><?php if ($ev->start_time): ?><span class="muted small" dir="ltr"><?= e(fa($ev->start_time)) ?></span><?php endif; ?></li><?php endforeach; ?></ul>
  <?php endif; ?>
  <?php if ($upcoming !== []): ?>
  <p class="muted small mini-head"><?= icon('flag') ?> پیش رو</p>
  <ul class="mini-list upcoming-list"><?php foreach ($upcoming as $u): ?><li><span class="ev-date"><?= e(fa(\App\Core\Jalali::format((string)$u->day))) ?></span><span class="ev-type ev-<?= e($u->type) ?>"><?= e($types[(string)$u->type] ?? $u->type) ?></span><span class="mini-title"><?= e($u->title) ?></span></li><?php endforeach; ?></ul>
  <?php endif; ?>
  <?php if (count($tasks) > 5): ?><p class="muted small"><?= e(fa(count($tasks) - 5)) ?> کار دیگر در <a class="link-btn" href="<?= e(url('/calendar?day=' . $today)) ?>">تقویم</a></p><?php endif; ?>
<?php endif; ?>
