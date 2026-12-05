<?php /** @var \App\Models\Room $room @var array $themes @var array $old */ $errors = []; $topics = ['blue' => 'مطالعهٔ عمومی', 'gold' => 'ریاضی و فرمول', 'green' => 'تجربی و زیست', 'violet' => 'شخصی']; ?>
<div class="page page-narrow">
  <a class="back-link" href="<?= e(url('/rooms/' . $room->slug)) ?>"><?= icon('arrow-right') ?> بازگشت به اتاق</a>
  <section class="card form-card">
    <div class="card-head"><h2><?= icon('settings') ?> تنظیمات اتاق «<?= e($room->name) ?>»</h2><span class="chip chip-soft" dir="ltr"><?= e($room->code) ?></span></div>
    <form method="post" action="<?= e(url('/rooms/' . $room->slug . '/settings')) ?>" class="form">
      <?= csrf_field() ?>
      <?= \App\Core\View::partial('components/form_field', ['name' => 'name', 'label' => 'نام اتاق', 'value' => $room->name, 'required' => true, 'errors' => $errors, 'extra' => 'maxlength="60"']) ?>
      <?= \App\Core\View::partial('components/form_field', ['name' => 'description', 'label' => 'توضیح کوتاه', 'type' => 'textarea', 'value' => $room->description, 'errors' => $errors, 'extra' => 'maxlength="200" rows="2"']) ?>
      <div class="field"><label>تم تصویری</label>
        <div class="theme-picker"><?php foreach ($themes as $t): ?><label class="theme-opt"><input type="radio" name="theme" value="<?= e($t) ?>" <?= (string)$room->theme === $t ? 'checked' : '' ?>><span class="theme-thumb theme-<?= e($t) ?>"></span><span><?= e($topics[$t] ?? $t) ?></span></label><?php endforeach; ?></div>
      </div>
      <fieldset class="fieldset"><legend>شرط‌های اتاق</legend>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'is_public', 'label' => 'اتاق عمومی', 'type' => 'checkbox', 'checked' => (int)$room->is_public === 1, 'errors' => $errors]) ?>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'require_approval', 'label' => 'پیوستن با تأیید مدیر', 'type' => 'checkbox', 'checked' => (int)$room->require_approval === 1, 'errors' => $errors]) ?>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'chat_enabled', 'label' => 'گفتگوی اتاق فعال باشد', 'type' => 'checkbox', 'checked' => (int)$room->chat_enabled === 1, 'errors' => $errors]) ?>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'focus_mode', 'label' => 'حالت تمرکز', 'type' => 'checkbox', 'checked' => (int)$room->focus_mode === 1, 'errors' => $errors]) ?>
        <div class="grid-2">
          <?= \App\Core\View::partial('components/form_field', ['name' => 'min_daily_min', 'label' => 'حداقل مطالعهٔ روزانه (دقیقه)', 'type' => 'number', 'value' => (int)$room->min_daily_min, 'errors' => $errors, 'extra' => 'min="0" max="600"']) ?>
          <?= \App\Core\View::partial('components/form_field', ['name' => 'max_break_min', 'label' => 'بیشینهٔ استراحت (دقیقه)', 'type' => 'number', 'value' => (int)$room->max_break_min, 'errors' => $errors, 'extra' => 'min="1" max="120"']) ?>
        </div>
      </fieldset>
      <div class="inline-row"><button class="btn btn-primary" type="submit">ذخیرهٔ تغییرات</button><a class="btn btn-ghost" href="<?= e(url('/rooms/' . $room->slug)) ?>">انصراف</a></div>
    </form>
  </section>
  <section class="card danger-zone">
    <h3>حذف اتاق</h3>
    <p class="muted">حذف نرم است: اتاق از فهرست‌ها می‌رود اما همهٔ جلسه‌ها و پیام‌ها در پایگاه داده می‌مانند. برای تأیید عبارت <code dir="ltr">DELETE</code> را بنویس.</p>
    <form method="post" action="<?= e(url('/rooms/' . $room->slug . '/delete')) ?>" class="inline-row" data-confirm="مطمئنی؟ اتاق حذف می‌شود.">
      <?= csrf_field() ?><input name="confirm" dir="ltr" placeholder="DELETE" required autocomplete="off">
      <button class="btn btn-danger" type="submit"><?= icon('trash') ?> حذف اتاق</button>
    </form>
  </section>
</div>
