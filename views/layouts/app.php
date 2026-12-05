<?php
/**
 * چیدمان اصلی برنامه (RTL): نوار کناری ثابت راست + نوار بالا + محتوا
 * @var string $content @var string $title @var array $page_js @var string $page_heading @var string $body_class
 */
use App\Core\Auth;
use App\Core\Config;
use App\Models\Notification;

$me = Auth::user();
$uid = $me === null ? '' : (string)$me->id;
$sidebarCollapsed = (int)(\App\Controllers\SettingsController::settings($uid)['sidebar_collapsed'] ?? 0) === 1;
$unread = $uid !== '' ? Notification::unreadCount($uid) : 0;
$online = \App\Services\RoomService::onlineUsers();
$running = $uid !== '' ? \App\Models\StudySession::running($uid) : null;
$exam = $me !== null ? \App\Services\ExamCountdown::forUser($me, \App\Core\Jalali::today()) : null;
$page_heading = (string)($page_heading ?? $title ?? '');
$body_class = trim('app ' . ($sidebarCollapsed ? 'sidebar-collapsed' : '') . ' ' . (string)($body_class ?? ''));
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light">
<title><?= e($title ?? 'Study Nest') ?></title>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/variables.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/layout.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/sidebar.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/rooms.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/profile.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/calendar.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/tools.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/settings.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>">
<?= isset($extra_css) ? (string)$extra_css : '' ?>
</head>
<body class="<?= e($body_class) ?>" data-page="<?= e(trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/')) ?>">
<a class="skip-link" href="#main">رفتن به محتوا</a>
<div class="app-shell" id="appShell">
  <?= \App\Core\View::partial('components/sidebar', ['me' => $me, 'collapsed' => $sidebarCollapsed, 'running' => $running]) ?>
  <div class="app-main">
    <?= \App\Core\View::partial('components/topbar', ['me' => $me, 'heading' => $page_heading, 'online' => $online, 'unread' => $unread, 'exam' => $exam, 'running' => $running]) ?>
    <main id="main" class="content" tabindex="-1">
      <?= \App\Core\View::partial('components/flash') ?>
      <?= $content ?>
    </main>
  </div>
</div>
<div id="sidebarBackdrop" class="sidebar-backdrop" hidden></div>
<div id="toasts" class="toasts" aria-live="polite"></div>
<div id="modalRoot"></div>
<script type="application/json" id="sn-boot"><?= \App\Helpers\JsBridge::boot() ?></script>
<script src="<?= e(asset('js/api.js')) ?>" defer></script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php foreach (array_diff(($page_js ?? []), ['assets/js/app.js']) as $js): ?><script src="<?= e(asset($js)) ?>" defer></script><?php endforeach; ?>
<?= isset($extra_js) ? (string)$extra_js : '' ?>
</body>
</html>
