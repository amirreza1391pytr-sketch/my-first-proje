<?php
/**
 * داشبورد
 * @var \App\Models\User $me (از Auth) — در واقع از current_user()
 * @var array $cards @var array $others @var int $online @var array $top @var int $today_minutes @var int $goal @var int $streak
 * @var string $quote @var array $exam @var \App\Models\StudySession|null $running @var \App\Models\Room $personal @var string $today_jalali
 */
$me = current_user();
$pct = min(100, (int)round(100 * $today_minutes / max(1, $goal)));
?>
<div class="page dashboard" data-page="dashboard" data-server-time="<?= (int)$server_time ?>" data-running-since="<?= e($running !== null ? (string)$running->started_at : '') ?>">
  <section class="hero-row">
    <div class="hero-text">
      <span class="eyebrow"><?= e($today_jalali) ?></span>
      <h2>سلام <?= e($me->displayName()) ?>، <?= e($today_minutes >= $goal ? 'هدف امروزت را زدی!' : 'امروز چقدر می‌خوانیم؟') ?></h2>
      <p class="muted">اتاقت را انتخاب کن یا سر میز شخصی‌ات شروع کن؛ زمان را سرور ثبت می‌کند.</p>
    </div>
    <div class="hero-actions">
      <a class="btn btn-primary" href="<?= e(url('/rooms/create')) ?>"><?= icon('plus') ?> ایجاد اتاق جدید</a>
      <a class="btn btn-ghost" href="<?= e(url('/desk')) ?>"><?= icon('play') ?> <?= $running !== null ? 'ادامهٔ مطالعه' : 'میز شخصی' ?></a>
    </div>
  </section>

  <div class="info-bar">
    <span class="info-quote"><?= icon('sparkles') ?> «<?= e($quote) ?>»</span>
    <span class="info-sep"></span>
    <span><?= icon('flame') ?> <?= e(fa($streak)) ?> روز پیاپی</span>
    <span><?= icon('users') ?> <?= e(fa($online)) ?> نفر آنلاین</span>
    <?php if ($exam !== null): ?><span><?= icon('flag') ?> <?= e(fa($exam['days'])) ?> روز تا <?= e($exam['label']) ?></span><?php endif; ?>
  </div>

  <section class="goal-strip card">
    <div class="goal-head"><strong>هدف امروز</strong><span class="muted"><?= e(minutes_fmt($today_minutes)) ?> از <?= e(minutes_fmt($goal)) ?></span></div>
    <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pct ?>"><span style="width: <?= $pct ?>%"></span></div>
    <div class="goal-foot">
      <span class="muted small"><?= $today_minutes >= $goal ? 'عالی بود! فردا هم همین‌طور.' : minutes_fmt($goal - $today_minutes) . ' مانده' ?></span>
      <form method="post" action="<?= e(url('/study/start')) ?>" class="inline-form" data-ajax="1">
        <?= csrf_field() ?>
        <?php if ($running === null): ?><button class="btn btn-accent" type="submit"><?= icon('play') ?> شروع مطالعهٔ فردی</button>
        <?php else: ?><button class="btn btn-dark" type="submit" formaction="<?= e(url('/study/stop')) ?>"><?= icon('stop') ?> پایان مطالعه</button><?php endif; ?>
      </form>
    </div>
  </section>

  <section class="rooms-section">
    <div class="section-head">
      <h3>سالن مطالعه</h3>
      <div class="segmented" id="roomFilter">
        <button type="button" class="seg is-active" data-target="mine">اتاق‌های خودم <span class="tab-count"><?= e(fa(count($cards))) ?></span></button>
        <button type="button" class="seg" data-target="all">همهٔ اتاق‌ها <span class="tab-count"><?= e(fa(count($others))) ?></span></button>
        <button type="button" class="seg" data-target="join"><?= icon('key') ?> پیوستن با کد</button>
      </div>
    </div>

    <div class="rooms-panel" id="panel-mine">
      <?php if ($cards === []): ?>
        <?= \App\Core\View::partial('components/empty_state', ['icon' => 'users', 'title' => 'هنوز اتاقی نداری', 'text' => 'یک اتاق بساز یا با کد اتاق دوستت بپیوند. اتاق شخصی‌ات هم همین‌جا ظاهر می‌شود.', 'action_href' => url('/rooms/create'), 'action_label' => 'ایجاد اتاق جدید']) ?>
      <?php else: ?>
        <div class="room-grid"><?php foreach ($cards as $r): ?><?= \App\Core\View::partial('components/room_card', ['r' => $r, 'mine' => true]) ?><?php endforeach; ?></div>
      <?php endif; ?>
    </div>

    <div class="rooms-panel" id="panel-all" hidden>
      <?php if ($others === []): ?>
        <?= \App\Core\View::partial('components/empty_state', ['icon' => 'grid', 'title' => 'اتاق عمومی دیگری نیست', 'text' => 'اتاق خودت را بساز و کدش را برای دوستات بفرست.']) ?>
      <?php else: ?>
        <div class="room-grid"><?php foreach ($others as $r): ?><?= \App\Core\View::partial('components/room_card', ['r' => $r, 'mine' => false]) ?><?php endforeach; ?></div>
      <?php endif; ?>
    </div>

    <div class="rooms-panel" id="panel-join" hidden>
      <form method="post" action="<?= e(url('/rooms/join')) ?>" class="card join-form inline-row">
        <?= csrf_field() ?>
        <label for="joinCode">کد اتاق (مثل SN-7K3Q9)</label>
        <input id="joinCode" name="code" dir="ltr" placeholder="SN-XXXXX" pattern="[A-Za-z0-9\-]{5,12}" required autocomplete="off">
        <button class="btn btn-primary" type="submit"><?= icon('key') ?> پیوستن</button>
      </form>
      <form class="card join-form inline-row" action="<?= e(url('/search')) ?>" method="get">
        <label for="joinSearch">یا جست‌وجو</label>
        <input id="joinSearch" type="search" name="q" placeholder="نام اتاق یا کاربر…">
        <button class="btn btn-ghost" type="submit"><?= icon('search') ?> جست‌وجو</button>
      </form>
    </div>
  </section>

  <section class="dash-columns">
    <div class="card top-card">
      <div class="card-head"><h3><?= icon('trophy') ?> برترین‌های امروز</h3><a class="muted small" href="<?= e(url('/profile')) ?>">پروفایل من</a></div>
      <?php if ($top === [] || (int)$top[0]['minutes'] === 0): ?>
        <p class="empty-inline">بدون داده — امروز هنوز کسی مطالعه نکرده. اولین نفر باش!</p>
      <?php else: $i = 1; foreach ($top as $t): $u = new \App\Models\User($t); ?>
        <div class="top-row <?= $i === 1 ? 'is-first' : '' ?>"><span class="rank"><?= e(fa($i++)) ?></span><?= avatar_html($u, 36) ?><span class="name"><?= e(trim((string)$t['name']) !== '' ? $t['name'] : $t['username']) ?></span><span class="min"><?= e(minutes_fmt((int)$t['minutes'])) ?></span></div>
      <?php endforeach; endif; ?>
    </div>
    <div class="card">
      <div class="card-head"><h3><?= icon('target') ?> میز شخصی</h3><span class="muted small"><?= e($personal->name) ?></span></div>
      <p class="muted">مطالعهٔ فردی با زمان سروری؛ کارهای امروز و رویدادها همین‌جا هستند.</p>
      <div class="inline-row">
        <a class="btn btn-ghost" href="<?= e(url('/desk')) ?>"><?= $running !== null ? 'رفتن به میز' : 'باز کردن میز' ?></a>
        <a class="btn btn-ghost" href="<?= e(url('/calendar')) ?>"><?= icon('calendar') ?> تقویم</a>
      </div>
    </div>
  </section>
</div>
