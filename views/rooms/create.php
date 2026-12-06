<?php /** @var array $themes @var array $old */ $old = is_array($old) ? $old : []; $errors = []; $topics = ['blue' => 'مطالعهٔ عمومی (آبی)', 'gold' => 'ریاضی و فرمول (طلایی)', 'green' => 'تجربی و زیست (سبز)', 'violet' => 'شخصی (بنفش)']; ?>
<div class="page page-narrow">
  <a class="back-link" href="<?= e(url('/rooms')) ?>"><?= icon('arrow-right') ?> بازگشت به سالن مطالعه</a>
  <section class="card form-card">
    <div class="card-head"><h2><?= icon('plus') ?> ایجاد اتاق جدید</h2></div>
    <form method="post" action="<?= e(url('/rooms')) ?>" class="form" data-ajax="1">
      <?= csrf_field() ?>
      <?= \App\Core\View::partial('components/form_field', ['name' => 'name', 'label' => 'نام اتاق', 'value' => $old['name'] ?? '', 'required' => true, 'errors' => $errors, 'extra' => 'maxlength="60" placeholder="مثلاً: شب‌امتحان ریاضی"']) ?>
      <?= \App\Core\View::partial('components/form_field', ['name' => 'description', 'label' => 'توضیح کوتاه', 'type' => 'textarea', 'value' => $old['description'] ?? '', 'errors' => $errors, 'extra' => 'maxlength="200" rows="2"']) ?>
      <div class="field"><label>تم تصویری</label>
        <div class="theme-picker"><?php foreach ($themes as $t): ?><label class="theme-opt"><input type="radio" name="theme" value="<?= e($t) ?>" <?= ($old['theme'] ?? 'blue') === $t ? 'checked' : '' ?>><span class="theme-thumb theme-<?= e($t) ?>"></span><span><?= e($topics[$t] ?? $t) ?></span></label><?php endforeach; ?></div>
      </div>
      <fieldset class="fieldset"><legend>شرط‌های اتاق</legend>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'is_public', 'label' => 'اتاق عمومی باشد (در «همهٔ اتاق‌ها» دیده شود)', 'type' => 'checkbox', 'checked' => array_key_exists('is_public', $old) ? !empty($old['is_public']) : true, 'errors' => $errors]) ?>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'require_approval', 'label' => 'پیوستن با تأیید مدیر', 'type' => 'checkbox', 'checked' => array_key_exists('require_approval', $old) ? !empty($old['require_approval']) : true, 'errors' => $errors]) ?>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'focus_mode', 'label' => 'حالت تمرکز (نمایش فقط اعضای در حال مطالعه)', 'type' => 'checkbox', 'checked' => !empty($old['focus_mode']), 'errors' => $errors]) ?>
        <div class="grid-2">
          <?= \App\Core\View::partial('components/form_field', ['name' => 'min_daily_min', 'label' => 'حداقل مطالعهٔ روزانه (دقیقه)', 'type' => 'number', 'value' => $old['min_daily_min'] ?? 60, 'errors' => $errors, 'extra' => 'min="0" max="600"']) ?>
          <?= \App\Core\View::partial('components/form_field', ['name' => 'max_break_min', 'label' => 'بیشینهٔ استراحت (دقیقه)', 'type' => 'number', 'value' => $old['max_break_min'] ?? 15, 'errors' => $errors, 'extra' => 'min="1" max="120"']) ?>
        </div>
      </fieldset>
      <div class="inline-row"><button class="btn btn-primary" type="submit">ساخت اتاق</button><a class="btn btn-ghost" href="<?= e(url('/rooms')) ?>">انصراف</a></div>
    </form>
  </section>
</div>
