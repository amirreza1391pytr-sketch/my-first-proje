<?php
/**
 * نوار بالای صفحهٔ مقاله برای خوانندهٔ مهمان (چیدمان ساده، بدون پوستهٔ برنامه): برند + ورود/ثبت‌نام
 * کاربر واردشده پوستهٔ کامل برنامه (سایدبار/نوار بالا/نوار پایین) را دارد و این نوار را نمی‌بیند.
 */
?>
<header class="reader-bar">
  <a class="reader-brand" href="<?= e(url('/')) ?>" aria-label="<?= e(brand('fa')) ?> — صفحهٔ اصلی">
    <?= brand_mark(28) ?>
    <span class="reader-brand-text"><strong><?= e(brand('fa')) ?></strong><small><?= e(brand('en')) ?></small></span>
  </a>
  <nav class="reader-nav" aria-label="حساب کاربری">
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/login')) ?>"><?= icon('login') ?>ورود</a>
    <a class="btn btn-primary btn-sm" href="<?= e(url('/register')) ?>">شروع رایگان</a>
  </nav>
</header>
