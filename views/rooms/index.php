<?php /** @var string $tab @var array $mine @var array $all @var array $pending @var int $online */ ?>
<div class="page rooms-page">
  <div class="dash-toolbar rooms-toolbar">
    <?= \App\Core\View::partial('components/search_bar') ?>
    <div class="toolbar-actions">
      <a class="btn btn-ghost" href="<?= e(url('/rooms/create')) ?>"><?= icon('plus') ?> ایجاد اتاق جدید</a>
    </div>
  </div>

  <?php if ($pending !== []): ?>
  <div class="notice-inline"><?= icon('clock') ?> درخواست تو برای این اتاق‌ها در انتظار تأیید مدیر است:
    <?php foreach ($pending as $p): ?><a href="<?= e(url('/rooms/' . $p['slug'])) ?>"><?= e($p['name']) ?></a><?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php /* فیلتر سالن: کامپوننت مشترک تب‌ها (هر دو فهرست از سرور؛ تب «پیوستن» فرم درون‌صفحه‌ای) */ ?>
  <?= \App\Core\View::partial('components/tabs', ['tabs' => [
      ['id' => 'mine', 'label' => 'اتاق‌های خودم', 'icon' => 'users', 'href' => url('/rooms?tab=mine'), 'active' => $tab === 'mine', 'count' => count($mine)],
      ['id' => 'all', 'label' => 'همهٔ اتاق‌ها', 'icon' => 'grid', 'href' => url('/rooms?tab=all'), 'active' => $tab === 'all', 'count' => count($all)],
      ['id' => 'join', 'label' => 'پیوستن با کد', 'icon' => 'key', 'href' => url('/rooms?tab=join'), 'active' => $tab === 'join', 'focus' => '#joinCode'],
  ], 'prefix' => 'rooms-', 'url_key' => 'tab', 'remember' => 'rooms.list', 'label' => 'فیلتر اتاق‌ها']) ?>

  <?= tab_panel('rooms-', 'mine', $tab === 'mine', null, 'rooms-panel') ?>
    <?php if ($mine === []): ?>
      <?= \App\Core\View::partial('components/empty_state', ['icon' => 'users', 'title' => 'هنوز اتاقی نداری', 'text' => 'یک اتاق بساز یا با کد اتاق دوستت بپیوند.', 'action_href' => url('/rooms/create'), 'action_label' => 'ایجاد اتاق جدید']) ?>
    <?php else: ?>
      <div class="room-grid"><?php foreach ($mine as $r): ?><?= \App\Core\View::partial('components/room_card', ['r' => $r, 'mine' => true]) ?><?php endforeach; ?></div>
    <?php endif; ?>
  </div>
  <?= tab_panel('rooms-', 'all', $tab === 'all', null, 'rooms-panel') ?>
    <?php if ($all === []): ?>
      <?= \App\Core\View::partial('components/empty_state', ['icon' => 'grid', 'title' => 'اتاق عمومی دیگری نیست', 'text' => 'اتاق خودت را بساز و کدش را برای دوستات بفرست.']) ?>
    <?php else: ?>
      <div class="room-grid"><?php foreach ($all as $r): ?><?= \App\Core\View::partial('components/room_card', ['r' => $r, 'mine' => false]) ?><?php endforeach; ?></div>
    <?php endif; ?>
  </div>
  <?= tab_panel('rooms-', 'join', $tab === 'join', null, 'rooms-panel') ?>
    <form method="post" action="<?= e(url('/rooms/join')) ?>" class="card inline-row" data-ajax="1">
      <?= csrf_field() ?>
      <label for="joinCode">کد اتاق</label>
      <input id="joinCode" name="code" dir="ltr" placeholder="SN-XXXXX" pattern="[A-Za-z0-9\-]{5,12}" required autocomplete="off">
      <button class="btn btn-primary" type="submit"><?= icon('key') ?> پیوستن</button>
    </form>
  </div>
</div>
