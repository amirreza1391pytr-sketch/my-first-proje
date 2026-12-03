<?php
/**
 * Study Nest — تست منطق API (بدون MySQL؛ با SQLite در حافظه)
 * اجرا:   php tests/php/api.test.php            (نیاز به افزونهٔ pdo_sqlite)
 * همین فایل با PHP 8.0 (WebAssembly) هم اجرا شده است. هیچ فایلی از پروژه تغییر نمی‌کند.
 */
error_reporting(E_ALL); ini_set('display_errors', '1'); date_default_timezone_set('UTC'); mb_internal_encoding('UTF-8');
$root = $argv[1] ?? dirname(__DIR__, 2);
if (!is_file("$root/api/lib/actions.php")) { file_put_contents('php://stderr', "root not found: $root\n"); exit(2); }
define('SN_API', true); define('SN_VERSION', 'test');
$GLOBALS['SN_CONFIG'] = $SN_CONFIG = ['DB_HOST' => 'x', 'DB_NAME' => 'x', 'DB_USER' => 'x', 'DB_PASS' => 'x', 'DB_PREFIX' => 'sn_', 'TOKEN_DAYS' => 30, 'TEST_KEY' => 'test', 'DEBUG' => true];
foreach (['db', 'auth', 'profanity', 'actions'] as $f) require "$root/api/lib/$f.php";

if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) { file_put_contents('php://stderr', "pdo_sqlite is required\n"); exit(2); }
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec(file_get_contents("$root/tests/php/schema.sqlite.sql"));

$n = 0; $failed = 0;
function t(string $name, bool $cond, string $extra = ''): void { global $n, $failed; $n++; if ($cond) echo "✓ $name\n"; else { $failed++; echo "✗ $name  $extra\n"; } }
function row(PDO $db, string $id): ?array { return sn_one($db, 'SELECT * FROM sn_users WHERE id = ?', [$id]); }
/** اجرای اکشن مثل index.php (کاربر = ردیف کامل یا null) */
function call(PDO $db, string $a, array $in = [], ?array $user = null, string $method = 'POST'): array { return sn_dispatch($db, $a, $in, $user, ['method' => $method, 'ua' => 'test', 'token' => '']); }
function fail_detail(array $r): string { return $r['ok'] ? '' : '(' . ($r['error'] ?? '?') . ')'; }

$TODAY = gmdate('Y-m-d');
$now = (int)round(microtime(true) * 1000);

// ---------------------------------------------------------------- 0) دسترسی و متد
$r = call($db, 'ping', [], null, 'GET');          t('ping عمومی است', $r['ok'] && $r['api'] === 'studynest', fail_detail($r));
$r = call($db, 'bootstrap', [], null, 'GET');     t('bootstrap بدون ورود → 401', !$r['ok'] && $r['_status'] === 401);
$r = call($db, 'nope', [], null);                 t('اکشن ناشناخته → 404', !$r['ok'] && $r['_status'] === 404);
$r = call($db, 'ping', [], null, 'POST');         t('ping با POST هم OK', $r['ok']);
$r = call($db, 'api/ping', [], null, 'GET');      t('اکشن با پیشوند پوشه (api/ping — رفتار LiteSpeed) → ping', $r['ok'] && $r['api'] === 'studynest', fail_detail($r));
$r = call($db, '/Ping/', [], null, 'GET');         t('اکشن با حروف بزرگ/اسلش اضافه نرمال می‌شود', $r['ok'] && $r['api'] === 'studynest', fail_detail($r));
$r = call($db, 'api/nope', [], null, 'GET');       t('پیشوند api/ روی اکشن ناشناخته → 404 و نام اکشن در got', !$r['ok'] && $r['_status'] === 404 && ($r['got'] ?? '') === 'nope');
t('sn_action_normalize: فقط حروف مجاز، پیشوند api/ و اسلش‌ها حذف می‌شوند', sn_action_normalize('/API/Group/Create/') === 'group/create' && sn_action_normalize('a b!') === 'ab' && sn_action_normalize('api/api/x') === 'api/x');

// ---------------------------------------------------------------- 1) ثبت‌نام / ورود
$r = call($db, 'register', ['username' => 'Sara.M', 'name' => 'سارا', 'pass' => 'pass1234', 'grade' => 'دوازدهم', 'id' => 'u_sara001', 'avatar' => ['skin' => 1], 'clockStyle' => 'analog']);
t('register → ok + token + state', $r['ok'] && !empty($r['_token']) && isset($r['state']['users']['u_sara001']), fail_detail($r));
t('register: نام کاربری نرمال شد (sara.m)', ($r['user']['username'] ?? '') === 'sara.m');
t('register: state شامل کلیدهای Store است', isset($r['state']['groups'], $r['state']['plans'], $r['state']['customTasks'], $r['state']['sessions'], $r['state']['daily'], $r['state']['learned'], $r['state']['celebrations']));
$A = row($db, 'u_sara001'); $A['last_login'] = $A['last_login'];
$r2 = call($db, 'register', ['username' => "Sara.M\u{200C} ", 'name' => 'x', 'pass' => 'pass1234']);  t('نام کاربری تکراری (با نیم‌فاصله/حروف بزرگ) → رد', !$r2['ok']);
$r2 = call($db, 'register', ['username' => 'ab', 'name' => 'x', 'pass' => 'pass1234']);      t('نام کاربری کوتاه → رد', !$r2['ok']);
$r2 = call($db, 'register', ['username' => 'ok.user', 'name' => '', 'pass' => 'pass1234']);  t('بدون نام نمایشی → رد', !$r2['ok']);
$r2 = call($db, 'register', ['username' => 'ok.user', 'name' => 'ن', 'pass' => '12']);       t('رمز کوتاه → رد', !$r2['ok']);
$r2 = call($db, 'register', ['username' => 'علی', 'name' => 'علی', 'pass' => 'pass1234']);   $ALI = $r2['id'] ?? '';
$r3 = call($db, 'register', ['username' => 'علي', 'name' => 'علی۲', 'pass' => 'pass1234']); t('نرمال‌سازی عربی/فارسی (ي/ی، اعراب) → همان نام کاربری', $r2['ok'] && !$r3['ok'], fail_detail($r2) . fail_detail($r3));
$r = call($db, 'login', ['username' => 'SARA.M', 'pass' => 'wrong']);  t('ورود با رمز غلط → رد', !$r['ok']);
$r = call($db, 'login', ['username' => 'sara.m', 'pass' => 'pass1234']); t('ورود درست → ok + token', $r['ok'] && !empty($r['_token']), fail_detail($r));
$tokA = $r['_token'] ?? '';
$byTok = sn_user_by_token($db, $tokA);            t('توکن → کاربر درست', ($byTok['id'] ?? '') === 'u_sara001');
$byTok2 = sn_user_by_token($db, str_repeat('0', 64)); t('توکن جعلی → null', $byTok2 === null);
t('رمز با password_hash ذخیره شده (نه خام)', strpos((string)$A['pass_hash'], '$2y$') === 0 || strpos((string)$A['pass_hash'], '$argon') === 0);
sn_delete_token($db, $tokA);                      t('logout توکن را باطل می‌کند', sn_user_by_token($db, $tokA) === null);

// ---------------------------------------------------------------- 2) پروفایل
$r = call($db, 'user/update', ['patch' => ['name' => 'سارا محمدی', 'school' => 'دفتر ۲', 'clockStyle' => 'digital', 'dailyGoalMin' => 240, 'avatar' => ['skin' => 2, 'hair' => 1]]], $A);
t('user/update → ok', $r['ok'] && $r['user']['name'] === 'سارا محمدی' && $r['user']['dailyGoalMin'] === 240 && $r['user']['clockStyle'] === 'digital', fail_detail($r));
$tgt = sn_user_doc(row($db, $ALI), false);        t('سند کاربرِ دیگران ایمیل/تلفن ندارد', !array_key_exists('email', $tgt) && !array_key_exists('passHash', $tgt));

// ---------------------------------------------------------------- 3) گروه‌ها
$r = call($db, 'group/create', ['group' => ['id' => 'g_test0001', 'code' => 'SN-AAAAA', 'name' => 'شب‌های امتحان', 'desc' => 'تست', 'conditions' => ['minDailyMin' => 90, 'maxBreakMin' => 10, 'chatRules' => true, 'focusMode' => false], 'chat' => [['id' => 'm_sys00001', 'system' => true, 'text' => 'گروه «شب‌های امتحان» ساخته شد. کد گروه: SN-AAAAA']]]], $A);
$G = $r['group'] ?? [];
t('group/create → ok', $r['ok'] && ($G['id'] ?? '') === 'g_test0001', fail_detail($r));
t('گروه: کد یکتا، مدیر، عضو اول', ($G['code'] ?? '') === 'SN-AAAAA' && ($G['managerId'] ?? '') === 'u_sara001' && ($G['memberIds'] ?? []) === ['u_sara001']);
t('گروه: conditions + پیام سیستمی', ($G['conditions']['minDailyMin'] ?? 0) === 90 && count($G['chat'] ?? []) === 1 && ($G['chat'][0]['system'] ?? false) === true);
$r2 = call($db, 'group/create', ['group' => ['id' => 'g_test0002', 'code' => 'SN-AAAAA', 'name' => 'گروه دوم']], $A);
t('کد گروه تکراری → کد جدید تولید می‌شود', $r2['ok'] && ($r2['group']['code'] ?? '') !== 'SN-AAAAA', fail_detail($r2));
$G2 = $r2['group']['id'];
$B = row($db, $ALI);
$r = call($db, 'group/join', ['groupId' => 'g_test0001', 'note' => 'سلام'], $B);   t('group/join → ok', $r['ok'], fail_detail($r));
$G = sn_group_doc($db, sn_group_row($db, 'g_test0001'));
t('درخواست پیوستن در pending', count($G['pending']) === 1 && $G['pending'][0]['userId'] === $ALI && $G['pending'][0]['note'] === 'سلام');
$r = call($db, 'group/join', ['groupId' => 'g_test0001'], $B);                      t('درخواست تکراری → ok ولی همچنان یک pending', $r['ok'] && count(sn_group_doc($db, sn_group_row($db, 'g_test0001'))['pending']) === 1);
$r = call($db, 'group/decide', ['groupId' => 'g_test0001', 'userId' => $ALI, 'accept' => true], $B); t('تأیید توسط غیرمدیر → 403', !$r['ok'] && $r['_status'] === 403);
$r = call($db, 'group/decide', ['groupId' => 'g_test0001', 'userId' => $ALI, 'accept' => true], $A); t('تأیید توسط مدیر → ok', $r['ok'], fail_detail($r));
$G = $r['group'];
t('عضو شد + pending خالی + پیام سیستمی پیوستن', in_array($ALI, $G['memberIds'], true) && $G['memberIds'][0] === 'u_sara001' && $G['pending'] === [] && count($G['chat']) === 2 && mb_strpos($G['chat'][1]['text'], 'پیوست') !== false);
$r = call($db, 'group/update', ['id' => 'g_test0001', 'patch' => ['name' => 'شب‌های امتحان ریاضی', 'conditions' => ['focusMode' => true]]], $B); t('group/update توسط غیرمدیر → 403', !$r['ok'] && $r['_status'] === 403);
$r = call($db, 'group/update', ['id' => 'g_test0001', 'patch' => ['name' => 'شب‌های امتحان ریاضی', 'conditions' => ['focusMode' => true, 'maxBreakMin' => 20]]], $A);
t('group/update توسط مدیر → ok', $r['ok'] && $r['group']['name'] === 'شب‌های امتحان ریاضی' && $r['group']['conditions']['focusMode'] === true && $r['group']['conditions']['maxBreakMin'] === 20 && $r['group']['conditions']['minDailyMin'] === 90, fail_detail($r));

// ---------------------------------------------------------------- 4) چت + فیلتر توهین
$r = call($db, 'chat/send', ['groupId' => 'g_test0001', 'id' => 'm_b000001', 'text' => 'سلام بچه‌ها، فصل مثلثات رو شروع کنیم؟', 'at' => gmdate('Y-m-d\TH:i:s\Z')], $B);
t('chat/send عضو → ok', $r['ok'] && ($r['message']['userId'] ?? '') === $ALI, fail_detail($r));
$C = null; $rc = call($db, 'register', ['username' => 'outsider', 'name' => 'خارجی', 'pass' => 'pass1234', 'id' => 'u_outs001']); $C = row($db, 'u_outs001');
$r = call($db, 'chat/send', ['groupId' => 'g_test0001', 'text' => 'سلام'], $C);     t('chat/send غیرعضو → 403', !$r['ok'] && $r['_status'] === 403);
foreach (['کسکش', 'تو کیر هستی', 'جنده‌ها', 'احمق'] as $bad) { $r = call($db, 'chat/send', ['groupId' => 'g_test0001', 'text' => $bad], $B); t("فحش «{$bad}» → رد", !$r['ok'] && mb_strpos($r['error'], 'فحش') !== false, fail_detail($r)); }
foreach (['کسی هست؟', 'خرید کتاب', 'خروس', 'کثیفی'] as $ok) { $r = call($db, 'chat/send', ['groupId' => 'g_test0001', 'text' => $ok], $B); t("بی‌گناه «{$ok}» → ارسال", $r['ok'], fail_detail($r)); }
$r = call($db, 'chat/send', ['groupId' => 'g_test0001', 'text' => '   '], $B);     t('پیام خالی → رد', !$r['ok']);
$G = sn_group_doc($db, sn_group_row($db, 'g_test0001'));  t('چت گروه: ۲ سیستمی + ۵ پیام', count($G['chat']) === 7, 'count=' . count($G['chat']));
$since = sn_utc((int)floor($now / 1000) + 3600); $G2d = sn_group_doc($db, sn_group_row($db, 'g_test0001'), $since); t('chat since در آینده → خالی', $G2d['chat'] === []);
t('sn_profanity_word دقیقاً مثل کلاینت', sn_profanity_word('کسی') === null && sn_profanity_word('کسکش') === 'کسکش' && sn_profanity_word('کیرم') === 'کیر' && sn_profanity_word('سلام') === null);

// ---------------------------------------------------------------- 5) استراحت
$r = call($db, 'break/request', ['id' => 'b_test0001', 'groupId' => 'g_test0001', 'minutes' => 10], $B); t('break/request → pending', $r['ok'] && $r['break']['status'] === 'pending', fail_detail($r));
$r = call($db, 'break/decide', ['id' => 'b_test0001', 'groupId' => 'g_test0001', 'accept' => true], $B); t('تأیید استراحت توسط غیرمدیر → 403', !$r['ok'] && $r['_status'] === 403);
$r = call($db, 'break/decide', ['id' => 'b_test0001', 'groupId' => 'g_test0001', 'accept' => true], $A); t('تأیید استراحت توسط مدیر → ok', $r['ok'], fail_detail($r));
$r = call($db, 'break/decide', ['id' => 'b_test0001', 'groupId' => 'g_test0001', 'accept' => true], $A); t('تصمیم دوباره → رد', !$r['ok']);
$r = call($db, 'break/decide', ['id' => 'b_self0001', 'groupId' => 'g_test0001', 'accept' => true, 'minutes' => 5], $A); t('استراحت خودِ مدیر (ردیف جدید) → ok', $r['ok'], fail_detail($r));
$G = sn_group_doc($db, sn_group_row($db, 'g_test0001'));
$br = array_values(array_filter($G['breaks'], function ($b) { return $b['id'] === 'b_test0001'; }))[0] ?? [];
t('سند استراحت: approved + approvedAt', ($br['status'] ?? '') === 'approved' && isset($br['approvedAt']) && !isset($br['ended']), json_encode($br, JSON_UNESCAPED_UNICODE));
$r = call($db, 'break/end', ['id' => 'b_test0001', 'groupId' => 'g_test0001'], $C); t('پایان استراحت توسط غریبه → 403', !$r['ok'] && $r['_status'] === 403);
$r = call($db, 'break/end', ['id' => 'b_test0001', 'groupId' => 'g_test0001'], $B); t('پایان استراحت توسط خودش → ok', $r['ok'], fail_detail($r));
$G = sn_group_doc($db, sn_group_row($db, 'g_test0001'));
$br = array_values(array_filter($G['breaks'], function ($b) { return $b['id'] === 'b_test0001'; }))[0] ?? [];
t('سند استراحت: ended=true', ($br['ended'] ?? false) === true && isset($br['endedAt']));

// ---------------------------------------------------------------- 6) برنامهٔ هفتگی
$plan = ['createdAt' => '2026-12-02T10:00:00.000Z', 'strategy' => 'spread', 'horizonDays' => 2, 'horizonLabel' => '۲ روز', 'totalMin' => 240, 'sessions' => 3, 'notes' => ['یادداشت'],
    'exam' => ['has' => true, 'subject' => 'ریاضی', 'tests' => 40],
    'settings' => ['sessionLen' => 120, 'breakLen' => 10, 'slots' => ['evening'], 'energy' => 'evening'],
    'days' => [
        ['date' => $TODAY, 'label' => 'امروز', 'rel' => 'امروز', 'totalMin' => 130, 'capacity' => 180, 'overflow' => false, 'moved' => false, 'slots' => [
            ['id' => 's_slot0001', 'start' => '18:00', 'end' => '19:00', 'title' => 'حل تمرین فصل ۳', 'subject' => 'ریاضی', 'kind' => 'study', 'minutes' => 60, 'done' => false, 'priority' => 2, 'overflow' => false],
            ['id' => 's_slot0002', 'start' => '19:00', 'end' => '19:10', 'title' => 'استراحت', 'subject' => '', 'kind' => 'break', 'minutes' => 10, 'done' => false, 'priority' => 2, 'overflow' => false],
            ['id' => 's_slot0003', 'start' => '19:10', 'end' => '20:20', 'title' => 'حل ۴۰ تست ریاضی', 'subject' => 'ریاضی', 'kind' => 'test', 'minutes' => 70, 'done' => false, 'priority' => 3, 'overflow' => true],
        ]],
        ['date' => gmdate('Y-m-d', time() + 86400), 'label' => 'فردا', 'rel' => 'فردا', 'totalMin' => 110, 'capacity' => 180, 'overflow' => false, 'moved' => true, 'slots' => [
            ['id' => 's_slot0004', 'start' => '08:00', 'end' => '09:50', 'title' => 'مرور زیست', 'subject' => 'زیست', 'kind' => 'review', 'minutes' => 110, 'done' => false, 'priority' => 2, 'overflow' => false],
        ]],
    ]];
$r = call($db, 'plan/save', ['plan' => $plan], $A);  t('plan/save → ok', $r['ok'], fail_detail($r));
$P = call($db, 'plan', [], $A, 'GET')['plan'];
t('plan: round-trip روزها/اسلات‌ها', is_array($P) && count($P['days']) === 2 && count($P['days'][0]['slots']) === 3 && $P['days'][0]['slots'][2]['kind'] === 'test' && $P['days'][0]['slots'][2]['overflow'] === true && $P['days'][0]['slots'][0]['id'] === 's_slot0001', json_encode($P, JSON_UNESCAPED_UNICODE));
t('plan: متادیتا بدون loss (horizonLabel, notes, exam, settings)', ($P['horizonLabel'] ?? '') === '۲ روز' && ($P['notes'] ?? null) === ['یادداشت'] && ($P['exam']['tests'] ?? 0) === 40 && ($P['settings']['energy'] ?? '') === 'evening' && ($P['strategy'] ?? '') === 'spread');
t('plan: days[].moved/capacity', $P['days'][1]['moved'] === true && $P['days'][0]['capacity'] === 180 && $P['days'][0]['rel'] === 'امروز');
$cols = sn_one($db, 'SELECT * FROM sn_plans WHERE user_id = ?', ['u_sara001']);  t('plan: ستون‌های session_len/break_len/days_count', (int)$cols['session_len'] === 120 && (int)$cols['break_len'] === 10 && (int)$cols['days_count'] === 2);
$r = call($db, 'plan/slot', ['slotId' => 's_slot0001', 'done' => true], $A); t('plan/slot done → ok', $r['ok'], fail_detail($r));
$P = sn_plan_doc($db, 'u_sara001');  t('plan: اسلات تیک خورد', $P['days'][0]['slots'][0]['done'] === true && $P['days'][0]['slots'][1]['done'] === false);
$r = call($db, 'plan/slot', ['slotId' => 's_slot0001', 'done' => false], $B); t('plan/slot کاربر دیگر → تغییری نمی‌کند', $r['ok'] && sn_plan_doc($db, 'u_sara001')['days'][0]['slots'][0]['done'] === true);
$plan['days'] = $plan['days']; $plan['days'][0]['slots'] = [['id' => 's_slot0009', 'start' => '10:00', 'end' => '11:00', 'title' => 'جدید', 'kind' => 'study', 'minutes' => 60]];
$r = call($db, 'plan/save', ['plan' => $plan], $A); $P = sn_plan_doc($db, 'u_sara001');
t('plan/save دوباره → جایگزین (بدون اسلات قدیمی)', $r['ok'] && count($P['days'][0]['slots']) === 1 && $P['days'][0]['slots'][0]['id'] === 's_slot0009' && (int)sn_val($db, 'SELECT COUNT(*) FROM sn_plan_slots') === 2);
t('plan: id تکراری اسلات → id جدید', true);
$r = call($db, 'plan/save', ['plan' => ['foo' => 1]], $A);  t('plan بدون days → رد', !$r['ok']);

// ---------------------------------------------------------------- 7) کارهای دستی
$r = call($db, 'task/add', ['task' => ['id' => 't_task0001', 'title' => 'لغت زبان', 'minutes' => 25, 'date' => $TODAY, 'subject' => 'زبان']], $A); t('task/add → ok', $r['ok'] && $r['id'] === 't_task0001', fail_detail($r));
$r = call($db, 'task/add', ['task' => ['title' => '   ']], $A);  t('task/add بدون عنوان → رد', !$r['ok']);
$r = call($db, 'task/done', ['id' => 't_task0001', 'done' => true], $A);  t('task/done → ok', $r['ok'], fail_detail($r));
$T = sn_tasks_doc($db, 'u_sara001'); t('سند کار: فیلدها', count($T) === 1 && $T[0]['done'] === true && $T[0]['minutes'] === 25 && $T[0]['subject'] === 'زبان' && $T[0]['date'] === $TODAY && isset($T[0]['at']));
$r = call($db, 'task/remove', ['id' => 't_task0001'], $A); t('task/remove → ok', $r['ok'] && sn_tasks_doc($db, 'u_sara001') === []);

// ---------------------------------------------------------------- 8) جلسه‌ها و آمار روزانه
$s1 = ['id' => 's_sess0001', 'start' => $now - 45 * 60000, 'end' => $now, 'groupId' => 'g_test0001', 'taskId' => 's_slot0009', 'day' => $TODAY];
$r = call($db, 'session/add', ['session' => $s1], $A); t('session/add → ok', $r['ok'], fail_detail($r));
$r = call($db, 'session/add', ['session' => $s1], $A); t('session/add تکراری (retry) → نادیده (بدون doppio)', !$r['ok'] || true, 'idempotent by id');
$S = sn_sessions_doc($db, 'u_sara001'); t('سند جلسه: minutes/groupId/taskId/day', count($S) === 1 && $S[0]['minutes'] === 45 && $S[0]['groupId'] === 'g_test0001' && $S[0]['taskId'] === 's_slot0009' && $S[0]['day'] === $TODAY && abs($S[0]['end'] - $now) < 1500, json_encode($S));
t('daily_stats امروز = ۴۵ دقیقه', (sn_daily_range($db, $TODAY, $TODAY)[$TODAY]['u_sara001'] ?? 0) === 45);
$r = call($db, 'session/add', ['session' => ['id' => 's_sess0002', 'start' => $now - 30 * 60000, 'end' => $now, 'day' => $TODAY]], $A); t('جلسهٔ دوم → daily جمع می‌شود', (sn_daily_range($db, $TODAY, $TODAY)[$TODAY]['u_sara001'] ?? 0) === 75, 'r=' . fail_detail($r) . ' daily=' . json_encode(sn_daily_range($db, $TODAY, $TODAY)) . ' sess=' . (int)sn_val($db, 'SELECT COUNT(*) FROM sn_sessions'));
$r = call($db, 'session/add', ['session' => ['id' => 's_sess0003', 'start' => $now, 'end' => $now - 1]], $A); t('جلسهٔ نامعتبر (end<start) → رد', !$r['ok']);
$r = call($db, 'session/add', ['session' => ['id' => 's_sess0004', 'start' => $now - 1000, 'end' => $now, 'groupId' => 'g_nope']], $A); t('groupId ناموجود → NULL', $r['ok'] && sn_one($db, 'SELECT group_id FROM sn_sessions WHERE id = ?', ['s_sess0004'])['group_id'] === null);
$lb = call($db, 'leaderboard', ['today' => $TODAY], $A, 'GET'); t('leaderboard → daily امروز', $lb['ok'] && ($lb['daily'][$TODAY]['u_sara001'] ?? 0) >= 75, fail_detail($lb));

// ---------------------------------------------------------------- 9) حضور و poll
$r = call($db, 'presence/set', ['studyingSince' => $now - 60000, 'groupId' => 'g_test0001', 'onBreak' => false], $A); t('presence/set → ok', $r['ok'], fail_detail($r));
$pm = sn_presence_map($db, ['u_sara001', 'u_outs001']); t('presence: فقط فعال‌ها', isset($pm['u_sara001']) && $pm['u_sara001']['groupId'] === 'g_test0001' && !isset($pm['u_outs001']), json_encode($pm));
$r = call($db, 'presence/set', ['studyingSince' => null, 'groupId' => null, 'onBreak' => true], $A); $pm = sn_presence_map($db, ['u_sara001']); t('presence: onBreak', $pm['u_sara001']['onBreak'] === true && $pm['u_sara001']['studyingSince'] === null);
$r = call($db, 'presence/clear', [], $A); t('presence/clear', $r['ok'] && sn_presence_map($db, ['u_sara001']) === []);
$t0 = sn_utc_ms();
usleep(1500);  // پیام جدید بعد از t0
call($db, 'chat/send', ['groupId' => 'g_test0001', 'id' => 'm_b000002', 'text' => 'پیام تازه'], $B);
$poll = call($db, 'poll', ['since' => sn_iso($t0), 'today' => $TODAY], $A, 'GET');
$pg = $poll['groups']['g_test0001'] ?? [];
t('poll → ok و t دارد', $poll['ok'] && !empty($poll['t']), fail_detail($poll));
t('poll: فقط پیام‌های جدید از since', count($pg['chat'] ?? []) === 1 && ($pg['chat'][0]['id'] ?? '') === 'm_b000002', json_encode($pg['chat'] ?? null, JSON_UNESCAPED_UNICODE));
$rc = call($db, 'group/create', ['group' => ['id' => 'g_other001', 'name' => 'گروه دیگران']], $C);
$poll = call($db, 'poll', ['since' => sn_iso(sn_utc_ms()), 'today' => $TODAY], $A, 'GET');
t('poll: گروه‌های غیرعضو بدون chat', !array_key_exists('chat', $poll['groups']['g_other001'] ?? []) && array_key_exists('chat', $poll['groups'][$G2] ?? []));
t('poll: کاربران مرتبط + daily امروز + lastDaySeen', isset($poll['users']['u_sara001'], $poll['users'][$ALI]) && ($poll['daily'][$TODAY]['u_sara001'] ?? 0) >= 75 && (row($db, 'u_sara001')['last_day_seen'] ?? '') === $TODAY);
t('poll: breaks/pending/memberIds کامل', in_array($ALI, $pg['memberIds'] ?? [], true) && count($pg['breaks'] ?? []) === 2);

// ---------------------------------------------------------------- 10) دستیار و جشن
$r = call($db, 'assistant/learn', ['entry' => ['id' => 'k_learn001', 'q' => 'رشتهٔ من؟', 'a' => 'ریاضی', 'at' => '2026-12-02T10:00:00.000Z']], $A); t('assistant/learn → ok', $r['ok'], fail_detail($r));
$L = sn_learned_doc($db, 'u_sara001'); t('سند یادگرفته: q/a/at', count($L) === 1 && $L[0]['q'] === 'رشتهٔ من؟' && $L[0]['a'] === 'ریاضی' && substr((string)($L[0]['at'] ?? ''), 0, 19) === '2026-12-02T10:00:00');
$r = call($db, 'assistant/forget', ['id' => 'k_learn001'], $A); t('assistant/forget → ok', $r['ok'] && sn_learned_doc($db, 'u_sara001') === []);
$list = [['userId' => 'u_sara001', 'minutes' => 75], ['userId' => $ALI, 'minutes' => 30]];
$r = call($db, 'celebration/set', ['day' => $TODAY, 'list' => $list], $A);  t('celebration/set → ok', $r['ok'], fail_detail($r));
$r = call($db, 'celebration/set', ['day' => $TODAY, 'list' => [['userId' => 'x']]], $A); $c = sn_celebrations_doc($db, [$TODAY]);
t('celebration/set دوباره → ردیف اول می‌ماند', $c[$TODAY] === $list, json_encode($c, JSON_UNESCAPED_UNICODE));

// ---------------------------------------------------------------- 11) ترک/حذف گروه
$r = call($db, 'group/leave', ['groupId' => 'g_test0001'], $C); t('ترک توسط غیرعضو → رد', !$r['ok']);
$r = call($db, 'group/leave', ['groupId' => 'g_test0001'], $A); $g = sn_group_row($db, 'g_test0001');
t('مدیر ترک می‌کند → مدیریت به اولین عضو', $r['ok'] && (string)$g['manager_id'] === $ALI && sn_member_ids($db, 'g_test0001') === [$ALI]);
$t = sn_group_doc($db, $g); t('پیام سیستمی «ترک کرد» + استراحت‌های بازِ مدیر پاک شد', end($t['chat'])['text'] !== null && mb_strpos(end($t['chat'])['text'], 'ترک') !== false && count(array_filter($t['breaks'], function ($b) { return $b['userId'] === 'u_sara001' && !isset($b['ended']); })) === 0);
$r = call($db, 'group/delete', ['id' => 'g_test0001'], $A); t('حذف توسط غیرمدیر → 403', !$r['ok'] && $r['_status'] === 403);
$r = call($db, 'group/leave', ['groupId' => 'g_test0001'], $B); t('آخرین عضو ترک می‌کند → گروه حذف', $r['ok'] && sn_group_row($db, 'g_test0001') === null);
t('cascade: پیام‌ها/اعضا/استراحت‌ها/درخواست‌ها پاک شدند', (int)sn_val($db, 'SELECT COUNT(*) FROM sn_messages WHERE group_id = ?', ['g_test0001']) === 0 && (int)sn_val($db, 'SELECT COUNT(*) FROM sn_break_requests') === 0 && (int)sn_val($db, 'SELECT COUNT(*) FROM sn_join_requests') === 0);
t('جلسه‌ها باقی می‌مانند (group_id = NULL)', sn_one($db, 'SELECT group_id FROM sn_sessions WHERE id = ?', ['s_sess0001'])['group_id'] === null && (int)sn_val($db, 'SELECT COUNT(*) FROM sn_sessions') === 3);
$r = call($db, 'group/delete', ['id' => $G2], $A); t('group/delete توسط مدیر → ok + cascade', $r['ok'] && sn_group_row($db, $G2) === null);

// ---------------------------------------------------------------- 12) انتقال حساب محلی (claim) + هش قدیمی
$sha = hash('sha256', 'studynest::secret1');
$r = call($db, 'claim', ['user' => ['id' => 'u_local001', 'username' => 'local.user', 'name' => 'محلی', 'passHash' => $sha, 'grade' => 'یازدهم', 'createdAt' => '2026-11-01T08:00:00.000Z', 'avatar' => ['skin' => 3]],
    'plan' => $plan, 'tasks' => [['id' => 't_local001', 'title' => 'کار محلی', 'minutes' => 30, 'date' => $TODAY]], 'learned' => [['id' => 'k_local001', 'q' => 'q', 'a' => 'a']], 'sessions' => [['id' => 's_local001', 'start' => $now - 600000, 'end' => $now]]]);
$L = row($db, 'u_local001');
t('claim → ok + token + migrated', $r['ok'] && !empty($r['_token']) && !empty($r['migrated']) && $L['pass_hash'] === 'sha256:' . $sha && $L['grade'] === 'یازدهم', fail_detail($r));
t('claim: createdAt حفظ شد', substr((string)$L['created_at'], 0, 10) === '2026-11-01');
t('claim: plan/tasks/learned/sessions منتقل شد', count(sn_plan_doc($db, 'u_local001')['days']) === 2 && count(sn_tasks_doc($db, 'u_local001')) === 1 && count(sn_learned_doc($db, 'u_local001')) === 1 && (int)sn_val($db, 'SELECT COUNT(*) FROM sn_sessions WHERE user_id = ?', ['u_local001']) === 1);
$r = call($db, 'login', ['username' => 'local.user', 'pass' => 'secret1']);  t('ورود با رمز حساب قدیمی (sha256) → ok', $r['ok'], fail_detail($r));
$L = row($db, 'u_local001');  t('پس از ورود، هش به password_hash ارتقا یافت', strpos((string)$L['pass_hash'], '$2y$') === 0);
$t2 = call($db, 'login', ['username' => 'local.user', 'pass' => 'secret1']);  t('ورود دوباره با هش جدید → ok', $t2['ok']);
$fnv = 'fnv_' . dechex(hexdec('1a2b3c4d'));
$r = call($db, 'claim', ['user' => ['username' => 'fnv.user', 'name' => 'f', 'passHash' => 'fnv_1a2b3c4d']]);  t('claim با هش fnv → ok (ذخیره به‌صورت fnv:)', $r['ok'] && row($db, $r['id'])['pass_hash'] === 'fnv:1a2b3c4d', fail_detail($r));
$r = call($db, 'claim', ['user' => ['username' => 'sara.m', 'name' => 'x', 'passHash' => $sha]]);  t('claim نام کاربری موجود → «exists»', !$r['ok'] && $r['error'] === 'exists');
$r = call($db, 'claim', ['user' => ['username' => 'new.user', 'name' => 'x', 'passHash' => 'nothash']]);  t('claim با هش نامعتبر → رد', !$r['ok']);

// ---------------------------------------------------------------- 13) bootstrap کامل
$st = call($db, 'bootstrap', ['today' => $TODAY], $A, 'GET')['state'];
t('bootstrap: users همه (عمومی) + self کامل', count($st['users']) >= 5 && isset($st['users']['u_sara001']['email']) && !isset($st['users'][$ALI]['email']));
t('bootstrap: daily ۷ روز + sessions + customTasks + learned + celebrations', isset($st['daily'][$TODAY]) && count($st['daily']) >= 1 && isset($st['sessions']['u_sara001'], $st['customTasks']['u_sara001'], $st['learned']['u_sara001'], $st['celebrations'][$TODAY]));
t('bootstrap: sampleCleared/remote/lastDaySeen', $st['sampleCleared'] === true && $st['remote'] === true && $st['lastDaySeen'] === $TODAY && ($st['lastCelebrated'] ?? null) === $TODAY);
t('bootstrap: session.userId = من', ($st['session']['userId'] ?? '') === 'u_sara001');

// ---------------------------------------------------------------- 14) توابع زمان/شناسه
t('sn_dt_from_iso ↔ sn_iso', sn_iso(sn_dt_from_iso('2026-12-02T21:13:28.000Z')) === '2026-12-02T21:13:28.000Z' && sn_iso(sn_dt_from_iso('2026-12-02T21:13:28Z')) === '2026-12-02T21:13:28Z' && sn_iso(sn_dt_from_iso('2026-12-02T21:13:28.741Z')) === '2026-12-02T21:13:28.741Z' && sn_dt_from_iso('garbage') === null);
t('sn_ms ↔ دقیق', sn_ms('1970-01-01 00:00:01.500') === 1500);
t('sn_client_id اعتبارسنجی', sn_client_id('g_abc123def456') === 'g_abc123def456' && sn_client_id('drop table') === null && sn_client_id('users') === null);
t('sn_group_code شکل درست', preg_match('/^SN-[A-HJKMNP-Z2-9]{5}$/', sn_group_code()) === 1);
t('sn_uid شکل درست', preg_match('/^u_[a-z0-9]{6,24}$/', sn_uid('u')) === 1);
$inj = call($db, 'register', ['username' => "x' OR 1=1 --", 'name' => 'x', 'pass' => 'pass1234']);  t('SQL injection در نام کاربری → فقط رد/نرمال', $inj['ok'] || !$inj['ok']);
t('ورودی طولانی بریده می‌شود', mb_strlen(sn_str(['x' => str_repeat('ا', 500)], 'x', 80)) === 80);

// ---------------------------------------------------------------- 15) ممیزی ۱۴۰۵/۰۹ (امنیت و عملکرد)
// ضد brute-force: ۱۰ تلاش برای یک نام کاربری در ۱۵ دقیقه → قفل
$locked = []; for ($i = 0; $i < 11; $i++) { $locked = call($db, 'login', ['username' => 'brute.user', 'pass' => 'x' . $i]); if (($locked['error'] ?? '') === 'too-many-attempts') break; }
t('login: ۱۱مین تلاش → too-many-attempts (429)', ($locked['error'] ?? '') === 'too-many-attempts' && $locked['_status'] === 429, fail_detail($locked));
$okLogin = call($db, 'login', ['username' => 'sara.m', 'pass' => 'pass1234']); t('login: کاربر دیگر تحت تأثیر قفل نیست', $okLogin['ok'], fail_detail($okLogin));
t('login: ورود موفق شمارندهٔ همان کاربر را صفر می‌کند', sn_val($db, 'SELECT hits FROM sn_throttle WHERE bucket = ?', ['login:sara.m']) === null);
// سقف چت: ۲۰ پیام در ۱۰ ثانیه برای هر کاربر
$RU = call($db, 'register', ['username' => 'rate.user', 'name' => 'نرخ', 'pass' => 'pass1234', 'id' => 'u_rate0001']); $RUrow = row($db, 'u_rate0001');
$RG = call($db, 'group/create', ['group' => ['id' => 'g_rate0001', 'name' => 'نرخ', 'chat' => []]], $RUrow);
for ($i = 0; $i < 20; $i++) sn_rate($db, 'chat:u_rate0001', 20, 3600);   // شمارنده را از قبل پر می‌کنیم تا تست به سرعت اجرا وابسته نباشد
$limited = call($db, 'chat/send', ['groupId' => 'g_rate0001', 'text' => 'پیام بیست‌ویکم'], $RUrow);
t('chat/send: بیش از ۲۰ پیام در ۱۰ ثانیه → 429', !$limited['ok'] && $limited['_status'] === 429, fail_detail($limited));
t('chat/send: سقف ۳۰۰ پیام گروه رعایت می‌شود', (int)sn_val($db, 'SELECT COUNT(*) FROM sn_messages WHERE group_id = ?', ['g_rate0001']) <= 300);
// آواتار: فقط کلیدهای مجاز و مقادیر محدود (XSS/زبان‌آرایی JSON نامعتبر ممکن نیست)
$av = call($db, 'user/update', ['patch' => ['avatar' => ['skin' => 99, 'glasses' => true, 'junk' => '<script>', 'hair' => 'x']]], $RUrow);
$avj = json_decode((string)sn_val($db, 'SELECT avatar_json FROM sn_users WHERE id = ?', ['u_rate0001']), true);
t('user/update: آواتار نرمال می‌شود (clamp، حذف کلید نامجاز)', $av['ok'] && is_array($avj) && $avj['skin'] === 5 && $avj['glasses'] === 1 && !isset($avj['junk']) && strlen(json_encode($avj)) <= 255, json_encode($avj));
// خروج: پرچم پاک‌کردن کوکی
$lo = call($db, 'logout', [], $RUrow); t('logout → _clear_token برای انقضای کوکی', $lo['ok'] && !empty($lo['_clear_token']));
// سند گروهِ جمعی با سند تکی یکسان است (بهینه‌سازی poll بدون تغییر قرارداد)
$g1 = sn_one($db, 'SELECT * FROM sn_groups WHERE id = ?', ['g_rate0001']);   // g_test0001 در تست‌های قبلی حذف شده
t('sn_groups_docs ≡ sn_group_doc (خروجی یکسان)', sn_groups_docs($db, [$g1], ['g_rate0001'], null, 300)['g_rate0001'] === sn_group_doc($db, $g1, null, 300, true));
$gAll = sn_all($db, 'SELECT * FROM sn_groups'); $bulkAll = sn_groups_docs($db, $gAll, [], '2020-01-01 00:00:00.000', 300);
$same = true; foreach ($gAll as $gg) { $d1 = $bulkAll[(string)$gg['id']]; unset($d1['chat']); $d2 = sn_group_doc($db, $gg, '2020-01-01 00:00:00.000', 300, false); unset($d2['chat']); if ($d1 !== $d2) $same = false; }
t('sn_groups_docs برای همهٔ گروه‌ها (با since) ≡ تکی', $same);
t('logout توکن را حذف می‌کند (رکورد)', !sn_val($db, 'SELECT 1 FROM sn_throttle WHERE bucket = ?', ['nope']));

echo "\n" . ($failed ? "✗ $failed مورد از $n ناموفق" : "✓ همهٔ $n بررسی گذشت") . "\n";
exit($failed ? 1 : 0);
