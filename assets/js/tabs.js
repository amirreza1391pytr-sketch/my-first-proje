/* ==========================================================================
   DarsBox — کامپوننت مشترک تب‌های متحرک (Animated Tabs) — assets/js/tabs.js + views/components/tabs.php
   • نشانگر لغزان با CSS (--tab-i / --tab-n؛ تعریف در motion.css)؛ RTL
   • نمایش/پنهان‌کردن پنل‌ها بدون پرش محتوا (min-height موقت)، انیمیشن ورود پنل (transform/opacity)
   • پنل‌های تنبل: [data-tab-lazy="URL"] → فقط همان پنل از سرور گرفته می‌شود (X-DarsBox-Partial، panel=1)
     با اسکلت ۱ ثانیه‌ای، وضعیت خطا و «تلاش دوباره»
   • همگام‌سازی آدرس (data-tabs-url → ?tab=… با pushState؛ Back/Forward با رویداد sn:popstate از nav.js)
   • یادآوری تب (data-tabs-remember → sessionStorage)، صفحه‌کلید (جهت‌نما/Home/End)، ARIA (tablist/tab/tabpanel)
   ========================================================================== */
'use strict';
window.SN = window.SN || {};
(function (SN) {
  const HEADER = 'X-DarsBox-Partial';
  const $ = SN.$, $$ = SN.$$;
  const esc = SN.esc || String;

  function tabs(nav) { return Array.from(nav.querySelectorAll('[role="tab"]')).filter((t) => t.closest('[data-tabs-animated]') === nav); }
  function tabId(t) { return t.getAttribute('data-tab') || t.getAttribute('data-target') || ''; }
  function panelFor(nav, id) { const prefix = nav.getAttribute('data-tabs-prefix') || 'tab-'; return document.getElementById(prefix + id); }
  /** نشانگر لغزان: --tab-n/--tab-i (فرمول CSS برای ستون‌های مساوی) + --tab-x/--tab-w (اندازه‌گیری واقعی؛ برای موبایل/ستون‌های نابرابر) */
  function indicator(nav, idx) {
    const list = tabs(nav);
    nav.style.setProperty('--tab-n', String(Math.max(1, list.length)));
    nav.style.setProperty('--tab-i', String(idx));
    requestAnimationFrame(() => {
      const t = list[idx]; if (!t || !t.classList.contains('is-active')) { return; }
      const nr = nav.getBoundingClientRect(), r = t.getBoundingClientRect();
      if (!nr.width) { return; }
      const rtl = (getComputedStyle(nav).direction || 'rtl') === 'rtl';
      const border = rtl ? (nr.width - nav.clientWidth - nav.clientLeft) : nav.clientLeft;
      const x = rtl ? (nr.right - r.right - border) : (r.left - nr.left - border);
      nav.style.setProperty('--tab-x', Math.max(0, Math.round(x * 10) / 10) + 'px');
      nav.style.setProperty('--tab-w', Math.round(r.width * 10) / 10 + 'px');
    });
  }
  let resizeTimer = null;
  window.addEventListener('resize', () => { clearTimeout(resizeTimer); resizeTimer = setTimeout(() => { $$('[data-tabs-animated]').forEach((nav) => { if (nav._tabsInit) { indicator(nav, Math.max(0, tabs(nav).findIndex((t) => t.classList.contains('is-active')))); } }); }, 120); });
  // فونت/چیدمان دیر می‌رسد: بعد از بارگذاری کامل هم یک بار اندازه بگیر
  window.addEventListener('load', () => { $$('[data-tabs-animated]').forEach((nav) => { if (nav._tabsInit) { indicator(nav, Math.max(0, tabs(nav).findIndex((t) => t.classList.contains('is-active')))); } }); });

  /** انتخاب تب: کلاس فعال + ARIA + پنل‌ها + نشانگر + آدرس/یادآوری */
  function select(nav, id, opts) {
    opts = opts || {};
    const list = tabs(nav); const t = list.find((x) => tabId(x) === id); if (!t) { return false; }
    const idx = list.indexOf(t);
    const wasActive = t.classList.contains('is-active');
    list.forEach((x) => {
      const on = x === t;
      x.classList.toggle('is-active', on);
      x.setAttribute('aria-selected', on ? 'true' : 'false');
      x.setAttribute('tabindex', on ? '0' : '-1');
      const p = panelFor(nav, tabId(x)); if (p && !on) { p.hidden = true; }
    });
    indicator(nav, idx);
    const panel = panelFor(nav, id);
    if (panel) {
      const wrap = panel.parentElement; const h = wrap ? wrap.offsetHeight : 0;
      if (wrap && h > 0) { wrap.style.minHeight = h + 'px'; }            // جلوگیری از فروپاشی/پرش هنگام تعویض
      panel.hidden = false;
      panel.classList.remove('is-entering'); void panel.offsetWidth; panel.classList.add('is-entering');
      setTimeout(() => { if (wrap) { wrap.style.minHeight = ''; } }, 280);
      if (!panel.hasAttribute('data-tab-loaded') && panel.hasAttribute('data-tab-lazy')) { loadPanel(nav, t, panel); }
    }
    if (opts.user !== false) {
      const key = nav.getAttribute('data-tabs-url');
      if (key && !(wasActive && opts.replace)) {
        const u = new URL(location.href); u.searchParams.set(key, id);
        if (opts.replace) { history.replaceState(Object.assign({ snTab: 1 }, history.state || {}), '', u.href); } else { history.pushState({ snTab: 1 }, '', u.href); }
      }
      const remember = nav.getAttribute('data-tabs-remember');
      if (remember) { try { sessionStorage.setItem('darsbox.tab.' + remember, id); } catch (e) { /* ignore */ } }
      const focusSel = t.getAttribute('data-tab-focus');
      if (focusSel) { const f = $(focusSel); if (f && typeof f.focus === 'function') { setTimeout(() => { try { f.focus({ preventScroll: true }); } catch (e) { f.focus(); } }, 60); } }
    }
    document.dispatchEvent(new CustomEvent('sn:tab', { detail: { id: id, tab: t, panel: panel, nav: nav, user: opts.user !== false } }));
    return true;
  }

  /* ---------------------------------------------------------------- پنل تنبل */
  async function loadPanel(nav, tab, panel) {
    const url = panel.getAttribute('data-tab-lazy'); if (!url) { return; }
    panel.setAttribute('data-tab-loaded', '1'); panel.classList.add('is-loading');
    panel.innerHTML = '<div class="tab-panel-loading sk-pulse" aria-busy="true">' + (SN.skeletonCards ? SN.skeletonCards(2) : '') + '<span class="sr-only">در حال بارگذاری…</span></div>';
    try {
      const res = await fetch(SN.url(url), { method: 'GET', headers: { [HEADER]: '1', 'X-Requested-With': 'fetch', 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
      if (res.status === 401) { location.href = SN.url(url); return; }
      const d = await res.json().catch(() => null);
      if (!d || d.ok !== true || typeof d.html !== 'string') { throw Object.assign(new Error('tab'), { data: d || {} }); }
      panel.innerHTML = d.html;
      document.dispatchEvent(new CustomEvent('sn:tabloaded', { detail: { panel: panel, tab: tab, nav: nav } }));
      // راه‌اندازهای صفحه (SN.page) عمداً دوباره اجرا نمی‌شوند: فرم‌های داخل پنل با رویدادهای نمایندگی‌شدهٔ app.js کار می‌کنند و
      // اجرای دوباره، پاک‌سازی نظرسنجی صفحه (مثل حضور زندهٔ اتاق) را باعث می‌شد. رویداد sn:tabloaded برای اتصال‌های خاص همین تب است.
    } catch (e) {
      panel.innerHTML = (SN.navErrorHtml || ((u) => '<div class="nav-error card" role="alert"><p class="muted">این بخش بارگذاری نشد.</p><div class="inline-row"><button type="button" class="btn btn-primary" data-tab-retry>تلاش دوباره</button><a class="btn btn-ghost" href="' + esc(u) + '">باز کردن صفحه</a></div></div>'))(SN.url(url), e);
      panel.removeAttribute('data-tab-loaded');
    } finally { panel.classList.remove('is-loading'); }
  }

  /* ---------------------------------------------------------------- راه‌اندازی */
  function init(nav) {
    if (!nav || nav._tabsInit) { return; } nav._tabsInit = true;
    nav._path = location.pathname;
    const key = nav.getAttribute('data-tabs-url');
    const sp = new URLSearchParams(location.search); if (key) { sp.delete(key); } nav._rest = sp.toString();
    const list = tabs(nav);
    const activeIdx = list.findIndex((t) => t.classList.contains('is-active'));
    if (activeIdx < 0 && list.length) { list[0].classList.add('is-active'); }
    indicator(nav, activeIdx < 0 ? 0 : activeIdx);
    list.forEach((t) => {
      t.setAttribute('tabindex', t.classList.contains('is-active') ? '0' : '-1');
      t.setAttribute('aria-selected', t.classList.contains('is-active') ? 'true' : 'false');
      const p = panelFor(nav, tabId(t)); if (p) { p.hidden = !t.classList.contains('is-active'); p.setAttribute('role', 'tabpanel'); if (t.id && !p.hasAttribute('aria-labelledby')) { p.setAttribute('aria-labelledby', t.id); } }
    });
    // حالت «یادآوری»: اگر آدرس تب ندارد و تب قبلی ذخیره شده، همان را نشان بده (بدون ورود اضافه به تاریخچه)
    const remember = nav.getAttribute('data-tabs-remember');
    if (remember && key && !new URLSearchParams(location.search).has(key) && list.length) {
      let saved = ''; try { saved = sessionStorage.getItem('darsbox.tab.' + remember) || ''; } catch (e) { saved = ''; }
      const current = list[activeIdx < 0 ? 0 : activeIdx];
      if (saved && saved !== tabId(current) && list.some((t) => tabId(t) === saved)) { select(nav, saved, { user: true, replace: true }); }
    }
  }
  /** SN.initTabs(root) — راه‌اندازی همهٔ تب‌های داخل root (پیش‌فرض: کل صفحه) */
  SN.initTabs = function (r) { $$('[data-tabs-animated]', r || document).forEach(init); };

  /* ---------------------------------------------------------------- رویدادها */
  document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.button !== 0) { return; }
    const retry = e.target.closest('[data-tab-retry]');
    if (retry) { const panel = retry.closest('[data-tab-lazy]'); if (panel) { loadPanel(null, null, panel); } return; }
    const nav = e.target.closest('[data-tabs-animated]'); if (!nav) { return; }
    const t = e.target.closest('[role="tab"]'); if (!t || !nav.contains(t)) { return; }
    if (nav.hasAttribute('data-tabs-links')) { return; }                 // حالت پیوند: nav.js صفحه را عوض می‌کند؛ نشانگر از رندر سرور می‌آید
    e.preventDefault();
    init(nav);
    if (t.classList.contains('is-active')) { return; }                   // درخواست تکراری نیست
    select(nav, tabId(t), { user: true });
  });
  document.addEventListener('keydown', (e) => {
    const t = e.target.closest ? e.target.closest('[role="tab"]') : null; if (!t) { return; }
    const nav = t.closest('[data-tabs-animated]'); if (!nav) { return; }
    const list = tabs(nav); const i = list.indexOf(t); if (i < 0) { return; }
    const rtl = (document.documentElement.getAttribute('dir') || 'rtl') === 'rtl';
    let n = null;
    if (e.key === 'ArrowRight') { n = rtl ? i - 1 : i + 1; }
    else if (e.key === 'ArrowLeft') { n = rtl ? i + 1 : i - 1; }
    else if (e.key === 'Home') { n = 0; }
    else if (e.key === 'End') { n = list.length - 1; }
    if (n === null) { return; }
    e.preventDefault();
    const target = list[(n + list.length) % list.length];
    target.focus();
    if (!nav.hasAttribute('data-tabs-links')) { select(nav, tabId(target), { user: true }); }
  });
  // Back/Forward: اگر فقط پارامتر تبِ همین صفحه عوض شده، همان تب را نشان بده (بدون درخواست جدید)؛ وگرنه nav.js صفحه را می‌گیرد
  document.addEventListener('sn:popstate', (e) => {
    const url = new URL(e.detail.url, location.href);
    for (const nav of $$('[data-tabs-animated][data-tabs-url]')) {
      if (!nav._path || nav._path !== url.pathname) { continue; }
      const key = nav.getAttribute('data-tabs-url');
      const sp = new URLSearchParams(url.search); const id = sp.get(key); sp.delete(key);
      if (sp.toString() !== nav._rest) { continue; }
      const list = tabs(nav); const target = list.find((t) => tabId(t) === id) || list[0]; if (!target) { continue; }
      if (!target.classList.contains('is-active')) { select(nav, tabId(target), { user: false }); }
      e.preventDefault();
      return;
    }
  });
  // بعد از ناوبری بدون رفرش (nav.js) تب‌های صفحهٔ تازه راه می‌افتند
  document.addEventListener('sn:navigated', () => { SN.initTabs(document); });

  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', () => SN.initTabs(), { once: true }); } else { SN.initTabs(); }
})(window.SN);
