<?php
/**
 * سایدبار دسکتاپ (>= 1025px): بالا = لوگو/نام + دکمهٔ جمع‌کردن، وسط = چهار مسیر اصلی، پایین = کارت حساب (آواتار، نام، وضعیت، پروفایل، خروج)
 * در موبایل/تبلت این سایدبار کاملاً پنهان است و ناوبری با «نوار پایین» انجام می‌شود (components/bottom_nav.php).
 * @var \App\Models\User|null $me @var bool $collapsed @var \App\Models\StudySession|null $running @var array $level
 */
$items = [
    ['href' => '/dashboard', 'icon' => 'home', 'label' => 'خانه'],
    ['href' => '/rooms', 'icon' => 'book', 'label' => 'مطالعه'],
    ['href' => '/calendar', 'icon' => 'calendar', 'label' => 'تقویم'],
    ['href' => '/settings', 'icon' => 'settings', 'label' => 'تنظیمات'],
];
// مسیر داخلی (بدون پایهٔ نصب) برای تشخیص آیتم فعال — همان کلیدی که nav.js از پاسخ بخشی می‌گیرد
$activeKey = nav_active_key(\App\Core\View::activePath());
$isActive = static fn(string $href): bool => $activeKey === $href;
$statusText = $running !== null ? 'در حال مطالعه' : ((string)($me->role ?? '') === 'admin' ? 'مدیر سایت' : ('سطح ' . fa((int)$level['level']) . ' · ' . $level['title']));
?>
<aside class="sidebar glass <?= $collapsed ? 'is-collapsed' : '' ?>" id="sidebar" aria-label="منوی اصلی">
  <div class="sidebar-head">
    <a class="brand" href="<?= e(url('/dashboard')) ?>" title="<?= e(brand('fa')) ?>" aria-label="<?= e(brand('fa')) ?>">
      <span class="brand-mark"><?= brand_mark(34) ?></span>
      <span class="brand-text"><strong><?= e(brand('fa')) ?></strong><small><?= e(brand('en')) ?></small></span>
    </a>
    <button class="collapse-btn" id="sidebarCollapse" type="button" title="<?= $collapsed ? 'باز کردن منو' : 'جمع‌کردن منو' ?>" aria-label="<?= $collapsed ? 'باز کردن منو' : 'جمع‌کردن منو' ?>" aria-expanded="<?= $collapsed ? 'false' : 'true' ?>" aria-controls="sidebar"><?= icon('panel-right') ?></button>
  </div>
  <nav class="sidebar-nav" aria-label="ناوبری اصلی">
    <ul>
      <?php foreach ($items as $it): $active = $isActive((string)$it['href']); ?>
        <li><a class="nav-item <?= $active ? 'is-active' : '' ?>" href="<?= e(url($it['href'])) ?>" data-nav="<?= e($it['href']) ?>" <?= $active ? 'aria-current="page"' : '' ?> title="<?= e($it['label']) ?>">
          <span class="nav-icon"><?= icon($it['icon']) ?></span>
          <span class="nav-label"><?= e($it['label']) ?></span>
          <?php if ($it['href'] === '/rooms' && $running !== null): ?><span class="nav-live" title="در حال مطالعه"></span><?php endif; ?>
        </a></li>
      <?php endforeach; ?>
    </ul>
  </nav>
  <?php if ($me !== null): ?>
  <div class="sidebar-foot">
    <div class="account-card">
      <a class="account-avatar" href="<?= e(url('/profile')) ?>" title="پروفایل" aria-label="پروفایل من"><?= avatar_html($me, 38) ?></a>
      <div class="account-info">
        <a class="account-name" href="<?= e(url('/profile')) ?>"><?= e($me->displayName()) ?></a>
        <span class="account-status <?= $running !== null ? 'is-live' : '' ?>"><?= icon($running !== null ? 'play' : ((string)$me->role === 'admin' ? 'shield' : 'award')) ?> <?= e($statusText) ?></span>
      </div>
      <form method="post" action="<?= e(url('/auth/logout')) ?>" class="inline-form account-logout" data-confirm="می‌خواهی از حساب خارج شوی؟">
        <?= csrf_field() ?><button class="icon-btn" type="submit" title="خروج از حساب" aria-label="خروج از حساب"><?= icon('logout') ?></button>
      </form>
    </div>
  </div>
  <?php endif; ?>
</aside>
