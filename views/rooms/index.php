<?php /** @var string $tab @var array $mine @var array $all @var array $pending @var int $online */ ?>
<div class="page rooms-page">
  <section class="hero-row">
    <div class="hero-text"><span class="eyebrow">سالن مطالعه</span><h2>اتاق‌های مطالعه</h2>
      <p class="muted">هر اتاق یک میز مشترک است: با هم شروع کنید، حضور و زمان زندهٔ هم را ببینید و در رتبه‌بندی روز رقابت کنید.</p></div>
    <div class="hero-actions">
      <a class="btn btn-primary" href="<?= e(url('/rooms/create')) ?>"><?= icon('plus') ?> ایجاد اتاق جدید</a>
    </div>
  </section>

  <?php if ($pending !== []): ?>
  <div class="notice-inline"><?= icon('clock') ?> درخواست تو برای این اتاق‌ها در انتظار تأیید مدیر است:
    <?php foreach ($pending as $p): ?><a href="<?= e(url('/rooms/' . $p['slug'])) ?>"><?= e($p['name']) ?></a><?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="segmented segmented-page" id="roomFilter" data-initial="<?= e($tab) ?>">
    <a class="seg <?= $tab === 'mine' ? 'is-active' : '' ?>" data-target="mine" href="<?= e(url('/rooms?tab=mine')) ?>">اتاق‌های خودم <span class="tab-count"><?= e(fa(count($mine))) ?></span></a>
    <a class="seg <?= $tab === 'all' ? 'is-active' : '' ?>" data-target="all" href="<?= e(url('/rooms?tab=all')) ?>">همهٔ اتاق‌ها <span class="tab-count"><?= e(fa(count($all))) ?></span></a>
    <button type="button" class="seg" data-target="join"><?= icon('key') ?> پیوستن با کد</button>
  </div>

  <div class="rooms-panel" id="panel-mine" <?= $tab === 'mine' ? '' : 'hidden' ?>>
    <?php if ($mine === []): ?>
      <?= \App\Core\View::partial('components/empty_state', ['icon' => 'users', 'title' => 'هنوز اتاقی نداری', 'text' => 'یک اتاق بساز یا با کد اتاق دوستت بپیوند.', 'action_href' => url('/rooms/create'), 'action_label' => 'ایجاد اتاق جدید']) ?>
    <?php else: ?>
      <div class="room-grid"><?php foreach ($mine as $r): ?><?= \App\Core\View::partial('components/room_card', ['r' => $r, 'mine' => true]) ?><?php endforeach; ?></div>
    <?php endif; ?>
  </div>
  <div class="rooms-panel" id="panel-all" <?= $tab === 'all' ? '' : 'hidden' ?>>
    <?php if ($all === []): ?>
      <?= \App\Core\View::partial('components/empty_state', ['icon' => 'grid', 'title' => 'اتاق عمومی دیگری نیست', 'text' => 'اتاق خودت را بساز و کدش را برای دوستات بفرست.']) ?>
    <?php else: ?>
      <div class="room-grid"><?php foreach ($all as $r): ?><?= \App\Core\View::partial('components/room_card', ['r' => $r, 'mine' => false]) ?><?php endforeach; ?></div>
    <?php endif; ?>
  </div>
  <div class="rooms-panel" id="panel-join" hidden>
    <form method="post" action="<?= e(url('/rooms/join')) ?>" class="card join-form inline-row">
      <?= csrf_field() ?>
      <label for="joinCode">کد اتاق</label>
      <input id="joinCode" name="code" dir="ltr" placeholder="SN-XXXXX" pattern="[A-Za-z0-9\-]{5,12}" required autocomplete="off">
      <button class="btn btn-primary" type="submit"><?= icon('key') ?> پیوستن</button>
    </form>
  </div>
</div>
