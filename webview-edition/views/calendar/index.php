<?php
/**
 * تقویم جلالی (نمای ماه) + برنامهٔ روز انتخابی + رویدادهای پیش رو + نمودار هفته
 * @var int $jy @var int $jm @var string $month_name @var array $cells @var string $today @var string $selected @var string $selected_jalali
 * @var array $prev @var array $next @var array $events @var array $tasks @var array $upcoming @var array $types @var array $week @var int $goal @var int $today_minutes @var int $streak @var \App\Models\StudySession|null $running
 */
$weekdays = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];
$q = static fn(array $extra): string => url('/calendar?' . http_build_query(array_merge(['y' => $jy, 'm' => $jm], $extra)));
?>
<div class="page calendar-page" data-page="calendar" data-today="<?= e($today) ?>" data-selected="<?= e($selected) ?>">
  <section class="hero-row">
    <div class="hero-text"><span class="eyebrow"><?= e(fa(\App\Core\Jalali::formatWithWeekday($today))) ?></span><h2>تقویم و برنامهٔ روزانه</h2>
      <p class="muted">برنامه، هدف، یادآوری و امتحان را روی روز بگذار؛ کارها را تیک بزن.</p></div>
    <div class="hero-actions"><a class="btn btn-ghost" href="<?= e(url('/tools?w=planner')) ?>"><?= icon('sparkles') ?> برنامه‌ریز هفتگی</a></div>
  </section>

  <div class="calendar-layout">
    <section class="card calendar-card">
      <div class="cal-head">
        <a class="icon-btn" href="<?= e($q(['y' => $prev['y'], 'm' => $prev['m']])) ?>" aria-label="ماه قبل"><?= icon('chevron-right') ?></a>
        <h3><?= e($month_name) ?></h3>
        <a class="icon-btn" href="<?= e($q(['y' => $next['y'], 'm' => $next['m']])) ?>" aria-label="ماه بعد"><?= icon('chevron-left') ?></a>
        <a class="link-btn" href="<?= e(url('/calendar')) ?>">امروز</a>
      </div>
      <div class="cal-grid cal-weekdays"><?php foreach ($weekdays as $w): ?><span><?= e($w) ?></span><?php endforeach; ?></div>
      <div class="cal-grid cal-days">
        <?php foreach ($cells as $c):
          $evCount = count($c['events']); $min = (int)$c['minutes'];
          $qs = 'y=' . $jy . '&m=' . $jm . '&day=' . $c['date']; ?>
          <a class="cal-day <?= $c['in_month'] ? '' : 'is-out' ?> <?= $c['is_today'] ? 'is-today' : '' ?> <?= $c['date'] === $selected ? 'is-selected' : '' ?>" href="<?= e(url('/calendar?' . $qs)) ?>" data-date="<?= e($c['date']) ?>">
            <span class="cal-num"><?= e(fa($c['jd'])) ?></span>
            <?php if ($evCount > 0): ?><span class="cal-dots"><?php foreach (array_slice($c['events'], 0, 3) as $ev): ?><i class="dot ev-<?= e($ev['type']) ?>"></i><?php endforeach; ?></span><?php endif; ?>
            <?php if ($c['tasks'] > 0): ?><span class="cal-tasks"><?= e(fa($c['tasks_done'])) ?>/<?= e(fa($c['tasks'])) ?></span><?php endif; ?>
            <?php if ($min > 0): ?><span class="cal-min" title="مطالعهٔ روز"><?= e(fa(intdiv($min, 60))) ?>س<?= $min % 60 > 0 ? e(fa($min % 60)) . 'د' : '' ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    </section>

    <aside class="calendar-side">
      <section class="card week-card">
        <div class="card-head"><h3>مطالعهٔ این هفته</h3><span class="muted small">هدف روزانه <?= e(fa($goal)) ?> دقیقه</span></div>
        <div class="bar-chart small">
          <?php $mx = max(1, max(array_column($week, 'minutes'))); foreach ($week as $d): ?><div class="bar-col <?= $d['future'] ? 'is-future' : '' ?>" title="<?= e($d['label']) ?>: <?= e(minutes_fmt($d['minutes'])) ?>"><div class="bar" style="height: <?= (int)round(100 * $d['minutes'] / $mx) ?>%"></div><span class="bar-label"><?= e(mb_substr($d['label'], 0, 1)) ?></span></div><?php endforeach; ?>
        </div>
        <div class="mini-stats"><span>امروز <strong><?= e(minutes_fmt($today_minutes)) ?></strong></span><span>زنجیره <strong><?= $streak > 0 ? e(fa($streak)) . ' روز' : 'بدون داده' ?></strong></span></div>
      </section>
      <section class="card">
        <div class="card-head"><h3>رویدادهای پیش رو</h3></div>
        <?php if ($upcoming === []): ?><p class="empty-inline">بدون داده</p><?php else: ?>
        <ul class="upcoming-list"><?php foreach ($upcoming as $u): ?><li><span class="ev-date"><?= e(fa(\App\Core\Jalali::format((string)$u->day))) ?></span><span class="ev-type ev-<?= e($u->type) ?>"><?= e($types[(string)$u->type] ?? $u->type) ?></span><span><?= e($u->title) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
      </section>
    </aside>
  </div>

  <section class="card day-card" id="dayCard" data-day="<?= e($selected) ?>">
    <div class="card-head"><h3>برنامهٔ <?= e($selected_jalali) ?></h3>
      <form method="post" action="<?= e(url('/calendar/events')) ?>" class="inline-row event-add" id="eventForm" data-ajax="1">
        <?= csrf_field() ?><input type="hidden" name="day" value="<?= e($selected) ?>">
        <input type="hidden" name="type" value="plan"><input name="title" placeholder="عنوان رویداد…" maxlength="120" required>
        <input type="time" name="start_time" aria-label="شروع"><input type="time" name="end_time" aria-label="پایان">
        <input name="subject" placeholder="درس" maxlength="60" class="short">
        <button class="btn btn-primary btn-sm" type="submit"><?= icon('plus') ?> افزودن</button>
      </form>
    </div>
    <div class="day-grid">
      <div>
        <h4>رویدادها <span class="tab-count"><?= e(fa(count($events))) ?></span></h4>
        <?php if ($events === []): ?><p class="empty-inline">بدون داده — برای این روز رویدادی نیست.</p><?php else: ?>
        <ul class="event-list">
          <?php foreach ($events as $ev): ?>
          <li class="<?= $ev->done_at !== null ? 'is-done' : '' ?> ev-<?= e($ev->type) ?>" data-id="<?= e($ev->id) ?>">
            <form method="post" action="<?= e(url('/calendar/events/' . $ev->id . '/toggle')) ?>" class="inline-form" data-ajax="1" data-toggle="1"><?= csrf_field() ?><button class="check-box" type="submit" aria-label="انجام شد"><?= icon('check') ?></button></form>
            <div class="ev-main"><span class="ev-title"><?= e($ev->title) ?></span><span class="ev-meta"><span class="ev-type ev-<?= e($ev->type) ?>"><?= e($types[(string)$ev->type] ?? $ev->type) ?></span><?php if ($ev->start_time): ?><span dir="ltr"><?= e(fa($ev->start_time)) ?><?= $ev->end_time ? ' – ' . e(fa($ev->end_time)) : '' ?></span><?php endif; ?><?php if ($ev->subject): ?><span><?= e($ev->subject) ?></span><?php endif; ?><?php if ($ev->body): ?><span class="muted"><?= e($ev->body) ?></span><?php endif; ?></span></div>
            <div class="ev-actions">
              <button class="icon-btn ev-edit" type="button" title="ویرایش" data-id="<?= e($ev->id) ?>" data-title="<?= e($ev->title) ?>" data-type="<?= e($ev->type) ?>" data-start="<?= e((string)$ev->start_time) ?>" data-end="<?= e((string)$ev->end_time) ?>" data-subject="<?= e($ev->subject) ?>" data-body="<?= e($ev->body) ?>"><?= icon('edit') ?></button>
              <form method="post" action="<?= e(url('/calendar/events/' . $ev->id . '/delete')) ?>" class="inline-form" data-confirm="حذف رویداد؟" data-ajax="1"><?= csrf_field() ?><button class="icon-btn" type="submit" title="حذف"><?= icon('trash') ?></button></form>
            </div>
          </li>
          <?php endforeach; ?>
        </ul><?php endif; ?>
      </div>
      <div>
        <h4>کارها <span class="tab-count"><?= e(fa(count($tasks))) ?></span></h4>
        <form method="post" action="<?= e(url('/calendar/tasks')) ?>" class="inline-row task-add" data-ajax="1"><?= csrf_field() ?><input type="hidden" name="day" value="<?= e($selected) ?>"><input name="title" placeholder="کار جدید…" maxlength="120" required><input name="subject" placeholder="درس" maxlength="60" class="short"><button class="btn btn-primary btn-sm" type="submit"><?= icon('plus') ?></button></form>
        <?php if ($tasks === []): ?><p class="empty-inline">بدون داده</p><?php else: ?>
        <ul class="task-list"><?php foreach ($tasks as $t): ?><li class="<?= (int)$t->is_done === 1 ? 'is-done' : '' ?>"><form method="post" action="<?= e(url('/calendar/tasks/' . $t->id . '/toggle')) ?>" class="inline-form" data-ajax="1" data-toggle="1"><?= csrf_field() ?><button class="check-box" type="submit" aria-label="انجام شد"><?= icon('check') ?></button></form><span class="task-title"><?= e($t->title) ?></span><span class="muted small"><?= e($t->subject) ?> · <?= e(fa((int)$t->minutes)) ?> دقیقه</span><form method="post" action="<?= e(url('/calendar/tasks/' . $t->id . '/delete')) ?>" class="inline-form" data-confirm="حذف کار؟" data-ajax="1"><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="حذف"><?= icon('trash') ?></button></form></li><?php endforeach; ?></ul><?php endif; ?>
      </div>
    </div>
  </section>

  <div class="modal" id="eventModal" hidden>
    <div class="modal-card">
      <div class="modal-head"><h3>ویرایش رویداد</h3><button class="icon-btn" type="button" data-close-modal aria-label="بستن"><?= icon('x') ?></button></div>
      <form method="post" id="eventEditForm" class="form">
        <?= csrf_field() ?>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'title', 'label' => 'عنوان', 'value' => '', 'required' => true, 'errors' => [], 'extra' => 'maxlength="120"']) ?>
        <div class="grid-2">
          <?= \App\Core\View::partial('components/form_field', ['name' => 'type', 'label' => 'نوع', 'type' => 'select', 'options' => $types, 'value' => 'plan', 'errors' => []]) ?>
          <?= \App\Core\View::partial('components/form_field', ['name' => 'subject', 'label' => 'درس', 'value' => '', 'errors' => [], 'extra' => 'maxlength="60"']) ?>
        </div>
        <div class="grid-2">
          <?= \App\Core\View::partial('components/form_field', ['name' => 'start_time', 'label' => 'شروع', 'type' => 'time', 'value' => '', 'errors' => []]) ?>
          <?= \App\Core\View::partial('components/form_field', ['name' => 'end_time', 'label' => 'پایان', 'type' => 'time', 'value' => '', 'errors' => []]) ?>
        </div>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'body', 'label' => 'توضیح', 'type' => 'textarea', 'value' => '', 'errors' => [], 'extra' => 'rows="2" maxlength="1000"']) ?>
        <div class="inline-row"><button class="btn btn-primary" type="submit">ذخیره</button><button class="btn btn-ghost" type="button" data-close-modal>انصراف</button></div>
      </form>
    </div>
  </div>
</div>
