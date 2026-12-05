<?php /** @var array $items @var int $unread */ ?>
<div class="page page-narrow">
  <section class="hero-row"><div class="hero-text"><h2>اعلان‌ها <span class="tab-count"><?= e(fa($unread)) ?></span></h2></div>
    <?php if ($unread > 0): ?><form method="post" action="<?= e(url('/notifications/read-all')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-ghost" type="submit">خواندن همه</button></form><?php endif; ?>
  </section>
  <section class="card notif-page-list">
    <?php if ($items === []): ?><?= \App\Core\View::partial('components/empty_state', ['icon' => 'bell', 'title' => 'اعلانی نداری', 'text' => 'رویدادهای اتاق‌ها، درخواست‌ها و یادآوری‌ها این‌جا می‌آیند.']) ?>
    <?php else: foreach ($items as $n): $unreadItem = $n['read_at'] === null; ?>
      <a class="notif-row <?= $unreadItem ? 'is-unread' : '' ?> notif-<?= e($n['type']) ?>" href="<?= e($n['link'] !== '' ? url($n['link']) : url('/notifications')) ?>">
        <span class="notif-ic"><?= icon(['room' => 'users', 'break' => 'coffee', 'follow' => 'user-plus', 'system' => 'shield', 'plan' => 'calendar'][$n['type']] ?? 'bell') ?></span>
        <span class="notif-body"><strong><?= e($n['title']) ?></strong><span><?= e($n['body']) ?></span><small class="muted"><?= e(time_ago((string)$n['created_at'])) ?></small></span>
        <?php if ($unreadItem): ?><form method="post" action="<?= e(url('/notifications/' . $n['id'] . '/read')) ?>" class="inline-form" data-ajax="1" onclick="event.stopPropagation()"><?= csrf_field() ?><button class="link-btn" type="submit">خواندم</button></form><?php endif; ?>
      </a>
    <?php endforeach; endif; ?>
  </section>
</div>
