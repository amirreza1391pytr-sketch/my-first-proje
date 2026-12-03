<?php
if (!defined('SN_API')) { http_response_code(403); exit('Forbidden'); }
/**
 * Study Nest — اکشن‌های API
 * هر اکشن معادل یک تابع تغییردهندهٔ Store در assets/js/store.js (و چند مورد در desk.js) است.
 * همهٔ کوئری‌ها Prepared هستند؛ SQL فقط از زیرمجموعهٔ مشترک MySQL/SQLite استفاده می‌کند.
 *
 * sn_dispatch() هیچ echo/exit نمی‌کند؛ نتیجه را برمی‌گرداند تا index.php آن را JSON کند و تست‌ها آن را بررسی کنند.
 * کلیدهای ویژهٔ نتیجه:  _status (HTTP) و _token (توکن خام که باید در کوکی HttpOnly بنشیند)
 */

const SN_PUBLIC_ACTIONS = ['ping', 'register', 'login', 'claim', 'logout'];
const SN_READONLY_ACTIONS = ['ping', 'bootstrap', 'poll', 'plan', 'leaderboard'];
const SN_ACTIONS = ['ping', 'register', 'login', 'claim', 'logout', 'bootstrap', 'poll', 'user/update',
    'group/create', 'group/update', 'group/delete', 'group/join', 'group/decide', 'group/leave', 'chat/send', 'break/request', 'break/decide', 'break/end',
    'plan/save', 'plan/slot', 'plan', 'task/add', 'task/done', 'task/remove', 'session/add', 'presence/set', 'presence/clear', 'assistant/learn', 'assistant/forget', 'celebration/set', 'leaderboard'];

function sn_fail(string $msg, int $status = 200): array { return ['ok' => false, 'error' => $msg, '_status' => $status]; }
function sn_ok(array $data = []): array { return ['ok' => true] + $data; }

/** نرمال‌سازی نام اکشن: فقط حروف کوچک/خط تیره/زیرخط و «/» (اکشن‌های دو سطحی مثل group/create) + بدون اسلش ابتدا/انتها */
function sn_action_normalize(string $a): string {
    $a = trim((string)preg_replace('/[^a-z\/_-]/', '', strtolower($a)), '/');
    // بعضی سرورها (LiteSpeed روی هاست اشتراکی، وقتی .htaccess داخل api/ است و RewriteBase ندارد) پیشوند پوشه را هم می‌فرستند: «api/ping»
    if (strpos($a, 'api/') === 0) $a = substr($a, 4);
    return trim($a, '/');
}

// ================================================================================== ورودی
function sn_dispatch(?PDO $db, string $action, array $in, ?array $user, array $ctx): array
{
    $method = strtoupper((string)($ctx['method'] ?? 'POST'));
    $action = sn_action_normalize($action);
    if ($action === '') return sn_fail('action-missing', 400);
    if (!in_array($action, SN_ACTIONS, true)) return sn_fail('unknown-action', 404) + ['got' => $action];
    if (!in_array($action, SN_PUBLIC_ACTIONS, true) && !$user) return sn_fail('unauthorized', 401);
    // هر اکشنی که داده تغییر می‌دهد باید POST باشد (GET فقط برای خواندن‌های سبک)
    if (!in_array($action, SN_READONLY_ACTIONS, true) && $method !== 'POST') return sn_fail('method-not-allowed', 405);

    $uid = $user['id'] ?? '';
    $today = sn_is_day($in['today'] ?? null) ? $in['today'] : gmdate('Y-m-d');
    $ip = (string)($ctx['ip'] ?? '');

    switch ($action) {
        case 'ping':
            // اتصال به دیتابیس را هم می‌سنجد؛ اگر نشد، کد خطا + راهنما برمی‌گرداند (بدون افشای رمز/جزئیات)
            try {
                $d = $db instanceof PDO ? $db : sn_db();
                $d->query('SELECT 1')->fetchColumn();                     // اتصال واقعاً برقرار است؟
                try { $server = (string)sn_val($d, 'SELECT VERSION()'); } catch (Throwable $ignore) { $server = ''; }
                return sn_ok(['api' => 'studynest', 'version' => SN_VERSION, 'time' => sn_iso(sn_utc()), 'auth' => (bool)$user, 'db' => true, 'server' => $server]);
            } catch (Throwable $e) {
                $r = sn_fail('db-unavailable', 503); $r['code'] = sn_pdo_code($e); $r['hint'] = sn_pdo_hint($e); return $r;
            }
        case 'register':    return sn_act_register($db, $in, (string)($ctx['ua'] ?? ''), $ip);
        case 'login':       return sn_act_login($db, $in, (string)($ctx['ua'] ?? ''), $ip);
        case 'claim':       return sn_act_claim($db, $in, (string)($ctx['ua'] ?? ''), $ip);
        case 'logout':      sn_delete_token($db, $ctx['token'] ?? null); return sn_ok(['_clear_token' => true]);   // index.php کوکی را هم منقضی می‌کند
        case 'bootstrap':   return sn_ok(['user' => sn_user_doc($user, true), 'state' => sn_state_for($db, $user, $today)]);
        case 'poll':        return sn_act_poll($db, $user, $in, $today);
        case 'user/update': return sn_act_user_update($db, $user, $in);

        case 'group/create': return sn_act_group_create($db, $uid, $in);
        case 'group/update': return sn_act_group_update($db, $uid, $in);
        case 'group/delete': return sn_act_group_delete($db, $uid, $in);
        case 'group/join':   return sn_act_group_join($db, $uid, $in);
        case 'group/decide': return sn_act_group_decide($db, $uid, $in);
        case 'group/leave':  return sn_act_group_leave($db, $uid, $in);
        case 'chat/send':    return sn_act_chat_send($db, $uid, $in);
        case 'break/request': return sn_act_break_request($db, $uid, $in);
        case 'break/decide':  return sn_act_break_decide($db, $uid, $in);
        case 'break/end':     return sn_act_break_end($db, $uid, $in);

        case 'plan/save':  return sn_act_plan_save($db, $uid, $in);
        case 'plan/slot':  return sn_act_plan_slot($db, $uid, $in);
        case 'plan':       return sn_ok(['plan' => sn_plan_doc($db, $uid)]);
        case 'task/add':   return sn_act_task_add($db, $uid, $in);
        case 'task/done':  return sn_act_task_done($db, $uid, $in);
        case 'task/remove': return sn_act_task_remove($db, $uid, $in);
        case 'session/add': return sn_act_session_add($db, $uid, $in);
        case 'presence/set':   return sn_act_presence_set($db, $uid, $in);
        case 'presence/clear': sn_q($db, 'DELETE FROM ' . sn_tbl('presence') . ' WHERE user_id = ?', [$uid]); return sn_ok();
        case 'assistant/learn': return sn_act_learn($db, $uid, $in);
        case 'assistant/forget': sn_q($db, 'DELETE FROM ' . sn_tbl('learned') . ' WHERE id = ? AND user_id = ?', [sn_client_id($in['id'] ?? null) ?? '', $uid]); return sn_ok();
        case 'celebration/set': return sn_act_celebration($db, $in);
        case 'leaderboard':    return sn_ok(['daily' => sn_daily_range($db, $today, $today), 'celebrations' => sn_celebrations_doc($db, [$today])]);
    }
    return sn_fail('unknown-action', 404);
}

// ================================================================================== حساب‌ها
function sn_act_register(PDO $db, array $in, string $ua, string $ip = ''): array
{
    if (!sn_rate($db, 'regip:' . $ip, 50, 3600)) return sn_fail('too-many-requests', 429);   // اسپم ثبت‌نام از یک IP
    $un = sn_normalize_username(sn_str($in, 'username', 64));
    $name = sn_str($in, 'name', 80);
    $pass = (string)($in['pass'] ?? '');
    if (mb_strlen($un) < 3) return sn_fail('نام کاربری باید حداقل ۳ حرف باشد.');
    if ($name === '') return sn_fail('نام نمایشی را وارد کن.');
    if (strlen($pass) < 4) return sn_fail('رمز عبور باید حداقل ۴ کاراکتر باشد.');
    if (strlen($pass) > 72) return sn_fail('رمز عبور حداکثر ۷۲ کاراکتر باشد.');
    if (sn_val($db, 'SELECT 1 FROM ' . sn_tbl('users') . ' WHERE username = ?', [$un])) return sn_fail('این نام کاربری قبلاً گرفته شده.');

    $id = sn_client_id($in['id'] ?? null) ?? sn_uid('u');
    if (sn_val($db, 'SELECT 1 FROM ' . sn_tbl('users') . ' WHERE id = ?', [$id])) $id = sn_uid('u');
    $avatarJson = sn_avatar_json($in['avatar'] ?? null);
    $now = sn_utc();
    sn_q($db, 'INSERT INTO ' . sn_tbl('users') . ' (id, username, name, pass_hash, grade, school, city, email, phone, avatar_json, clock_style, daily_goal_min, last_day_seen, created_at, last_login)
              VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
        $id, $un, $name, sn_hash_password($pass), sn_str($in, 'grade', 60, 'دوازدهم'), sn_str($in, 'school', 120), sn_str($in, 'city', 80),
        sn_str($in, 'email', 120), sn_str($in, 'phone', 30), $avatarJson,
        ($in['clockStyle'] ?? '') === 'analog' ? 'analog' : 'digital', sn_int($in, 'dailyGoalMin', 10, 960, 180),
        gmdate('Y-m-d'), $now, $now,
    ]);
    $user = sn_one($db, 'SELECT * FROM ' . sn_tbl('users') . ' WHERE id = ?', [$id]);
    return sn_ok(['user' => sn_user_doc($user, true), 'state' => sn_state_for($db, $user, gmdate('Y-m-d')), '_token' => sn_issue_token($db, $id, $ua), 'id' => $id]);
}

function sn_act_login(PDO $db, array $in, string $ua, string $ip = ''): array
{
    $un = sn_normalize_username(sn_str($in, 'username', 64));
    $pass = (string)($in['pass'] ?? '');
    // ضد brute-force: ۱۰ تلاش برای هر نام کاربری در ۱۵ دقیقه (همهٔ نتایج) + ۶۰ شکست از هر IP در ۱۵ دقیقه (سازگار با NAT مدرسه)
    if (!sn_rate($db, 'login:' . $un, 10, 900)) return sn_fail('too-many-attempts', 429);
    if (!sn_rate($db, 'loginip:' . $ip, 60, 900, false)) return sn_fail('too-many-attempts', 429);
    $u = sn_one($db, 'SELECT * FROM ' . sn_tbl('users') . ' WHERE username = ?', [$un]);
    if (!$u || !sn_verify_password($pass, (string)$u['pass_hash'])) {
        usleep(250000);
        if ($ip !== '') sn_rate($db, 'loginip:' . $ip, 60, 900);
        return sn_fail('نام کاربری یا رمز عبور درست نیست.');
    }
    sn_rate_reset($db, 'login:' . $un);
    if (sn_needs_rehash((string)$u['pass_hash'])) sn_q($db, 'UPDATE ' . sn_tbl('users') . ' SET pass_hash = ? WHERE id = ?', [sn_hash_password($pass), $u['id']]);
    sn_q($db, 'UPDATE ' . sn_tbl('users') . ' SET last_login = ? WHERE id = ?', [sn_utc(), $u['id']]);
    $u['last_login'] = sn_utc();
    return sn_ok(['user' => sn_user_doc($u, true), 'state' => sn_state_for($db, $u, gmdate('Y-m-d')), '_token' => sn_issue_token($db, $u['id'], $ua), 'id' => $u['id']]);
}

/** انتقال حساب محلی (localStorage) به سرور: فقط اگر این نام کاربری روی سرور وجود نداشته باشد */
function sn_act_claim(PDO $db, array $in, string $ua, string $ip = ''): array
{
    if (!sn_rate($db, 'regip:' . $ip, 50, 3600)) return sn_fail('too-many-requests', 429);
    $lu = is_array($in['user'] ?? null) ? $in['user'] : [];
    $un = sn_normalize_username((string)($lu['username'] ?? ''));
    $name = mb_substr(trim((string)($lu['name'] ?? '')), 0, 80);
    $hash = (string)($lu['passHash'] ?? '');
    if (mb_strlen($un) < 3 || $name === '') return sn_fail('bad-local-user');
    if (!preg_match('/^[a-f0-9]{64}$/', $hash) && !preg_match('/^fnv_[a-f0-9]{1,8}$/', $hash)) return sn_fail('local-hash-unsupported');
    if (sn_val($db, 'SELECT 1 FROM ' . sn_tbl('users') . ' WHERE username = ?', [$un])) return sn_fail('exists');
    $stored = preg_match('/^fnv_/', $hash) ? ('fnv:' . substr($hash, 4)) : ('sha256:' . $hash);
    $id = sn_client_id($lu['id'] ?? null) ?? sn_uid('u');
    if (sn_val($db, 'SELECT 1 FROM ' . sn_tbl('users') . ' WHERE id = ?', [$id])) $id = sn_uid('u');
    $created = sn_dt_from_iso($lu['createdAt'] ?? null) ?? sn_utc();
    $avatar = sn_avatar_json($lu['avatar'] ?? null);

    sn_tx($db, function (PDO $db) use ($in, $lu, $id, $un, $name, $stored, $created, $avatar) {
        sn_q($db, 'INSERT INTO ' . sn_tbl('users') . ' (id, username, name, pass_hash, grade, school, city, email, phone, avatar_json, clock_style, daily_goal_min, last_day_seen, created_at, last_login)
                  VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
            $id, $un, $name, $stored, mb_substr((string)($lu['grade'] ?? 'دوازدهم'), 0, 60), mb_substr((string)($lu['school'] ?? ''), 0, 120), mb_substr((string)($lu['city'] ?? ''), 0, 80),
            mb_substr((string)($lu['email'] ?? ''), 0, 120), mb_substr((string)($lu['phone'] ?? ''), 0, 30), $avatar,
            ($lu['clockStyle'] ?? '') === 'analog' ? 'analog' : 'digital', max(10, min(960, (int)($lu['dailyGoalMin'] ?? 180))),
            gmdate('Y-m-d'), $created, sn_utc(),
        ]);
        if (is_array($in['plan'] ?? null)) sn_save_plan($db, $id, $in['plan']);
        foreach ((array)($in['tasks'] ?? []) as $t) if (is_array($t)) sn_insert_task($db, $id, $t);
        foreach ((array)($in['learned'] ?? []) as $k) if (is_array($k)) sn_insert_learned($db, $id, $k);
        foreach ((array)($in['sessions'] ?? []) as $s) if (is_array($s)) sn_insert_session($db, $id, $s);
    });
    $user = sn_one($db, 'SELECT * FROM ' . sn_tbl('users') . ' WHERE id = ?', [$id]);
    return sn_ok(['user' => sn_user_doc($user, true), 'state' => sn_state_for($db, $user, gmdate('Y-m-d')), '_token' => sn_issue_token($db, $id, $ua), 'id' => $id, 'migrated' => true]);
}

function sn_act_user_update(PDO $db, array $user, array $in): array
{
    $patch = is_array($in['patch'] ?? null) ? $in['patch'] : [];
    $sets = []; $vals = [];
    $str = function (string $k, int $max) use (&$sets, &$vals, $patch) { if (array_key_exists($k, $patch) && is_scalar($patch[$k])) { $sets[] = "$k = ?"; $vals[] = mb_substr(trim((string)$patch[$k]), 0, $max); } };
    $str('name', 80); $str('grade', 60); $str('school', 120); $str('city', 80); $str('email', 120); $str('phone', 30);
    if (array_key_exists('clockStyle', $patch)) { $sets[] = 'clock_style = ?'; $vals[] = $patch['clockStyle'] === 'analog' ? 'analog' : 'digital'; }
    if (isset($patch['dailyGoalMin']) && is_numeric($patch['dailyGoalMin'])) { $sets[] = 'daily_goal_min = ?'; $vals[] = max(10, min(960, (int)$patch['dailyGoalMin'])); }
    if (isset($patch['avatar']) && is_array($patch['avatar'])) { $sets[] = 'avatar_json = ?'; $vals[] = sn_avatar_json($patch['avatar'], (string)($user['avatar_json'] ?? '{}')); }   // برشِ خامِ JSON می‌توانست JSON نامعتبر بسازد
    if (!$sets) return sn_ok();
    $vals[] = $user['id'];
    sn_q($db, 'UPDATE ' . sn_tbl('users') . ' SET ' . implode(', ', $sets) . ' WHERE id = ?', $vals);
    return sn_ok(['user' => sn_user_doc(sn_one($db, 'SELECT * FROM ' . sn_tbl('users') . ' WHERE id = ?', [$user['id']]), true)]);
}

// ================================================================================== گروه‌ها
function sn_group_row(PDO $db, $id): ?array { $id = sn_client_id($id); return $id ? sn_one($db, 'SELECT * FROM ' . sn_tbl('groups') . ' WHERE id = ?', [$id]) : null; }
function sn_member_ids(PDO $db, string $gid): array { return array_map(function ($r) { return (string)$r['user_id']; }, sn_all($db, 'SELECT user_id FROM ' . sn_tbl('group_members') . ' WHERE group_id = ? ORDER BY joined_at, user_id', [$gid])); }
function sn_is_member(PDO $db, string $gid, string $uid): bool { return (bool)sn_val($db, 'SELECT 1 FROM ' . sn_tbl('group_members') . ' WHERE group_id = ? AND user_id = ?', [$gid, $uid]); }
function sn_system_msg(PDO $db, string $gid, string $text): void
{
    sn_q($db, 'INSERT INTO ' . sn_tbl('messages') . ' (id, group_id, user_id, is_system, body, created_at) VALUES (?,?,NULL,1,?,?)', [sn_uid('m'), $gid, mb_substr($text, 0, 1000), sn_utc_ms()]);
}

/**
 * سند چند گروه با کوئری‌های «جمعی» (۴ کوئری برای همهٔ گروه‌ها، نه ۴ کوئری برای هر گروه).
 * poll هر ۸ ثانیه اجرا می‌شود و هاست اشتراکی سهمیهٔ کوئری ساعتی دارد؛ با راه قبلی هزینه با تعداد کل گروه‌های سایت رشد می‌کرد.
 * $chatFor: id گروه‌هایی که چت‌شان لازم است (گروه‌های خودِ کاربر)؛ بقیه chat => [] می‌گیرند.
 * خروجی: [groupId => doc] دقیقاً هم‌شکل state.groups[id] در کلاینت.
 */
function sn_groups_docs(PDO $db, array $rows, array $chatFor, ?string $since, int $limit): array
{
    $ids = []; foreach ($rows as $g) $ids[] = (string)$g['id'];
    $out = []; if (!$ids) return $out;
    $members = []; $pending = []; $breaks = []; $chat = [];
    $recent = gmdate('Y-m-d H:i:s', time() - 2 * 86400);
    foreach (array_chunk($ids, 200) as $chunk) {
        $ph = implode(',', array_fill(0, count($chunk), '?'));
        foreach (sn_all($db, 'SELECT group_id, user_id FROM ' . sn_tbl('group_members') . " WHERE group_id IN ($ph) ORDER BY group_id, joined_at, user_id", $chunk) as $r) $members[(string)$r['group_id']][] = (string)$r['user_id'];
        foreach (sn_all($db, 'SELECT group_id, user_id, note, created_at FROM ' . sn_tbl('join_requests') . " WHERE status = 'pending' AND group_id IN ($ph) ORDER BY group_id, created_at", $chunk) as $r) $pending[(string)$r['group_id']][] = ['userId' => (string)$r['user_id'], 'note' => (string)$r['note'], 'at' => sn_iso($r['created_at'])];
        foreach (sn_all($db, 'SELECT * FROM ' . sn_tbl('break_requests') . " WHERE group_id IN ($ph) AND (status = 'pending' OR ended_at IS NULL OR decided_at > ?) ORDER BY group_id, created_at", array_merge($chunk, [$recent])) as $r) {
            $b = ['id' => (string)$r['id'], 'userId' => (string)$r['user_id'], 'minutes' => (int)$r['minutes'], 'status' => (string)$r['status'], 'at' => sn_ms($r['created_at'])];
            if ($r['decided_at']) $b['approvedAt'] = sn_ms($r['decided_at']);
            if ($r['ended_at']) { $b['ended'] = true; $b['endedAt'] = sn_ms($r['ended_at']); }
            $breaks[(string)$r['group_id']][] = $b;
        }
    }
    $chatIds = array_values(array_intersect($ids, array_map('strval', $chatFor)));
    if ($chatIds) {
        $lim = max(1, min(1000, $limit));
        foreach (array_chunk($chatIds, 200) as $chunk) {
            $ph = implode(',', array_fill(0, count($chunk), '?'));
            if ($since) {
                foreach (sn_all($db, 'SELECT * FROM ' . sn_tbl('messages') . " WHERE group_id IN ($ph) AND created_at >= ? ORDER BY group_id, seq", array_merge($chunk, [$since])) as $m) $chat[(string)$m['group_id']][] = $m;
            } else {
                // آخرین $lim پیام هر گروه: همه را نزولی بر اساس seq می‌خوانیم و در PHP برش می‌زنیم (چت هر گروه به‌هرحال سقف ۳۰۰ دارد)
                $chat += array_fill_keys(array_map('strval', $chunk), []);
                foreach (sn_all($db, 'SELECT * FROM ' . sn_tbl('messages') . " WHERE group_id IN ($ph) ORDER BY seq DESC", $chunk) as $m) { if (count($chat[(string)$m['group_id']]) < $lim) $chat[(string)$m['group_id']][] = $m; }
                foreach ($chat as $gid => $list) $chat[$gid] = array_reverse($list);
            }
        }
    }
    foreach ($rows as $g) {
        $gid = (string)$g['id'];
        $mem = $members[$gid] ?? [];
        if (($pos = array_search((string)$g['manager_id'], $mem, true)) !== false) { array_splice($mem, $pos, 1); array_unshift($mem, (string)$g['manager_id']); }
        $msgs = [];
        foreach (($chat[$gid] ?? []) as $m) {
            $msg = ['id' => (string)$m['id'], 'text' => (string)$m['body'], 'at' => sn_iso($m['created_at'])];
            if ($m['is_system']) $msg['system'] = true; else $msg['userId'] = (string)$m['user_id'];
            $msgs[] = $msg;
        }
        $out[$gid] = [
            'id' => $gid, 'code' => (string)$g['code'], 'name' => (string)$g['name'], 'desc' => (string)$g['description'],
            'managerId' => (string)$g['manager_id'], 'memberIds' => $mem, 'pending' => $pending[$gid] ?? [], 'breaks' => $breaks[$gid] ?? [],
            'conditions' => ['minDailyMin' => (int)$g['min_daily_min'], 'maxBreakMin' => (int)$g['max_break_min'], 'chatRules' => (bool)$g['chat_rules'], 'focusMode' => (bool)$g['focus_mode']],
            'chat' => $msgs, 'createdAt' => sn_iso($g['created_at']),
        ];
    }
    return $out;
}

/** سند یک گروه (از همان مسیر جمعی؛ خروجی هم‌شکل قبل) */
function sn_group_doc(PDO $db, array $g, ?string $since = null, int $limit = 300, bool $withChat = true): array
{
    $gid = (string)$g['id'];
    return sn_groups_docs($db, [$g], $withChat ? [$gid] : [], $since, $limit)[$gid];
}

function sn_act_group_create(PDO $db, string $uid, array $in): array
{
    if (!sn_rate($db, 'gcreate:' . $uid, 30, 3600)) return sn_fail('too-many-requests', 429);
    $g = is_array($in['group'] ?? null) ? $in['group'] : [];
    $name = mb_substr(trim((string)($g['name'] ?? '')), 0, 80);
    if ($name === '') return sn_fail('اسم گروه را وارد کن.');
    $id = sn_client_id($g['id'] ?? null) ?? sn_uid('g');
    if (sn_val($db, 'SELECT 1 FROM ' . sn_tbl('groups') . ' WHERE id = ?', [$id])) $id = sn_uid('g');
    $code = strtoupper(trim((string)($g['code'] ?? '')));
    if (!preg_match('/^SN-[A-Z0-9]{5}$/', $code)) $code = '';      // فقط شکل استاندارد پذیرفته می‌شود؛ وگرنه سرور کد می‌سازد
    $cond = is_array($g['conditions'] ?? null) ? $g['conditions'] : [];
    $gid = sn_tx($db, function (PDO $db) use ($id, $code, $name, $uid, $g, $cond) {
        for ($i = 0; $i < 5; $i++) {
            $c = preg_match('/^SN-[A-Z0-9]{5}$/', $code) ? $code : sn_group_code();
            if (!sn_val($db, 'SELECT 1 FROM ' . sn_tbl('groups') . ' WHERE code = ?', [$c])) break;
            $code = '';
        }
        sn_q($db, 'INSERT INTO ' . sn_tbl('groups') . ' (id, code, name, description, manager_id, min_daily_min, max_break_min, chat_rules, focus_mode, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)', [
            $id, $c, $name, mb_substr((string)($g['desc'] ?? ''), 0, 255), $uid,
            max(0, min(960, (int)($cond['minDailyMin'] ?? 60))), max(1, min(180, (int)($cond['maxBreakMin'] ?? 15))),
            empty($cond['chatRules']) ? 0 : 1, empty($cond['focusMode']) ? 0 : 1, sn_utc(),
        ]);
        sn_q($db, 'INSERT INTO ' . sn_tbl('group_members') . ' (group_id, user_id, joined_at) VALUES (?,?,?)', [$id, $uid, sn_utc()]);
        // پیام سیستمی «گروه ساخته شد» (همان متنی که کلاینت می‌سازد) + کد گروه
        sn_q($db, 'INSERT INTO ' . sn_tbl('messages') . ' (id, group_id, user_id, is_system, body, created_at) VALUES (?,?,NULL,1,?,?)', [
            sn_client_id($g['chat'][0]['id'] ?? null) ?? sn_uid('m'), $id, mb_substr('گروه «' . $name . '» ساخته شد. کد گروه: ' . $c, 0, 1000), sn_utc_ms(),
        ]);
        return $id;
    });
    return sn_ok(['group' => sn_group_doc($db, sn_group_row($db, $gid))]);
}

function sn_act_group_update(PDO $db, string $uid, array $in): array
{
    $g = sn_group_row($db, $in['id'] ?? null); if (!$g) return sn_fail('group-not-found', 404);
    if ((string)$g['manager_id'] !== $uid) return sn_fail('فقط مدیر گروه می‌تواند تنظیمات را تغییر دهد.', 403);
    $p = is_array($in['patch'] ?? null) ? $in['patch'] : [];
    $sets = []; $vals = [];
    if (isset($p['name']) && is_string($p['name']) && trim($p['name']) !== '') { $sets[] = 'name = ?'; $vals[] = mb_substr(trim($p['name']), 0, 80); }
    if (isset($p['desc']) && is_string($p['desc'])) { $sets[] = 'description = ?'; $vals[] = mb_substr($p['desc'], 0, 255); }
    if (is_array($p['conditions'] ?? null)) {
        $c = $p['conditions'];
        if (isset($c['minDailyMin'])) { $sets[] = 'min_daily_min = ?'; $vals[] = max(0, min(960, (int)$c['minDailyMin'])); }
        if (isset($c['maxBreakMin'])) { $sets[] = 'max_break_min = ?'; $vals[] = max(1, min(180, (int)$c['maxBreakMin'])); }
        if (isset($c['chatRules']))  { $sets[] = 'chat_rules = ?';  $vals[] = sn_bool($c['chatRules']) ? 1 : 0; }
        if (isset($c['focusMode']))  { $sets[] = 'focus_mode = ?';  $vals[] = sn_bool($c['focusMode']) ? 1 : 0; }
    }
    if (!$sets) return sn_ok();
    $vals[] = (string)$g['id'];
    sn_q($db, 'UPDATE ' . sn_tbl('groups') . ' SET ' . implode(', ', $sets) . ' WHERE id = ?', $vals);
    return sn_ok(['group' => sn_group_doc($db, sn_group_row($db, $g['id']))]);
}

function sn_act_group_delete(PDO $db, string $uid, array $in): array
{
    $g = sn_group_row($db, $in['id'] ?? null); if (!$g) return sn_fail('group-not-found', 404);
    if ((string)$g['manager_id'] !== $uid) return sn_fail('فقط مدیر گروه می‌تواند گروه را حذف کند.', 403);
    sn_tx($db, function (PDO $db) use ($g) {
        $gid = (string)$g['id'];
        foreach (['messages', 'break_requests', 'join_requests', 'group_members'] as $t) sn_q($db, 'DELETE FROM ' . sn_tbl($t) . ' WHERE group_id = ?', [$gid]);
        sn_q($db, 'UPDATE ' . sn_tbl('sessions') . ' SET group_id = NULL WHERE group_id = ?', [$gid]);
        sn_q($db, 'UPDATE ' . sn_tbl('presence') . ' SET group_id = NULL WHERE group_id = ?', [$gid]);
        sn_q($db, 'DELETE FROM ' . sn_tbl('groups') . ' WHERE id = ?', [$gid]);
    });
    return sn_ok();
}

function sn_act_group_join(PDO $db, string $uid, array $in): array
{
    $g = sn_group_row($db, $in['groupId'] ?? null); if (!$g) return sn_fail('group-not-found', 404);
    if (sn_is_member($db, (string)$g['id'], $uid)) return sn_fail('قبلاً عضو این گروه هستی.');
    sn_upsert_row($db, sn_tbl('join_requests'), ['group_id' => (string)$g['id'], 'user_id' => $uid],
        ['id' => sn_uid('j'), 'status' => 'pending', 'note' => mb_substr((string)($in['note'] ?? ''), 0, 255), 'created_at' => sn_utc(), 'decided_at' => null, 'decided_by' => null]);
    return sn_ok();
}

function sn_act_group_decide(PDO $db, string $uid, array $in): array
{
    $g = sn_group_row($db, $in['groupId'] ?? null); if (!$g) return sn_fail('group-not-found', 404);
    if ((string)$g['manager_id'] !== $uid) return sn_fail('فقط مدیر گروه می‌تواند درخواست را تأیید کند.', 403);
    $target = sn_client_id($in['userId'] ?? null); if (!$target) return sn_fail('bad-user');
    $accept = sn_bool($in['accept'] ?? false);
    $name = (string)sn_val($db, 'SELECT name FROM ' . sn_tbl('users') . ' WHERE id = ?', [$target]);
    if ($name === '' || $name === null) return sn_fail('کاربر پیدا نشد.', 404);
    $gid = (string)$g['id'];
    sn_tx($db, function (PDO $db) use ($gid, $target, $accept, $uid, $name) {
        sn_upsert_row($db, sn_tbl('join_requests'), ['group_id' => $gid, 'user_id' => $target],
            ['id' => sn_uid('j'), 'status' => $accept ? 'approved' : 'rejected', 'note' => '', 'created_at' => sn_utc(), 'decided_at' => sn_utc(), 'decided_by' => $uid]);
        if ($accept && !sn_is_member($db, $gid, $target)) {
            sn_q($db, 'INSERT INTO ' . sn_tbl('group_members') . ' (group_id, user_id, joined_at) VALUES (?,?,?)', [$gid, $target, sn_utc()]);
            sn_system_msg($db, $gid, $name . ' به گروه پیوست.');
        }
    });
    return sn_ok(['group' => sn_group_doc($db, sn_group_row($db, $gid))]);
}

function sn_act_group_leave(PDO $db, string $uid, array $in): array
{
    $g = sn_group_row($db, $in['groupId'] ?? null); if (!$g) return sn_fail('group-not-found', 404);
    $gid = (string)$g['id'];
    if (!sn_is_member($db, $gid, $uid)) return sn_fail('عضو این گروه نیستی.');
    $name = (string)sn_val($db, 'SELECT name FROM ' . sn_tbl('users') . ' WHERE id = ?', [$uid]);
    sn_tx($db, function (PDO $db) use ($gid, $uid, $g, $name) {
        sn_q($db, 'DELETE FROM ' . sn_tbl('group_members') . ' WHERE group_id = ? AND user_id = ?', [$gid, $uid]);
        sn_q($db, 'DELETE FROM ' . sn_tbl('break_requests') . " WHERE group_id = ? AND user_id = ? AND ended_at IS NULL", [$gid, $uid]);
        $left = sn_member_ids($db, $gid);
        if (!$left) {
            foreach (['messages', 'break_requests', 'join_requests', 'group_members'] as $t) sn_q($db, 'DELETE FROM ' . sn_tbl($t) . ' WHERE group_id = ?', [$gid]);
            sn_q($db, 'UPDATE ' . sn_tbl('sessions') . ' SET group_id = NULL WHERE group_id = ?', [$gid]);
            sn_q($db, 'UPDATE ' . sn_tbl('presence') . ' SET group_id = NULL WHERE group_id = ?', [$gid]);
            sn_q($db, 'DELETE FROM ' . sn_tbl('groups') . ' WHERE id = ?', [$gid]);
            return;
        }
        sn_system_msg($db, $gid, $name . ' گروه را ترک کرد.');
        if ((string)$g['manager_id'] === $uid) sn_q($db, 'UPDATE ' . sn_tbl('groups') . ' SET manager_id = ? WHERE id = ?', [$left[0], $gid]);
    });
    return sn_ok();
}

function sn_act_chat_send(PDO $db, string $uid, array $in): array
{
    $g = sn_group_row($db, $in['groupId'] ?? null); if (!$g) return sn_fail('group-not-found', 404);
    if (!sn_is_member($db, (string)$g['id'], $uid)) return sn_fail('فقط اعضا می‌توانند در چت بنویسند.', 403);
    $text = trim((string)($in['text'] ?? ''));
    if ($text === '' || mb_strlen($text) > 1000) return sn_fail('متن پیام نامعتبر است.');
    if (!sn_rate($db, 'chat:' . $uid, 20, 10)) return sn_fail('کمی آهسته‌تر بنویس؛ پیام‌ها پشت سر هم زیاد است.', 429);   // اسپم/سیل چت
    $system = !empty($in['system']);
    $bad = sn_profanity_word($text);
    if ($bad !== null && !$system) return sn_fail('این پیام شامل فحش/توهین است و ارسال نمی‌شود. 🚫');
    // زمان پیام همیشه ساعت سرور است (نه ساعت کلاینت) تا ترتیب و poll بین اعضا با اختلاف ساعت خراب نشود
    $at = sn_utc_ms();
    $id = sn_client_id($in['id'] ?? null) ?? sn_uid('m');
    if (sn_val($db, 'SELECT 1 FROM ' . sn_tbl('messages') . ' WHERE id = ?', [$id])) $id = sn_uid('m');
    if ($system) sn_q($db, 'INSERT INTO ' . sn_tbl('messages') . ' (id, group_id, user_id, is_system, body, created_at) VALUES (?,?,NULL,1,?,?)', [$id, (string)$g['id'], $text, $at]);
    else sn_q($db, 'INSERT INTO ' . sn_tbl('messages') . ' (id, group_id, user_id, is_system, body, created_at) VALUES (?,?,?,0,?,?)', [$id, (string)$g['id'], $uid, $text, $at]);
    // سقف ۳۰۰ پیام در هر گروه (مثل کلاینت)
    $seq = (int)sn_val($db, 'SELECT seq FROM ' . sn_tbl('messages') . ' WHERE group_id = ? ORDER BY seq DESC LIMIT 1 OFFSET 299', [(string)$g['id']]);
    if ($seq) sn_q($db, 'DELETE FROM ' . sn_tbl('messages') . ' WHERE group_id = ? AND seq <= ?', [(string)$g['id'], $seq]);
    $msg = ['id' => $id, 'text' => $text, 'at' => sn_iso($at)];
    if ($system) $msg['system'] = true; else $msg['userId'] = $uid;
    return sn_ok(['message' => $msg]);
}

// ================================================================================== استراحت
function sn_act_break_request(PDO $db, string $uid, array $in): array
{
    $g = sn_group_row($db, $in['groupId'] ?? null); if (!$g) return sn_fail('group-not-found', 404);
    if (!sn_is_member($db, (string)$g['id'], $uid)) return sn_fail('عضو این گروه نیستی.', 403);
    $id = sn_client_id($in['id'] ?? null) ?? sn_uid('b');
    if (sn_val($db, 'SELECT 1 FROM ' . sn_tbl('break_requests') . ' WHERE id = ?', [$id])) $id = sn_uid('b');
    $min = sn_int($in, 'minutes', 1, 180, 10);
    sn_q($db, 'INSERT INTO ' . sn_tbl('break_requests') . ' (id, group_id, user_id, minutes, status, created_at) VALUES (?,?,?,?,?,?)', [$id, (string)$g['id'], $uid, $min, 'pending', sn_utc()]);
    return sn_ok(['break' => ['id' => $id, 'userId' => $uid, 'minutes' => $min, 'status' => 'pending', 'at' => (int)round(microtime(true) * 1000)]]);
}

function sn_act_break_decide(PDO $db, string $uid, array $in): array
{
    $g = sn_group_row($db, $in['groupId'] ?? null); if (!$g) return sn_fail('group-not-found', 404);
    if ((string)$g['manager_id'] !== $uid) return sn_fail('فقط مدیر گروه می‌تواند استراحت را تأیید کند.', 403);
    $id = sn_client_id($in['id'] ?? null); if (!$id) return sn_fail('bad-break');
    $accept = sn_bool($in['accept'] ?? false);
    $row = sn_one($db, 'SELECT * FROM ' . sn_tbl('break_requests') . ' WHERE id = ? AND group_id = ?', [$id, (string)$g['id']]);
    if (!$row) {
        // مدیر برای خودش مستقیم استراحت تأیید می‌کند (کلاینت ردیفی نساخته)
        if (!$accept) return sn_fail('break-not-found', 404);
        sn_q($db, 'INSERT INTO ' . sn_tbl('break_requests') . ' (id, group_id, user_id, minutes, status, created_at, decided_at, decided_by) VALUES (?,?,?,?,?,?,?,?)', [$id, (string)$g['id'], $uid, sn_int($in, 'minutes', 1, 180, 10), 'approved', sn_utc(), sn_utc(), $uid]);
        return sn_ok();
    }
    if ($row['status'] !== 'pending') return sn_fail('این درخواست قبلاً تصمیم گرفته شده.');
    sn_q($db, 'UPDATE ' . sn_tbl('break_requests') . ' SET status = ?, decided_at = ?, decided_by = ? WHERE id = ?', [$accept ? 'approved' : 'rejected', sn_utc(), $uid, $id]);
    return sn_ok();
}

function sn_act_break_end(PDO $db, string $uid, array $in): array
{
    $g = sn_group_row($db, $in['groupId'] ?? null); if (!$g) return sn_fail('group-not-found', 404);
    $id = sn_client_id($in['id'] ?? null); if (!$id) return sn_fail('bad-break');
    $row = sn_one($db, 'SELECT * FROM ' . sn_tbl('break_requests') . ' WHERE id = ? AND group_id = ?', [$id, (string)$g['id']]);
    if (!$row) return sn_fail('break-not-found', 404);
    if ((string)$row['user_id'] !== $uid && (string)$g['manager_id'] !== $uid) return sn_fail('اجازهٔ پایان‌دادن به این استراحت را نداری.', 403);
    sn_q($db, 'UPDATE ' . sn_tbl('break_requests') . ' SET ended_at = ? WHERE id = ?', [sn_utc(), $id]);
    return sn_ok();
}

// ================================================================================== برنامهٔ هفتگی
function sn_plan_doc(PDO $db, string $uid): ?array
{
    $h = sn_one($db, 'SELECT * FROM ' . sn_tbl('plans') . ' WHERE user_id = ?', [$uid]);
    if (!$h) return null;
    $meta = json_decode((string)($h['meta_json'] ?? ''), true);
    $meta = is_array($meta) ? $meta : [];
    $days = [];
    foreach (sn_all($db, 'SELECT * FROM ' . sn_tbl('plan_days') . ' WHERE user_id = ? ORDER BY sort_order, id', [$uid]) as $d) {
        $slots = array_map(function ($s) {
            return ['id' => (string)$s['id'], 'start' => (string)$s['start_time'], 'end' => (string)$s['end_time'], 'title' => (string)$s['title'], 'subject' => (string)$s['subject'],
                'kind' => (string)$s['kind'], 'minutes' => (int)$s['minutes'], 'done' => (bool)$s['is_done'], 'priority' => (int)$s['priority'], 'overflow' => (bool)$s['is_overflow']];
        }, sn_all($db, 'SELECT * FROM ' . sn_tbl('plan_slots') . ' WHERE day_id = ? ORDER BY sort_order', [$d['id']]));
        $days[] = ['date' => (string)$d['date_key'], 'label' => (string)$d['label'], 'rel' => (string)$d['rel_label'], 'slots' => $slots,
            'totalMin' => (int)$d['total_min'], 'capacity' => (int)$d['capacity_min'], 'overflow' => (bool)$d['is_overflow'], 'moved' => (bool)$d['is_moved']];
    }
    return array_merge($meta, ['strategy' => (string)$h['strategy'], 'days' => $days]);
}

function sn_save_plan(PDO $db, string $uid, $plan): bool
{
    if (!is_array($plan) || !isset($plan['days']) || !is_array($plan['days'])) return false;
    $daysIn = array_slice(array_values(array_filter($plan['days'], 'is_array')), 0, 60);
    $meta = $plan; unset($meta['days'], $meta['strategy']);
    $settings = is_array($plan['settings'] ?? null) ? $plan['settings'] : [];
    $now = sn_utc();
    sn_upsert_row($db, sn_tbl('plans'), ['user_id' => $uid], [
        'strategy' => mb_substr((string)($plan['strategy'] ?? 'auto'), 0, 20), 'session_len' => max(5, min(600, (int)($settings['sessionLen'] ?? 45))),
        'break_len' => max(1, min(120, (int)($settings['breakLen'] ?? 10))), 'days_count' => count($daysIn), 'meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE),
    ], 'updated_at', ['created_at' => $now]);
    sn_q($db, 'DELETE FROM ' . sn_tbl('plan_days') . ' WHERE user_id = ?', [$uid]);   // CASCADE اسلات‌ها را هم می‌برد
    foreach ($daysIn as $i => $d) {
        $date = sn_is_day($d['date'] ?? null) ? $d['date'] : null;
        if (!$date) continue;
        sn_q($db, 'INSERT INTO ' . sn_tbl('plan_days') . ' (user_id, date_key, sort_order, label, rel_label, total_min, capacity_min, is_overflow, is_moved) VALUES (?,?,?,?,?,?,?,?,?)', [
            $uid, $date, $i, mb_substr((string)($d['label'] ?? ''), 0, 60), mb_substr((string)($d['rel'] ?? ''), 0, 60),
            max(0, min(2000, (int)($d['totalMin'] ?? 0))), max(0, min(2000, (int)($d['capacity'] ?? 0))), empty($d['overflow']) ? 0 : 1, empty($d['moved']) ? 0 : 1,
        ]);
        $dayId = sn_val($db, 'SELECT id FROM ' . sn_tbl('plan_days') . ' WHERE user_id = ? AND date_key = ?', [$uid, $date]);
        if (!$dayId) continue;
        foreach (array_slice(array_values(array_filter((array)($d['slots'] ?? []), 'is_array')), 0, 200) as $j => $s) {
            $kind = (string)($s['kind'] ?? 'study');
            if (!in_array($kind, ['study', 'test', 'sample', 'review', 'break', 'task'], true)) $kind = 'study';
            $sid = sn_client_id($s['id'] ?? null) ?? sn_uid('s');
            if (sn_val($db, 'SELECT 1 FROM ' . sn_tbl('plan_slots') . ' WHERE id = ?', [$sid])) $sid = sn_uid('s');   // شناسهٔ تکراری (برنامهٔ قدیمی)
            sn_q($db, 'INSERT INTO ' . sn_tbl('plan_slots') . ' (id, day_id, sort_order, start_time, end_time, title, subject, kind, minutes, priority, is_done, is_overflow) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', [
                $sid, $dayId, $j, mb_substr((string)($s['start'] ?? '00:00'), 0, 5), mb_substr((string)($s['end'] ?? '00:00'), 0, 5),
                mb_substr((string)($s['title'] ?? ''), 0, 255), mb_substr((string)($s['subject'] ?? ''), 0, 80), $kind,
                max(0, min(2000, (int)($s['minutes'] ?? 0))), max(1, min(3, (int)($s['priority'] ?? 2))), empty($s['done']) ? 0 : 1, empty($s['overflow']) ? 0 : 1,
            ]);
        }
    }
    return true;
}

function sn_act_plan_save(PDO $db, string $uid, array $in): array
{
    if (!sn_save_plan($db, $uid, $in['plan'] ?? null)) return sn_fail('plan-invalid');
    return sn_ok(['plan' => sn_plan_doc($db, $uid)]);
}

function sn_act_plan_slot(PDO $db, string $uid, array $in): array
{
    $sid = sn_client_id($in['slotId'] ?? null); if (!$sid) return sn_fail('bad-slot');
    sn_q($db, 'UPDATE ' . sn_tbl('plan_slots') . ' SET is_done = ? WHERE id = ? AND day_id IN (SELECT id FROM ' . sn_tbl('plan_days') . ' WHERE user_id = ?)', [sn_bool($in['done'] ?? false) ? 1 : 0, $sid, $uid]);
    return sn_ok();
}

// ================================================================================== کارهای دستی
function sn_insert_task(PDO $db, string $uid, $t): ?string
{
    if (!is_array($t)) return null;
    $title = mb_substr(trim((string)($t['title'] ?? '')), 0, 255);
    if ($title === '') return null;
    $id = sn_client_id($t['id'] ?? null) ?? sn_uid('t');
    if (sn_val($db, 'SELECT 1 FROM ' . sn_tbl('tasks') . ' WHERE id = ?', [$id])) $id = sn_uid('t');
    sn_q($db, 'INSERT INTO ' . sn_tbl('tasks') . ' (id, user_id, title, subject, minutes, date_key, is_done, created_at) VALUES (?,?,?,?,?,?,?,?)', [
        $id, $uid, $title, mb_substr((string)($t['subject'] ?? 'عمومی'), 0, 80), max(1, min(2000, (int)($t['minutes'] ?? 30))),
        sn_is_day($t['date'] ?? null) ? $t['date'] : gmdate('Y-m-d'), empty($t['done']) ? 0 : 1, sn_dt_from_iso($t['at'] ?? null) ?? sn_utc(),
    ]);
    return $id;
}
function sn_act_task_add(PDO $db, string $uid, array $in): array
{
    $id = sn_insert_task($db, $uid, $in['task'] ?? null);
    return $id ? sn_ok(['id' => $id]) : sn_fail('عنوان کار را وارد کن.');
}
function sn_act_task_done(PDO $db, string $uid, array $in): array
{
    $id = sn_client_id($in['id'] ?? null); if (!$id) return sn_fail('bad-task');
    sn_q($db, 'UPDATE ' . sn_tbl('tasks') . ' SET is_done = ? WHERE id = ? AND user_id = ?', [sn_bool($in['done'] ?? false) ? 1 : 0, $id, $uid]);
    return sn_ok();
}
function sn_act_task_remove(PDO $db, string $uid, array $in): array
{
    $id = sn_client_id($in['id'] ?? null); if (!$id) return sn_fail('bad-task');
    sn_q($db, 'DELETE FROM ' . sn_tbl('tasks') . ' WHERE id = ? AND user_id = ?', [$id, $uid]);
    return sn_ok();
}
function sn_tasks_doc(PDO $db, string $uid): array
{
    $out = [];
    foreach (sn_all($db, 'SELECT * FROM ' . sn_tbl('tasks') . ' WHERE user_id = ? ORDER BY created_at, id', [$uid]) as $t) {
        $out[] = ['id' => (string)$t['id'], 'title' => (string)$t['title'], 'minutes' => (int)$t['minutes'], 'date' => (string)$t['date_key'], 'subject' => (string)$t['subject'], 'done' => (bool)$t['is_done'], 'at' => sn_iso($t['created_at'])];
    }
    return $out;
}

// ================================================================================== جلسه‌های مطالعه
function sn_insert_session(PDO $db, string $uid, $s): ?string
{
    if (!is_array($s)) return null;
    $start = (int)($s['start'] ?? 0); $end = (int)($s['end'] ?? 0);
    if ($start <= 0 || $end <= $start) return null;
    $minutes = max(1, min(2000, (int)round(($end - $start) / 60000)));
    $day = sn_is_day($s['day'] ?? null) ? $s['day'] : gmdate('Y-m-d', (int)floor($start / 1000));
    $id = sn_client_id($s['id'] ?? null) ?? sn_uid('s');
    if (sn_val($db, 'SELECT 1 FROM ' . sn_tbl('sessions') . ' WHERE id = ?', [$id])) return null;   // تکراری (مثلاً retry) → نادیده
    $gid = sn_client_id($s['groupId'] ?? null); if ($gid && !sn_group_row($db, $gid)) $gid = null;
    sn_tx($db, function (PDO $db) use ($id, $uid, $gid, $start, $end, $minutes, $day, $s) {
        sn_q($db, 'INSERT INTO ' . sn_tbl('sessions') . ' (id, user_id, group_id, task_id, started_at, ended_at, minutes, date_key) VALUES (?,?,?,?,?,?,?,?)', [
            $id, $uid, $gid, sn_client_id($s['taskId'] ?? null), sn_utc((int)floor($start / 1000)), sn_utc((int)floor($end / 1000)), $minutes, $day,
        ]);
        // UPDATE بعد از «آیا ردیف هست؟» — rowCount() روی SELECT در PDO تضمین‌شده نیست
        if (sn_val($db, 'SELECT 1 FROM ' . sn_tbl('daily_stats') . ' WHERE date_key = ? AND user_id = ?', [$day, $uid])) {
            sn_q($db, 'UPDATE ' . sn_tbl('daily_stats') . ' SET minutes = minutes + ?, updated_at = ? WHERE date_key = ? AND user_id = ?', [$minutes, sn_utc(), $day, $uid]);
        } else {
            try { sn_q($db, 'INSERT INTO ' . sn_tbl('daily_stats') . ' (date_key, user_id, minutes, updated_at) VALUES (?,?,?,?)', [$day, $uid, $minutes, sn_utc()]); }
            catch (PDOException $e) { if (!in_array((string)$e->getCode(), ['23000', '23505'], true)) throw $e; sn_q($db, 'UPDATE ' . sn_tbl('daily_stats') . ' SET minutes = minutes + ?, updated_at = ? WHERE date_key = ? AND user_id = ?', [$minutes, sn_utc(), $day, $uid]); }
        }
        // سقف ۵۰۰ جلسه برای هر کاربر (مثل کلاینت)
        $old = sn_val($db, 'SELECT started_at FROM ' . sn_tbl('sessions') . ' WHERE user_id = ? ORDER BY started_at DESC LIMIT 1 OFFSET 499', [$uid]);
        if ($old) sn_q($db, 'DELETE FROM ' . sn_tbl('sessions') . ' WHERE user_id = ? AND started_at < ?', [$uid, $old]);
    });
    return $id;
}
function sn_act_session_add(PDO $db, string $uid, array $in): array
{
    $id = sn_insert_session($db, $uid, $in['session'] ?? null);
    return $id ? sn_ok(['id' => $id]) : sn_fail('session-invalid');
}
function sn_sessions_doc(PDO $db, string $uid, int $limit = 500): array
{
    $rows = sn_all($db, 'SELECT * FROM ' . sn_tbl('sessions') . ' WHERE user_id = ? ORDER BY started_at DESC LIMIT ' . max(1, min(2000, $limit)), [$uid]);
    $out = [];
    foreach (array_reverse($rows) as $s) $out[] = ['id' => (string)$s['id'], 'start' => sn_ms($s['started_at']), 'end' => sn_ms($s['ended_at']), 'minutes' => (int)$s['minutes'], 'groupId' => $s['group_id'], 'taskId' => $s['task_id'], 'day' => (string)$s['date_key']];
    return $out;
}

/** {day: {userId: minutes}} برای بازهٔ [from, to] */
function sn_daily_range(PDO $db, string $from, string $to): array
{
    $out = [];
    foreach (sn_all($db, 'SELECT date_key, user_id, minutes FROM ' . sn_tbl('daily_stats') . ' WHERE date_key BETWEEN ? AND ? ORDER BY date_key', [$from, $to]) as $r) {
        $out[(string)$r['date_key']][(string)$r['user_id']] = (int)$r['minutes'];
    }
    return $out;
}

// ================================================================================== حضور سر میز
function sn_act_presence_set(PDO $db, string $uid, array $in): array
{
    $since = isset($in['studyingSince']) && is_numeric($in['studyingSince']) ? (int)$in['studyingSince'] : null;
    $gid = sn_client_id($in['groupId'] ?? null); if ($gid && !sn_group_row($db, $gid)) $gid = null;
    sn_upsert_row($db, sn_tbl('presence'), ['user_id' => $uid], ['studying_since' => $since, 'group_id' => $gid, 'on_break' => sn_bool($in['onBreak'] ?? false) ? 1 : 0], 'updated_at');
    return sn_ok();
}
/** نقشهٔ userId → presence (با TTL ۹۰ ثانیه، مثل کلاینت) */
function sn_presence_map(PDO $db, array $userIds): array
{
    $userIds = array_values(array_unique(array_filter(array_map('strval', $userIds))));
    $out = [];
    if (!$userIds) return $out;
    foreach (array_chunk($userIds, 200) as $chunk) {
        $ph = implode(',', array_fill(0, count($chunk), '?'));
        foreach (sn_all($db, 'SELECT * FROM ' . sn_tbl('presence') . ' WHERE user_id IN (' . $ph . ')', $chunk) as $p) {
            $at = sn_ms($p['updated_at']);
            if ($at !== null && (round(microtime(true) * 1000) - $at) > 90000) continue;
            $out[(string)$p['user_id']] = ['studyingSince' => $p['studying_since'] !== null ? (int)$p['studying_since'] : null, 'groupId' => $p['group_id'], 'onBreak' => (bool)$p['on_break'], 'at' => $at];
        }
    }
    return $out;
}

// ================================================================================== دستیار / جشن
function sn_insert_learned(PDO $db, string $uid, $k): ?string
{
    if (!is_array($k)) return null;
    $q = mb_substr(trim((string)($k['q'] ?? '')), 0, 2000); $a = mb_substr(trim((string)($k['a'] ?? '')), 0, 8000);
    if ($q === '' || $a === '') return null;
    $id = sn_client_id($k['id'] ?? null) ?? sn_uid('k');
    if (sn_val($db, 'SELECT 1 FROM ' . sn_tbl('learned') . ' WHERE id = ?', [$id])) $id = sn_uid('k');
    sn_q($db, 'INSERT INTO ' . sn_tbl('learned') . ' (id, user_id, question, answer, created_at) VALUES (?,?,?,?,?)', [$id, $uid, $q, $a, sn_dt_from_iso($k['at'] ?? null) ?? sn_utc()]);
    return $id;
}
function sn_act_learn(PDO $db, string $uid, array $in): array { $id = sn_insert_learned($db, $uid, $in['entry'] ?? null); return $id ? sn_ok(['id' => $id]) : sn_fail('bad-entry'); }
function sn_learned_doc(PDO $db, string $uid): array
{
    return array_map(function ($k) { return ['id' => (string)$k['id'], 'q' => (string)$k['question'], 'a' => (string)$k['answer'], 'at' => sn_iso($k['created_at'])]; },
        sn_all($db, 'SELECT * FROM ' . sn_tbl('learned') . ' WHERE user_id = ? ORDER BY created_at, id', [$uid]));
}
function sn_act_celebration(PDO $db, array $in): array
{
    $day = sn_is_day($in['day'] ?? null) ? $in['day'] : gmdate('Y-m-d');
    $list = array_values(array_filter((array)($in['list'] ?? []), 'is_array'));
    $list = array_slice(array_map(function ($r) { return ['userId' => (string)($r['userId'] ?? ''), 'minutes' => (int)($r['minutes'] ?? 0)]; }, $list), 0, 100);
    if (!sn_val($db, 'SELECT 1 FROM ' . sn_tbl('celebrations') . ' WHERE date_key = ?', [$day])) {
        try { sn_q($db, 'INSERT INTO ' . sn_tbl('celebrations') . ' (date_key, payload_json, created_at) VALUES (?,?,?)', [$day, json_encode($list, JSON_UNESCAPED_UNICODE), sn_utc()]); }
        catch (PDOException $e) { if (!in_array((string)$e->getCode(), ['23000', '23505'], true)) throw $e; }   // هم‌زمان توسط کلاینت دیگری ثبت شده
    }
    return sn_ok();
}
function sn_celebrations_doc(PDO $db, array $days): array
{
    $out = [];
    foreach (sn_all($db, 'SELECT * FROM ' . sn_tbl('celebrations') . ' WHERE date_key IN (' . implode(',', array_fill(0, count($days), '?')) . ') ORDER BY date_key', $days) as $c) {
        $list = json_decode((string)$c['payload_json'], true);
        $out[(string)$c['date_key']] = is_array($list) ? $list : [];
    }
    return $out;
}

// ================================================================================== وضعیت کامل (bootstrap) و poll
function sn_state_for(PDO $db, array $user, string $today): array
{
    $uid = (string)$user['id'];
    $allUsers = array_map(function ($r) { return (string)$r['id']; }, sn_all($db, 'SELECT id FROM ' . sn_tbl('users') . ' ORDER BY created_at, id'));
    $myGroups = array_map(function ($r) { return (string)$r['group_id']; }, sn_all($db, 'SELECT group_id FROM ' . sn_tbl('group_members') . ' WHERE user_id = ?', [$uid]));
    $groups = sn_groups_docs($db, sn_all($db, 'SELECT * FROM ' . sn_tbl('groups') . ' ORDER BY created_at, id'), $myGroups, null, 300);
    $from = gmdate('Y-m-d', (int)floor((sn_ts($today . ' 00:00:00') ?: time()) - 6 * 86400));
    $plan = sn_plan_doc($db, $uid);
    $state = [
        'v' => 2, 'createdAt' => sn_iso($user['created_at']), 'session' => ['userId' => $uid, 'at' => sn_iso(sn_utc())],
        'users' => sn_users_map($db, $allUsers, $uid), 'groups' => $groups,
        'plans' => $plan ? [$uid => $plan] : [], 'customTasks' => [$uid => sn_tasks_doc($db, $uid)], 'sessions' => [$uid => sn_sessions_doc($db, $uid)],
        'daily' => sn_daily_range($db, $from, $today), 'learned' => [$uid => sn_learned_doc($db, $uid)],
        'celebrations' => sn_celebrations_doc($db, [$today, gmdate('Y-m-d', (int)floor((sn_ts($today . ' 00:00:00') ?: time()) - 86400))]),
        'lastCelebrated' => null, 'lastDaySeen' => $today, 'sampleCleared' => true, 'remote' => true,
    ];
    $days = array_keys($state['celebrations']); if ($days) $state['lastCelebrated'] = max($days);
    return $state;
}

function sn_act_poll(PDO $db, array $user, array $in, string $today): array
{
    $uid = (string)$user['id'];
    $since = sn_dt_from_iso($in['since'] ?? null);
    if ((string)($user['last_day_seen'] ?? '') < $today) sn_q($db, 'UPDATE ' . sn_tbl('users') . ' SET last_day_seen = ? WHERE id = ? AND (last_day_seen IS NULL OR last_day_seen < ?)', [$today, $uid, $today]);   // فقط با تغییر روز (نه هر poll)

    $myGroups = array_map(function ($r) { return (string)$r['group_id']; }, sn_all($db, 'SELECT group_id FROM ' . sn_tbl('group_members') . ' WHERE user_id = ?', [$uid]));
    $groups = []; $userIds = [$uid];
    foreach (sn_groups_docs($db, sn_all($db, 'SELECT * FROM ' . sn_tbl('groups') . ' ORDER BY created_at, id'), $myGroups, $since, 300) as $gid => $doc) {
        $mine = in_array($gid, $myGroups, true);
        if (!$mine) unset($doc['chat']);
        $groups[$gid] = $doc;
        if ($mine) $userIds = array_merge($userIds, $doc['memberIds'], array_column($doc['pending'], 'userId'), array_column($doc['breaks'], 'userId'));
    }
    $daily = sn_daily_range($db, $today, $today);
    foreach ($daily as $byUser) $userIds = array_merge($userIds, array_keys($byUser));
    $yesterday = gmdate('Y-m-d', (int)floor((sn_ts($today . ' 00:00:00') ?: time()) - 86400));
    $celeb = sn_celebrations_doc($db, [$today, $yesterday]);
    $days = array_keys($celeb);
    return sn_ok([
        't' => sn_iso(sn_utc_ms()), 'users' => sn_users_map($db, $userIds, $uid), 'groups' => $groups, 'presence' => sn_presence_map($db, $userIds),
        'daily' => $daily, 'celebrations' => $celeb, 'lastCelebrated' => $days ? max($days) : null, 'myGroups' => $myGroups,
    ]);
}
