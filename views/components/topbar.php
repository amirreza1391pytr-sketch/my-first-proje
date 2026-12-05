<?php /** @var \App\Models\User|null $me @var string $heading @var int $online @var int $unread @var array|null $exam @var \App\Models\StudySession|null $running */
$today = \App\Core\Jalali::today(); ?>
<header class="topbar">
  <div class="topbar-start">
    <button class="icon-btn menu-toggle" id="menuToggle" type="button" aria-label="باز کردن منو" aria-controls="sidebar"><?= icon('menu') ?></button>
    <h1 class="page-title"><?= e($heading) ?></h1>
    <span class="today-chip"><?= icon('calendar') . e(fa(\App\Core\Jalali::formatWithWeekday($today))) ?></span>
  </div>
  <form class="search" action="<?= e(url('/search')) ?>" method="get" role="search" id="globalSearch">
    <?= icon('search') ?>
    <input type="search" name="q" placeholder="جست‌وجوی اتاق‌ها و کاربران…" autocomplete="off" aria-label="جست‌وجو" value="">
    <div class="search-suggest" id="searchSuggest" hidden></div>
  </form>
  <div class="topbar-end">
    <?php if ($running !== null): ?>
      <a class="status-pill is-studying" href="<?= e(url($running->room_id ? '/rooms/' . (\App\Models\Room::find((string)$running->room_id)->slug ?? '') : '/desk')) ?>" title="برای دیدن جلسه کلیک کن">
        <span class="dot"></span> در حال مطالعه · <span class="live-timer" data-since="<?= e($running->started_at) ?>">۰۰:۰۰</span>
      </a>
    <?php else: ?>
      <a class="status-pill" href="<?= e(url('/desk')) ?>" title="شروع مطالعهٔ فردی"><span class="dot"></span> شروع مطالعه</a>
    <?php endif; ?>
    <span class="online-pill" title="کاربران فعال در ۵ دقیقهٔ گذشته"><?= icon('users') ?><span data-online><?= e(fa($online)) ?></span> آنلاین</span>
    <div class="clock" id="liveClock" data-style="<?= e($me !== null ? (string)($me->clock_style ?? 'digital') : 'digital') ?>" title="ساعت ایران (همگام با سرور)">
      <span class="clock-time" data-clock>--:--:--</span>
      <span class="clock-date" data-clock-date></span>
    </div>
    <?php if ($exam !== null): ?>
      <div class="countdown" title="تا <?= e($exam['label']) ?> (<?= e($exam['jalali']) ?>)">
        <span class="countdown-label"><?= e($exam['label']) ?></span>
        <strong class="countdown-days"><span data-countdown-days><?= e(fa($exam['days'])) ?></span> روز</strong>
      </div>
    <?php endif; ?>
    <div class="dropdown" id="notifDropdown">
      <button class="icon-btn bell" type="button" aria-haspopup="true" aria-expanded="false" aria-label="اعلان‌ها">
        <?= icon('bell') ?><?php if ($unread > 0): ?><span class="badge" data-unread><?= e(fa($unread)) ?></span><?php endif; ?>
      </button>
      <div class="dropdown-panel notif-panel" hidden>
        <div class="dropdown-head"><strong>اعلان‌ها</strong><a href="<?= e(url('/notifications')) ?>">همه</a></div>
        <ul class="notif-list" data-notif-list><li class="muted">در حال بارگذاری…</li></ul>
      </div>
    </div>
    <?php if ($me !== null): ?>
    <div class="dropdown" id="userDropdown">
      <button class="avatar-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-label="حساب کاربری"><?= avatar_html($me, 38) ?></button>
      <div class="dropdown-panel" hidden>
        <div class="dropdown-user"><?= avatar_html($me, 44) ?><div><strong><?= e($me->displayName()) ?></strong><small>@<?= e($me->username) ?></small></div></div>
        <a href="<?= e(url('/profile')) ?>"><?= icon('user') ?> پروفایل</a>
        <a href="<?= e(url('/settings')) ?>"><?= icon('settings') ?> تنظیمات</a>
        <a href="<?= e(url('/tools?w=assistant')) ?>"><?= icon('sparkles') ?> دستیار هوشمند</a>
        <form method="post" action="<?= e(url('/auth/logout')) ?>" data-confirm="می‌خواهی خارج شوی؟"><?= csrf_field() ?><button type="submit"><?= icon('logout') ?> خروج</button></form>
      </div>
    </div>
    <?php endif; ?>
  </div>
</header>
