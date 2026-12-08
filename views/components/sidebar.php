<?php /** سایدبار دسکتاپ (>= 1025px) — «باکس به باکس» با ناوبری پنج‌گانه (الگوی navigation-menu: نشانگر لغزانِ آیتم فعال،
 *  هاور با تأخیر کوتاه و محوشدن نرم، ARIA، صفحه‌کلید). سه جعبهٔ مجزا داخل سایدبار:
 *  ۱) برند: کاشی لوگو + «درس باکس / DarsBox» + دکمهٔ جمع‌کردن   ۲) ناوبری: پنج مسیر اصلی   ۳) حساب: آواتار، نام، وضعیت، پروفایل، خروج
 *  در موبایل/تبلت این سایدبار کاملاً پنهان است و ناوبری با «نوار پایین» انجام می‌شود (components/bottom_nav.php؛ همان ۵ آیتم/آیکون/نام).
 *  @var \App\Models\User|null $me @var bool $collapsed @var \App\Models\StudySession|null $running @var array $level */
$items = [
    ['href' => '/dashboard', 'icon' => 'home', 'label' => 'خانه'],
    ['href' => '/rooms', 'icon' => 'book', 'label' => 'مطالعه'],
    ['href' => '/calendar', 'icon' => 'calendar', 'label' => 'تقویم'],
    ['href' => '/tools', 'icon' => 'grid', 'label' => 'ابزارک‌ها'],
    ['href' => '/settings', 'icon' => 'settings', 'label' => 'تنظیمات'],
];
// مسیر داخلی (بدون پایهٔ نصب) برای تشخیص آیتم فعال — همان کلیدی که nav.js از پاسخ بخشی می‌گیرد
$activeKey = nav_active_key(\App\Core\View::activePath());
$isActive = static fn(string $href): bool => $activeKey === $href;
$isAdmin = $me !== null && (string)$me->role === 'admin';
$statusText = $running !== null ? 'در حال مطالعه' : ($isAdmin ? 'مدیر سایت' : ('سطح ' . fa((int)$level['level']) . ' · ' . $level['title']));
$statusIcon = $running !== null ? 'play' : ($isAdmin ? 'shield' : 'award');
$collapseLabel = $collapsed ? 'باز کردن منو' : 'جمع‌کردن منو';
?>
<aside class="sidebar glass<?= $collapsed ? ' is-collapsed' : '' ?>" id="sidebar" aria-label="منوی اصلی">
  <div class="sb-box sb-brand">
    <a class="brand" href="<?= e(url('/dashboard')) ?>" title="<?= e(brand('fa')) ?>" aria-label="<?= e(brand('fa')) ?>">
      <span class="brand-tile"><?= brand_mark(30) ?></span>
      <span class="brand-text"><strong><?= e(brand('fa')) ?></strong><small><?= e(brand('en')) ?> · <?= e((string)\App\Core\Config::get('app.tagline', '')) ?></small></span>
    </a>
    <button class="collapse-btn" id="sidebarCollapse" type="button" title="<?= e($collapseLabel) ?>" aria-label="<?= e($collapseLabel) ?>" aria-expanded="<?= $collapsed ? 'false' : 'true' ?>" aria-controls="sidebar"><?= icon('panel-right') ?></button>
  </div>

  <nav class="sb-box sb-nav" aria-label="ناوبری اصلی">
    <ul class="sb-list">
      <?php foreach ($items as $it): $active = $isActive((string)$it['href']); ?>
        <li><a class="nav-item<?= $active ? ' is-active' : '' ?>" href="<?= e(url($it['href'])) ?>" data-nav="<?= e($it['href']) ?>"<?= $active ? ' aria-current="page"' : '' ?> title="<?= e($it['label']) ?>">
          <span class="nav-icon"><?= icon($it['icon']) ?></span>
          <span class="nav-label"><?= e($it['label']) ?></span>
          <?php if ($it['href'] === '/rooms' && $running !== null): ?><span class="nav-live" title="در حال مطالعه"></span><?php endif; ?>
        </a></li>
      <?php endforeach; ?>
    </ul>
    <?php /* نشانگر لغزانِ آیتم فعال (app.js آن را زیر آیتم فعال می‌برد و بین آیتم‌ها می‌لغزد)؛ بدون JS: پس‌زمینهٔ ثابتِ .is-active */ ?>
    <span class="sb-indicator" aria-hidden="true"></span>
  </nav>

  <?php if ($me !== null): ?>
  <div class="sb-box sb-account">
    <div class="account-top">
      <a class="account-avatar" href="<?= e(url('/profile')) ?>" title="پروفایل" aria-label="پروفایل من"><?= avatar_html($me, 40) ?></a>
      <div class="account-info">
        <a class="account-name" href="<?= e(url('/profile')) ?>" title="پروفایل"><?= e($me->displayName()) ?></a>
        <span class="account-status<?= $running !== null ? ' is-live' : '' ?>"><?= icon($statusIcon) ?> <?= e($statusText) ?></span>
      </div>
    </div>
    <div class="account-actions">
      <a class="btn btn-ghost btn-sm account-profile" href="<?= e(url('/profile')) ?>" title="پروفایل" aria-label="پروفایل"><?= icon('user') ?><span class="ap-label">پروفایل</span></a>
      <form method="post" action="<?= e(url('/auth/logout')) ?>" class="inline-form account-logout" data-confirm="می‌خواهی از حساب خارج شوی؟">
        <?= csrf_field() ?><button class="icon-btn" type="submit" title="خروج از حساب" aria-label="خروج از حساب"><?= icon('logout') ?></button>
      </form>
    </div>
  </div>
  <?php endif; ?>
</aside>
