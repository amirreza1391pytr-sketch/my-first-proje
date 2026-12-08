<?php
/** @var array $state @var array|null $report @var array $env @var array $form @var string $config_file @var array $writable @var bool $locked @var string $log_dir @var array $log_tail */
$installed = (bool)$state['installed']; $configured = (bool)$state['configured'];
$tables = is_array($state['tables'] ?? null) ? $state['tables'] : [];
$dbError = isset($state['tables']['error']) ? (string)$state['tables']['error'] : '';
if ($dbError !== '') { $tables = []; }
?>
<section class="install-wrap">
  <?= \App\Core\View::partial('components/flash') ?>
  <?php if ($dbError !== ''): ?><div class="flash flash-error" role="alert"><?= icon('alert') ?><span>اتصال به پایگاه داده با تنظیمات ذخیره‌شده برقرار نشد: <code dir="ltr"><?= e($dbError) ?></code></span></div><?php endif; ?>
  <div class="install-head">
    <div class="auth-logo"><?= icon('database') ?></div>
    <h1>نصب <?= e(brand('fa')) ?></h1>
    <p class="muted">ساخت جداول، افزودن ستون‌های جدید و انتقال داده‌های نسخهٔ قبلی — <strong>بدون حذف هیچ داده‌ای</strong>. این صفحه را می‌توان چند بار اجرا کرد.</p>
    <div class="install-status">
      <span class="chip <?= $configured ? 'chip-live' : 'chip-soft' ?>"><?= $configured ? 'تنظیمات دیتابیس موجود است' : 'تنظیمات دیتابیس موجود نیست' ?></span>
      <span class="chip <?= $installed ? 'chip-live' : 'chip-soft' ?>"><?= $installed ? 'نصب‌شده' : 'نصب نشده' ?></span>
      <?php if (!empty($state['marker'])): ?><span class="chip chip-muted">آخرین اجرا: <?= e(jdatetime((string)$state['marker'])) ?></span><?php endif; ?>
    </div>
    <?php if (!$configured): ?><p class="muted small">فایل <code dir="ltr">config/database.php</code> هنوز ساخته نشده (عمداً در پروژه نیست، چون رمز دیتابیس داخلش می‌رود). فرم زیر را پر کن تا خودش ساخته شود، یا <code dir="ltr">config/database.sample.php</code> را به <code dir="ltr">config/database.php</code> کپی کن و مقادیر را بنویس.</p><?php endif; ?>
  </div>

  <?php if ($report !== null): ?>
  <div class="card install-report">
    <h2>گزارش آخرین اجرا</h2>
    <ul class="report-list">
      <li>فایل تنظیمات: <?php if (!empty($report['config']['ok'])): ?><span class="ok">نوشته شد در <?= e(str_replace(\App\Core\Config::root(), '…', (string)$report['config']['file'])) ?></span> (<?= !empty($report['config']['outside_root']) ? 'خارج از ریشهٔ عمومی' : 'داخل پروژه؛ با config/.htaccess محافظت می‌شود' ?>)<?php else: ?><span class="bad">نوشته نشد؛ محتوای زیر را دستی در فایل تنظیمات بگذار</span><pre><?= e((string)($report['config']['content'] ?? '')) ?></pre><?php endif; ?></li>
      <li>جداول ساخته‌شده: <strong><?= $report['schema']['created'] === [] ? '—' : e(implode('، ', $report['schema']['created'])) ?></strong></li>
      <li>ستون‌های افزوده‌شده: <?php $al = $report['schema']['altered']; if ($al === []): ?>—<?php else: foreach ($al as $t => $cols): ?><strong><?= e($t) ?></strong>: <?= e(implode('، ', $cols)) ?> <?php endforeach; endif; ?></li>
      <li>قیدهای خارجی نسخهٔ قبلی (به groups) حذف‌شده: <strong><?= ($report['schema']['dropped_fks'] ?? []) === [] ? '—' : e(implode('، ', (array)$report['schema']['dropped_fks'])) ?></strong></li>
      <li>انتقال داده‌های نسخهٔ قبلی: <?php foreach ((array)$report['migrated'] as $k => $n): ?><span class="chip chip-soft"><?= e($k) ?>: <?= e(fa((int)$n)) ?></span> <?php endforeach; ?></li>
      <?php $errs = array_merge($report['schema']['errors'] ?? [], $report['errors'] ?? []); if ($errs !== []): ?><li class="bad">خطاها: <?= e(implode(' | ', $errs)) ?></li><?php endif; ?>
    </ul>
    <div class="install-actions">
      <a class="btn btn-primary" href="<?= e(url('/register')) ?>">ساخت حساب مدیر</a>
      <a class="btn btn-ghost" href="<?= e(url('/login')) ?>">ورود</a>
    </div>
    <p class="muted small">برای دسترسی مدیریت: در فرم زیر «نام کاربری مدیر» را بنویس و دوباره اجرا کن (یا از /install با حساب مدیر).</p>
  </div>
  <?php endif; ?>

  <div class="install-grid">
    <form method="post" action="<?= e(url('/install')) ?>" class="card form">
      <?= csrf_field() ?>
      <h2><?= $installed ? 'اجرای مجدد (به‌روزرسانی ساختار / مهاجرت)' : '۱) اتصال به پایگاه داده' ?></h2>
      <div class="grid-2">
        <?= \App\Core\View::partial('components/form_field', ['name' => 'DB_HOST', 'label' => 'میزبان MySQL', 'value' => $form['DB_HOST'], 'required' => true, 'errors' => [], 'extra' => 'dir="ltr"']) ?>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'DB_PORT', 'label' => 'پورت', 'type' => 'number', 'value' => $form['DB_PORT'], 'errors' => [], 'extra' => 'dir="ltr" min="1" max="65535"']) ?>
      </div>
      <div class="grid-2">
        <?= \App\Core\View::partial('components/form_field', ['name' => 'DB_NAME', 'label' => 'نام پایگاه داده', 'value' => $form['DB_NAME'], 'required' => true, 'errors' => [], 'extra' => 'dir="ltr"']) ?>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'DB_USER', 'label' => 'نام کاربری MySQL', 'value' => $form['DB_USER'], 'required' => true, 'errors' => [], 'extra' => 'dir="ltr" autocomplete="off"']) ?>
      </div>
      <div class="grid-2">
        <?= \App\Core\View::partial('components/form_field', ['name' => 'DB_PASS', 'label' => 'رمز MySQL', 'type' => 'password', 'value' => '', 'errors' => [], 'hint' => $configured ? 'خالی = همان رمز ذخیره‌شده' : 'فقط در فایل تنظیمات ذخیره می‌شود', 'extra' => 'dir="ltr" autocomplete="new-password"']) ?>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'DB_PREFIX', 'label' => 'پیشوند جداول', 'value' => $form['DB_PREFIX'], 'errors' => [], 'extra' => 'dir="ltr" pattern="[a-z0-9_]{0,10}"']) ?>
      </div>
      <div class="grid-2">
        <?= \App\Core\View::partial('components/form_field', ['name' => 'TEST_KEY', 'label' => 'کلید تست (برای /test)', 'value' => '', 'errors' => [], 'hint' => 'رشتهٔ تصادفی ≥۱۶ نویسه؛ خالی = مقدار قبلی حفظ می‌شود', 'extra' => 'dir="ltr" autocomplete="off"']) ?>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'admin_username', 'label' => 'نام کاربری مدیر (اختیاری)', 'value' => '', 'errors' => [], 'hint' => 'این کاربر نقش admin می‌گیرد', 'extra' => 'dir="ltr" autocomplete="off"']) ?>
      </div>
      <?php if ($locked): ?>
        <p class="notice"><?= icon('lock') ?> نصب قبلاً انجام شده. برای اجرای مجدد با حساب مدیر وارد شو، یا کلید TEST_KEY را این‌جا بنویس:</p>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'install_key', 'label' => 'کلید TEST_KEY', 'type' => 'password', 'value' => '', 'errors' => [], 'extra' => 'dir="ltr" autocomplete="off"']) ?>
      <?php endif; ?>
      <button class="btn btn-primary" type="submit"><?= icon('database') ?> <?= $installed ? 'اجرای مجدد نصب (بدون حذف داده)' : 'نصب' ?></button>
    </form>

    <div class="card">
      <h2>۲) وضعیت محیط</h2>
      <table class="table">
        <tr><th>بررسی</th><th>نتیجه</th><th>اطلاعات</th></tr>
        <?php foreach ($env as [$n, $info, $ok]): ?><tr><td><?= e($n) ?></td><td><?= $ok ? '<span class="ok">✔</span>' : '<span class="bad">✘</span>' ?></td><td><?= e((string)$info) ?></td></tr><?php endforeach; ?>
        <?php foreach ($writable as $k => $v): ?><tr><td>نوشتن در <?= e($k) ?></td><td><?= $v === 'قابل نوشتن' ? '<span class="ok">✔</span>' : '<span class="bad">✘</span>' ?></td><td><?= e($v) ?></td></tr><?php endforeach; ?>
      </table>
      <h2>۳) جداول (۱۸)</h2>
      <?php if ($tables === []): ?><p class="muted">هنوز وصل نشده‌ایم؛ بعد از نصب، وضعیت ۱۸ جدول این‌جا می‌آید.</p>
      <?php else: ?>
      <ul class="table-status"><?php foreach ($tables as $t => $st): ?><li class="<?= ($st['status'] ?? '') === 'ok' ? 'ok' : 'bad' ?>"><?= e($t) ?> <small><?= e(fa((int)($st['rows'] ?? 0))) ?> ردیف · <?= e((string)($st['status'] ?? '')) ?></small></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <p class="muted small">فایل تنظیمات: <code dir="ltr"><?= e(str_replace(\App\Core\Config::root(), '…', $config_file)) ?></code></p>
    </div>
  </div>

  <div class="card install-log">
    <h2>۴) آخرین خطاهای ثبت‌شده</h2>
    <p class="muted small">مسیر لاگ: <code dir="ltr"><?= e($log_dir) ?></code> — اگر نصب کامل نشد، خط‌های زیر علت را نشان می‌دهند (همین بخش را برای بررسی بفرست).</p>
    <?php if ($log_tail === []): ?><p class="muted">هنوز خطایی ثبت نشده است.</p>
    <?php else: ?><pre dir="ltr"><?= e(implode("\n", $log_tail)) ?></pre><?php endif; ?>
  </div>
</section>
