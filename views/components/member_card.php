<?php /** @var array $m @var bool $is_me */
$studying = (int)($m['is_studying'] ?? 0) === 1; $online = (bool)($m['online'] ?? false); $onBreak = (int)($m['on_break'] ?? 0) > 0;
$u = new \App\Models\User(['id' => $m['id'], 'name' => $m['name'], 'username' => $m['username'], 'avatar_path' => $m['avatar_path'] ?? '']);
?>
<article class="member-card <?= $is_me ? 'is-me' : '' ?> <?= $studying ? 'is-studying' : '' ?>" data-user="<?= e($m['id']) ?>" data-since="<?= e($m['studying_since'] ?? '') ?>">
  <div class="member-avatar"><?= avatar_html($u, 52) ?><?php if ($online): ?><span class="presence-dot" title="آنلاین"></span><?php endif; ?></div>
  <div class="member-info">
    <a class="member-name" href="<?= e(url('/profile/' . $m['username'])) ?>"><?= e($m['display_name']) ?></a>
    <span class="member-username">@<?= e($m['username']) ?></span>
  </div>
  <div class="member-status">
    <?php if ($studying): ?><span class="chip chip-live"><span class="dot"></span> در حال مطالعه</span>
    <?php elseif ($onBreak): ?><span class="chip chip-soft"><?= icon('coffee') ?> استراحت</span>
    <?php elseif ($online): ?><span class="chip chip-soft">آنلاین</span>
    <?php else: ?><span class="chip chip-muted">آفلاین</span><?php endif; ?>
  </div>
  <div class="member-duration">
    <span class="duration-live" <?= $studying ? '' : 'hidden' ?> data-live-timer data-since="<?= e($m['studying_since'] ?? '') ?>">۰۰:۰۰</span>
    <span class="duration-today" title="مطالعهٔ امروز">امروز <?= e(minutes_fmt((int)$m['today_minutes'])) ?></span>
  </div>
</article>
