<?php /** @var array $r (row with members_count, online_count, studying_count, member_avatars[id,name,username,avatar_path,level], owner_name, owner_username, theme, slug, name, description, is_public, require_approval) @var bool $mine */
$theme = (string)($r['theme'] ?? 'blue'); $studying = (int)($r['studying_count'] ?? 0); $online = (int)($r['online_count'] ?? 0);
$members = array_values((array)($r['member_avatars'] ?? [])); $count = (int)($r['members_count'] ?? count($members));
$topics = ['blue' => 'مطالعه عمومی', 'gold' => 'ریاضی و فرمول', 'green' => 'تجربی و زیست', 'violet' => 'شخصی'];
$topic = $topics[$theme] ?? 'مطالعه';
$seats = array_slice($members, 0, 3);
?>
<article class="room-card room-<?= e($theme) ?> <?= $studying > 0 ? 'is-live' : '' ?>" style="--cover:url('<?= e(url('/assets/images/rooms/' . $theme . '.jpg')) ?>')">
  <a class="room-card-link" href="<?= e(url('/rooms/' . $r['slug'])) ?>" aria-label="<?= e($r['name']) ?>"></a>
  <div class="room-cover">
    <span class="room-topic"><?= e($topic) ?></span>
    <div class="seats" aria-label="اعضای حاضر">
      <?php if ($seats === []): ?><span class="seat-empty">هنوز عضوی ندارد — اولین نفر باش</span><?php endif; ?>
      <?php foreach ($seats as $i => $m): $u = new \App\Models\User($m); $lv = (int)($m['level'] ?? 0); ?>
        <div class="seat seat-<?= (int)$i ?>">
          <span class="seat-name" dir="ltr" title="<?= e($m['name']) ?>"><?= e('@' . mb_substr((string)$m['username'], 0, 11)) ?><?= mb_strlen((string)$m['username']) > 11 ? '…' : '' ?></span>
          <span class="seat-avatar"><?= avatar_html($u, 58) ?><span class="seat-level" title="سطح <?= e(fa($lv)) ?> · <?= e((string)($m['level_title'] ?? '')) ?>"><?= e(fa($lv)) ?></span></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="room-foot">
    <div class="room-info">
      <div class="room-title-row">
        <?php if ((int)($r['is_public'] ?? 1) === 0): ?><span class="room-lock" title="اتاق خصوصی — فقط با کد"><?= icon('lock') ?></span><?php endif; ?>
        <strong class="room-name"><?= e($r['name']) ?></strong>
        <span class="room-owner" dir="ltr" title="مدیر اتاق">@<?= e((string)($r['owner_username'] ?? $r['owner_name'] ?? '')) ?></span>
      </div>
      <div class="room-live">
        <?php if ($studying > 0): ?><span class="dot online"></span> <span data-studying-count><?= e(fa($studying)) ?></span> نفر در حال مطالعه
        <?php else: ?><span class="muted"><?= e(fa($count)) ?> نفر عضو · فعلاً کسی در حال مطالعه نیست<?php if ($online > 0): ?> · <?= e(fa($online)) ?> آنلاین<?php endif; ?><?php endif; ?>
      </div>
    </div>
    <div class="room-side">
      <div class="avatar-stack"><?php foreach (array_slice($members, 0, 3) as $m): ?><?= avatar_html(new \App\Models\User($m), 24) ?><?php endforeach; ?></div>
      <span class="room-count" title="تعداد اعضا"><?= e(fa($count)) ?></span>
    </div>
  </div>
  <?php if (!$mine && (int)($r['is_public'] ?? 1) === 1): ?>
    <form method="post" action="<?= e(url('/rooms/' . $r['slug'] . '/join')) ?>" class="card-join" data-confirm="<?= !empty($r['require_approval']) ? 'درخواست پیوستن برای مدیر اتاق فرستاده می‌شود.' : 'به این اتاق می‌پیوندی؟' ?>">
      <?= csrf_field() ?>
      <button class="btn btn-accent btn-sm join-btn" type="submit"><?= icon('user-plus') ?> <?= !empty($r['require_approval']) ? 'درخواست' : 'پیوستن' ?></button>
    </form>
  <?php endif; ?>
</article>
