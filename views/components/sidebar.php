<?php /** @var \App\Models\User|null $me @var bool $collapsed @var \App\Models\StudySession|null $running */
$items = [
    ['href' => '/dashboard', 'icon' => 'home', 'label' => 'خانه'],
    ['href' => '/calendar', 'icon' => 'calendar', 'label' => 'تقویم'],
    ['href' => '/consultation', 'icon' => 'graduation', 'label' => 'مشاوره'],
    ['href' => '/rooms', 'icon' => 'users', 'label' => 'سالن مطالعه'],
    ['href' => '/tools', 'icon' => 'grid', 'label' => 'ابزارک‌ها'],
    ['href' => '/profile', 'icon' => 'user', 'label' => 'پروفایل'],
];
$foot = [
    ['href' => '/settings', 'icon' => 'settings', 'label' => 'تنظیمات'],
    ['href' => '/support', 'icon' => 'support', 'label' => 'پشتیبانی'],
];
// مسیر داخلی (بدون پایهٔ نصب) برای تشخیص آیتم فعال — همان کلیدی که nav.js از پاسخ بخشی می‌گیرد
$activeKey = nav_active_key(\App\Core\View::activePath());
$isActive = static fn(string $href): bool => $activeKey === $href;
?>
<aside class="sidebar glass <?= $collapsed ? 'is-collapsed' : '' ?>" id="sidebar" aria-label="منوی اصلی">
  <div class="sidebar-head">
    <a class="brand" href="<?= e(url('/dashboard')) ?>" title="<?= e(brand('fa')) ?>" aria-label="<?= e(brand('fa')) ?>">
      <span class="brand-mark"><?= brand_mark(34) ?></span>
      <span class="brand-text"><strong><?= e(brand('fa')) ?></strong><small><?= e((string)\App\Core\Config::get('app.tagline', '')) ?></small></span>
    </a>
    <button class="icon-btn sidebar-close" id="sidebarClose" type="button" aria-label="بستن منو"><?= icon('x') ?></button>
  </div>
  <nav class="sidebar-nav">
    <ul>
      <?php foreach ($items as $it): $active = $isActive((string)$it['href']); ?>
        <li><a class="nav-item <?= $active ? 'is-active' : '' ?>" href="<?= e(url($it['href'])) ?>" data-nav="<?= e($it['href']) ?>" <?= $active ? 'aria-current="page"' : '' ?>>
          <span class="nav-icon"><?= icon($it['icon']) ?></span>
          <span class="nav-label"><?= e($it['label']) ?></span>
          <?php if ($it['href'] === '/consultation' || $it['href'] === '/tools'): ?><span class="nav-badge">به‌زودی</span><?php endif; ?>
          <?php if ($it['href'] === '/rooms' && $running !== null): ?><span class="nav-live" title="در حال مطالعه"></span><?php endif; ?>
        </a></li>
      <?php endforeach; ?>
    </ul>
  </nav>
  <div class="sidebar-foot">
    <ul>
      <?php if ($me !== null && (string)$me->role === 'admin'): ?><li><a class="nav-item <?= $isActive('/admin') ? 'is-active' : '' ?>" href="<?= e(url('/admin')) ?>" data-nav="/admin" <?= $isActive('/admin') ? 'aria-current="page"' : '' ?>><span class="nav-icon"><?= icon('shield') ?></span><span class="nav-label">مدیریت</span></a></li><?php endif; ?>
      <?php foreach ($foot as $it): $active = $isActive((string)$it['href']); ?>
        <li><a class="nav-item <?= $active ? 'is-active' : '' ?>" href="<?= e(url($it['href'])) ?>" data-nav="<?= e($it['href']) ?>" <?= $active ? 'aria-current="page"' : '' ?>><span class="nav-icon"><?= icon($it['icon']) ?></span><span class="nav-label"><?= e($it['label']) ?></span></a></li>
      <?php endforeach; ?>
      <li><button class="nav-item" id="installApp" type="button" data-install-btn title="نصب درس باکس روی این دستگاه"><span class="nav-icon"><?= icon('download') ?></span><span class="nav-label" data-install-label>دانلود اپلیکیشن</span></button></li>
    </ul>
    <?php if ($me !== null): ?>
      <div class="account-card">
        <a class="account-avatar" href="<?= e(url('/profile')) ?>"><?= avatar_html($me, 36) ?></a>
        <a class="account-info" href="<?= e(url('/profile')) ?>">
          <span class="account-name"><?= e($me->displayName()) ?></span>
          <span class="account-user" dir="ltr">@<?= e($me->username) ?></span>
        </a>
        <button class="collapse-btn" id="sidebarCollapse" type="button" title="<?= $collapsed ? 'باز کردن منو' : 'جمع‌کردن منو' ?>" aria-label="جمع‌کردن منو" aria-expanded="<?= $collapsed ? 'false' : 'true' ?>"><?= icon($collapsed ? 'chevron-left' : 'chevron-right') ?></button>
      </div>
    <?php endif; ?>
  </div>
</aside>
