/* ==========================================================================
   Study Nest — لایهٔ اتصال به سرور (PHP + MySQL در پوشهٔ api/)
   --------------------------------------------------------------------------
   • اگر api/ping پاسخ معتبر بدهد (بدون mod_rewrite: api/index.php?a=ping) «حالـت سرور» فعال می‌شود: ورود/ثبت‌نام،
     گروه‌ها، چت، استراحت، برنامه، کارها، جلسه‌ها، حضور و دستیار از MySQL می‌آیند و در آن ذخیره می‌شوند.
   • در غیر این صورت (فایل api وجود ندارد، config.php ساخته نشده، شبکه قطع است) سایت دقیقاً
     مثل قبل با localStorage کار می‌کند؛ هیچ قابلیتی از دست نمی‌رود.
   • Store همچنان منبع حقیقتِ رابط کاربری است: این لایه فقط state را از سرور «هیدریت/مرج» می‌کند
     و تغییرات محلی را به‌صورت صفِ عملیات (با تلاش مجدد) به سرور می‌فرستد.
   ========================================================================== */
'use strict';

const Remote = (() => {
  const TKEY = 'studynest.v2.token';
  const NOSEED = 'studynest.v2.noseed';
  const cfg = (typeof window !== 'undefined' && window.STUDYNEST_CONFIG) || {};
  let legacy = false;   // true = سرور آدرس تمیز را نمی‌فهمد (بدون mod_rewrite/.htaccess) → api/index.php?a=<action>
  /** آدرس API برای یک اکشن: پیش‌فرض «تمیز» (api/ping ، api/task/add)؛ با cfg.api یا در حالت قدیمی → ?a=<action> */
  function apiUrl(action) {
    if (cfg.api) { const sep = cfg.api.includes('?') ? '&' : '?'; return `${cfg.api}${sep}a=${encodeURIComponent(action)}`; }
    if (legacy) return `api/index.php?a=${encodeURIComponent(action)}`;
    return 'api/' + String(action).split('/').map(encodeURIComponent).join('/');
  }
  const ON_DESK_MS = 8000, IDLE_MS = 25000, PRESENCE_MIN_GAP = 15000;

  let enabled = false, probed = false;
  let token = (typeof localStorage !== 'undefined' && localStorage.getItem(TKEY)) || '';
  let queue = [], flushing = false, backoff = 0, offlineToasted = false;
  let pollTimer = null, pollInFlight = false, lastT = null;
  let lastPresence = '', lastPresenceAt = 0;

  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const onDesk = () => typeof App !== 'undefined' && App.current && (App.current() === '/desk' || App.current() === '/leaderboard' || App.current() === '/chat');   // روی میز، نفرات برتر و گفتگو: poll سریع‌تر

  /** فراخوانی API: همیشه JSON برمی‌گرداند؛ خطای شبکه/پارس → throw */
  async function call(action, payload = {}, { timeout = 12000, method = 'POST' } = {}) {
    const ctrl = new AbortController(); const t = setTimeout(() => ctrl.abort(), timeout);
    const send = () => fetch(apiUrl(action), {
      method, credentials: 'same-origin', signal: ctrl.signal,
      headers: Object.assign({ 'Content-Type': 'application/json' }, token ? { Authorization: 'Bearer ' + token } : {}),
      body: method === 'POST' ? JSON.stringify(payload || {}) : undefined,
    });
    try {
      let res = await send();
      if (!legacy && !cfg.api && res.status === 404) { legacy = true; res = await send(); }   // سرور rewrite ندارد → یک بار با آدرس قدیمی
      const text = await res.text();
      let json = null; try { json = JSON.parse(text); } catch (e) { throw new Error('bad-json'); }
      if (!json || typeof json !== 'object') throw new Error('bad-json');
      return json;
    } finally { clearTimeout(t); }
  }

  function toastOnce(msg, kind = 'warn') { if (offlineToasted) return; offlineToasted = true; try { U.toast(msg, kind, 4000); } catch (e) { /* */ } }
  function setToken(t) { token = t || ''; try { if (token) localStorage.setItem(TKEY, token); else localStorage.removeItem(TKEY); } catch (e) { /* */ } }

  // ---------------------------------------------------------------- probe
  /** قبل از App.init صدا زده می‌شود: تشخیص می‌دهد سرور فعال است یا نه */
  async function ready() {
    if (probed) return enabled;
    probed = true;
    if (cfg.disabled || typeof fetch !== 'function') return (enabled = false);
    const probe = async () => {
      const r = await call('ping', {}, { method: 'GET', timeout: 5000 });
      enabled = !!(r && r.ok && r.api === 'studynest' && r.db !== false);
      if (r && r.ok === false && r.error === 'db-unavailable') {   // سرور هست ولی دیتابیس نه → کاربر بداند چرا حالت محلی است
        const msg = `سرور پیدا شد ولی اتصال به دیتابیس برقرار نشد${r.code ? ' (کد ' + r.code + ')' : ''}؛ فعلاً حالت محلی فعال است. ` + (r.hint || '');
        try { console.warn('[Study Nest]', msg); if (typeof U !== 'undefined') U.toast(msg, 'warn', 9000); } catch (e) { /* */ }
      }
    };
    try { await probe(); }
    catch (e) {
      enabled = false;
      // سرور آدرس تمیز را نمی‌فهمد (پاسخ غیرِ JSON، مثلاً .htaccess/mod_rewrite نیست) → یک بار با آدرس قدیمی؛ خطای شبکه → نه
      if (!legacy && !cfg.api && e && e.message === 'bad-json') { legacy = true; try { await probe(); } catch (e2) { enabled = false; } }
    }
    if (enabled) { try { localStorage.setItem(NOSEED, '1'); } catch (e) { /* */ } }   // در حالت سرور، دادهٔ نمونهٔ محلی ساخته نمی‌شود
    return enabled;
  }

  /** بعد از Store.load(): با توکنِ ذخیره‌شده وارد می‌شود، یا حساب محلی را به سرور منتقل می‌کند */
  async function afterLoad() {
    if (!enabled) return;
    if (token) {
      try {
        const r = await call('bootstrap', { today: U.todayKey() });
        if (r.ok) { Store.hydrate(r.state, r.user); startPolling(); return; }
        if (r.error === 'unauthorized') setToken('');
      } catch (e) { return; /* شبکه قطع: همین‌طور با کش محلی ادامه می‌دهیم */ }
    }
    const me = Store.me();
    if (me && !me.sample) {
      // انتقال حساب محلی (localStorage) به سرور — فقط اگر این نام کاربری روی سرور نباشد
      const raw = Store.raw;
      const payload = { user: { id: me.id, username: me.username, name: me.name, passHash: me.passHash, grade: me.grade, school: me.school, city: me.city, email: me.email, phone: me.phone, avatar: me.avatar, clockStyle: me.clockStyle, dailyGoalMin: me.dailyGoalMin, createdAt: me.createdAt },
        plan: raw.plans[me.id] || undefined, tasks: raw.customTasks[me.id] || [], learned: raw.learned[me.id] || [], sessions: (raw.sessions[me.id] || []).slice(-500) };
      try {
        const r = await call('claim', payload, { timeout: 20000 });
        if (r.ok) { setToken(r._token); Store.hydrate(r.state, r.user); startPolling(); U.toast('حساب و داده‌های محلی‌ات به سرور منتقل شد ✅', 'success', 5000); return; }
        if (r.error === 'exists') { Store.logout(); U.toast(`حساب «${me.username}» از قبل روی سرور هست؛ با رمز عبورت وارد شو.`, 'info', 6000); return; }
        enabled = false;   // سرور جواب داد ولی انتقال ممکن نشد → این نشست محلی می‌ماند
      } catch (e) { enabled = false; }
    }
  }

  // ---------------------------------------------------------------- auth
  async function register(p) { const r = await call('register', p); if (r.ok) { setToken(r._token); Store.hydrate(r.state, r.user); startPolling(); } return r; }
  async function login(username, pass) { const r = await call('login', { username, pass }); if (r.ok) { setToken(r._token); Store.hydrate(r.state, r.user); startPolling(); } return r; }
  function logout() { if (!token) return; const t = token; setToken(''); stopPolling(); call('logout', {}).catch(() => {}); void t; }

  // ---------------------------------------------------------------- صف عملیات (write-behind)
  function op(action, payload) {
    if (!enabled || !token) return;
    queue.push({ action, payload });
    flush();
  }
  async function flush() {
    if (flushing) return; flushing = true;
    while (queue.length) {
      const { action, payload } = queue[0];
      try {
        const r = await call(action, payload);
        if (r && r.ok === false && r.error === 'unauthorized') { setToken(''); queue = []; stopPolling(); toastOnce('نشست شما روی سرور پایان یافته؛ دوباره وارد شو.', 'warn'); break; }
        if (r && r.ok === false && typeof r.error === 'string' && !/^(group-not-found|break-not-found|method-not-allowed|unknown-action)$/.test(r.error)) { try { U.toast(r.error, 'warn'); } catch (e) { /* */ } }
        queue.shift(); backoff = 0; offlineToasted = false;
      } catch (e) {
        backoff = backoff ? Math.min(backoff * 2, 15000) : 800;
        toastOnce('اتصال به سرور برقرار نشد؛ تغییرات بعداً خودکار همگام می‌شود.', 'warn');
        await sleep(backoff);
      }
    }
    flushing = false;
  }

  /** حضور سر میز: هر ۴ ثانیه از desk.js صدا زده می‌شود؛ فقط اگر تغییر کرده یا ۱۵ ثانیه گذشته بفرست */
  function presence(patch) {
    const key = JSON.stringify(patch);
    if (key === lastPresence && Date.now() - lastPresenceAt < PRESENCE_MIN_GAP) return;
    lastPresence = key; lastPresenceAt = Date.now();
    op('presence/set', patch);
  }

  // ---------------------------------------------------------------- poll
  async function poll() {
    if (!enabled || !token || pollInFlight || flushing || queue.length || (typeof document !== 'undefined' && document.hidden)) return;
    pollInFlight = true;
    try {
      const r = await call('poll', { since: lastT, today: U.todayKey() }, { timeout: 10000 });
      if (r.ok) { lastT = r.t; Store.mergeRemote(r); }
      else if (r.error === 'unauthorized') { setToken(''); stopPolling(); }
    } catch (e) { /* شبکه: دور بعد */ }
    pollInFlight = false;
  }
  function startPolling() { stopPolling(); const tick = () => { poll(); pollTimer = setTimeout(tick, onDesk() ? ON_DESK_MS : IDLE_MS); }; pollTimer = setTimeout(tick, 1200); }
  function stopPolling() { if (pollTimer) clearTimeout(pollTimer); pollTimer = null; }
  if (typeof document !== 'undefined') document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });

  return {
    ready, afterLoad, call, op, presence, login, register, logout, poll, startPolling, stopPolling,
    get enabled() { return enabled; }, get token() { return token; }, get pending() { return queue.length; }, get api() { return apiUrl(''); },
    /** فقط برای تست */ _reset() { probed = false; enabled = false; legacy = false; token = ''; queue = []; backoff = 0; lastT = null; lastPresence = ''; lastPresenceAt = 0; offlineToasted = false; },
  };
})();
