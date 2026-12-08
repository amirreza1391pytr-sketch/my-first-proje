<?php /** @var string $q @var array $rooms @var array $users */ $me = current_user(); ?>
<div class="page">
  <section class="hero-row"><div class="hero-text"><span class="eyebrow">جست‌وجو</span><h2>نتایج برای «<?= e($q) ?>»</h2></div></section>
  <div class="dash-columns">
    <section class="card"><div class="card-head"><h3>اتاق‌ها <span class="tab-count"><?= e(fa(count($rooms))) ?></span></h3></div>
      <?php if ($rooms === []): ?><p class="empty-inline">اتاقی پیدا نشد.</p><?php else: ?>
      <div class="room-grid"><?php foreach ($rooms as $r): ?><?= \App\Core\View::partial('components/room_card', ['r' => $r, 'mine' => (string)$r['owner_id'] === (string)$me->id]) ?><?php endforeach; ?></div><?php endif; ?>
    </section>
    <section class="card"><div class="card-head"><h3>کاربران <span class="tab-count"><?= e(fa(count($users))) ?></span></h3></div>
      <?php if ($users === []): ?><p class="empty-inline">کاربری پیدا نشد.</p><?php else: ?>
      <ul class="member-list"><?php foreach ($users as $usr): $u = new \App\Models\User($usr); ?><li><?= avatar_html($u, 32) ?> <a href="<?= e(url('/profile/' . $usr['username'])) ?>"><?= e($u->displayName()) ?></a> <span class="muted small" dir="ltr">@<?= e($usr['username']) ?></span> <span class="muted small"><?= e($usr['grade']) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
  </div>
</div>
