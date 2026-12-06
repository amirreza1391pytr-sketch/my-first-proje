<?php
/**
 * کامپوننت مشترک «تب‌های متحرک» (Animated Tabs) — همان را در همهٔ صفحه‌ها استفاده کن (داشبورد، سالن، پروفایل، تنظیمات، ابزارها، مدیریت).
 * رفتار در assets/js/tabs.js، ظاهر در assets/css/motion.css (.tabs-slide / .tabs-underline) و components.css (.tab-panel).
 *
 * @var array $tabs [['id'=>string, 'label'=>string, 'href'=>string, 'active'=>bool, 'count'=>int|null, 'icon'=>string|null, 'focus'=>string|null, 'extra'=>string|null (HTML نشان‌های زنده)]]
 * @var string $variant  'slide' (قرصی با نشانگر لغزان؛ پیش‌فرض) | 'underline' (زیرخطی)
 * @var string $prefix   پیشوند id پنل‌ها (پیش‌فرض 'tab-') → پنلِ تب «x» باید id="<prefix>x" داشته باشد
 * @var string|null $url_key   نام پارامتر آدرس برای همگام‌سازی تاریخچه/لینک مستقیم ('tab'، 's'، 'w')؛ null = آدرس عوض نمی‌شود
 * @var string|null $remember  کلید یادآوری تب در نشست مرورگر ('dashboard')؛ null = بدون یادآوری
 * @var bool $links  فقط ظاهر لغزان؛ کلیک = پیوند عادی (صفحهٔ مقصد با ناوبری بدون رفرش باز می‌شود؛ پنلی ندارد)
 * @var string $label  aria-label
 * @var string $class  کلاس اضافه
 */
$variant = ($variant ?? 'slide') === 'underline' ? 'underline' : 'slide';
$prefix = (string)($prefix ?? 'tab-');
$label = (string)($label ?? 'بخش‌ها');
$cls = 'tabs-animated tabs-' . $variant . (isset($class) && (string)$class !== '' ? ' ' . (string)$class : '');
$attrs = ' data-tabs-animated role="tablist" aria-label="' . e($label) . '" data-tabs-prefix="' . e($prefix) . '"';
$ti = 0; $tn = max(1, count((array)$tabs)); foreach ((array)$tabs as $t) { if (!empty($t['active'])) { break; } $ti++; }   // بدون JS: نشانگر روی تب فعال رندرشدهٔ سرور
$attrs .= ' style="--tab-n: ' . $tn . '; --tab-i: ' . min($ti, $tn - 1) . '"';
if (!empty($url_key)) { $attrs .= ' data-tabs-url="' . e((string)$url_key) . '"'; }
if (!empty($remember)) { $attrs .= ' data-tabs-remember="' . e((string)$remember) . '"'; }
if (!empty($links)) { $attrs .= ' data-tabs-links'; }
?>
<nav class="<?= e($cls) ?>"<?= $attrs ?>>
  <?php foreach ((array)$tabs as $t): $id = (string)($t['id'] ?? ''); $on = !empty($t['active']); ?>
    <a class="tab <?= $on ? 'is-active' : '' ?>" id="<?= e($prefix . 'tab-' . $id) ?>" role="tab" aria-selected="<?= $on ? 'true' : 'false' ?>" aria-controls="<?= empty($links) ? e($prefix . $id) : '' ?>" tabindex="<?= $on ? '0' : '-1' ?>" href="<?= e((string)($t['href'] ?? '#')) ?>" data-tab="<?= e($id) ?>"<?php if (!empty($t['focus'])): ?> data-tab-focus="<?= e((string)$t['focus']) ?>"<?php endif; ?>><?php if (!empty($t['icon'])): ?><?= icon((string)$t['icon']) ?><?php endif; ?><span class="tab-label"><?= e((string)($t['label'] ?? $id)) ?></span><?php if (isset($t['count'])): ?><span class="tab-count"><?= e(fa((int)$t['count'])) ?></span><?php endif; ?><?php if (!empty($t['extra'])): ?><span class="tab-extra"><?php echo (string)$t['extra']; ?></span><?php endif; ?></a>
  <?php endforeach; ?>
</nav>
