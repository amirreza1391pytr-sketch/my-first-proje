<?php /** @var string $quote @var array $grades @var array|mixed $old */ $old = is_array($old) ? $old : []; $errors = []; ?>
<section class="auth-wrap">
  <div class="auth-brand">
    <div class="auth-brand-inner">
      <div class="auth-logo"><?= brand_mark(64) ?></div>
      <h1><?= e(brand('fa')) ?></h1>
      <p class="auth-tagline">به جمع دانش‌آموزانی بپیوند که با هم، منظم و با زمان‌بندی واقعی مطالعه می‌کنند.</p>
      <figure class="quote-card"><blockquote>«<?= e($quote) ?>»</blockquote><figcaption>جملهٔ امروز</figcaption></figure>
      <ul class="auth-features">
        <li><?= icon('shield') ?> رمز عبور هش‌شده و نشست امن</li>
        <li><?= icon('calendar') ?> تقویم جلالی و برنامهٔ روزانه</li>
        <li><?= icon('trophy') ?> رتبه‌بندی روزانهٔ اتاق‌ها</li>
      </ul>
    </div>
  </div>
  <div class="auth-card">
    <?= \App\Core\View::partial('components/tabs', ['tabs' => [['id' => 'login', 'label' => 'ورود', 'href' => url('/login'), 'active' => false], ['id' => 'register', 'label' => 'ثبت‌نام', 'href' => url('/register'), 'active' => true]], 'prefix' => 'auth-', 'links' => true, 'label' => 'ورود یا ثبت‌نام', 'class' => 'auth-tabs']) ?>
    <h2>ساخت حساب</h2>
    <p class="muted">چند قدم تا اولین جلسهٔ مطالعه.</p>
    <form method="post" action="<?= e(url('/auth/register')) ?>" class="form" novalidate data-ajax="1">
      <?= csrf_field() ?>
      <div class="grid-2">
        <?= \App\Core\View::partial('components/form_field', ['name' => 'username', 'label' => 'نام کاربری (لاتین)', 'value' => $old['username'] ?? '', 'required' => true, 'errors' => $errors, 'hint' => '۳ تا ۳۲ نویسه: حروف کوچک لاتین، عدد، نقطه، خط تیره', 'extra' => 'dir="ltr" autocomplete="username" placeholder="example']) ?>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'name', 'label' => 'نام نمایشی', 'value' => $old['name'] ?? '', 'required' => true, 'errors' => $errors, 'extra' => 'autocomplete="name" maxlength="40"']) ?>
      </div>
      <div class="grid-2">
        <?= \App\Core\View::partial('components/form_field', ['name' => 'password', 'label' => 'رمز عبور', 'type' => 'password', 'required' => true, 'errors' => $errors, 'hint' => 'حداقل ۸ نویسه', 'extra' => 'dir="ltr" autocomplete="new-password"']) ?>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'password2', 'label' => 'تکرار رمز', 'type' => 'password', 'required' => true, 'errors' => $errors, 'extra' => 'dir="ltr" autocomplete="new-password"']) ?>
      </div>
      <div class="grid-2">
        <?= \App\Core\View::partial('components/form_field', ['name' => 'grade', 'label' => 'پایهٔ تحصیلی', 'type' => 'select', 'options' => array_combine($grades, $grades), 'value' => $old['grade'] ?? '', 'required' => true, 'errors' => $errors]) ?>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'city', 'label' => 'شهر (اختیاری)', 'value' => $old['city'] ?? '', 'errors' => $errors, 'extra' => 'maxlength="80"']) ?>
      </div>
      <?= \App\Core\View::partial('components/form_field', ['name' => 'school', 'label' => 'مدرسه (اختیاری)', 'value' => $old['school'] ?? '', 'errors' => $errors, 'extra' => 'maxlength="120"']) ?>
      <?= \App\Core\View::partial('components/form_field', ['name' => 'terms', 'label' => 'قوانین سایت (احترام، بدون فحش و توهین در گفتگوها) را می‌پذیرم.', 'type' => 'checkbox', 'required' => true, 'checked' => !empty($old['terms']), 'errors' => $errors]) ?>
      <button class="btn btn-primary btn-block" type="submit">ساخت حساب <?= icon('sparkles') ?></button>
    </form>
    <p class="auth-alt">قبلاً ثبت‌نام کرده‌ای؟ <a href="<?= e(url('/login')) ?>">وارد شو</a></p>
  </div>
</section>
