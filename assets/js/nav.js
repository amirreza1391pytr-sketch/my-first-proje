/* ==========================================================================
   DarsBox — ناوبری بدون رفرش (SPA-like)
   • کلیک روی پیوندهای داخلی → fetch همان آدرس با هدر X-DarsBox-Partial → سرور فقط محتوای
     صفحه را برمی‌گرداند (JSON: html/flash/title/heading/page/scripts/nav/running_since)
   • فقط #pageRoot (و #flashRoot) جایگزین می‌شوند؛ سایدبار/نوار بالا/پوسته ثابت می‌مانند
   • History API (Back/Forward) با بازیابی موقعیت اسکرول، لغو درخواست قبلی (AbortController)،
     جلوگیری از درخواست تکراری، وضعیت بارگذاری (نوار پیشرفت) و وضعیت خطا (کارت «تلاش دوباره»)
   • SN.page(fn): ثبت راه‌انداز صفحه‌ها؛ بعد از هر جابه‌جایی دوباره اجرا می‌شود (پیش‌از آن
     cleanupِ برگردانده‌شده اجرا می‌شود تا تایمر/نظرسنجی صفحهٔ قبلی متوقف شود)
   همه‌چیز با fetch استاندارد؛ بدون کتابخانه؛ سازگار با CSP (بدون eval/inline).
   ========================================================================== */
'use strict';
window.SN = window.SN || {};
(function (SN) {
  const HEADER = 'X-DarsBox-Partial';
  const PAGES = [];            // راه‌اندازهای ثبت‌شدهٔ صفحه‌ها
  const pendingPages = [];     // راه‌اندازهایی که حین رندر جاری (اسکریپت تازه‌بارگذاری‌شده) ثبت می‌شوند
  let cleanups = [];
  let booted = false, rendering = false, seq = 0, ctrl = null;
  let progressTimer = null, barEl = null;

  const $ = SN.$ || ((s, r) => (r || document).querySelector(s));
  const $$ = SN.$$ || ((s, r) => Array.from((r || document).querySelectorAll(s)));
  const esc = SN.esc || String;

  /* ---------------------------------------------------------------- راه‌اندازهای صفحه */
  function safeCall(fn) { try { return fn(); } catch (e) { if (window.console) { console.error('[DarsBox page]', e); } return undefined; } }
  function runOne(fn) { const c = safeCall(fn); if (typeof c === 'function') { cleanups.push(c); } }
  /** SN.page(init) → init() می‌تواند یک تابع پاک‌سازی (cleanup) برگرداند */
  SN.page = function (fn) {
    PAGES.push(fn);
    if (!booted) { return fn; }
    if (rendering) { pendingPages.push(fn); } else { runOne(fn); }
    return fn;
  };
  /** اجرای دوبارهٔ همهٔ راه‌اندازها (برای محتوای تازهٔ تب‌های تنبل) */
  SN.runPages = function () { const old = cleanups; cleanups = []; old.forEach((c) => safeCall(c)); PAGES.forEach(runOne); };

  /* ---------------------------------------------------------------- ابزارها */
  const root = () => document.getElementById('pageRoot');
  const layout = () => { const b = document.body.classList; return b.contains('app') ? 'app' : (b.contains('bare') ? 'bare' : ''); };
  /** مسیر بدون پایهٔ نصب ('/study/rooms' → '/rooms') */
  function rel(pathname) { const base = SN.base || ''; if (base !== '' && pathname.indexOf(base + '/') === 0) { return pathname.slice(base.length); } if (base !== '' && pathname === base) { return '/'; } return pathname; }
  /** آدرس‌هایی که بدون رفرش کامل باز می‌شوند */
  function allowed(pathname) {
    const lay = layout(); if (!lay) { return false; }
    if (/^\/(install|offline|pwa-diag|manifest\.webmanifest|api)(\/|$)/.test(pathname)) { return false; }
    if (/\.(png|jpe?g|gif|webp|svg|ico|css|js|json|webmanifest|txt|pdf|zip|csv)(\?|$)/i.test(pathname)) { return false; }
    if (lay === 'bare') { return /^\/(login|register|articles(\/|$))/.test(pathname); }
    if (lay === 'app' && /^\/articles(\/|$)/.test(pathname)) { return false; }   // مقالات در بخش اصلی (خارج از پنل) رندر می‌شود
    return true;
  }
  function scriptPresent(src) {
    const path = new URL(src, location.href).pathname;
    return Array.prototype.some.call(document.scripts, (s) => { if (!s.src) { return false; } try { return new URL(s.src, location.href).pathname === path; } catch (e) { return false; } });
  }
  /** بارگذاری اسکریپت‌های اختصاصی صفحهٔ مقصد که هنوز بار نشده‌اند (فقط همان‌مبدأ؛ CSP script-src 'self') */
  function loadScripts(list) {
    const urls = (list || []).filter((u) => u && !scriptPresent(u));
    return Promise.all(urls.map((u) => new Promise((resolve) => {
      const el = document.createElement('script'); el.src = u; el.async = true;
      el.onload = () => resolve(true); el.onerror = () => resolve(false);
      document.head.appendChild(el);
    })));
  }
  function saveScroll() { try { history.replaceState(Object.assign({}, history.state || {}, { scrollY: window.scrollY }), '', location.href); } catch (e) { /* ignore */ } }
  function setActiveNav(key) {   // هر دو ناوبری: سایدبار (دسکتاپ) و نوار پایین (موبایل) — فقط یکی نمایش داده می‌شود
    $$('[data-nav]').forEach((a) => {
      const on = !!key && a.getAttribute('data-nav') === key;
      a.classList.toggle('is-active', on);
      if (on) { a.setAttribute('aria-current', 'page'); } else { a.removeAttribute('aria-current'); }
    });
  }

  /* ---------------------------------------------------------------- وضعیت بارگذاری */
  function loading(on) {
    document.body.classList.toggle('is-nav-loading', on);
    const r = root(); if (r) { r.setAttribute('aria-busy', on ? 'true' : 'false'); }
    if (on) { progressTimer = setTimeout(showBar, 120); } else { clearTimeout(progressTimer); hideBar(); }
  }
  function showBar() {
    if (barEl) { return; }
    barEl = document.createElement('div'); barEl.className = 'nav-progress'; barEl.setAttribute('aria-hidden', 'true');
    document.body.appendChild(barEl);
    requestAnimationFrame(() => { if (barEl) { barEl.classList.add('is-running'); } });
  }
  function hideBar() {
    if (!barEl) { return; }
    const b = barEl; barEl = null; b.classList.remove('is-running'); b.classList.add('is-done');
    setTimeout(() => b.remove(), 360);
  }

  /* ---------------------------------------------------------------- وضعیت خطا (Error State مشترک) */
  const MESSAGES = {
    'not-found': 'صفحه‌ای که دنبالش بودی پیدا نشد یا جابه‌جا شده است.',
    'forbidden': 'اجازهٔ ورود به این بخش را نداری.',
    'server-error': 'مشکلی در سرور پیش آمد؛ کمی بعد دوباره امتحان کن.',
    offline: 'اینترنت قطع است؛ بعد از اتصال دوباره تلاش کن. تایمر مطالعه‌ات متوقف نشده.',
    'not-installed': 'برنامه نصب نشده است (تنظیمات پایگاه داده یا جدول‌ها ناقص است).',
    csrf: 'نشست امنیتی منقضی شده؛ صفحه را دوباره بارگذاری کن.',
    'method-not-allowed': 'این آدرس با متد درخواستی پشتیبانی نمی‌شود.',
  };
  SN.navErrorHtml = function (url, err) {
    const d = (err && err.data) || {};
    let key = d.error || '';
    if (!key && err && err.name === 'TypeError') { key = 'offline'; }
    if (!key && err && err.name === 'AbortError') { key = 'offline'; }
    const msg = MESSAGES[key] || 'ارتباط با سرور برقرار نشد یا پاسخ نامعتبر بود.';
    return '<div class="nav-error card" role="alert"><div class="empty-icon">' + SN.icon('alert') + '</div><h3>این بخش بارگذاری نشد</h3><p class="muted">' + esc(msg) + '</p>' +
      '<div class="inline-row"><button type="button" class="btn btn-primary pressable" data-nav-retry>' + SN.icon('refresh') + ' تلاش دوباره</button>' +
      '<a class="btn btn-ghost" href="' + esc(url) + '">بارگذاری کامل صفحه</a></div></div>';
  };
  function showError(abs, err) {
    const r = root(); if (!r) { location.href = abs.href; return; }
    r.innerHTML = SN.navErrorHtml(abs.href, err);
    const b = r.querySelector('[data-nav-retry]'); if (b) { b.addEventListener('click', () => { go(abs.href, { replace: true }); }); }
    if (SN.toast && err && err.data && err.data.error === 'not-installed') { SN.toast(MESSAGES['not-installed'], 'error'); }
  }

  /* ---------------------------------------------------------------- رندر پاسخ بخشی */
  function render(data, abs) {
    const r = root(); if (!r) { location.href = abs.href; return; }
    rendering = true; pendingPages.length = 0;
    const old = cleanups; cleanups = []; old.forEach((c) => safeCall(c));
    r.classList.remove('is-nav-error');
    r.innerHTML = data.html;
    const fr = document.getElementById('flashRoot'); if (fr) { fr.innerHTML = data.flash || ''; }
    if (data.title) { document.title = data.title; }
    const h = document.getElementById('pageTitle'); if (h && data.heading) { h.textContent = data.heading; }
    if (typeof data.page === 'string') { document.body.setAttribute('data-page', data.page); }
    if (typeof data.running_since !== 'undefined') {
      const cur = document.body.getAttribute('data-running-since') || '', next = data.running_since || '';
      document.body.setAttribute('data-running-since', next);
      const pr = r.querySelector('[data-running-since]'); if (pr) { pr.setAttribute('data-running-since', next); }
      if (next !== cur && typeof SN.setRunning === 'function') { SN.setRunning(next || null, null); }
    }
    setActiveNav(data.nav || '');
    if (data.avatars) {                                      // آواتار پوسته (نوار بالا) با آخرین عکس کاربر همگام می‌شود
      Object.keys(data.avatars).forEach((k) => { $$('[data-shell-avatar="' + k + '"]').forEach((el) => { if (el.innerHTML !== data.avatars[k]) { el.innerHTML = data.avatars[k]; } }); });
    }
    PAGES.forEach(runOne);                                   // اسکریپت‌های از قبل بارگذاری‌شده
    document.dispatchEvent(new CustomEvent('sn:navigated', { detail: { url: abs.href, data: data } }));
    return loadScripts(data.scripts).then(() => { const list = pendingPages.splice(0); rendering = false; list.forEach(runOne); });
  }

  /* ---------------------------------------------------------------- ناوبری */
  /**
   * SN.nav.go(url, { push | replace | pop }) → Promise<boolean>
   * فقط محتوای صفحه از سرور گرفته می‌شود؛ پوسته ثابت می‌ماند.
   */
  async function go(target, opts) {
    opts = opts || {};
    let abs; try { abs = new URL(SN.url(target), location.href); } catch (e) { location.href = String(target); return false; }
    if (abs.origin !== location.origin || !allowed(rel(abs.pathname))) { location.href = abs.href; return false; }
    if (ctrl) { ctrl.abort(); }
    ctrl = new AbortController();
    const my = ++seq;
    const mode = opts.pop ? 'pop' : (opts.replace ? 'replace' : 'push');
    if (mode === 'push') { saveScroll(); history.pushState({ sn: 1 }, '', abs.href); }
    else if (mode === 'replace') { history.replaceState(Object.assign({ sn: 1 }, history.state || {}), '', abs.href); }
    document.dispatchEvent(new CustomEvent('sn:before-navigate', { detail: { url: abs.href } }));
    loading(true);
    try {
      const res = await fetch(abs.href, { method: 'GET', headers: { [HEADER]: '1', 'X-Requested-With': 'fetch', 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store', signal: ctrl.signal });
      if (my !== seq) { return false; }
      const ct = res.headers.get('content-type') || '';
      if (ct.indexOf('application/json') === -1) { location.href = abs.href; return false; }   // پاسخ HTML (مثلاً صفحهٔ خطای هاست) → بارگذاری کامل
      let data = null; try { data = await res.json(); } catch (e) { data = null; }
      if (my !== seq) { return false; }
      if (res.status === 401 || (data && data.error === 'unauthorized')) { location.href = abs.href; return false; }   // سرور → /login?next=
      if (!data || data.ok !== true || typeof data.html !== 'string') {
        throw Object.assign(new Error('nav'), { data: data || { error: res.status === 404 ? 'not-found' : (res.status === 403 ? 'forbidden' : '') }, status: res.status });
      }
      if (data.layout && data.layout !== layout()) { location.href = abs.href; return false; }   // چیدمان متفاوت (لندینگ/نصب) → بارگذاری کامل
      render(data, abs);
      if (opts.pop) { const y = history.state && typeof history.state.scrollY === 'number' ? history.state.scrollY : 0; window.scrollTo(0, y); }
      else if (abs.hash) { const t = document.getElementById(decodeURIComponent(abs.hash.slice(1))); if (t) { t.scrollIntoView(); } else { window.scrollTo(0, 0); } }
      else { window.scrollTo(0, 0); }
      const main = document.getElementById('main'); if (main && !opts.pop) { try { main.focus({ preventScroll: true }); } catch (e) { /* ignore */ } }
      return true;
    } catch (e) {
      if (e && e.name === 'AbortError') { return false; }
      if (my !== seq) { return false; }
      showError(abs, e);
      return false;
    } finally {
      if (my === seq) { loading(false); ctrl = null; }
    }
  }

  /* ---------------------------------------------------------------- رویدادها */
  document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
    const a = e.target.closest ? e.target.closest('a[href]') : null; if (!a) { return; }
    if (a.target && a.target !== '_self') { return; }
    if (a.hasAttribute('download') || a.hasAttribute('data-no-nav') || a.closest('[data-no-nav]')) { return; }
    const href = a.getAttribute('href') || ''; if (!href || href.charAt(0) === '#') { return; }
    let abs; try { abs = new URL(a.href, location.href); } catch (err) { return; }
    if (abs.origin !== location.origin || !allowed(rel(abs.pathname))) { return; }
    const tabsNav = a.closest('[data-tabs-animated]');
    if (tabsNav && !tabsNav.hasAttribute('data-tabs-links')) { return; }   // کامپوننت تب‌ها خودش هندل می‌کند
    const same = abs.pathname === location.pathname && abs.search === location.search;
    if (same && abs.hash) { return; }                                       // لنگر درون‌صفحه‌ای
    e.preventDefault();
    go(abs.href, same ? { replace: true } : { push: true });
  });
  window.addEventListener('popstate', () => {
    const ev = new CustomEvent('sn:popstate', { cancelable: true, detail: { url: location.href } });
    document.dispatchEvent(ev);
    if (ev.defaultPrevented) { return; }                                     // تب‌های همان صفحه خودشان هندل کردند
    go(location.href, { pop: true });
  });

  /* ---------------------------------------------------------------- شروع */
  function boot() { if (booted) { return; } booted = true; runAll(); }
  function runAll() { const old = cleanups; cleanups = []; old.forEach((c) => safeCall(c)); PAGES.forEach(runOne); }
  SN.nav = {
    go: go,
    /** تازه‌سازی صفحهٔ جاری بدون رفرش (مثلاً بعد از ذخیرهٔ فرم) */
    refresh: () => go(location.href, { replace: true }),
    reload: () => { location.reload(); },
  };
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot, { once: true }); } else { boot(); }
})(window.SN);
