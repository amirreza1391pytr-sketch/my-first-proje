<?php
/**
 * چیدمان اصلی برنامه (RTL): نوار کناری ثابت راست (دسکتاپ) یا نوار پایین شناور (موبایل/تبلت؛ components/bottom_nav)
 * + نوار بالا (شیشه‌ای) + محتوا. ناوبری بدون رفرش (assets/js/nav.js): فقط #pageRoot و #flashRoot جایگزین می‌شوند؛ پوسته ثابت می‌ماند.
 * @var string $content @var string $title @var array $page_js @var string $page_heading @var string $body_class
 */
use App\Core\Auth;
use App\Core\Config;
use App\Core\View;
use App\Models\Notification;

$me = Auth::user();
$uid = $me === null ? '' : (string)$me->id;
$sidebarCollapsed = (int)(\App\Controllers\SettingsController::settings($uid)['sidebar_collapsed'] ?? 0) === 1;
$unread = $uid !== '' ? Notification::unreadCount($uid) : 0;
$online = \App\Services\RoomService::onlineUsers();
$running = $uid !== '' ? \App\Models\StudySession::running($uid) : null;
$exam = $me !== null ? \App\Services\ExamCountdown::forUser($me, \App\Core\Jalali::today()) : null;
$level = $uid !== '' ? level_for(\App\Services\Stats::totalMinutes($uid)) : level_for(0);   // وضعیت حساب در جعبهٔ حساب سایدبار
$page_heading = (string)($page_heading ?? $title ?? '');
$pageKey = trim(View::activePath(), '/');
$body_class = trim('app ' . ($sidebarCollapsed ? 'sidebar-collapsed' : '') . ' ' . (string)($body_class ?? ''));
echo View::partial('components/head', ['title' => (string)($title ?? brand()), 'css' => ['css/variables.css', 'css/layout.css', 'css/sidebar.css', 'css/components.css', 'css/motion.css', 'css/dashboard.css', 'css/rooms.css', 'css/profile.css', 'css/calendar.css', 'css/tools.css', 'css/settings.css', 'css/articles.css', 'css/admin-articles.css', 'css/responsive.css'], 'extra_head' => isset($extra_css) ? (string)$extra_css : '']);
?>
<body class="<?= e($body_class) ?>" data-page="<?= e($pageKey) ?>" data-running-since="<?= e($running !== null ? (string)$running->started_at : '') ?>">
<a class="skip-link" href="#main">رفتن به محتوا</a>
<div class="app-shell" id="appShell">
  <?= View::partial('components/sidebar', ['me' => $me, 'collapsed' => $sidebarCollapsed, 'running' => $running, 'level' => $level]) ?>
  <div class="app-main">
    <?= View::partial('components/topbar', ['me' => $me, 'heading' => $page_heading, 'online' => $online, 'unread' => $unread, 'exam' => $exam, 'running' => $running]) ?>
    <main id="main" class="content" tabindex="-1">
      <div id="flashRoot"><?= View::partial('components/flash') ?></div>
      <div id="pageRoot"><?= $content ?></div>
    </main>
  </div>
</div>
<?= View::partial('components/bottom_nav', ['running' => $running]) ?>
<div id="toasts" class="toasts" aria-live="polite"></div>
<div id="modalRoot"></div>
<script type="application/json" id="sn-boot"><?= \App\Helpers\JsBridge::boot() ?></script>
<script src="<?= e(asset('js/api.js')) ?>" defer></script>
<script src="<?= e(asset('js/motion.js')) ?>" defer></script>
<script src="<?= e(asset('js/nav.js')) ?>" defer></script>
<script src="<?= e(asset('js/tabs.js')) ?>" defer></script>
<script src="<?= e(asset('js/pwa.js')) ?>" defer></script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php foreach (array_diff(($page_js ?? []), ['assets/js/app.js']) as $js): ?><script src="<?= e(asset($js)) ?>" defer></script><?php endforeach; ?>
<?= isset($extra_js) ? (string)$extra_js : '' ?>
</body>
</html>
