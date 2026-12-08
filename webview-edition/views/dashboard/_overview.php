<?php
/**
 * تب «نمای کلی» داشبورد: نوار اطلاعات (شیشه‌ای)، اتاق‌های مطالعه (فیلتر: خودم/همه/پیوستن با کد — تب‌های مشترک)،
 * هدف امروز، برترین‌ها، میز شخصی
 * @var int $online @var string $quote @var int $streak @var string $today_jalali @var array $cards @var array $others
 * @var int $today_minutes @var int $goal @var int $pct @var array $top @var \App\Models\StudySession|null $running
 */
$filter = [
    ['id' => 'mine', 'label' => 'اتاق‌های خودم', 'href' => url('/dashboard'), 'active' => true, 'count' => count($cards)],
    ['id' => 'all', 'label' => 'همهٔ اتاق‌ها', 'href' => url('/rooms?tab=all'), 'active' => false, 'count' => count($others)],
    ['id' => 'join', 'label' => 'پیوستن با کد', 'href' => url('/rooms'), 'active' => false, 'icon' => 'key', 'focus' => '#joinCode'],
];
?>
<div class="stack">
  <div class="info-bar glass">
    <span class="info-quote"><?= icon('sparkles') ?> «<?= e($quote) ?>»</span>
    <span class="info-meta">
      <span><?= icon('flame') ?> <?= e(fa($streak)) ?> روز پیاپی</span>
      <span><?= icon('users') ?> <span data-online><?= e(fa($online)) ?></span> نفر آنلاین</span>
      <span><?= e($today_jalali) ?></span>
    </span>
    <a class="info-action" href="<?= e(url('/settings')) ?>" title="تنظیمات" aria-label="تنظیمات"><?= icon('settings') ?></a>
  </div>

  <section class="rooms-section">
    <div class="section-head">
      <h3>اتاق‌های مطالعه</h3>
      <?= \App\Core\View::partial('components/tabs', ['tabs' => $filter, 'prefix' => 'dashrf-', 'label' => 'فیلتر اتاق‌ها', 'class' => 'tabs-auto tabs-sm']) ?>
    </div>
    <?= tab_panel('dashrf-', 'mine', true, null, 'rooms-panel') ?>
      <?php if ($cards === []): ?>
        <?= \App\Core\View::partial('components/empty_state', ['icon' => 'users', 'title' => 'هنوز اتاقی نداری', 'text' => 'یک اتاق بساز یا با کد اتاق دوستت بپیوند. اتاق شخصی‌ات هم همین‌جا ظاهر می‌شود.', 'action_href' => url('/rooms/create'), 'action_label' => 'ایجاد اتاق جدید']) ?>
      <?php else: ?>
        <div class="room-grid"><?php foreach ($cards as $r): ?><?= \App\Core\View::partial('components/room_card', ['r' => $r, 'mine' => true]) ?><?php endforeach; ?></div>
      <?php endif; ?>
    </section>
    <?= tab_panel('dashrf-', 'all', false, null, 'rooms-panel') ?>
      <?php if ($others === []): ?>
        <?= \App\Core\View::partial('components/empty_state', ['icon' => 'grid', 'title' => 'اتاق عمومی دیگری نیست', 'text' => 'اتاق خودت را بساز و کدش را برای دوستات بفرست.']) ?>
      <?php else: ?>
        <div class="room-grid"><?php foreach ($others as $r): ?><?= \App\Core\View::partial('components/room_card', ['r' => $r, 'mine' => false]) ?><?php endforeach; ?></div>
      <?php endif; ?>
    </section>
    <?= tab_panel('dashrf-', 'join', false, null, 'rooms-panel') ?>
      <form method="post" action="<?= e(url('/rooms/join')) ?>" class="card inline-row" data-ajax="1">
        <?= csrf_field() ?>
        <label for="joinCode">کد اتاق (مثل SN-7K3Q9)</label>
        <input id="joinCode" name="code" dir="ltr" placeholder="SN-XXXXX" pattern="[A-Za-z0-9\-]{5,12}" required autocomplete="off">
        <button class="btn btn-primary" type="submit"><?= icon('key') ?> پیوستن</button>
      </form>
    </section>
  </section>

  <section class="dash-columns-3">
    <div class="card goal-strip glass">
      <div class="card-head"><h3><?= icon('target') ?> هدف امروز</h3><span class="muted small"><?= e(minutes_fmt($today_minutes)) ?> از <?= e(minutes_fmt($goal)) ?></span></div>
      <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pct ?>"><span style="width: <?= $pct ?>%"></span></div>
      <div class="goal-foot">
        <span class="muted small"><?= $today_minutes >= $goal ? 'عالی بود! فردا هم همین‌طور.' : ($today_minutes > 0 ? minutes_fmt($goal - $today_minutes) . ' مانده' : 'بدون داده — امروز هنوز مطالعه نکرده‌ای.') ?></span>
        <form method="post" action="<?= e(url('/study/start')) ?>" class="inline-form" data-ajax="1" data-study="start" <?= $running !== null ? 'hidden' : '' ?>><?= csrf_field() ?><button class="btn btn-accent btn-sm pressable" type="submit"><?= icon('play') ?> شروع مطالعهٔ فردی</button></form>
        <form method="post" action="<?= e(url('/study/stop')) ?>" class="inline-form" data-ajax="1" data-study="stop" <?= $running === null ? 'hidden' : '' ?>><?= csrf_field() ?><button class="btn btn-dark btn-sm pressable" type="submit"><?= icon('stop') ?> پایان <span class="live-timer" data-since="<?= e($running !== null ? (string)$running->started_at : '') ?>">۰۰:۰۰</span></button></form>
      </div>
    </div>
    <div class="card top-card">
      <div class="card-head"><h3><?= icon('trophy') ?> برترین‌های امروز</h3><a class="muted small" href="<?= e(url('/profile')) ?>">پروفایل من</a></div>
      <?php if ($top === [] || (int)$top[0]['minutes'] === 0): ?>
        <p class="empty-inline">بدون داده — امروز هنوز کسی مطالعه نکرده. اولین نفر باش!</p>
      <?php else: $i = 1; foreach ($top as $t): $u = new \App\Models\User($t); ?>
        <div class="top-row <?= $i === 1 ? 'is-first' : '' ?>"><span class="rank"><?= e(fa($i++)) ?></span><?= avatar_html($u, 32) ?><span class="name"><?= e(trim((string)$t['name']) !== '' ? $t['name'] : $t['username']) ?></span><span class="min"><?= e(minutes_fmt((int)$t['minutes'])) ?></span></div>
      <?php endforeach; endif; ?>
    </div>
    <div class="card desk-card">
      <div class="card-head"><h3><?= icon('book') ?> میز شخصی</h3></div>
      <p class="muted small">مطالعهٔ فردی با زمان سروری؛ کارهای امروز و رویدادها همین‌جاست.</p>
      <div class="inline-row">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/desk')) ?>"><?= $running !== null ? 'رفتن به میز' : 'باز کردن میز' ?></a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/calendar')) ?>"><?= icon('calendar') ?> تقویم</a>
      </div>
    </div>
  </section>
</div>
