<?php /** @var string $section @var array $counts @var array $env @var array $db @var bool $installed @var bool $debug @var array $users @var array $tickets @var array $log_lines @var string $log_file @var string $q */
$nav = ['overview' => 'نمای کلی', 'users' => 'کاربران', 'tickets' => 'تیکت‌ها', 'logs' => 'لاگ‌ها']; ?>
<div class="page admin-page">
  <section class="hero-row"><div class="hero-text"><span class="eyebrow">مدیریت</span><h2>پنل مدیر</h2></div>
    <?= \App\Core\View::partial('components/tabs', ['tabs' => array_map(static fn($k, $l): array => ['id' => $k, 'label' => $l, 'href' => url('/admin?s=' . $k), 'active' => $section === $k, 'count' => $k === 'tickets' && $counts['open_tickets'] > 0 ? (int)$counts['open_tickets'] : null], array_keys($nav), $nav), 'prefix' => 'adm-', 'url_key' => 's', 'links' => true, 'label' => 'بخش‌های مدیریت', 'class' => 'admin-tabs']) ?>
  </section>
  <?php if ($section === 'overview'): ?>
    <section class="stats-grid admin-stats"><?php foreach (['users' => 'کاربران', 'rooms' => 'اتاق‌ها', 'sessions' => 'جلسه‌های باز', 'study_logs' => 'ردیف‌های مطالعه', 'open_tickets' => 'تیکت‌های باز'] as $k => $l): ?><div class="stat-card"><div class="stat-body"><span class="stat-label"><?= e($l) ?></span><strong class="stat-value"><?= e(fa($counts[$k])) ?></strong></div></div><?php endforeach; ?></section>
    <div class="dash-columns">
      <section class="card"><div class="card-head"><h3>محیط</h3><span class="chip <?= $installed ? 'chip-live' : 'chip-soft' ?>"><?= $installed ? 'نصب‌شده' : 'نصب نشده' ?></span></div>
        <table class="table"><?php foreach ($env as [$n, $info, $ok]): ?><tr><td><?= e($n) ?></td><td><?= $ok ? '<span class="ok">✔</span>' : '<span class="bad">✘</span>' ?></td><td><?= e((string)$info) ?></td></tr><?php endforeach; ?></table>
        <dl class="kv"><dt>پایگاه داده</dt><dd dir="ltr"><?= e($db['name']) ?> @ <?= e($db['host']) ?> · MySQL <?= e($db['server']) ?> · پیشوند <?= e($db['prefix']) ?></dd><dt>حالت اشکال‌زدایی</dt><dd><?= $debug ? '<span class="bad">روشن (در تولید خاموش باشد)</span>' : 'خاموش' ?></dd></dl>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/install')) ?>"><?= icon('database') ?> نصب‌کننده / مهاجرت</a>
      </section>
    </div>
  <?php elseif ($section === 'users'): ?>
    <section class="card">
      <form method="get" class="inline-row" action="<?= e(url('/admin')) ?>"><input type="hidden" name="s" value="users"><input type="search" name="q" value="<?= e($q ?? '') ?>" placeholder="نام یا نام کاربری…"><button class="btn btn-ghost btn-sm" type="submit"><?= icon('search') ?></button></form>
      <table class="table users-table"><thead><tr><th>کاربر</th><th>پایه</th><th>آخرین ورود</th><th>حضور</th><th>نقش</th></tr></thead><tbody>
      <?php foreach (($users ?? []) as $usr): ?><tr><td><?= e($usr['name']) ?> <small class="muted" dir="ltr">@<?= e($usr['username']) ?></small></td><td><?= e($usr['grade']) ?></td><td><?= e(jdatetime((string)$usr['last_login'])) ?></td><td><?= e(time_ago((string)$usr['last_seen_at'])) ?></td>
        <td><form method="post" action="<?= e(url('/admin/users/' . $usr['id'] . '/role')) ?>" class="inline-row" data-ajax="1"><?= csrf_field() ?><select name="role"><option value="user" <?= $usr['role'] === 'user' ? 'selected' : '' ?>>کاربر</option><option value="admin" <?= $usr['role'] === 'admin' ? 'selected' : '' ?>>مدیر</option></select><button class="btn btn-ghost btn-sm" type="submit">ثبت</button></form></td></tr><?php endforeach; ?>
      </tbody></table>
    </section>
  <?php elseif ($section === 'tickets'): ?>
    <section class="stack"><?php foreach (($tickets ?? []) as $t): ?><div class="card ticket-card"><div class="ticket-head"><strong><?= e($t['subject']) ?></strong><span class="chip <?= $t['status'] === 'open' ? 'chip-live' : 'chip-muted' ?>"><?= e($t['status']) ?></span><small class="muted"><?= e($t['name'] ?? $t['username'] ?? '') ?> · <?= e(jdatetime((string)$t['created_at'])) ?></small></div>
      <p><?= nl2br(e($t['body'])) ?></p>
      <?php if (!empty($t['reply'])): ?><div class="ticket-reply"><strong>پاسخ:</strong><p><?= nl2br(e($t['reply'])) ?></p></div><?php endif; ?>
      <form method="post" action="<?= e(url('/admin/tickets/' . $t['id'] . '/reply')) ?>" class="form inline-stack" data-ajax="1"><?= csrf_field() ?><textarea name="reply" rows="2" required maxlength="3000" placeholder="پاسخ…"></textarea><div class="inline-row"><button class="btn btn-primary btn-sm" type="submit">ارسال پاسخ</button><?php if ($t['status'] !== 'closed'): ?><button class="btn btn-ghost btn-sm" type="submit" formaction="<?= e(url('/admin/tickets/' . $t['id'] . '/close')) ?>" formnovalidate>بستن تیکت</button><?php endif; ?></div></form></div><?php endforeach; ?></section>
  <?php else: ?>
    <section class="card"><div class="card-head"><h3>لاگ امروز</h3><span class="muted small" dir="ltr"><?= e($log_file ?? '') ?></span></div>
      <?php if (($log_lines ?? []) === []): ?><p class="empty-inline">بدون داده — لاگی ثبت نشده.</p><?php else: ?><pre class="log-view" dir="ltr"><?= e(implode("\n", $log_lines)) ?></pre><?php endif; ?>
    </section>
  <?php endif; ?>
</div>
