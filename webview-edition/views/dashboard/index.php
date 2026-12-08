<?php
/**
 * داشبورد (خانه): نوار ابزار + تب‌های متحرک (نمای کلی / پارادایم مطالعه / آمار و عملکرد / گزارش‌های مطالعاتی / برنامهٔ روزانه / فعالیت‌های اخیر)
 * تب فعال از سرور رندر می‌شود؛ بقیه با اولین کلیک فقط همان پنل را می‌گیرند (dashboard?tab=X&panel=1). بدون JS: هر تب یک پیوند است.
 * @var array $tabs @var string $tab @var string $today_jalali @var array $cards @var array $others @var int $online
 */
$me = current_user();
$pct = min(100, (int)round(100 * $today_minutes / max(1, $goal)));
$lazy = static fn(string $t): string => url('/dashboard?tab=' . $t . '&panel=1');
$otherTabs = ['paradigm', 'stats', 'reports', 'plan', 'activity'];
?>
<div class="page dashboard" data-page="dashboard" data-server-time="<?= (int)$server_time ?>" data-running-since="<?= e($running !== null ? (string)$running->started_at : '') ?>">
  <div class="dash-toolbar">
    <?= \App\Core\View::partial('components/search_bar') ?>
    <div class="toolbar-actions">
      <a class="btn btn-accent" href="<?= e(url('/desk')) ?>"><?= icon($running !== null ? 'play' : 'user') ?> <?= $running !== null ? 'ادامهٔ مطالعه' : 'اتاق یک‌نفره' ?></a>
      <a class="btn btn-ghost" href="<?= e(url('/rooms/create')) ?>"><?= icon('plus') ?> ایجاد اتاق جدید</a>
    </div>
  </div>

  <?= \App\Core\View::partial('components/tabs', ['tabs' => $tabs, 'prefix' => 'dash-', 'url_key' => 'tab', 'remember' => 'dashboard', 'label' => 'بخش‌های داشبورد']) ?>

  <div class="tab-panels">
    <?= tab_panel('dash-', 'overview', $tab === 'overview') ?><?= \App\Core\View::partial('dashboard/_overview', get_defined_vars()) ?></section>
    <?php foreach ($otherTabs as $t): ?>
      <?= tab_panel('dash-', $t, $tab === $t, $tab === $t ? null : $lazy($t)) ?><?php if ($tab === $t): ?><?= \App\Core\View::partial('dashboard/_' . $t, get_defined_vars()) ?><?php endif; ?></section>
    <?php endforeach; ?>
  </div>
</div>
