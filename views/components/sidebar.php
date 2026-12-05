<?php /** @var \App\Models\User|null $me @var bool $collapsed @var \App\Models\StudySession|null $running */
$items = [
    ['href' => '/dashboard', 'icon' => 'home', 'label' => 'خانه'],
    ['href' => '/calendar', 'icon' => 'calendar', 'label' => 'تقویم'],
    ['href' => '/consultation', 'icon' => 'graduation', 'label' => 'مشاوره', 'badge' => 'به‌زودی'],
    ['href' => '/rooms', 'icon' => 'users', 'label' => 'سالن مطالعه'],
    ['href' => '/tools', 'icon' => 'grid', 'label' => 'ابزارک‌ها'],
    ['href' => '/profile', 'icon' => 'user', 'label' => 'پروفایل'],
];
$path = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
?>
<aside class="sidebar <?= $collapsed ? 'is-collapsed' : '' ?>" id="sidebar" aria-label="منوی اصلی">
  <div class="sidebar-head">
    <a class="brand" href="<?= e(url('/dashboard')) ?>" title="Study Nest">
      <span class="brand-mark"><?= icon('book') ?></span>
      <span class="brand-text"><strong>Study Nest</strong><small>لانهٔ مطالعه</small></span>
    </a>
    <button class="icon-btn sidebar-close" id="sidebarClose" type="button" aria-label="بستن منو"><?= icon('x') ?></button>
  </div>
  <nav class="sidebar-nav">
    <ul>
      <?php foreach ($items as $it):
          $active = $path === $it['href'] || strpos($path, $it['href'] . '/') === 0 || ($it['href'] === '/rooms' && ($path === '/desk' || $path === '/search'));
          $isRooms = $it['href'] === '/rooms'; ?>
        <li>
          <a class="nav-item <?= $active ? 'is-active' : '' ?>" href="<?= e(url($it['href'])) ?>" <?= $active ? 'aria-current="page"' : '' ?>>
            <span class="nav-icon"><?= icon($it['icon']) ?></span>
            <span class="nav-label"><?= e($it['label']) ?></span>
            <?php if (!empty($it['badge'])): ?><span class="nav-badge"><?= e($it['badge']) ?></span><?php endif; ?>
          </a>
          <?php if ($isRooms): ?>
            <a class="nav-sub <?= $path === '/desk' ? 'is-active' : '' ?>" href="<?= e(url('/desk')) ?>" title="مطالعهٔ فردی">
              <span class="nav-icon"><?= icon('target') ?></span><span class="nav-label">میز شخصی</span>
              <?php if ($running !== null): ?><span class="nav-live" title="در حال مطالعه"></span><?php endif; ?>
            </a>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
      <?php if ($me !== null && (string)$me->role === 'admin'): ?>
        <li><a class="nav-item <?= strpos($path, '/admin') === 0 ? 'is-active' : '' ?>" href="<?= e(url('/admin')) ?>"><span class="nav-icon"><?= icon('shield') ?></span><span class="nav-label">مدیریت</span></a></li>
      <?php endif; ?>
    </ul>
  </nav>
  <div class="sidebar-foot">
    <ul>
      <li><a class="nav-item <?= strpos($path, '/settings') === 0 ? 'is-active' : '' ?>" href="<?= e(url('/settings')) ?>"><span class="nav-icon"><?= icon('settings') ?></span><span class="nav-label">تنظیمات</span></a></li>
      <li><a class="nav-item <?= strpos($path, '/support') === 0 ? 'is-active' : '' ?>" href="<?= e(url('/support')) ?>"><span class="nav-icon"><?= icon('support') ?></span><span class="nav-label">پشتیبانی</span></a></li>
    </ul>
    <?php if ($me !== null): ?>
      <div class="account-card">
        <a class="account-avatar" href="<?= e(url('/profile')) ?>"><?= avatar_html($me, 40) ?></a>
        <div class="account-info">
          <a class="account-name" href="<?= e(url('/profile')) ?>"><?= e($me->displayName()) ?></a>
          <span class="account-user">@<?= e($me->username) ?></span>
        </div>
        <form method="post" action="<?= e(url('/auth/logout')) ?>" class="inline-form" data-confirm="می‌خواهی خارج شوی؟">
          <?= csrf_field() ?>
          <button class="icon-btn" type="submit" title="خروج" aria-label="خروج"><?= icon('logout') ?></button>
        </form>
      </div>
    <?php endif; ?>
    <button class="collapse-btn" id="sidebarCollapse" type="button" title="جمع‌کردن منو" aria-label="جمع‌کردن منو"><?= icon('panel-right') ?></button>
  </div>
</aside>
