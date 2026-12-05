<?php /** @var array $r (row with members_count, online_count, studying_count, member_avatars, owner_name) @var bool $mine */
$theme = (string)($r['theme'] ?? 'blue'); $studying = (int)($r['studying_count'] ?? 0); $online = (int)($r['online_count'] ?? 0);
$topic = ['blue' => 'مطالعه عمومی', 'gold' => 'ریاضی و فرمول', 'green' => 'تجربی و زیست', 'violet' => 'شخصی'][$theme] ?? 'مطالعه';
?>
<article class="room-card room-<?= e($theme) ?> <?= $studying > 0 ? 'is-live' : '' ?>" style="--cover:url('<?= e(url('/assets/images/rooms/' . $theme . '.jpg')) ?>')">
  <a class="room-card-link" href="<?= e(url('/rooms/' . $r['slug'])) ?>" aria-label="<?= e($r['name']) ?>"></a>
  <div class="room-cover"></div>
  <div class="room-body">
    <div class="room-top">
      <h3 class="room-name"><?= e($r['name']) ?></h3>
      <?php if ((int)($r['is_public'] ?? 1) === 0): ?><span class="chip chip-soft"><?= icon('lock') ?> خصوصی</span><?php endif; ?>
      <?php if ($studying > 0): ?><span class="chip chip-live"><span class="dot"></span> <?= e(fa($studying)) ?> در حال مطالعه</span><?php endif; ?>
    </div>
    <p class="room-owner">مدیر: <?= e($r['owner_name'] ?? '—') ?></p>
    <?php if (trim((string)($r['description'] ?? '')) !== ''): ?><p class="room-desc"><?= e($r['description']) ?></p><?php endif; ?>
    <div class="room-meta">
      <div class="avatar-stack">
        <?php foreach (array_slice((array)($r['member_avatars'] ?? []), 0, 4) as $m): $u = new \App\Models\User($m); ?><?= avatar_html($u, 28) ?><?php endforeach; ?>
        <?php if ((int)$r['members_count'] > 4): ?><span class="avatar-more">+<?= e(fa((int)$r['members_count'] - 4)) ?></span><?php endif; ?>
      </div>
      <span class="meta-item" title="اعضا"><?= icon('users') ?> <?= e(fa($r['members_count'])) ?></span>
      <span class="meta-item" title="آنلاین"><span class="dot online"></span> <?= e(fa($online)) ?></span>
      <span class="meta-topic"><?= e($topic) ?></span>
    </div>
    <div class="room-actions">
      <?php if ($mine): ?>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/rooms/' . $r['slug'])) ?>">ورود به اتاق</a>
      <?php elseif ((int)($r['is_public'] ?? 1) === 1): ?>
        <form method="post" action="<?= e(url('/rooms/' . $r['slug'] . '/join')) ?>" class="inline-form">
          <?= csrf_field() ?>
          <button class="btn btn-accent btn-sm" type="submit"><?= icon('user-plus') ?> <?= !empty($r['require_approval']) ? 'درخواست پیوستن' : 'پیوستن' ?></button>
        </form>
      <?php else: ?>
        <span class="chip chip-soft"><?= icon('key') ?> با کد اتاق بپیوند</span>
      <?php endif; ?>
    </div>
  </div>
</article>
