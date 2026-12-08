<?php
/**
 * نوار بالای بخش عمومی مقالات (بخش اصلی سایت، خارج از پنل برنامه): برند + پیوند مقالات + ورود/ثبت‌نام یا رفتن به پنل مطالعه
 */
$logged = \App\Core\Auth::check();
?>
<header class="reader-bar">
  <a class="reader-brand" href="<?= e(url('/')) ?>" aria-label="<?= e(brand('fa')) ?> — صفحهٔ اصلی">
    <?= brand_mark(28) ?>
    <span class="reader-brand-text"><strong><?= e(brand('fa')) ?></strong><small><?= e(brand('en')) ?></small></span>
  </a>
  <nav class="reader-nav" aria-label="ناوبری بخش عمومی">
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/articles')) ?>"><?= icon('file') ?>مقالات</a>
    <?php if ($logged): ?>
      <a class="btn btn-primary btn-sm" href="<?= e(url('/dashboard')) ?>"><?= icon('home') ?>پنل مطالعه</a>
    <?php else: ?>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/login')) ?>"><?= icon('login') ?>ورود</a>
      <a class="btn btn-primary btn-sm" href="<?= e(url('/register')) ?>">شروع رایگان</a>
    <?php endif; ?>
  </nav>
</header>
