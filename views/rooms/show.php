<?php
/**
 * صفحهٔ اتاق مطالعه: هدر با تم فرمول‌ها، نام اتاق، تنظیمات/بازگشت، تب‌ها (رتبه‌بندی / اتاق مطالعه / جزئیات)، نوار شروع مطالعه، کارت اعضا، گفتگو
 * @var \App\Models\Room $room @var string $tab @var string $status @var bool $is_owner @var array $members @var string $owner_name
 * @var int $online_members @var int $studying_count @var \App\Models\StudySession|null $running @var string $today
 * @var array $ranking @var array $history @var array $pending @var array $pending_breaks @var \App\Models\BreakRequest|null $my_break
 * @var bool $chat_enabled @var array $messages @var int $last_seq
 */
$me = current_user(); $isMember = $status === 'active';
// تب‌های اتاق با کامپوننت مشترک (components/tabs.php + tabs.js): اتاق مطالعه / رتبه‌بندی / جزئیات / تنظیمات (فقط مدیر اتاق؛ پنل تنبل)
$tabs = [
    ['id' => 'ranking', 'label' => 'رتبه‌بندی', 'icon' => 'trophy', 'href' => url('/rooms/' . $room->slug . '?tab=ranking'), 'active' => $tab === 'ranking'],
    ['id' => 'study', 'label' => 'اتاق مطالعه', 'icon' => 'users', 'href' => url('/rooms/' . $room->slug . '?tab=study'), 'active' => $tab === 'study'],
    ['id' => 'details', 'label' => 'جزئیات', 'icon' => 'info', 'href' => url('/rooms/' . $room->slug . '?tab=details'), 'active' => $tab === 'details',
        'extra' => $is_owner ? '<span class="tab-count" data-pending-joins="' . e(fa(count($pending))) . '" title="درخواست‌های پیوستن در انتظار">' . e(fa(count($pending))) . '</span><span class="tab-count" data-pending-breaks="' . e(fa(count($pending_breaks))) . '" title="درخواست‌های استراحت در انتظار">' . icon('coffee') . ' ' . e(fa(count($pending_breaks))) . '</span>' : null],
];
if ($is_owner) { $tabs[] = ['id' => 'settings', 'label' => 'تنظیمات', 'icon' => 'settings', 'href' => url('/rooms/' . $room->slug . '/settings'), 'active' => $tab === 'settings']; }
?>
<div class="page room-page room-<?= e($room->theme) ?>" id="roomPage" data-slug="<?= e($room->slug) ?>" data-member="<?= $isMember ? '1' : '0' ?>" data-chat="<?= $chat_enabled ? '1' : '0' ?>" data-last-seq="<?= (int)$last_seq ?>" data-server-time="<?= (int)$server_time ?>" data-running-since="<?= e($running !== null ? (string)$running->started_at : '') ?>" data-focus="<?= (int)$room->focus_mode ?>">
  <header class="room-header" style="--cover:url('<?= e(url($room->cover())) ?>')">
    <div class="room-header-actions">
      <a class="icon-btn" href="<?= e(url('/rooms')) ?>" title="بازگشت"><?= icon('arrow-right') ?></a>
      <?php if ($is_owner): ?><a class="icon-btn" href="<?= e(url('/rooms/' . $room->slug . '/settings')) ?>" title="تنظیمات اتاق"><?= icon('settings') ?></a><?php endif; ?>
    </div>
    <div class="room-title">
      <h2><?= e($room->name) ?></h2>
      <p class="room-sub">مدیر: <?= e($owner_name) ?> · کد <code dir="ltr" class="copy-code" title="کپی"><?= e($room->code) ?></code> · <span data-online-members><?= e(fa($online_members)) ?></span> آنلاین از <span data-members-count><?= e(fa(count($members))) ?></span> عضو · <span data-studying-count><?= e(fa($studying_count)) ?></span> در حال مطالعه</p>
    </div>
    <div class="room-header-side">
      <?php if ($chat_enabled && $isMember): ?><button class="icon-btn" id="chatToggle" type="button" title="گفتگو"><?= icon('chat') ?><span class="badge" id="chatBadge" hidden>۰</span></button><?php endif; ?>
    </div>
  </header>

  <?= \App\Core\View::partial('components/tabs', ['tabs' => $tabs, 'prefix' => 'room-', 'url_key' => 'tab', 'label' => 'بخش‌های اتاق', 'class' => 'room-tabs']) ?>

  <?php if (!$isMember && $status !== 'pending'): ?>
  <section class="card join-banner">
    <div><h3><?= $status === 'banned' ? 'دسترسی تو به این اتاق بسته شده' : 'هنوز عضو این اتاق نیستی' ?></h3><p class="muted"><?= (int)$room->require_approval === 1 ? 'با درخواست پیوستن، مدیر اتاق تو را تأیید می‌کند.' : 'با یک کلیک عضو شو و مطالعه را شروع کن.' ?></p></div>
    <?php if ($status !== 'banned'): ?>
    <form method="post" action="<?= e(url('/rooms/' . $room->slug . '/join')) ?>" class="inline-form" data-ajax="1"><?= csrf_field() ?><button class="btn btn-accent" type="submit"><?= icon('user-plus') ?> <?= (int)$room->require_approval === 1 ? 'درخواست پیوستن' : 'پیوستن به اتاق' ?></button></form>
    <?php endif; ?>
  </section>
  <?php elseif ($status === 'pending'): ?>
  <section class="card join-banner is-pending"><div><h3>درخواست تو در انتظار تأیید مدیر است</h3><p class="muted">به محض تأیید، اعلان می‌گیری.</p></div></section>
  <?php endif; ?>

  <?php if ($isMember): ?>
  <section class="study-bar card" id="studyBar">
    <div class="study-bar-main">
      <div class="live-clock-wrap"><span class="live-timer big" data-since="<?= e($running !== null ? (string)$running->started_at : '') ?>" <?= $running === null ? 'hidden' : '' ?>>۰۰:۰۰:۰۰</span>
        <span class="study-state" data-study-state><?= $running !== null ? 'در حال مطالعه' : 'آماده‌ای؟' ?></span></div>
      <div class="study-actions">
        <form method="post" action="<?= e(url('/study/start')) ?>" class="inline-form" data-ajax="1" data-study="start" data-room="<?= e($room->slug) ?>" <?= $running !== null ? 'hidden' : '' ?>>
          <?= csrf_field() ?><input type="hidden" name="room" value="<?= e($room->slug) ?>"><button class="btn btn-accent btn-lg pressable" type="submit"><?= icon('play') ?> شروع مطالعه</button>
        </form>
        <form method="post" action="<?= e(url('/study/stop')) ?>" class="inline-form" data-ajax="1" data-study="stop" data-room="<?= e($room->slug) ?>" <?= $running === null ? 'hidden' : '' ?>>
          <?= csrf_field() ?><input type="hidden" name="room" value="<?= e($room->slug) ?>"><button class="btn btn-dark btn-lg pressable" type="submit"><?= icon('stop') ?> پایان مطالعه</button>
        </form>
        <?php if ($my_break === null): ?>
        <form method="post" action="<?= e(url('/rooms/' . $room->slug . '/break')) ?>" class="inline-row break-form" data-ajax="1">
          <?= csrf_field() ?><label for="breakMin">استراحت</label>
          <select id="breakMin" name="minutes"><?php for ($m = 5; $m <= min(60, max(5, (int)$room->max_break_min)); $m += 5): ?><option value="<?= $m ?>"><?= e(fa($m)) ?> دقیقه</option><?php endfor; ?></select>
          <button class="btn btn-ghost" type="submit"><?= icon('coffee') ?> درخواست</button>
        </form>
        <?php else: ?>
        <div class="chip chip-live break-active"><?= icon('coffee') ?> در استراحت <?= e(fa((int)$my_break->minutes)) ?> دقیقه‌ای
          <form method="post" action="<?= e(url('/rooms/' . $room->slug . '/break/end')) ?>" class="inline-form" data-ajax="1"><?= csrf_field() ?><button class="link-btn" type="submit">پایان استراحت</button></form></div>
        <?php endif; ?>
      </div>
    </div>
    <div class="study-bar-side">
      <span class="meta-item"><span class="dot online"></span> <span data-studying-count><?= e(fa($studying_count)) ?></span> نفر در حال مطالعه</span>
      <span class="meta-item muted small">حداقل روزانه: <?= e(minutes_fmt((int)$room->min_daily_min)) ?></span>
    </div>
  </section>
  <?php endif; ?>

  <div class="room-content">
    <?= tab_panel('room-', 'study', $tab === 'study', null, 'room-tab-panel') ?>
      <div class="room-grid-2">
        <div class="members-area">
          <div class="section-head"><h3>حاضرین اتاق <span class="tab-count" data-members-count><?= e(fa(count($members))) ?></span></h3><span class="muted small live-note"><span class="dot online"></span> به‌روزرسانی زنده</span></div>
          <div class="sk-wrap" id="membersSkeleton" aria-busy="true">
            <div class="sk-skel" aria-hidden="true"><div class="sk-pulse members-grid"><?php $skN = max(1, min(6, count($members))); for ($k = 0; $k < $skN; $k++): ?><div class="sk-card"><span class="sk-bar sk-avatar"></span><span class="sk-lines"><span class="sk-bar w-60"></span><span class="sk-bar w-40"></span></span></div><?php endfor; ?></div></div>
            <div class="sk-content"><div class="members-grid" id="membersGrid" data-me="<?= e((string)$me->id) ?>">
              <?= \App\Core\View::partial('rooms/_members', ['members' => $members, 'me_id' => (string)$me->id]) ?>
            </div></div>
          </div>
        </div>
        <aside class="focus-panel card" id="focusPanel">
          <div class="card-head"><h3><?= icon('timer') ?> تمرکز من</h3></div>
          <div class="focus-time"><span class="focus-big" data-focus-timer><?= $running !== null ? '۰۰:۰۰:۰۰' : '—' ?></span><small data-focus-label><?= $running !== null ? 'از ' . e(jdatetime((string)$running->started_at)) : 'برای شروع، «شروع مطالعه» را بزن' ?></small></div>
          <div class="focus-stats">
            <div><span class="muted small">امروز</span><strong data-my-today data-my-today-src="presence"><?= e(minutes_fmt(\App\Services\SessionService::todayMinutes((string)$me->id))) ?></strong></div>
            <div><span class="muted small">هدف روزانه</span><strong><?= e(minutes_fmt(max(1, (int)($me->daily_goal_min ?? 180)))) ?></strong></div>
          </div>
          <div class="focus-tools" id="focusTools" data-room="<?= e($room->slug) ?>">
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/tools/lab?w=timer')) ?>"><?= icon('timer') ?> تایمر پومودورو</a>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/calendar')) ?>"><?= icon('calendar') ?> کارهای امروز</a>
          </div>
        </aside>
      </div>
    </section>

    <?= tab_panel('room-', 'ranking', $tab === 'ranking', null, 'room-tab-panel') ?>
      <div class="section-head"><h3>رتبه‌بندی امروز <span class="muted small">(<?= e(fa(\App\Core\Jalali::format($today))) ?>)</span></h3></div>
      <div class="card ranking-card"><table class="table ranking-table"><thead><tr><th>#</th><th>عضو</th><th>وضعیت</th><th>مطالعهٔ امروز</th></tr></thead>
        <tbody id="rankingBody"><?php foreach ($ranking as $i => $m): ?>
          <tr class="rank-row <?= (string)$m['id'] === (string)$me->id ? 'is-me' : '' ?>" data-user="<?= e((string)$m['id']) ?>"><td class="rank-n"><?= e(fa($i + 1)) ?></td><td class="rank-user"><?php $u = new \App\Models\User($m); ?><?= avatar_html($u, 32) ?><span class="rank-name"><?= e($m['display_name']) ?></span></td>
            <td class="rank-status"><?php if ((int)$m['is_studying'] === 1): ?><span class="chip chip-live">در حال مطالعه</span><?php elseif ($m['online']): ?><span class="chip chip-soft">آنلاین</span><?php else: ?><span class="chip chip-muted">آفلاین</span><?php endif; ?></td>
            <td><strong class="rank-min" data-rank-min><?= e(minutes_fmt((int)$m['today_minutes'])) ?></strong></td></tr>
        <?php endforeach; ?></tbody></table></div>
    </section>

    <?= tab_panel('room-', 'details', $tab === 'details', null, 'room-tab-panel') ?>
      <div class="room-grid-2">
        <div class="stack">
          <section class="card"><div class="card-head"><h3>اطلاعات اتاق</h3></div>
            <dl class="kv">
              <dt>کد اتاق</dt><dd><code dir="ltr" class="copy-code"><?= e($room->code) ?></code></dd>
              <dt>مدیر</dt><dd><?= e($owner_name) ?></dd>
              <dt>نوع</dt><dd><?= (int)$room->is_public === 1 ? 'عمومی' : 'خصوصی' ?> · <?= (int)$room->require_approval === 1 ? 'پیوستن با تأیید' : 'پیوستن آزاد' ?></dd>
              <dt>حداقل مطالعهٔ روزانه</dt><dd><?= e(minutes_fmt((int)$room->min_daily_min)) ?></dd>
              <dt>بیشینهٔ استراحت</dt><dd><?= e(minutes_fmt((int)$room->max_break_min)) ?></dd>
              <dt>ساخته شده</dt><dd><?= e(jdatetime((string)$room->created_at)) ?></dd>
              <?php if (trim((string)$room->description) !== ''): ?><dt>توضیح</dt><dd><?= e($room->description) ?></dd><?php endif; ?>
            </dl>
            <div class="inline-row">
              <?php if ($isMember && !$is_owner): ?><form method="post" action="<?= e(url('/rooms/' . $room->slug . '/leave')) ?>" class="inline-form" data-confirm="از اتاق خارج می‌شوی؟" data-ajax="1"><?= csrf_field() ?><button class="btn btn-ghost" type="submit"><?= icon('logout') ?> ترک اتاق</button></form><?php endif; ?>
              <?php if ($is_owner): ?><a class="btn btn-ghost" href="<?= e(url('/rooms/' . $room->slug . '/settings')) ?>"><?= icon('settings') ?> تنظیمات اتاق</a><?php endif; ?>
            </div>
          </section>
          <section class="card"><div class="card-head"><h3>اعضا <span class="tab-count"><?= e(fa(count($members))) ?></span></h3></div>
            <ul class="member-list"><?php foreach ($members as $m): ?><li><?= $m['id'] === $me->id ? '<span class="chip chip-soft">تو</span>' : '' ?><?= e($m['display_name']) ?> <span class="muted small">از <?= e(jdate(substr((string)$m['joined_at'], 0, 10))) ?></span>
              <?php if ($is_owner && $m['id'] !== $room->owner_id): ?><form method="post" action="<?= e(url('/rooms/' . $room->slug . '/members/' . $m['id'] . '/kick')) ?>" class="inline-form" data-confirm="این عضو بیرون گذاشته شود؟" data-ajax="1"><?= csrf_field() ?><button class="link-btn danger" type="submit">بیرون</button></form><?php endif; ?></li><?php endforeach; ?></ul>
            <?php if ($is_owner && ($banned ?? []) !== []): ?><h4 class="muted small" style="margin-top:12px">مسدودشده‌ها</h4><ul class="member-list"><?php foreach ($banned as $b): ?><li><?= e($b['display_name']) ?><form method="post" action="<?= e(url('/rooms/' . $room->slug . '/members/' . $b['id'] . '/unban')) ?>" class="inline-form" data-ajax="1"><?= csrf_field() ?><button class="link-btn" type="submit">رفع مسدودی</button></form></li><?php endforeach; ?></ul><?php endif; ?>
          </section>
        </div>
        <div class="stack">
          <?php if ($is_owner): ?>
          <section class="card"><div class="card-head"><h3>درخواست‌های پیوستن <span class="tab-count"><?= e(fa(count($pending))) ?></span></h3></div>
            <?php if ($pending === []): ?><p class="empty-inline">درخواستی نیست.</p><?php else: ?><ul class="request-list"><?php foreach ($pending as $p): ?><li><span><?= e($p['display_name']) ?> <small class="muted">@<?= e($p['username']) ?></small></span>
              <form method="post" action="<?= e(url('/rooms/' . $room->slug . '/members/' . $p['id'] . '/approve')) ?>" class="inline-form" data-ajax="1"><?= csrf_field() ?><button class="btn btn-primary btn-sm" type="submit"><?= icon('check') ?> تأیید</button></form>
              <form method="post" action="<?= e(url('/rooms/' . $room->slug . '/members/' . $p['id'] . '/reject')) ?>" class="inline-form" data-ajax="1"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('x') ?> رد</button></form></li><?php endforeach; ?></ul><?php endif; ?>
          </section>
          <section class="card"><div class="card-head"><h3>درخواست‌های استراحت <span class="tab-count"><?= e(fa(count($pending_breaks))) ?></span></h3></div>
            <?php if ($pending_breaks === []): ?><p class="empty-inline">درخواستی نیست.</p><?php else: ?><ul class="request-list"><?php foreach ($pending_breaks as $b): $bu = \App\Models\User::find((string)$b->user_id); ?><li><span><?= e($bu !== null ? $bu->displayName() : 'عضو') ?> — <?= e(fa((int)$b->minutes)) ?> دقیقه</span>
              <form method="post" action="<?= e(url('/rooms/' . $room->slug . '/break/' . $b->id . '/approve')) ?>" class="inline-form" data-ajax="1"><?= csrf_field() ?><button class="btn btn-primary btn-sm" type="submit"><?= icon('check') ?> تأیید</button></form>
              <form method="post" action="<?= e(url('/rooms/' . $room->slug . '/break/' . $b->id . '/reject')) ?>" class="inline-form" data-ajax="1"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('x') ?> رد</button></form></li><?php endforeach; ?></ul><?php endif; ?>
          </section>
          <?php endif; ?>
          <section class="card"><div class="card-head"><h3>تاریخچهٔ جلسه‌های اتاق</h3></div>
            <?php if ($history === []): ?><p class="empty-inline">بدون داده — هنوز جلسه‌ای ثبت نشده.</p><?php else: ?><ul class="history-list"><?php foreach ($history as $h): ?><li><span><?= e(jdatetime((string)$h['started_at'])) ?></span><span class="muted">توسط <?= e($h['started_by_name'] ?? '—') ?> · <?= e(fa((int)$h['sessions_count'])) ?> جلسه · <?= e(minutes_fmt((int)$h['total_minutes'])) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
          </section>
        </div>
      </div>
    </section>
    <?php if ($is_owner): ?>
    <?= tab_panel('room-', 'settings', $tab === 'settings', $tab === 'settings' ? null : url('/rooms/' . $room->slug . '/settings?panel=1'), 'room-tab-panel') ?><?php if ($tab === 'settings'): ?><?= \App\Core\View::partial('rooms/_settings_form', ['room' => $room, 'themes' => \App\Models\Room::THEMES, 'errors' => []]) ?><?php endif; ?></section>
    <?php endif; ?>
  </div>

  <?php if ($chat_enabled && $isMember): ?>
  <aside class="chat-drawer" id="chatDrawer" aria-label="گفتگوی اتاق" hidden>
    <div class="chat-head"><h3><?= icon('chat') ?> گفتگو</h3><button class="icon-btn" id="chatClose" type="button" aria-label="بستن"><?= icon('x') ?></button></div>
    <div class="chat-body" id="chatBody">
      <?php foreach ($messages as $m): $mine = (string)($m['user_id'] ?? '') === (string)$me->id; ?>
        <div class="msg <?= (int)$m['is_system'] === 1 ? 'is-system' : ($mine ? 'is-mine' : '') ?>" data-seq="<?= (int)$m['seq'] ?>">
          <?php if ((int)$m['is_system'] !== 1): ?><span class="msg-author"><?= e($mine ? 'تو' : (string)($m['user_name'] ?? $m['username'] ?? '')) ?></span><?php endif; ?>
          <span class="msg-text"><?= e($m['body']) ?></span><time class="msg-time"><?= e(fa(substr(\App\Core\Jalali::explainUtc((string)$m['created_at'])['time'], 0, 5))) ?></time>
        </div>
      <?php endforeach; ?>
    </div>
    <form class="chat-form" id="chatForm" data-room="<?= e($room->slug) ?>">
      <input type="text" name="body" maxlength="500" placeholder="پیام… (بدون فحش و توهین)" autocomplete="off" required>
      <button class="btn btn-primary" type="submit" aria-label="ارسال"><?= icon('send') ?></button>
    </form>
  </aside>
  <?php endif; ?>
</div>
