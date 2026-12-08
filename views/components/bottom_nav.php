<?php /** نوار پایین (موبایل/تبلت ≤ 1024px؛ در sidebar.css): پنج مسیر اصلی — خانه / مطالعه / تقویم / ابزارک‌ها / تنظیمات
 *  فقط در این عرض‌ها دیده می‌شود؛ در دسکتاپ سایدبار ناوبری است. وضعیت فعال سمت سرور (nav_active_key) و بعد از هر
 *  ناوبری بدون رفرش با nav.js روی هر دو ([data-nav]) به‌روز می‌شود.
 *  @var \App\Models\StudySession|null $running */
$items = [
    ['href' => '/dashboard', 'icon' => 'home', 'label' => 'خانه'],
    ['href' => '/rooms', 'icon' => 'book', 'label' => 'مطالعه'],
    ['href' => '/calendar', 'icon' => 'calendar', 'label' => 'تقویم'],
    ['href' => '/tools', 'icon' => 'grid', 'label' => 'ابزارک‌ها'],
    ['href' => '/settings', 'icon' => 'settings', 'label' => 'تنظیمات'],
];
$activeKey = nav_active_key(\App\Core\View::activePath());
?>
<nav class="bottom-nav" id="bottomNav" aria-label="ناوبری اصلی">
  <?php foreach ($items as $it): $active = $activeKey === $it['href']; ?>
    <a class="<?= trim('bn-item ' . ($active ? 'is-active' : '')) ?>" href="<?= e(url($it['href'])) ?>" data-nav="<?= e($it['href']) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
      <span class="bn-pill" aria-hidden="true"></span>
      <span class="bn-icon"><?= icon($it['icon']) ?><?php if ($it['href'] === '/rooms' && $running !== null): ?><i class="bn-live" title="در حال مطالعه"></i><?php endif; ?></span>
      <span class="bn-label"><?= e($it['label']) ?></span>
    </a>
  <?php endforeach; ?>
</nav>
