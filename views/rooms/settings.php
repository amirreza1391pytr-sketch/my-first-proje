<?php /** @var \App\Models\Room $room @var array $themes @var array $old */ $errors = []; $topics = ['blue' => 'مطالعهٔ عمومی', 'gold' => 'ریاضی و فرمول', 'green' => 'تجربی و زیست', 'violet' => 'شخصی']; ?>
/** صفحهٔ مستقل تنظیمات اتاق — از همان partial تب «تنظیمات» داخل اتاق استفاده می‌کند (یک منبع) */ ?>
<div class="page page-narrow">
  <a class="back-link" href="<?= e(url('/rooms/' . $room->slug)) ?>"><?= icon('arrow-right') ?> بازگشت به اتاق</a>
  <?= \App\Core\View::partial('rooms/_settings_form', ['room' => $room, 'themes' => $themes, 'errors' => $errors]) ?>
</div>
