/* ==========================================================================
   Study Nest — لایهٔ داده: حساب‌ها، گروه‌ها، برنامه‌ها، جلسات مطالعه، یادگیری دستیار
   همه‌چیز در localStorage ذخیره می‌شود و بین تب‌های مرورگر همگام می‌ماند
   (پس «گروه واقعی» با چند حساب در چند تب همان مرورگر قابل آزمایش است).
   ========================================================================== */
'use strict';

const Store = (() => {
  const KEY = 'studynest.v2.state';
  const PKEY = 'studynest.v2.presence';
  const AVATAR_COLORS = ['#8b5cf6', '#06b6d4', '#10b981', '#f59e0b', '#ef4444', '#ec4899', '#6366f1', '#14b8a6'];

  let state = null;
  let presence = {};
  const listeners = new Set();

  // ---------------------------------------------------------------- load/save
  function load() {
    try { state = JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (e) { state = null; }
    try { presence = JSON.parse(localStorage.getItem(PKEY) || '{}') || {}; } catch (e) { presence = {}; }
    if (!state || !state.users) { state = seed(); save(); }
  }
  let quotaWarned = false;
  function persist(key, val) {
    try { localStorage.setItem(key, val); }
    catch (e) {   // پر شدن فضای localStorage نباید جریان کار را بشکند
      if (!quotaWarned) { quotaWarned = true; try { console.warn('[Study Nest] ذخیرهٔ محلی ناموفق:', e && e.name); if (typeof U !== 'undefined') U.toast('فضای ذخیره‌سازی مرورگر پر شده است؛ ممکن است بعضی تغییرات ذخیره نشوند.', 'warn', 6000); } catch (e2) { /* */ } }
    }
  }
  function save() { persist(KEY, JSON.stringify(state)); }
  function savePresence() { persist(PKEY, JSON.stringify(presence)); }

  function onChange(cb) { listeners.add(cb); return () => listeners.delete(cb); }
  function emit(src) { Array.from(listeners).forEach((cb) => { try { cb(src); } catch (e) { console.error(e); } }); }  // کپی می‌گیریم تا ثبت/حذف شنونده حین پیمایش حلقه نسازد

  /** حالت سرور فعال است؟ (api/ + MySQL) — وگرنه همه‌چیز مثل قبل محلی است */
  const server = () => typeof Remote !== 'undefined' && Remote.enabled;                 // سرور فعال است (برای ورود/ثبت‌نام)
  const remote = () => server() && !!Remote.token;                                         // وارد شده روی سرور (برای همگام‌سازی تغییرات)
  const sync = (action, payload) => { if (remote()) Remote.op(action, payload); };

  /** جایگزینی کامل state با دادهٔ سرور (پس از ورود/ثبت‌نام/انتقال حساب/bootstrap) */
  function hydrate(remoteState, user) {
    const base = { v: 2, createdAt: nowISO(), session: { userId: user ? user.id : null, at: nowISO() }, users: {}, groups: {}, plans: {}, customTasks: {}, sessions: {}, daily: {}, learned: {}, celebrations: {}, lastCelebrated: null, lastDaySeen: todayKey(), sampleCleared: true, remote: true };
    state = Object.assign(base, remoteState || {});
    state.users = state.users || {}; if (user) state.users[user.id] = user;
    state.session = { userId: user ? user.id : null, at: nowISO() };
    presence = {}; save(); savePresence();
  }

  /** ادغام پاسخ poll: گروه‌ها/کاربران/آمار/جشن از سرور، چت فقط پیام‌های جدید، حضور جدا */
  function mergeRemote(d) {
    if (!state || !d) return false;
    const snap = () => JSON.stringify([state.users, Object.keys(state.groups), state.groups, state.daily, state.celebrations]);
    const before = snap();
    if (d.users) for (const [id, u] of Object.entries(d.users)) state.users[id] = Object.assign({}, state.users[id] || {}, u);   // فیلدهایی که سرور نمی‌فرستد (ایمیل/تلفن self) حفظ شوند
    if (d.groups) {
      for (const [gid, g] of Object.entries(d.groups)) {
        const old = state.groups[gid];
        if (old && Array.isArray(old.chat)) {
          if (Array.isArray(g.chat)) { const have = new Set(old.chat.map((m) => m.id)); g.chat = old.chat.concat(g.chat.filter((m) => !have.has(m.id))).slice(-300); }
          else g.chat = old.chat;                       // گروه‌های غیرعضو: سرور چت نمی‌فرستد
        } else if (!Array.isArray(g.chat)) g.chat = g.chat || [];
        state.groups[gid] = g;
      }
      for (const gid of Object.keys(state.groups)) if (!(gid in d.groups)) delete state.groups[gid];   // حذف‌شده روی سرور
    }
    if (d.daily) Object.assign(state.daily, d.daily);
    if (d.celebrations) { Object.assign(state.celebrations, d.celebrations); if (d.lastCelebrated) state.lastCelebrated = d.lastCelebrated; }
    const changed = before !== snap();
    if (changed) save();
    if (d.presence) {
      const prev = JSON.stringify(presence);
      presence = d.presence;
      // «at» حضور ساعتِ سرور است؛ اگر ساعت دستگاه کاربر جلو/عقب باشد TTL ۹۰ ثانیه‌ای اشتباه می‌شد → به ساعت همین دستگاه تبدیل می‌کنیم
      const st = d.t ? Date.parse(d.t) : NaN;
      if (Number.isFinite(st)) { const off = Date.now() - st; if (Math.abs(off) > 5000) for (const p of Object.values(presence)) if (p && typeof p.at === 'number') p.at += off; }
      const presenceChanged = JSON.stringify(presence) !== prev;
      savePresence();
      if (presenceChanged) emit('presence');   // فقط وقتی واقعاً چیزی عوض شده (نه هر poll)
    }
    if (changed) emit('external');
    return changed;
  }

  /** تغییرات تب‌های دیگر را اعمال کن */
  window.addEventListener('storage', (e) => {
    if (e.key === KEY) { const prev = JSON.stringify(state); load(); if (JSON.stringify(state) !== prev) emit('external'); }
    if (e.key === PKEY) { try { presence = JSON.parse(e.newValue || '{}') || {}; } catch (err) { /* ignore */ } emit('presence'); }
  });

  // ---------------------------------------------------------------- helpers
  const nowISO = () => new Date().toISOString();
  const todayKey = () => U.dateKey(new Date());

  function defaultAvatar(seed) {
    const h = U.hash(seed || 'x');
    return { skin: h % 6, hair: (h >> 3) % 5, hairColor: (h >> 6) % 7, shirt: (h >> 9) % 8, glasses: (h >> 12) % 4 === 0 ? 1 : 0, phones: (h >> 15) % 3 === 0 ? 1 : 0 };
  }

  function me() { const id = state.session && state.session.userId; return id ? state.users[id] || null : null; }
  const user = (id) => state.users[id] || null;
  const userName = (id) => (state.users[id] ? state.users[id].name : 'کاربر حذف‌شده');

  // ---------------------------------------------------------------- auth
  async function register({ username, name, pass, grade }) {
    const un = U.normalize(username).replace(/\s+/g, '');
    if (un.length < 3) return { ok: false, error: 'نام کاربری باید حداقل ۳ حرف باشد.' };
    if (Object.values(state.users).some((u) => U.normalize(u.username).replace(/\s+/g, '') === un)) return { ok: false, error: 'این نام کاربری قبلاً گرفته شده.' };
    if (!name || !name.trim()) return { ok: false, error: 'نام نمایشی را وارد کن.' };
    if (!pass || pass.length < 4) return { ok: false, error: 'رمز عبور باید حداقل ۴ کاراکتر باشد.' };
    const id = U.uid('u');
    if (server()) {   // حالت سرور: حساب در MySQL ساخته می‌شود (رمز با password_hash) و state از سرور می‌آید
      const r = await Remote.register({ id, username: un, name: name.trim(), pass, grade: grade || 'دوازدهم', avatar: defaultAvatar(un), clockStyle: 'digital', dailyGoalMin: 180 });
      return r && r.ok ? { ok: true, id: r.id || id } : { ok: false, error: (r && r.error) || 'ثبت‌نام روی سرور انجام نشد.' };
    }
    state.users[id] = {
      id, username: un, name: name.trim(), passHash: await U.hashPass(pass), grade: grade || 'دوازدهم',
      school: '', city: '', email: '', phone: '', avatar: defaultAvatar(un), clockStyle: 'digital', dailyGoalMin: 180,
      createdAt: nowISO(), lastLogin: nowISO(), sample: false,
    };
    state.session = { userId: id, at: nowISO() };   // پس از ثبت‌نام، خودکار وارد می‌شود
    save(); return { ok: true, id };
  }
  async function login(username, pass) {
    const un = U.normalize(username).replace(/\s+/g, '');
    if (server()) { const r = await Remote.login(username, pass); return r && r.ok ? { ok: true, id: r.id } : { ok: false, error: (r && r.error) || 'نام کاربری یا رمز عبور درست نیست.' }; }
    const u = Object.values(state.users).find((x) => U.normalize(x.username).replace(/\s+/g, '') === un);
    if (!u || u.passHash !== await U.hashPass(pass)) return { ok: false, error: 'نام کاربری یا رمز عبور درست نیست.' };
    u.lastLogin = nowISO();
    state.session = { userId: u.id, at: nowISO() };
    save(); return { ok: true, id: u.id };
  }
  function logout() { if (server()) Remote.logout(); state.session = { userId: null }; presence = {}; save(); savePresence(); }
  function updateUser(id, patch) { if (state.users[id]) { Object.assign(state.users[id], patch); save(); sync('user/update', { patch }); } }

  // ---------------------------------------------------------------- groups
  function createGroup({ name, desc, conditions }, managerId) {
    let code = U.groupCode();
    while (Object.values(state.groups).some((g) => g.code === code)) code = U.groupCode();
    const id = U.uid('g');
    state.groups[id] = {
      id, code, name: name.trim(), desc: desc || '', managerId, memberIds: [managerId], pending: [],
      conditions: Object.assign({ minDailyMin: 60, maxBreakMin: 15, chatRules: true, focusMode: false }, conditions || {}),
      chat: [{ id: U.uid('m'), system: true, text: `گروه «${name.trim()}» ساخته شد. کد گروه: ${code}`, at: nowISO() }],
      createdAt: nowISO(),
    };
    save(); sync('group/create', { group: { id, code, name: name.trim(), desc: desc || '', conditions: state.groups[id].conditions, chat: state.groups[id].chat } }); return state.groups[id];
  }
  const group = (id) => state.groups[id] || null;
  const groupsOf = (userId) => Object.values(state.groups).filter((g) => g.memberIds.includes(userId));
  const pendingOf = (userId) => Object.values(state.groups).filter((g) => g.pending.some((p) => p.userId === userId));
  function requestJoin(groupId, userId, note) {
    const g = state.groups[groupId]; if (!g) return false;
    if (g.memberIds.includes(userId)) return false;
    if (!g.pending.some((p) => p.userId === userId)) g.pending.push({ userId, note: note || '', at: nowISO() });
    save(); sync('group/join', { groupId, note: note || '' }); return true;
  }
  function decideJoin(groupId, userId, accept) {
    const g = state.groups[groupId]; if (!g) return false;
    g.pending = g.pending.filter((p) => p.userId !== userId);
    if (accept && !g.memberIds.includes(userId)) {
      g.memberIds.push(userId);
      g.chat.push({ id: U.uid('m'), system: true, text: `${userName(userId)} به گروه پیوست.`, at: nowISO() });
    }
    save(); sync('group/decide', { groupId, userId, accept: !!accept }); return true;
  }
  function leaveGroup(groupId, userId) {
    const g = state.groups[groupId]; if (!g) return false;
    g.memberIds = g.memberIds.filter((x) => x !== userId);
    g.chat.push({ id: U.uid('m'), system: true, text: `${userName(userId)} گروه را ترک کرد.`, at: nowISO() });
    save(); sync('group/leave', { groupId }); return true;
  }
  function updateGroup(groupId, patch) { if (state.groups[groupId]) { Object.assign(state.groups[groupId], patch); save(); sync('group/update', { id: groupId, patch }); } }
  function chat(groupId, msg) {
    const g = state.groups[groupId]; if (!g) return null;
    const m = Object.assign({ id: U.uid('m'), at: nowISO() }, msg);
    g.chat.push(m); if (g.chat.length > 300) g.chat = g.chat.slice(-300);
    save(); sync('chat/send', { groupId, id: m.id, text: m.text, system: !!m.system, at: m.at }); return m;
  }

  // ---------------------------------------------------------------- plans & tasks
  const plan = (userId) => state.plans[userId] || null;
  function savePlan(userId, plan) { state.plans[userId] = plan; state.customTasks[userId] = state.customTasks[userId] || []; save(); sync('plan/save', { plan }); }
  function setSlotDone(userId, slotId, done) {
    const p = state.plans[userId]; if (!p) return;
    for (const d of p.days) { const s = d.slots.find((x) => x.id === slotId); if (s) { s.done = !!done; save(); sync('plan/slot', { slotId, done: !!done }); return; } }
  }
  function customTasks(userId, day) {
    const arr = state.customTasks[userId] || [];
    return day ? arr.filter((t) => t.date === day) : arr;
  }
  function addTask(userId, { title, minutes, date, subject }) {
    state.customTasks[userId] = state.customTasks[userId] || [];
    const t = { id: U.uid('t'), title: title.trim(), minutes: minutes || 30, date: date || todayKey(), subject: subject || 'عمومی', done: false, at: nowISO() };
    state.customTasks[userId].push(t); save(); sync('task/add', { task: t }); return t;
  }
  function setTaskDone(userId, taskId, done) {
    const t = (state.customTasks[userId] || []).find((x) => x.id === taskId); if (t) { t.done = !!done; save(); sync('task/done', { id: taskId, done: !!done }); }
  }
  function removeTask(userId, taskId) {
    state.customTasks[userId] = (state.customTasks[userId] || []).filter((x) => x.id !== taskId); save(); sync('task/remove', { id: taskId });
  }
  /** کارهای یک روز: اسلات‌های برنامه + کارهای دستی */
  function dayTasks(userId, day) {
    const p = state.plans[userId];
    const slots = [];
    if (p) for (const d of p.days) if (d.date === day) for (const s of d.slots) if (s.kind !== 'break') slots.push(Object.assign({ _plan: true }, s));
    slots.sort((a, b) => U.timeToMin(a.start) - U.timeToMin(b.start));
    return slots.concat(customTasks(userId, day).map((t) => Object.assign({ _custom: true, kind: 'task' }, t)));
  }

  // ---------------------------------------------------------------- sessions
  function addSession(userId, { start, end, groupId = null, taskId = null }) {
    const minutes = Math.max(1, Math.round((end - start) / 60000));
    const day = U.dateKey(new Date(start));
    state.sessions[userId] = state.sessions[userId] || [];
    state.sessions[userId].push({ id: U.uid('s'), start, end, minutes, groupId, taskId, day });
    if (state.sessions[userId].length > 500) state.sessions[userId] = state.sessions[userId].slice(-500);
    state.daily[day] = state.daily[day] || {};
    state.daily[day][userId] = (state.daily[day][userId] || 0) + minutes;
    save(); sync('session/add', { session: state.sessions[userId][state.sessions[userId].length - 1] }); return minutes;
  }
  const sessionsOf = (userId) => state.sessions[userId] || [];
  const dayMinutes = (userId, day = todayKey()) => (state.daily[day] && state.daily[day][userId]) || 0;
  const daySessions = (userId, day = todayKey()) => sessionsOf(userId).filter((s) => s.day === day).length;
  const weekMinutes = (userId, endDay = todayKey()) => {
    let m = 0; for (let i = 0; i < 7; i++) m += dayMinutes(userId, U.addDays(endDay, -i)); return m;
  };
  const allDayStats = (day = todayKey()) => state.daily[day] || {};

  // ---------------------------------------------------------------- presence (میز)
  function setPresence(userId, patch) {
    presence[userId] = Object.assign({ at: Date.now() }, presence[userId] || {}, patch); savePresence();
    if (remote()) Remote.presence({ studyingSince: presence[userId].studyingSince ?? null, groupId: presence[userId].groupId ?? null, onBreak: !!presence[userId].onBreak });
  }
  function getPresence(userId) { const p = presence[userId]; if (!p) return null; if (Date.now() - (p.at || 0) > 90_000) return null; return p; }
  const clearPresence = (userId) => { delete presence[userId]; savePresence(); sync('presence/clear', {}); };
  const allPresence = () => presence;

  // ---------------------------------------------------------------- یادگیری دستیار
  function learn(userId, q, a) {
    state.learned[userId] = state.learned[userId] || [];
    state.learned[userId].push({ id: U.uid('k'), q, a, at: nowISO() });
    save(); sync('assistant/learn', { entry: state.learned[userId][state.learned[userId].length - 1] });
  }
  const learned = (userId) => state.learned[userId] || [];
  function forget(userId, kid) { state.learned[userId] = learned(userId).filter((k) => k.id !== kid); save(); sync('assistant/forget', { id: kid }); }

  // ---------------------------------------------------------------- جشن پایان روز
  function setCelebration(day, list) { state.celebrations[day] = list; state.lastCelebrated = day; save(); sync('celebration/set', { day, list }); }

  // ---------------------------------------------------------------- نمونه‌ها
  function clearSamples() {
    for (const id of Object.keys(state.users)) if (state.users[id].sample) delete state.users[id];
    for (const id of Object.keys(state.groups)) if (state.groups[id].sample) delete state.groups[id];
    for (const day of Object.keys(state.daily)) for (const uid of Object.keys(state.daily[day])) if (!state.users[uid]) delete state.daily[day][uid];
    state.sampleCleared = true; save();
  }

  function seed() {
    const s = {
      v: 2, createdAt: nowISO(), session: { userId: null },
      users: {}, groups: {}, plans: {}, customTasks: {}, sessions: {}, daily: {}, learned: {}, celebrations: {},
      lastCelebrated: null, lastDaySeen: todayKey(),
    };
    if (localStorage.getItem('studynest.v2.noseed')) return s;

    const mk = (username, name, grade, school, city, extra) => {
      const id = U.uid('su');
      s.users[id] = Object.assign({
        id, username, name, passHash: 'sample', grade, school, city, email: '', phone: '', avatar: defaultAvatar(username),
        clockStyle: Math.random() < 0.5 ? 'digital' : 'analog', dailyGoalMin: 180, createdAt: nowISO(), sample: true,
      }, extra || {});
      return id;
    };
    const sara = mk('sara.m', 'سارا محمدی', 'دوازدهم ریاضی', 'دفتر شماره ۲', 'تهران', { clockStyle: 'digital' });
    const amir = mk('amir.r', 'امیرحسین رضایی', 'یازدهم تجربی', 'شهید بهشتی', 'اصفهان', { clockStyle: 'analog' });
    const negar = mk('negar.k', 'نگار کریمی', 'دوازدهم تجربی', 'فرزانگان', 'شیراز', { clockStyle: 'digital' });
    const kian = mk('kian.m', 'کیان مرادی', 'دهم', 'انرژی اتمی', 'مشهد', { clockStyle: 'analog' });
    const yalda = mk('yalda.a', 'یلدا احمدی', 'کنکوری', 'آموزشگاه مهر', 'تبریز', { clockStyle: 'digital' });
    const salib = mk('saleh.n', 'محمدصالح نوری', 'نهم', 'شهید رجایی', 'کرج', { clockStyle: 'digital' });

    const mkGroup = (name, desc, managerId, memberIds, conditions, chatLines) => {
      const id = U.uid('sg');
      s.groups[id] = {
        id, code: U.groupCode(), name, desc, managerId, memberIds: [managerId, ...memberIds], pending: [],
        conditions: Object.assign({ minDailyMin: 60, maxBreakMin: 15, chatRules: true, focusMode: false }, conditions),
        chat: [{ id: U.uid('m'), system: true, text: `گروه «${name}» ساخته شد.`, at: nowISO() }, ...chatLines],
        createdAt: nowISO(), sample: true,
      };
      return id;
    };
    const t = Date.now();
    const line = (uid_, text, minsAgo) => ({ id: U.uid('m'), userId: uid_, text, at: new Date(t - minsAgo * 60000).toISOString() });
    const g1 = mkGroup('شب‌های امتحان ریاضی', 'حل تست حسابان و مثلثات، هر شب ۲۰ تا ۲۲', sara, [amir, kian], { minDailyMin: 90, maxBreakMin: 10 },
      [line(amir, 'سلام بچه‌ها، امروز فصل مثلثات رو تموم کنیم؟', 42), line(sara, 'آره، من تست ۱ تا ۲۰ رو حل کردم، جواب‌ها رو هم می‌ذارم.', 30), line(kian, 'عالیه، من هم از تابع شروع می‌کنم 📚', 12)]);
    const g2 = mkGroup('میز زیست کنکور', 'مرور فصل به فصل زیست + خلاصه‌نویسی', negar, [yalda, salib], { minDailyMin: 120, maxBreakMin: 15, focusMode: true },
      [line(yalda, 'فصل سلول رو خوندم، سؤال ۱۲ تست رو می‌فرستم.', 95), line(negar, 'مرسی! فردا مرور مشترک ساعت ۶ عصر.', 60)]);
    const g3 = mkGroup('انگلیسی هر روز', 'روتین روزانهٔ لغت و ریدینگ', kian, [], { minDailyMin: 30, maxBreakMin: 10 },
      [line(kian, 'امروز ۴۰ لغت جدید 🎯', 200)]);

    // آمار مطالعهٔ نمونه برای امروز و ۶ روز قبل
    const base = { [sara]: 215, [amir]: 95, [negar]: 248, [kian]: 160, [yalda]: 60, [salib]: 130 };
    for (let i = 0; i < 7; i++) {
      const day = U.addDays(todayKey(), -i);
      s.daily[day] = {};
      for (const [id, m] of Object.entries(base)) s.daily[day][id] = i === 0 ? m : U.randInt(30, 260);
    }
    return s;
  }

  return {
    load, save, onChange, hydrate, mergeRemote, AVATAR_COLORS, defaultAvatar, server, remote,
    me, user, userName, register, login, logout, updateUser,
    createGroup, group, groupsOf, pendingOf, requestJoin, decideJoin, leaveGroup, updateGroup, chat,
    plan, savePlan, setSlotDone, customTasks, addTask, setTaskDone, removeTask, dayTasks,
    addSession, sessionsOf, dayMinutes, daySessions, weekMinutes, allDayStats,
    setPresence, getPresence, clearPresence, allPresence,
    learn, learned, forget, setCelebration,
    clearSamples,
    get raw() { return state; },
  };
})();
