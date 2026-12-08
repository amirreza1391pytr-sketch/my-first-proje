<?php
/**
 * تنظیمات: حساب / آواتار / امنیت / اعلان‌ها / ظاهر
 * @var \App\Models\User $user @var array $grades @var array $settings @var array $sessions @var string $current_sid @var string $section @var int $max_upload @var bool $gd
 */
$sections = ['account' => ['user', 'حساب کاربری'], 'avatar' => ['camera', 'عکس پروفایل'], 'security' => ['lock', 'امنیت و نشست‌ها'], 'notifications' => ['bell', 'اعلان‌ها'], 'appearance' => ['eye', 'ظاهر'], 'app' => ['smartphone', 'اپلیکیشن']];
$errors = [];
?>
<div class="page settings-page" data-page="settings">
  <section class="hero-row"><div class="hero-text"><span class="eyebrow">تنظیمات</span><h2>حساب و ترجیحات</h2></div></section>
  <?php /* بخش‌های تنظیمات: کامپوننت مشترک تب‌ها در حالت پیوند (هر بخش از سرور؛ ناوبری بدون رفرش با nav.js) */ ?>
  <?php if ((string)$user->role === 'admin'): ?><a class="btn btn-ghost btn-sm settings-admin-link" href="<?= e(url('/admin')) ?>"><?= icon('shield') ?> مدیریت سایت</a><?php endif; ?>
  <?= \App\Core\View::partial('components/tabs', ['tabs' => array_map(static fn($k, $s): array => ['id' => $k, 'label' => $s[1], 'icon' => $s[0], 'href' => url('/settings?s=' . $k), 'active' => $section === $k], array_keys($sections), $sections), 'variant' => 'underline', 'prefix' => 'set-', 'url_key' => 's', 'links' => true, 'label' => 'بخش‌های تنظیمات', 'class' => 'settings-tabs']) ?>


    <div class="settings-body">
      <?php if ($section === 'app' && \App\Core\View::appMode()): ?>
      <section class="card"><div class="card-head"><h3><?= icon('smartphone') ?> اپلیکیشن</h3><span class="chip chip-soft">نسخهٔ <?= e((string)\App\Core\Config::get('app.version', '')) ?></span></div>
        <p class="muted">شما از داخل اپلیکیشن <?= e(brand('fa')) ?> وارد شده‌ای؛ نیازی به نصب نیست. صفحه‌ها همیشه آخرین نسخه را نشان می‌دهند.</p>
      </section>
      <?php elseif ($section === 'app'): ?>
      <section class="card"><div class="card-head"><h3><?= icon('smartphone') ?> نصب <?= e(brand('fa')) ?> روی دستگاه</h3><span class="chip chip-soft" data-install-status>در حال بررسی…</span></div>
        <p class="muted">درس باکس یک وب‌اپلیکیشن (PWA) است: روی اندروید، آیفون و دسکتاپ نصب می‌شود، مثل یک اپ باز می‌شود و صفحه‌های عمومی را آفلاین هم نشان می‌دهد. وقتی نسخهٔ جدید منتشر شود، همین‌جا به تو خبر می‌دهیم.</p>
        <div class="inline-row" style="margin-top:12px">
          <button class="btn btn-primary" type="button" data-install-btn><?= icon('download') ?> <span data-install-label>دانلود روی این دستگاه</span></button>
          <button class="btn btn-ghost" type="button" data-sw-check><?= icon('refresh') ?> بررسی نسخهٔ جدید</button>
          <button class="btn btn-ghost" type="button" data-pwa-diag-run><?= icon('wifi') ?> بررسی وضعیت نصب</button>
        </div>
        <ul class="diag-list" data-pwa-diag aria-live="polite" aria-label="وضعیت نصب اپلیکیشن"><li class="diag-item"><span class="muted small">در حال بررسی…</span></li></ul>
        <p class="muted small" style="margin-top:8px">خروجی کامل سمت سرور (برای ارسال به پشتیبانی): <a href="<?= e(url('/pwa-diag')) ?>" target="_blank" rel="noopener" dir="ltr"><?= e(url('/pwa-diag')) ?></a></p>
        <p class="hint muted small" style="margin-top:10px">آیفون: Share ← Add to Home Screen · اندروید/دسکتاپ: منوی مرورگر ← «نصب برنامه»</p>
      </section>
      <?php elseif ($section === 'account'): ?>
      <section class="card"><div class="card-head"><h3>حساب کاربری</h3><span class="muted small" dir="ltr">@<?= e($user->username) ?></span></div>
        <form method="post" action="<?= e(url('/settings/account')) ?>" class="form" data-ajax="1">
          <?= csrf_field() ?>
          <div class="grid-2">
            <?= \App\Core\View::partial('components/form_field', ['name' => 'name', 'label' => 'نام نمایشی', 'value' => $user->name, 'required' => true, 'errors' => $errors, 'extra' => 'maxlength="40"']) ?>
            <?= \App\Core\View::partial('components/form_field', ['name' => 'grade', 'label' => 'پایهٔ تحصیلی', 'type' => 'select', 'options' => array_combine($grades, $grades), 'value' => $user->grade, 'errors' => $errors]) ?>
          </div>
          <div class="grid-2">
            <?= \App\Core\View::partial('components/form_field', ['name' => 'school', 'label' => 'مدرسه', 'value' => $user->school, 'errors' => $errors, 'extra' => 'maxlength="120"']) ?>
            <?= \App\Core\View::partial('components/form_field', ['name' => 'city', 'label' => 'شهر', 'value' => $user->city, 'errors' => $errors, 'extra' => 'maxlength="80"']) ?>
          </div>
          <div class="grid-2">
            <?= \App\Core\View::partial('components/form_field', ['name' => 'email', 'label' => 'ایمیل (اختیاری)', 'type' => 'email', 'value' => $user->email, 'errors' => $errors, 'extra' => 'dir="ltr" maxlength="120"']) ?>
            <?= \App\Core\View::partial('components/form_field', ['name' => 'phone', 'label' => 'تماس (اختیاری)', 'value' => $user->phone, 'errors' => $errors, 'extra' => 'dir="ltr" maxlength="30"']) ?>
          </div>
          <?= \App\Core\View::partial('components/form_field', ['name' => 'bio', 'label' => 'دربارهٔ من', 'type' => 'textarea', 'value' => $user->bio, 'errors' => $errors, 'extra' => 'rows="2" maxlength="200"']) ?>
          <div class="grid-2">
            <?= \App\Core\View::partial('components/form_field', ['name' => 'daily_goal_min', 'label' => 'هدف مطالعهٔ روزانه (دقیقه)', 'type' => 'number', 'value' => (int)$user->daily_goal_min, 'required' => true, 'errors' => $errors, 'extra' => 'min="15" max="900" step="15"']) ?>
            <?= \App\Core\View::partial('components/form_field', ['name' => 'exam_date', 'label' => 'تاریخ آزمون (میلادی؛ برای شمارش معکوس)', 'type' => 'date', 'value' => (string)($user->exam_date ?? ''), 'errors' => $errors, 'extra' => 'dir="ltr"', 'hint' => 'خالی = ۲۹ خردادِ سال بعد (آزمون تیزهوشان)']) ?>
          </div>
          <button class="btn btn-primary" type="submit">ذخیرهٔ مشخصات</button>
        </form>
      </section>

      <?php elseif ($section === 'avatar'): ?>
      <section class="card"><div class="card-head"><h3>عکس پروفایل</h3></div>
        <div class="avatar-editor">
          <div class="avatar-preview"><?= avatar_html($user, 120) ?></div>
          <div>
            <form method="post" action="<?= e(url('/settings/avatar')) ?>" enctype="multipart/form-data" class="form" data-ajax="1">
              <?= csrf_field() ?>
              <div class="field"><label for="avatarFile">فایل تصویر (JPEG/PNG/WebP؛ حداکثر <?= e(fa(intdiv($max_upload, 1024 * 1024))) ?> مگابایت)</label>
                <input id="avatarFile" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required></div>
              <p class="muted small"><?= $gd ? 'تصویر با GD به ۲۵۶×۲۵۶ تبدیل و بازکدگذاری می‌شود (دادهٔ اضافه حذف می‌شود).' : 'افزونهٔ GD فعال نیست؛ فایل پس از بررسی نوع واقعی ذخیره می‌شود.' ?></p>
              <div class="inline-row"><button class="btn btn-primary" type="submit"><?= icon('camera') ?> آپلود</button>
                <?php if (trim((string)$user->avatar_path) !== ''): ?><button class="btn btn-ghost" type="submit" formaction="<?= e(url('/settings/avatar/remove')) ?>" formnovalidate><?= icon('trash') ?> حذف عکس</button><?php endif; ?></div>
            </form>
          </div>
        </div>
        <div class="avatar-suggest">
          <h4>یا یک آواتار پیش‌فرض انتخاب کن</h4>
          <p class="muted small">بدون عکس، حرف اول نامت با رنگ ثابت نمایش داده می‌شود.</p>
          <div class="avatar-row"><?php for ($i = 0; $i < 5; $i++): ?><span class="avatar avatar-initial" style="width:44px;height:44px;background:#ede9fe;color:#6d28d9;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-weight:700"><?= e(mb_substr($user->displayName(), 0, 1)) ?></span><?php endfor; ?></div>
        </div>
      </section>

      <?php elseif ($section === 'security'): ?>
      <div class="stack">
        <section class="card"><div class="card-head"><h3>تغییر رمز عبور</h3></div>
          <form method="post" action="<?= e(url('/settings/password')) ?>" class="form" data-ajax="1">
            <?= csrf_field() ?>
            <?= \App\Core\View::partial('components/form_field', ['name' => 'current', 'label' => 'رمز فعلی', 'type' => 'password', 'required' => true, 'errors' => $errors, 'extra' => 'dir="ltr" autocomplete="current-password"']) ?>
            <div class="grid-2">
              <?= \App\Core\View::partial('components/form_field', ['name' => 'password', 'label' => 'رمز جدید (حداقل ۸ نویسه)', 'type' => 'password', 'required' => true, 'errors' => $errors, 'extra' => 'dir="ltr" autocomplete="new-password"']) ?>
              <?= \App\Core\View::partial('components/form_field', ['name' => 'password2', 'label' => 'تکرار رمز جدید', 'type' => 'password', 'required' => true, 'errors' => $errors, 'extra' => 'dir="ltr" autocomplete="new-password"']) ?>
            </div>
            <button class="btn btn-primary" type="submit">تغییر رمز</button>
            <p class="muted small">با تغییر رمز، همهٔ نشست‌های دیگر بسته می‌شوند.</p>
          </form>
        </section>
        <section class="card"><div class="card-head"><h3>نشست‌های فعال <span class="tab-count"><?= e(fa(count($sessions))) ?></span></h3>
          <?php if (count($sessions) > 1): ?><form method="post" action="<?= e(url('/settings/sessions/revoke-others')) ?>" class="inline-form" data-ajax="1" data-confirm="همهٔ نشست‌های دیگر بسته شوند؟"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">بستن بقیهٔ نشست‌ها</button></form><?php endif; ?></div>
          <ul class="session-list"><?php foreach ($sessions as $s): $ua = mb_substr(trim((string)$s['user_agent']), 0, 60); $isCur = (string)$s['sid_hash'] === $current_sid; ?>
            <li><div><strong><?= $isCur ? 'این دستگاه (فعلی)' : 'دستگاه دیگر' ?></strong><span class="muted small" dir="ltr"><?= e($s['ip']) ?> · <?= e($ua !== '' ? $ua : 'ناشناس') ?></span><span class="muted small">آخرین فعالیت: <?= e(time_ago((string)$s['last_seen_at'])) ?> · ورود: <?= e(jdatetime((string)$s['created_at'])) ?></span></div>
              <?php if (!$isCur): ?><form method="post" action="<?= e(url('/settings/sessions/revoke')) ?>" class="inline-form" data-ajax="1" data-confirm="این نشست بسته شود؟"><?= csrf_field() ?><input type="hidden" name="sid" value="<?= e($s['sid_hash']) ?>"><button class="btn btn-ghost btn-sm" type="submit">بستن</button></form><?php endif; ?></li>
          <?php endforeach; ?></ul>
        </section>
      </div>

      <?php elseif ($section === 'notifications'): ?>
      <section class="card"><div class="card-head"><h3>ترجیح اعلان‌ها</h3></div>
        <form method="post" action="<?= e(url('/settings/notifications')) ?>" class="form" data-ajax="1">
          <?= csrf_field() ?>
          <?= \App\Core\View::partial('components/form_field', ['name' => 'notif_room', 'label' => 'رویدادهای اتاق‌ها (عضو جدید، درخواست پیوستن)', 'type' => 'checkbox', 'checked' => (int)($settings['notif_room'] ?? 1) === 1, 'errors' => $errors]) ?>
          <?= \App\Core\View::partial('components/form_field', ['name' => 'notif_break', 'label' => 'درخواست‌ها و تأییدهای استراحت', 'type' => 'checkbox', 'checked' => (int)($settings['notif_break'] ?? 1) === 1, 'errors' => $errors]) ?>
          <?= \App\Core\View::partial('components/form_field', ['name' => 'notif_plan', 'label' => 'یادآوری برنامه و اهداف روزانه', 'type' => 'checkbox', 'checked' => (int)($settings['notif_plan'] ?? 1) === 1, 'errors' => $errors]) ?>
          <?= \App\Core\View::partial('components/form_field', ['name' => 'notif_system', 'label' => 'اعلان‌های سیستمی (امنیت، پشتیبانی)', 'type' => 'checkbox', 'checked' => (int)($settings['notif_system'] ?? 1) === 1, 'errors' => $errors]) ?>
          <?= \App\Core\View::partial('components/form_field', ['name' => 'celebration', 'label' => 'تبریک دستاورد هنگام رسیدن به هدف روزانه', 'type' => 'checkbox', 'checked' => (int)($settings['celebration'] ?? 1) === 1, 'errors' => $errors]) ?>
          <button class="btn btn-primary" type="submit">ذخیره</button>
        </form>
        <p class="muted small">اعلان‌ها در پایگاه داده ذخیره می‌شوند و از زنگ بالای صفحه در دسترس‌اند.</p>
      </section>

      <?php else: ?>
      <section class="card"><div class="card-head"><h3>ظاهر</h3></div>
        <form method="post" action="<?= e(url('/settings/appearance')) ?>" class="form" data-ajax="1">
          <?= csrf_field() ?>
          <?= \App\Core\View::partial('components/form_field', ['name' => 'clock_style', 'label' => 'سبک ساعت', 'type' => 'select', 'options' => ['digital' => 'دیجیتال', 'analog' => 'عقربه‌ای'], 'value' => $user->clock_style, 'errors' => $errors]) ?>
          <?= \App\Core\View::partial('components/form_field', ['name' => 'sidebar_collapsed', 'label' => 'منوی کناری جمع‌شده باشد (فقط آیکون)', 'type' => 'checkbox', 'checked' => (int)($settings['sidebar_collapsed'] ?? 0) === 1, 'errors' => $errors]) ?>
          <button class="btn btn-primary" type="submit">ذخیره</button>
        </form>
      </section>
      <?php endif; ?>
    </div>
  </div>
</div>
