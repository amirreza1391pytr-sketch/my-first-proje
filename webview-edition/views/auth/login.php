<?php /** @var string $quote @var string $next @var array $old */ $errors = []; ?>
<section class="auth-wrap">
  <div class="auth-brand">
    <div class="auth-brand-inner">
      <div class="auth-logo"><?= brand_mark(64) ?></div>
      <h1><?= e(brand('fa')) ?></h1>
      <p class="auth-tagline">پلتفرم مطالعهٔ هوشمند؛ اتاق‌های مطالعهٔ گروهی با حضور زنده، تایمر واقعی، تقویم جلالی و تحلیل پیشرفت — همه در یک‌جا.</p>
      <figure class="quote-card">
        <blockquote>«<?= e($quote) ?>»</blockquote>
        <figcaption>جملهٔ امروز</figcaption>
      </figure>
      <ul class="auth-features">
        <li><?= icon('users') ?> اتاق مطالعه با حضور زندهٔ اعضا</li>
        <li><?= icon('timer') ?> زمان‌بندی سمت سرور؛ حتی با بستن صفحه</li>
        <li><?= icon('chart') ?> تحلیل هفتگی و دستاوردها</li>
      </ul>
    </div>
  </div>
  <div class="auth-card">
    <?= \App\Core\View::partial('components/tabs', ['tabs' => [['id' => 'login', 'label' => 'ورود', 'href' => url('/login'), 'active' => true], ['id' => 'register', 'label' => 'ثبت‌نام', 'href' => url('/register'), 'active' => false]], 'prefix' => 'auth-', 'links' => true, 'label' => 'ورود یا ثبت‌نام', 'class' => 'auth-tabs']) ?>
    <h2>خوش برگشتی</h2>
    <p class="muted">وارد شو و مطالعهٔ امروزت را ادامه بده.</p>
    <form method="post" action="<?= e(url('/auth/login')) ?>" class="form" novalidate data-ajax="1">
      <?= csrf_field() ?>
      <?php if ($next !== ''): ?><input type="hidden" name="next" value="<?= e($next) ?>"><?php endif; ?>
      <?= \App\Core\View::partial('components/form_field', ['name' => 'username', 'label' => 'نام کاربری', 'value' => $old['username'] ?? '', 'required' => true, 'errors' => $errors, 'extra' => 'autocomplete="username" inputmode="latin" dir="ltr" placeholder="username"']); ?>
      <?= \App\Core\View::partial('components/form_field', ['name' => 'password', 'label' => 'رمز عبور', 'type' => 'password', 'required' => true, 'errors' => $errors, 'extra' => 'autocomplete="current-password" dir="ltr"']); ?>
      <button class="btn btn-primary btn-block" type="submit">ورود <?= icon('arrow-left') ?></button>
    </form>
    <p class="auth-alt">حساب نداری؟ <a href="<?= e(url('/register')) ?>">ثبت‌نام کن</a></p>
  </div>
</section>
