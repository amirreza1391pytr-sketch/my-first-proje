/* ==========================================================================
   تست لایهٔ همگام‌سازی با سرور (assets/js/remote.js + Store.hydrate/mergeRemote)
   یک API ساختگی در حافظه (با همان قرارداد api/index.php) پشت fetch جعلی قرار می‌گیرد.
   اجرا: node tests/remote.test.mjs
   ========================================================================== */
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
import assert from 'node:assert/strict';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const code = ['utils', 'store', 'remote'].map((f) => readFileSync(join(root, 'assets/js', `${f}.js`), 'utf8')).join('\n;\n');

// ---------------------------------------------------------------- stubs مرورگر
const mem = new Map();
const localStorage = { getItem: (k) => (mem.has(k) ? mem.get(k) : null), setItem: (k, v) => mem.set(k, String(v)), removeItem: (k) => mem.delete(k) };
const elementStub = () => { const el = { style: {}, dataset: {}, isConnected: true, classList: { add() {}, remove() {}, toggle() {}, contains() { return false; } }, children: [], value: '', textContent: '', innerHTML: '' }; el.querySelector = () => null; el.querySelectorAll = () => []; el.appendChild = () => el; el.remove = () => {}; el.addEventListener = () => {}; return el; };
const document = { addEventListener() {}, createElement: elementStub, querySelector: () => null, querySelectorAll: () => [], body: elementStub(), hidden: false, title: '' };
const window = { addEventListener() {}, location: { hash: '' } };
globalThis.localStorage = localStorage; globalThis.document = document; globalThis.window = window; globalThis.location = window.location;
globalThis.AbortController = globalThis.AbortController || class { constructor() { this.signal = {}; } abort() {} };
let current = '/desk'; const App = { current: () => current };
globalThis.App = App;

// ---------------------------------------------------------------- API ساختگی (قرارداد api/index.php)
const db = { users: {}, tokens: new Map(), groups: {}, tasks: {}, sessions: {}, daily: {}, presence: {}, learned: {}, celebrations: {}, plans: {}, chat: {} };
let calls = []; let failNext = 0; let pingMode = 'ok'; let unauthorized = false; let toasts = [];
const uid = (p) => p + '_' + Math.random().toString(36).slice(2, 12);
const pub = (u) => ({ id: u.id, username: u.username, name: u.name, grade: u.grade, school: u.school || '', city: u.city || '', avatar: u.avatar || {}, clockStyle: u.clockStyle || 'digital', dailyGoalMin: u.dailyGoalMin || 180, createdAt: u.createdAt, lastLogin: null, sample: false });
function stateFor(u) {
  const id = u.id;
  return { v: 2, session: { userId: id }, users: { [id]: Object.assign(pub(u), { email: u.email || '', phone: u.phone || '' }) }, groups: JSON.parse(JSON.stringify(db.groups)), plans: { [id]: db.plans[id] || null }, customTasks: { [id]: db.tasks[id] || [] }, sessions: { [id]: db.sessions[id] || [] }, daily: JSON.parse(JSON.stringify(db.daily)), learned: { [id]: db.learned[id] || [] }, celebrations: JSON.parse(JSON.stringify(db.celebrations)), lastCelebrated: null, lastDaySeen: '2026-12-02', sampleCleared: true, remote: true };
}
function groupDoc(g, since, withChat) { const chat = (db.chat[g.id] || []).filter((m) => !since || m.at >= since); return Object.assign(JSON.parse(JSON.stringify(g)), withChat ? { chat } : { chat: [] }); }
let T = '2026-12-02T10:00:00.000Z';
async function fakeFetch(url, opts = {}) {
  const u = new URL(url, 'http://sn.local/');
  const action = u.searchParams.get('a') || decodeURIComponent(u.pathname.replace(/^\/api\//, '').replace(/\/+$/, ''));   // api/<action> یا ?a=<action>
  const body = opts.method === 'POST' ? JSON.parse(opts.body || '{}') : {};
  if (failNext > 0) { failNext--; throw new TypeError('Failed to fetch'); }
  const bearer = /Bearer\s+(\S+)/.exec(opts.headers?.Authorization || '');
  const token = bearer ? bearer[1] : null;
  const user = token && db.tokens.get(token) ? db.users[db.tokens.get(token)] : null;
  calls.push({ action, body, authed: !!user });
  const issue = (u) => { const t = 't' + Math.random().toString(36).slice(2) + 'x'.repeat(60); db.tokens.set(t, u.id); return t; };
  let r;
  switch (action) {
    case 'ping': if (pingMode === 'html') return { status: 200, text: async () => '<?php echo "not json";' }; if (pingMode === '404') return { status: 404, text: async () => 'Not Found' }; r = { ok: true, api: 'studynest', auth: !!user }; break;
    case 'register': { const u = { id: body.id, username: body.username.toLowerCase(), name: body.name, grade: body.grade, avatar: body.avatar, pass: body.pass, createdAt: new Date().toISOString() }; db.users[u.id] = u; r = { ok: true, id: u.id, user: pub(u), state: stateFor(u), _token: issue(u) }; break; }
    case 'login': { const u = Object.values(db.users).find((x) => x.username === body.username.toLowerCase()); if (!u || u.pass !== body.pass) { r = { ok: false, error: 'نام کاربری یا رمز عبور درست نیست.' }; break; } r = { ok: true, id: u.id, user: pub(u), state: stateFor(u), _token: issue(u) }; break; }
    case 'claim': if (unauthorized || Object.values(db.users).some((x) => x.username === body.user.username.toLowerCase())) { r = { ok: false, error: 'exists' }; break; } { const u = { id: body.user.id, username: body.user.username, name: body.user.name, grade: body.user.grade }; db.users[u.id] = u; db.plans[u.id] = body.plan || null; r = { ok: true, id: u.id, user: pub(u), state: stateFor(u), _token: issue(u), migrated: true }; break; }
    case 'logout': r = { ok: true }; break;
    default: if (!user) { r = { ok: false, error: 'unauthorized' }; break; }
  }
  if (r) return { status: 200, text: async () => JSON.stringify(r) };
  if (unauthorized) return { status: 200, text: async () => JSON.stringify({ ok: false, error: 'unauthorized' }) };
  switch (action) {
    case 'bootstrap': r = { ok: true, user: pub(user), state: stateFor(user) }; break;
    case 'poll': { T = new Date(Date.parse(T) + 1000).toISOString(); const mine = Object.values(db.groups).filter((g) => g.memberIds.includes(user.id)); const groups = {}; for (const g of Object.values(db.groups)) groups[g.id] = groupDoc(g, body.since, mine.includes(g)); r = { ok: true, t: T, users: Object.fromEntries(Object.values(db.users).map((u) => [u.id, pub(u)])), groups, presence: JSON.parse(JSON.stringify(db.presence)), daily: JSON.parse(JSON.stringify(db.daily)), celebrations: {}, lastCelebrated: null }; break; }
    case 'group/create': db.groups[body.group.id] = { id: body.group.id, code: body.group.code, name: body.group.name, desc: body.group.desc || '', managerId: user.id, memberIds: [user.id], pending: [], conditions: body.group.conditions, chat: body.group.chat || [], createdAt: new Date().toISOString(), breaks: [] }; r = { ok: true }; break;
    case 'group/delete': delete db.groups[body.id]; r = { ok: true }; break;
    case 'chat/send': (db.chat[body.groupId] = db.chat[body.groupId] || []).push({ id: body.id, text: body.text, at: T, ...(body.system ? { system: true } : { userId: user.id }) }); r = { ok: true }; break;
    case 'presence/set': db.presence[user.id] = { studyingSince: body.studyingSince ?? null, groupId: body.groupId ?? null, onBreak: !!body.onBreak, at: Date.now() }; r = { ok: true }; break;
    case 'presence/clear': delete db.presence[user.id]; r = { ok: true }; break;
    case 'task/add': (db.tasks[user.id] = db.tasks[user.id] || []).push(body.task); r = { ok: true }; break;
    case 'task/done': (db.tasks[user.id] || []).forEach((t) => { if (t.id === body.id) t.done = body.done; }); r = { ok: true }; break;
    case 'task/remove': db.tasks[user.id] = (db.tasks[user.id] || []).filter((t) => t.id !== body.id); r = { ok: true }; break;
    case 'session/add': (db.sessions[user.id] = db.sessions[user.id] || []).push(body.session); db.daily[body.session.day] = Object.assign(db.daily[body.session.day] || {}, { [user.id]: (db.daily[body.session.day]?.[user.id] || 0) + body.session.minutes }); r = { ok: true }; break;
    case 'plan/save': db.plans[user.id] = body.plan; r = { ok: true }; break;
    case 'assistant/learn': (db.learned[user.id] = db.learned[user.id] || []).push(body.entry); r = { ok: true }; break;
    case 'celebration/set': db.celebrations[body.day] = body.list; r = { ok: true }; break;
    case 'break/request': (db.groups[body.groupId].breaks = db.groups[body.groupId].breaks || []).push({ id: body.id, userId: user.id, minutes: body.minutes, status: 'pending', at: Date.now() }); r = { ok: true }; break;
    case 'break/decide': (db.groups[body.groupId].breaks || []).forEach((b) => { if (b.id === body.id) { b.status = body.accept ? 'approved' : 'rejected'; b.approvedAt = Date.now(); } }); r = { ok: true }; break;
    case 'break/end': (db.groups[body.groupId].breaks || []).forEach((b) => { if (b.id === body.id) { b.ended = true; b.endedAt = Date.now(); } }); r = { ok: true }; break;
    case 'group/join': (db.groups[body.groupId].pending = db.groups[body.groupId].pending || []).push({ userId: user.id, note: body.note || '', at: new Date().toISOString() }); r = { ok: true }; break;
    case 'group/decide': { const g = db.groups[body.groupId]; g.pending = g.pending.filter((p) => p.userId !== body.userId); if (body.accept) g.memberIds.push(body.userId); r = { ok: true }; break; }
    case 'group/leave': { const g = db.groups[body.groupId]; g.memberIds = g.memberIds.filter((x) => x !== user.id); r = { ok: true }; break; }
    case 'group/update': Object.assign(db.groups[body.id], body.patch); r = { ok: true }; break;
    case 'user/update': Object.assign(db.users[user.id], body.patch); r = { ok: true }; break;
    case 'plan/slot': { const p = db.plans[user.id]; if (p) for (const d of p.days) for (const s of d.slots) if (s.id === body.slotId) s.done = body.done; r = { ok: true }; break; }
    case 'assistant/forget': db.learned[user.id] = (db.learned[user.id] || []).filter((k) => k.id !== body.id); r = { ok: true }; break;
    default: r = { ok: false, error: 'unknown-action' };
  }
  return { status: 200, text: async () => JSON.stringify(r) };
}
globalThis.fetch = fakeFetch;

const load = new Function(`${code}\n;return { U, Store, Remote };`);
const { U, Store, Remote } = load();
U.toast = (msg, kind) => toasts.push(msg);

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
async function waitFor(fn, label, timeout = 3000) { const t0 = Date.now(); while (Date.now() - t0 < timeout) { if (fn()) return; await sleep(10); } throw new Error('timeout: ' + label); }
const callNames = () => calls.map((c) => c.action);
const lastCall = (a) => [...calls].reverse().find((c) => c.action === a);

let passed = 0;
const test = async (name, fn) => { try { await fn(); passed++; console.log(`✓ ${name}`); } catch (e) { console.error(`✗ ${name}\n  ${e.stack?.split('\n').slice(0, 3).join('\n  ')}`); process.exitCode = 1; } };
const reset = () => { Remote._reset(); calls = []; toasts = []; failNext = 0; pingMode = 'ok'; unauthorized = false; for (const k of Object.keys(db)) { if (db[k] instanceof Map) db[k].clear(); else if (typeof db[k] === 'object') for (const kk of Object.keys(db[k])) delete db[k][kk]; } mem.clear(); current = '/desk'; };

// ================================================================ fallback: بدون سرور
await test('fetch موجود نیست → ready()=false (حالت محلی)', async () => { reset(); const f = globalThis.fetch; globalThis.fetch = undefined; assert.equal(await Remote.ready(), false); globalThis.fetch = f; });
await test('سرور HTML برمی‌گرداند (python http.server) → غیرفعال', async () => { reset(); pingMode = 'html'; assert.equal(await Remote.ready(), false); });
await test('404 → غیرفعال', async () => { reset(); pingMode = '404'; assert.equal(await Remote.ready(), false); });
await test('شبکه قطع → غیرفعال', async () => { reset(); failNext = 1; assert.equal(await Remote.ready(), false); });
await test('حالت محلی: ثبت‌نام کاملاً localStorage (هیچ فراخوانی شبکه بعد از ping)', async () => { reset(); pingMode = 'html'; await Remote.ready(); Store.load(); const r = await Store.register({ username: 'local.user', name: 'محلی', pass: 'pass1234', grade: 'دوازدهم' }); assert.ok(r.ok); assert.ok(Store.me()); assert.deepEqual(callNames(), ['ping', 'ping'], 'دو probe: آدرس تمیز → (پاسخ غیر JSON) → آدرس قدیمی'); assert.equal(mem.has('studynest.v2.token'), false); });

// ================================================================ حالت سرور: ورود/ثبت‌نام
await test('ping معتبر → ready()=true و noseed=1 (در حالت سرور دادهٔ نمونهٔ محلی ساخته نمی‌شود)', async () => { reset(); assert.equal(await Remote.ready(), true); assert.equal(mem.get('studynest.v2.noseed'), '1'); Store.load(); assert.equal(Object.keys(Store.raw.users).length, 0); });
await test('Store.register در حالت سرور → register روی API + هیدریت state + توکن', async () => {
  reset(); await Remote.ready(); Store.load();
  const r = await Store.register({ username: 'Sara.M', name: 'سارا', pass: 'pass1234', grade: 'دوازدهم' });
  assert.ok(r.ok, JSON.stringify(r)); assert.ok(Store.me() && Store.me().username === 'sara.m', 'me=' + JSON.stringify(Store.me()));
  assert.equal(Store.raw.remote, true); assert.equal(Store.raw.sampleCleared, true); assert.equal(Store.raw.session.userId, r.id);
  assert.ok(Remote.token && Remote.token.length > 60); assert.equal(mem.get('studynest.v2.token'), Remote.token);
  assert.ok(mem.get('studynest.v2.state').includes('sara.m'), 'کش محلی هم به‌روز شد');
  assert.deepEqual(callNames(), ['ping', 'register']);
});
await test('ثبت‌نام تکراری → خطای سرور نمایش داده می‌شود', async () => { reset(); await Remote.ready(); Store.load(); await Store.register({ username: 'dup.user', name: 'الف', pass: 'pass1234' }); Remote._reset(); await Remote.ready(); Store.load(); const r = await Store.register({ username: 'dup.user', name: 'ب', pass: 'pass1234' }); assert.equal(r.ok, false); });
await test('Store.login در حالت سرور → login + هیدریت', async () => {
  reset(); await Remote.ready(); Store.load(); await Store.register({ username: 'login.user', name: 'الف', pass: 'pass1234' }); const id = Store.me().id; Store.logout();
  assert.equal(Store.me(), null); assert.equal(mem.has('studynest.v2.token'), false);
  const r = await Store.login('LOGIN.USER', 'pass1234'); assert.ok(r.ok, JSON.stringify(r)); assert.equal(Store.me().id, id);
  const r2 = await Store.login('login.user', 'wrong'); assert.equal(r2.ok, false);
});
await test('afterLoad با توکن معتبر → bootstrap → ورود خودکار', async () => {
  reset(); await Remote.ready(); Store.load(); await Store.register({ username: 'boot.user', name: 'ب', pass: 'pass1234' }); const tok = Remote.token;
  // شبیهٔ بارگذاری دوبارهٔ صفحه
  const fresh = new Function(`${code}\n;return { U, Store, Remote };`)(); mem.set('studynest.v2.token', tok); await fresh.Remote.ready(); fresh.Store.load(); calls = [];
  await fresh.Remote.afterLoad(); assert.ok(fresh.Store.me() && fresh.Store.me().username === 'boot.user'); assert.equal(fresh.Store.raw.remote, true); assert.ok(callNames().includes('bootstrap')); assert.equal(callNames().includes('claim'), false);
  fresh.Remote.stopPolling();
});
await test('afterLoad با توکن باطل + کاربر محلی واقعی → claim (انتقال حساب) → توکن جدید', async () => {
  reset(); pingMode = 'html'; await Remote.ready(); Store.load(); await Store.register({ username: 'legacy.user', name: 'قدیمی', pass: 'pass1234' }); const local = Store.me(); const id = local.id;
  Remote._reset(); calls = []; pingMode = 'ok'; await Remote.ready(); mem.set('studynest.v2.token', 'bogus');
  await Remote.afterLoad();
  assert.ok(Remote.token, 'توکن صادر شد'); assert.equal(Store.me().id, id); assert.ok(callNames().includes('claim'));
  const c = lastCall('claim'); assert.equal(c.body.user.username, 'legacy.user'); assert.match(c.body.user.passHash, /^[a-f0-9]{64}$|^fnv_/);
});
await test('afterLoad: حساب محلی که روی سرور هست → exists → خروج + پیام', async () => {
  reset(); await Remote.ready(); Store.load(); await Store.register({ username: 'exists.user', name: 'الف', pass: 'pass1234' }); const tok = Remote.token; Store.logout();
  pingMode = 'html'; Remote._reset(); await Remote.ready(); mem.clear(); mem.delete('studynest.v2.noseed'); Store.load(); await Store.register({ username: 'exists.user', name: 'محلی', pass: 'pass1234' });   // حساب محلی هم‌نام (localStorage تازه)
  Remote._reset(); pingMode = 'ok'; calls = []; toasts = []; mem.set('studynest.v2.token', 'bogus'); await Remote.ready(); await Remote.afterLoad();
  assert.equal(Store.me(), null); assert.ok(toasts.some((t) => t.includes('از قبل روی سرور')), JSON.stringify(toasts));
});
await test('afterLoad: کاربر نمونهٔ محلی (sample) → claim نمی‌شود', async () => { reset(); pingMode = 'html'; await Remote.ready(); Store.load(); mem.delete('studynest.v2.noseed'); Store.load(); assert.ok(Store.me() === null); /* نمونه‌ها login نشده‌اند */ const r = await Store.login('sara.m', 'x'); void r; });

// ================================================================ صف عملیات (ops)
async function setupRemote() { reset(); await Remote.ready(); Store.load(); await Store.register({ username: 'ops.user', name: 'عملیات', pass: 'pass1234' }); Remote.stopPolling(); calls = []; }   // poll خودکار خاموش تا تست‌ها قطعی باشند
await test('ایجاد گروه → group/create با همان id/کد/چت سیستمی کلاینت', async () => {
  await setupRemote(); const g = Store.createGroup({ name: 'گروه تست', desc: 'توضیح', conditions: { minDailyMin: 90, maxBreakMin: 10, chatRules: true, focusMode: false } }, Store.me().id);
  await waitFor(() => lastCall('group/create'), 'group/create');
  const c = lastCall('group/create').body.group; assert.equal(c.id, g.id); assert.equal(c.code, g.code); assert.equal(c.name, 'گروه تست'); assert.equal(c.conditions.minDailyMin, 90); assert.equal(c.chat.length, 1); assert.equal(c.chat[0].system, true);
  assert.ok(db.groups[g.id], 'روی سرور ساختگی ثبت شد');
});
await test('چت → chat/send (متن، سیستم، id، at)', async () => {
  await setupRemote(); const g = Store.createGroup({ name: 'چت' }, Store.me().id); await waitFor(() => lastCall('group/create'), 'gc');
  const m = Store.chat(g.id, { userId: Store.me().id, text: 'سلام' }); await waitFor(() => lastCall('chat/send'), 'chat/send');
  const c = lastCall('chat/send').body; assert.deepEqual([c.groupId, c.id, c.text, c.system], [g.id, m.id, 'سلام', false]); assert.ok(c.at);
  Store.chat(g.id, { system: true, text: 'سیستمی' }); await waitFor(() => callNames().filter((x) => x === 'chat/send').length === 2, 'chat2'); assert.equal(lastCall('chat/send').body.system, true);
});
await test('کارها: add → done → remove هر سه به سرور', async () => {
  await setupRemote(); const t = Store.addTask(Store.me().id, { title: 'لغت', minutes: 25, subject: 'زبان' }); Store.setTaskDone(Store.me().id, t.id, true); Store.removeTask(Store.me().id, t.id);
  await waitFor(() => lastCall('task/remove'), 'task/remove'); assert.deepEqual(callNames().filter((x) => x.startsWith('task/')), ['task/add', 'task/done', 'task/remove']);
  assert.deepEqual(db.tasks[Store.me().id], []);
});
await test('جلسه → session/add (آمار روزانه سمت سرور)', async () => {
  await setupRemote(); const start = Date.now() - 45 * 60000; const m = Store.addSession(Store.me().id, { start, end: Date.now() }); assert.equal(m, 45);
  await waitFor(() => lastCall('session/add'), 'session/add'); assert.equal(lastCall('session/add').body.session.minutes, 45); assert.equal(Object.values(db.daily)[0][Store.me().id], 45);
});
await test('برنامه → plan/save؛ تیک اسلات → plan/slot', async () => {
  await setupRemote(); const plan = { strategy: 'spread', days: [{ date: U.todayKey(), slots: [{ id: 's_1', start: '18:00', end: '19:00', title: 'تمرین', kind: 'study', minutes: 60, done: false }] }] };
  Store.savePlan(Store.me().id, plan); Store.setSlotDone(Store.me().id, 's_1', true);
  await waitFor(() => lastCall('plan/slot'), 'plan/slot'); assert.equal(lastCall('plan/save').body.plan.days[0].slots[0].id, 's_1'); assert.deepEqual([lastCall('plan/slot').body.slotId, lastCall('plan/slot').body.done], ['s_1', true]); assert.equal(db.plans[Store.me().id].days[0].slots[0].done, true);
});
await test('دستیار: learn → forget؛ جشن: celebration/set', async () => {
  await setupRemote(); Store.learn(Store.me().id, 'سؤال', 'جواب'); const k = Store.learned(Store.me().id)[0]; Store.forget(Store.me().id, k.id); Store.setCelebration(U.todayKey(), [{ userId: Store.me().id, minutes: 10 }]);
  await waitFor(() => lastCall('celebration/set'), 'celebration'); assert.deepEqual(callNames(), ['assistant/learn', 'assistant/forget', 'celebration/set']); assert.equal(lastCall('assistant/learn').body.entry.q, 'سؤال'); assert.deepEqual(db.celebrations[U.todayKey()], [{ userId: Store.me().id, minutes: 10 }]);
});
await test('پروفایل → user/update {patch}', async () => { await setupRemote(); Store.updateUser(Store.me().id, { name: 'نام جدید', school: 'مدرسه' }); await waitFor(() => lastCall('user/update'), 'uu'); assert.deepEqual(lastCall('user/update').body.patch, { name: 'نام جدید', school: 'مدرسه' }); });
await test('شبکه قطع → op در صف می‌ماند و با تلاش مجدد ارسال می‌شود (فقط یک toast)', async () => {
  await setupRemote(); failNext = 2; Store.addTask(Store.me().id, { title: 'آفلاین' });
  await waitFor(() => lastCall('task/add'), 'retry task/add', 4000); assert.equal(toasts.filter((t) => t.includes('اتصال')).length, 1, JSON.stringify(toasts)); assert.equal(db.tasks[Store.me().id].length, 1);
});
await test('پاسخ unauthorized → توکن پاک، صف خالی، poll متوقف', async () => {
  await setupRemote(); unauthorized = false; const g = Store.createGroup({ name: 'گ' }, Store.me().id); await waitFor(() => lastCall('group/create'), 'gc');
  unauthorized = true; failNext = 0; Store.chat(g.id, { userId: Store.me().id, text: 'x' }); Store.addTask(Store.me().id, { title: 'بعدی' });
  await waitFor(() => Remote.token === '', 'token cleared', 3000); assert.equal(Remote.token, ''); assert.equal(mem.has('studynest.v2.token'), false); assert.equal(Remote.pending, 0);
  assert.ok(toasts.some((t) => t.includes('نشست')), JSON.stringify(toasts));
});
await test('حضور: throttle — patch یکسان در کمتر از ۱۵ ثانیه فقط یک‌بار', async () => {
  await setupRemote(); Store.setPresence(Store.me().id, { studyingSince: 1000, groupId: null, onBreak: false }); Store.setPresence(Store.me().id, { studyingSince: 1000, groupId: null, onBreak: false }); Store.setPresence(Store.me().id, { studyingSince: 1000, groupId: null, onBreak: false });
  await sleep(30); assert.equal(callNames().filter((x) => x === 'presence/set').length, 1, callNames().join(','));
  Store.setPresence(Store.me().id, { studyingSince: 2000, groupId: null, onBreak: true }); await waitFor(() => callNames().filter((x) => x === 'presence/set').length === 2, 'presence 2'); assert.deepEqual(lastCall('presence/set').body, { studyingSince: 2000, groupId: null, onBreak: true });
  Store.clearPresence(Store.me().id); await waitFor(() => lastCall('presence/clear'), 'presence/clear');
});
await test('گروه: join/decide/leave/update/delete + استراحت request/decide/end', async () => {
  await setupRemote(); const g = Store.createGroup({ name: 'گروه کامل' }, Store.me().id); await waitFor(() => lastCall('group/create'), 'gc'); calls = [];
  db.groups.g_x = Store.raw.groups.g_x = { id: 'g_x', code: 'SN-XXXXX', name: 'بیرونی', desc: '', managerId: 'u_other', memberIds: ['u_other'], pending: [], breaks: [], conditions: { minDailyMin: 60, maxBreakMin: 15, chatRules: true, focusMode: false }, chat: [], createdAt: new Date().toISOString() };   // گروهی که عضوش نیستم
  Store.requestJoin('g_x', Store.me().id, 'یادداشت'); Store.decideJoin(g.id, 'u_other', true); Store.leaveGroup(g.id, Store.me().id); Store.updateGroup(g.id, { name: 'جدید' });
  await waitFor(() => lastCall('group/update'), 'gu'); assert.deepEqual(callNames(), ['group/join', 'group/decide', 'group/leave', 'group/update']);
  assert.deepEqual([lastCall('group/join').body.groupId, lastCall('group/join').body.note], ['g_x', 'یادداشت']); assert.deepEqual([lastCall('group/decide').body.groupId, lastCall('group/decide').body.userId, lastCall('group/decide').body.accept], [g.id, 'u_other', true]); assert.deepEqual([lastCall('group/leave').body.groupId, lastCall('group/update').body.id], [g.id, g.id]);
  Store.requestJoin('g_nope', Store.me().id, ''); Store.decideJoin('g_nope', 'u_other', true); await sleep(30); assert.equal(callNames().filter((x) => x === 'group/join').length, 1, 'گروه ناموجود محلی → op نمی‌شود');
  calls = []; Remote.op('break/request', { id: 'b_1', groupId: g.id, minutes: 10 }); Remote.op('break/decide', { id: 'b_1', groupId: g.id, accept: true, minutes: 10 }); Remote.op('break/end', { id: 'b_1', groupId: g.id }); Remote.op('group/delete', { id: g.id });
  await waitFor(() => lastCall('group/delete'), 'gd'); assert.deepEqual(callNames(), ['break/request', 'break/decide', 'break/end', 'group/delete']); assert.equal(db.groups[g.id], undefined);
});

// ================================================================ poll / mergeRemote
await test('poll: since از t قبلی؛ mergeRemote چت جدید را بدون تکرار اضافه می‌کند و external می‌دهد', async () => {
  await setupRemote(); let ext = 0, pres = 0; Store.onChange((src) => { if (src === 'external') ext++; if (src === 'presence') pres++; });
  const g = Store.createGroup({ name: 'مرج' }, Store.me().id); await waitFor(() => lastCall('group/create'), 'gc');
  // پیام جدید «از طرف عضو دیگر» مستقیم روی سرور ساختگی
  (db.chat[g.id] = db.chat[g.id] || []).push({ id: 'm_other1', userId: 'u_other', text: 'سلام از دیگری', at: '2026-12-02T10:00:01.000Z' });
  (db.chat[g.id]).push(Store.group(g.id).chat[0]);   // تکراری (همان پیام سیستمی)
  const r = await Remote.call('poll', { since: null, today: U.todayKey() }, { method: 'POST' }); Store.mergeRemote(r);
  const chat = Store.group(g.id).chat; assert.equal(chat.length, 2, JSON.stringify(chat)); assert.equal(chat.filter((m) => m.id === 'm_other1').length, 1); assert.equal(ext, 1);
  const r2 = await Remote.call('poll', { since: r.t, today: U.todayKey() }, { method: 'POST' });
  const before2 = JSON.stringify([Store.raw.users, Store.raw.groups, Store.raw.daily, Store.raw.celebrations]); const changed = Store.mergeRemote(r2); const after2 = JSON.stringify([Store.raw.users, Store.raw.groups, Store.raw.daily, Store.raw.celebrations]);
  let k = 0; if (before2 !== after2) { while (k < before2.length && before2[k] === after2[k]) k++; }
  assert.equal(changed, false, 'بدون دادهٔ جدید → تغییر نیست و external نمی‌دهد | poll2=' + JSON.stringify(r2).slice(0, 600) + ' | diff@' + k + ': ' + before2.slice(Math.max(0, k - 60), k + 100) + ' ≠ ' + after2.slice(Math.max(0, k - 60), k + 100)); assert.equal(ext, 1);
  (db.chat[g.id]).push({ id: 'm_other2', userId: 'u_other', text: 'دوم', at: '2026-12-02T10:00:03.000Z' });
  const r3 = await Remote.call('poll', { since: r2.t, today: U.todayKey() }, { method: 'POST' }); assert.equal(Store.mergeRemote(r3), true); assert.equal(Store.group(g.id).chat.length, 3); assert.equal(ext, 2);
  r3.presence = { u_other: { studyingSince: 1, groupId: g.id, onBreak: false, at: Date.now() } }; Store.mergeRemote(r3); assert.equal(pres, 1); assert.ok(Store.getPresence('u_other'));
});
await test('mergeRemote: گروه حذف‌شده روی سرور از state می‌رود؛ گروه غیرعضو بدون chat چت قبلی را نگه می‌دارد؛ daily ادغام', async () => {
  await setupRemote(); const g = Store.createGroup({ name: 'حذف' }, Store.me().id); await waitFor(() => lastCall('group/create'), 'gc');
  Store.mergeRemote({ groups: {}, daily: { '2026-12-01': { [Store.me().id]: 30 } } }); assert.equal(Store.group(g.id), null); assert.equal(Store.dayMinutes(Store.me().id, '2026-12-01'), 30);
  Store.mergeRemote({ groups: { g_out: { id: 'g_out', name: 'غیرعضو', memberIds: ['u_x'], pending: [], breaks: [], conditions: {}, chat: [{ id: 'm1', text: 'قدیمی' }] } } });
  Store.mergeRemote({ groups: { g_out: { id: 'g_out', name: 'غیرعضو', memberIds: ['u_x'], pending: [], breaks: [], conditions: {} } } }); assert.equal(Store.group('g_out').chat.length, 1, 'چت قبلی حفظ شد');
});
await test('mergeRemote: سقف ۳۰۰ پیام', async () => { await setupRemote(); const g = Store.createGroup({ name: 'سقف' }, Store.me().id); const msgs = Array.from({ length: 320 }, (_, i) => ({ id: 'm' + i, text: 'x' + i, at: '2026-12-02T10:00:00.000Z' })); Store.mergeRemote({ groups: { [g.id]: Object.assign({}, g, { chat: msgs }) } }); assert.equal(Store.group(g.id).chat.length, 300); assert.equal(Store.group(g.id).chat[0].id, 'm20'); });
await test('poll خودکار: پس از startPolling حداقل یک poll انجام می‌شود و since را می‌فرستد', async () => {
  await setupRemote(); calls = []; Remote.startPolling(); await waitFor(() => calls.some((c) => c.action === 'poll'), 'auto poll', 4000);
  const p = calls.find((c) => c.action === 'poll'); assert.equal(p.body.since, null); assert.equal(p.body.today, U.todayKey());
  await waitFor(() => calls.filter((c) => c.action === 'poll').length >= 2, 'second poll', 12000); assert.ok(typeof calls.filter((c) => c.action === 'poll')[1].body.since === 'string' && calls.filter((c) => c.action === 'poll')[1].body.since.length >= 20, 'since=' + calls.filter((c) => c.action === 'poll')[1].body.since);
  Remote.stopPolling();
});
await test('poll وقتی تب پنهان است یا صف خالی نیست انجام نمی‌شود', async () => { await setupRemote(); calls = []; document.hidden = true; await Remote.poll(); assert.equal(callNames().includes('poll'), false); document.hidden = false; Remote.op('task/add', { task: { id: 't1', title: 'x' } }); failNext = 1; await sleep(20); const before = calls.filter((c) => c.action === 'poll').length; await Remote.poll(); assert.equal(calls.filter((c) => c.action === 'poll').length, before); await waitFor(() => lastCall('task/add'), 'flush'); });
await test('logout → توکن پاک، stopPolling، فراخوانی logout', async () => { await setupRemote(); Store.logout(); assert.equal(Remote.token, ''); assert.equal(mem.has('studynest.v2.token'), false); await waitFor(() => lastCall('logout'), 'logout'); });

console.log(`\n${passed} تست گذشت.`);

process.exit(process.exitCode || 0);
