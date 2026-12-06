<?php /** @var array $items @var int $unread */ $icons = ['room' => 'users', 'break' => 'coffee', 'follow' => 'user-plus', 'system' => 'shield', 'plan' => 'calendar']; ?>
<div class="page page-narrow">
  <section class="hero-row"><div class="hero-text"><h2>اعلان‌ها <span class="tab-count" data-unread><?= e(fa($unread)) ?></span></h2></div>
    <?php if ($unread > 0): ?><form method="post" action="<?= e(url('/notifications/read-all')) ?>" class="inline-form" data-ajax="1" data-reload="1"><?= csrf_field() ?><button class="btn btn-ghost" type="submit">خواندن همه</button></form><?php endif; ?>
  </section>
  <section class="card notif-page-list">
    <?php if ($items === []): ?><?= \App\Core\View::partial('components/empty_state', ['icon' => 'bell', 'title' => 'اعلانی نداری', 'text' => 'رویدادهای اتاق‌ها، درخواست‌ها و یادآوری‌ها این‌جا می‌آیند.']) ?>
    <?php else: ?>
    <ul class="activity-list"><?php foreach ($items as $n): $unreadItem = $n['read_at'] === null; ?>
      <li class="activity-row <?= $unreadItem ? 'is-unread' : '' ?> notif-<?= e($n['type']) ?>">
        <a class="activity-main" href="<?= e($n['link'] !== '' ? url($n['link']) : url('/notifications')) ?>">
          <span class="notif-ic"><?= icon($icons[$n['type']] ?? 'bell') ?></span>
          <span class="activity-body"><strong><?= e($n['title']) ?></strong><span><?= e($n['body']) ?></span><small class="muted"><?= e(time_ago((string)$n['created_at'])) ?></small></span>
        </a>
        <?php if ($unreadItem): ?><form method="post" action="<?= e(url('/notifications/' . $n['id'] . '/read')) ?>" class="inline-form" data-ajax="1" data-reload="1"><?= csrf_field() ?><button class="link-btn" type="submit">خواندم</button></form><?php endif; ?>
      </li>
    <?php endforeach; ?></ul>
    <?php endif; ?>
  </section>
</div>
