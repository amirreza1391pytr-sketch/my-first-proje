<?php
/**
 * تب «فعالیت‌های اخیر» داشبورد: آخرین اعلان‌ها و آخرین جلسه‌های مطالعهٔ ثبت‌شده (همه واقعی، از پایگاه داده)
 * @var array $notifications @var array $sessions
 */
$icons = ['room' => 'users', 'break' => 'coffee', 'follow' => 'user-plus', 'system' => 'shield', 'plan' => 'calendar'];
?>
<div class="dash-columns">
  <section class="card">
    <div class="card-head"><h3><?= icon('bell') ?> اعلان‌های اخیر</h3><a class="link-btn" href="<?= e(url('/notifications')) ?>">همه</a></div>
    <?php if ($notifications === []): ?>
      <p class="empty-inline">بدون داده — هنوز اعلانی نداری.</p>
    <?php else: ?>
    <ul class="activity-list"><?php foreach ($notifications as $n): $n = is_array($n) ? $n : $n->toArray(); $unreadItem = $n['read_at'] === null; ?>
      <li class="activity-row <?= $unreadItem ? 'is-unread' : '' ?>">
        <a class="activity-main" href="<?= e(url($n['link'] !== '' ? $n['link'] : '/notifications')) ?>"><span class="notif-ic"><?= icon($icons[$n['type']] ?? 'bell') ?></span><span class="activity-body"><strong><?= e($n['title']) ?></strong><span class="muted small"><?= e($n['body']) ?></span><small class="muted"><?= e(time_ago((string)$n['created_at'])) ?></small></span></a>
        <?php if ($unreadItem): ?><form method="post" action="<?= e(url('/notifications/' . $n['id'] . '/read')) ?>" class="inline-form" data-ajax="1" data-reload="1"><?= csrf_field() ?><button class="link-btn" type="submit">خواندم</button></form><?php endif; ?>
      </li>
    <?php endforeach; ?></ul>
    <?php endif; ?>
  </section>
  <section class="card">
    <div class="card-head"><h3><?= icon('clock') ?> آخرین جلسه‌ها</h3><a class="link-btn" href="<?= e(url('/profile')) ?>">گزارش‌ها</a></div>
    <?php if ($sessions === []): ?><p class="empty-inline">بدون داده — هنوز جلسه‌ای ثبت نشده.</p><?php else: ?>
    <ul class="session-list"><?php foreach ($sessions as $s): ?><li><span class="muted small"><?= e(jdatetime((string)$s['ended_at'])) ?></span><span><?= $s['room_name'] !== null ? e($s['room_name']) : 'میز شخصی' ?></span><strong><?= e(minutes_fmt((int)$s['minutes'])) ?></strong></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
</div>
