<?php /** @var \App\Models\User|null $me @var string $heading @var int $online @var int $unread @var array|null $exam @var \App\Models\StudySession|null $running */
$today = \App\Core\Jalali::today(); ?>
<header class="topbar glass">
  <div class="topbar-start">
    <div class="topbar-title">
      <h1 class="page-title" id="pageTitle"><?= e($heading) ?></h1>
      <span class="page-sub" id="pageSub">
        <?php if ($running !== null): $runRoom = $running->room_id ? \App\Models\Room::find((string)$running->room_id) : null; ?>
          <a class="study-chip is-studying" href="<?= e(url($runRoom !== null ? '/rooms/' . $runRoom->slug : '/desk')) ?>" title="برای دیدن جلسه کلیک کن"><span class="dot"></span> در حال مطالعه · <span class="live-timer" data-since="<?= e($running->started_at) ?>">۰۰:۰۰</span></a>
        <?php else: ?>
          <span class="dot online"></span> <span data-online><?= e(fa($online)) ?></span> نفر آنلاین‌اند
        <?php endif; ?>
      </span>
    </div>
  </div>
  <div class="topbar-end">
    <span class="pill-chip clock-chip" id="liveClock" data-style="<?= e($me !== null ? (string)($me->clock_style ?? 'digital') : 'digital') ?>" title="ساعت ایران (همگام با سرور)">
      <?= icon('clock') ?><span>به وقت ایران</span><strong class="clock-time" data-clock>--:--:--</strong>
    </span>
    <?php if ($exam !== null): ?>
      <span class="pill-chip" title="تا <?= e($exam['label']) ?> (<?= e($exam['jalali']) ?>)<?php if (!empty($exam['default'])): ?> — پیش‌فرض؛ از تنظیمات قابل تغییر است<?php endif; ?>"><?= icon('calendar') ?><span><span data-countdown-days><?= e(fa($exam['days'])) ?></span> روز تا آزمون <?= e($exam['label']) ?></span></span>
    <?php endif; ?>
    <?php /* «دانلود اپلیکیشن» همیشه در دسترس: در دسکتاپ از سایدبار؛ در موبایل/تبلت (بدون سایدبار) از این دکمه (layout.css/sidebar.css) */ ?>
    <button class="sq-btn install-btn" type="button" data-install-btn title="نصب <?= e(brand('fa')) ?> روی این دستگاه" aria-label="دانلود اپلیکیشن"><?= icon('download') ?><span class="install-btn-label" data-install-label data-install-label="دانلود اپلیکیشن">دانلود اپلیکیشن</span></button>
    <div class="dropdown" id="notifDropdown">
      <button class="sq-btn bell" type="button" aria-haspopup="true" aria-expanded="false" aria-label="اعلان‌ها">
        <?= icon('bell') ?><?php if ($unread > 0): ?><span class="badge" data-unread><?= e(fa($unread)) ?></span><?php endif; ?>
      </button>
      <div class="dropdown-panel notif-panel" hidden>
        <div class="dropdown-head"><strong>اعلان‌ها</strong><a href="<?= e(url('/notifications')) ?>">همه</a></div>
        <ul class="notif-list" data-notif-list><li class="muted">در حال بارگذاری…</li></ul>
      </div>
    </div>
    <?php if ($me !== null): ?>
    <div class="dropdown" id="userDropdown">
      <button class="avatar-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-label="حساب کاربری"><span data-shell-avatar="38"><?= avatar_html($me, 38) ?></span></button>
      <div class="dropdown-panel" hidden>
        <div class="dropdown-user"><span data-shell-avatar="44"><?= avatar_html($me, 44) ?></span><div><strong><?= e($me->displayName()) ?></strong><small dir="ltr">@<?= e($me->username) ?></small></div></div>
        <a href="<?= e(url('/profile')) ?>"><?= icon('user') ?> پروفایل</a>
        <a href="<?= e(url('/settings')) ?>"><?= icon('settings') ?> تنظیمات</a>
        <a href="<?= e(url('/articles')) ?>" data-no-nav><?= icon('file') ?> مقالات آموزشی</a>
        <a href="<?= e(url('/support')) ?>"><?= icon('support') ?> پشتیبانی</a>
        <a href="<?= e(url('/tools/lab?w=assistant')) ?>"><?= icon('grid') ?> ابزارها و دستیار</a>
        <a href="<?= e(url('/consultation')) ?>"><?= icon('graduation') ?> مشاوره</a>
        <?php if ((string)$me->role === 'admin'): ?><a href="<?= e(url('/admin')) ?>"><?= icon('shield') ?> پنل مدیر</a><?php endif; ?>
        <form method="post" action="<?= e(url('/auth/logout')) ?>" data-confirm="می‌خواهی خارج شوی؟"><?= csrf_field() ?><button type="submit"><?= icon('logout') ?> خروج</button></form>
      </div>
    </div>
    <?php endif; ?>
  </div>
</header>
