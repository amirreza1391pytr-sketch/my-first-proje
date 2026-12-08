<?php
/**
 * «اتاق‌های مطالعهٔ من» در خانه: کارت‌های اتاق + فیلتر (خودم / همه / پیوستن با کد) با کامپوننت مشترک تب‌ها
 * @var array $cards @var array $others @var \App\Models\Room|null $personal
 */
$filter = [
    ['id' => 'mine', 'label' => 'اتاق‌های خودم', 'href' => url('/dashboard'), 'active' => true, 'count' => count($cards)],
    ['id' => 'all', 'label' => 'همهٔ اتاق‌ها', 'href' => url('/rooms?tab=all'), 'active' => false, 'count' => count($others)],
    ['id' => 'join', 'label' => 'پیوستن با کد', 'href' => url('/rooms?tab=join'), 'active' => false, 'icon' => 'key', 'focus' => '#joinCode'],
];
?>
<section class="rooms-section" aria-labelledby="roomsTitle">
  <div class="section-head">
    <h3 id="roomsTitle"><?= icon('users') ?> اتاق‌های مطالعهٔ من<?php if ($personal !== null): ?> <a class="chip chip-soft" href="<?= e(url('/desk')) ?>" title="میز شخصی: اتاق یک‌نفرهٔ تو"><?= icon('book') ?> <?= e($personal->name) ?></a><?php endif; ?></h3>
    <?= \App\Core\View::partial('components/tabs', ['tabs' => $filter, 'prefix' => 'dashrf-', 'remember' => 'dash.rooms', 'label' => 'فیلتر اتاق‌ها', 'class' => 'tabs-auto tabs-sm']) ?>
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
