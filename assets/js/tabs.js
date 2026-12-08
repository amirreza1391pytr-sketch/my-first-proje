/* ==========================================================================
   DarsBox — کامپوننت مشترک تب‌های متحرک (Animated Tabs) — assets/js/tabs.js + views/components/tabs.php
   • نشانگر لغزان با CSS (--tab-i / --tab-n + اندازه‌گیری دقیق --tab-x / --tab-w؛ تعریف در motion.css)؛ RTL
   • بدون جهش در اولین رندر (کلاس is-ready پس از اندازه‌گیری اولیه نشسته می‌شود)
   • حفظ موقعیت نشانگر حین جابه‌جایی بین تب‌های پیوندی (data-tabs-links: در nav.js صفحه با پاکت عوض می‌شود و
     tabs.js موقعیت قبلی نشانگر را به DOM تازه منتقل می‌کند تا نرم بلغزد)
   • نمایش/پنهان‌کردن پنل‌ها بدون پرش محتوا (min-height موقت)، انیمیشن ورود پنل (transform/opacity)
   • پنل‌های تنبل: [data-tab-lazy="URL"] → فقط همان پنل از سرور گرفته می‌شود (X-DarsBox-Partial، panel=1)
     همراه جلوگیری از درخواست‌های هم‌زمان/تکراری، اسکلت بارگذاری، وضعیت خطا و «تلاش دوباره»
   • همگام‌سازی آدرس (data-tabs-url → ?tab=… با pushState؛ Back/Forward با رویداد sn:popstate از nav.js)
   • یادآوری تب (data-tabs-remember → sessionStorage)، صفحه‌کلید (جهت‌نما/Home/End/Enter/Space)، ARIA (tablist/tab/tabpanel)
   ========================================================================== */
'use strict';
window.SN = window.SN || {};
(function (SN) {
  const HEADER = 'X-DarsBox-Partial';
  const $ = SN.$, $$ = SN.$$;
  const esc = SN.esc || String;
  const linkSnapshots = Object.create(null);   // حفظ هندسهٔ قبلی نشانگر برای تب‌های پیوندی بین دو رندر پاکتی

  function tabs(nav) { return Array.from(nav.querySelectorAll('[role="tab"]')).filter((t) => t.closest('[data-tabs-animated]') === nav); }
  function tabId(t) { return t.getAttribute('data-tab') || t.getAttribute('data-target') || ''; }
  function panelFor(nav, id) { const prefix = nav.getAttribute('data-tabs-prefix') || 'tab-'; return document.getElementById(prefix + id); }
  function navKey(nav) { return (nav.getAttribute('data-tabs-prefix') || '') + '|' + (nav.getAttribute('aria-label') || ''); }

  /** اندازه‌گیری هندسهٔ تب نسبت به ظرف (با احتساب جهت RTL و اسکرول افقی ظرف در موبایل) */
  function measure(nav, t) {
    const nr = nav.getBoundingClientRect(), r = t.getBoundingClientRect();
    if (!nr.width || !r.width) { return null; }
    const rtl = (getComputedStyle(nav).direction || 'rtl') === 'rtl';
    const border = rtl ? (nr.width - nav.clientWidth - nav.clientLeft) : nav.clientLeft;
    const scrollFix = nav.scrollWidth > nav.clientWidth ? (rtl ? -nav.scrollLeft : nav.scrollLeft) : 0;
    const x = (rtl ? (nr.right - r.right - border) : (r.left - nr.left - border)) + scrollFix;
    return { x: Math.max(0, Math.round(x * 10) / 10), w: Math.round(r.width * 10) / 10 };
  }

  /** اسکرول ملایم تب فعال به داخل دید در نوارهای افقی موبایل (بدون اسکرول عمودی صفحه) */
  function scrollTabIntoView(nav, t, smooth) {
    if (!nav || !t || nav.scrollWidth <= nav.clientWidth + 2) { return; }
    const nr = nav.getBoundingClientRect(), r = t.getBoundingClientRect();
    if (r.left >= nr.left + 4 && r.right <= nr.right - 4) { return; }
    const delta = (r.left + r.width / 2) - (nr.left + nr.width / 2);
    const reduced = SN.reducedMotion && SN.reducedMotion();
    try { nav.scrollBy({ left: delta, behavior: smooth && !reduced ? 'smooth' : 'auto' }); } catch (e) { nav.scrollLeft += delta; }
  }

  /** نشانگر لغزان: --tab-n/--tab-i (فرمول CSS برای ستون‌های مساوی) + --tab-x/--tab-w (اندازه‌گیری واقعی؛ برای موبایل/ستون‌های نابرابر) */
  function indicator(nav, idx, opts) {
    opts = opts || {};
    const list = tabs(nav);
    const safeIdx = Math.max(0, Math.min(idx, Math.max(0, list.length - 1)));
    nav.style.setProperty('--tab-n', String(Math.max(1, list.length)));
    nav.style.setProperty('--tab-i', String(safeIdx));
    const apply = () => {
      const t = list[safeIdx]; if (!t || !t.classList.contains('is-active')) { return; }
      const m = measure(nav, t);
      if (m) {
        nav.style.setProperty('--tab-x', m.x + 'px');
        nav.style.setProperty('--tab-w', m.w + 'px');
      }
      if (opts.scroll) { scrollTabIntoView(nav, t, opts.smooth !== false); }
      if (!nav.classList.contains('is-ready')) {
        requestAnimationFrame(() => nav.classList.add('is-ready'));
      }
    };
    if (opts.sync) { apply(); } else { requestAnimationFrame(apply); }
  }

  let resizeTimer = null;
  window.addEventListener('resize', () => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
      $$('[data-tabs-animated]').forEach((nav) => {
        if (nav._tabsInit) { indicator(nav, Math.max(0, tabs(nav).findIndex((t) => t.classList.contains('is-active')))); }
      });
    }, 100);
  });
  // فونت/چیدمان دیر می‌رسد: بعد از بارگذاری کامل هم یک بار اندازه بگیر
  window.addEventListener('load', () => {
    $$('[data-tabs-animated]').forEach((nav) => {
      if (nav._tabsInit) { indicator(nav, Math.max(0, tabs(nav).findIndex((t) => t.classList.contains('is-active')))); }
    });
  });

  /** انتخاب تب: کلاس فعال + ARIA + پنل‌ها + نشانگر + آدرس/یادآوری */
  function select(nav, id, opts) {
    opts = opts || {};
    const list = tabs(nav); const t = list.find((x) => tabId(x) === id); if (!t) { return false; }
    const idx = list.indexOf(t);
    const wasActive = t.classList.contains('is-active');
    if (wasActive && !opts.force) {
      indicator(nav, idx, { scroll: !!opts.user });
      return true;
    }
    if (!nav.classList.contains('is-ready')) { nav.classList.add('is-ready'); }
    list.forEach((x) => {
      const on = x === t;
      x.classList.toggle('is-active', on);
      x.setAttribute('aria-selected', on ? 'true' : 'false');
      x.setAttribute('tabindex', on ? '0' : '-1');
      const p = panelFor(nav, tabId(x));
      if (p && !on) { p.hidden = true; p.classList.remove('is-entering'); }
    });
    indicator(nav, idx, { scroll: true, smooth: opts.user !== false });
    const panel = panelFor(nav, id);
    if (panel) {
      const wrap = panel.parentElement;
      const h = wrap ? wrap.offsetHeight : 0;
      if (wrap && h > 0) {
        clearTimeout(wrap._tabH);
        wrap.style.minHeight = h + 'px';                                   // جلوگیری از فروپاشی/پرش هنگام تعویض
        wrap._tabH = setTimeout(() => { wrap.style.minHeight = ''; }, 240);
      }
      panel.hidden = false;
      panel.classList.remove('is-entering'); void panel.offsetWidth; panel.classList.add('is-entering');
      if (!panel.hasAttribute('data-tab-loaded') && !panel._tabInFlight && panel.hasAttribute('data-tab-lazy')) {
        loadPanel(nav, t, panel);
      }
    }
    if (opts.user !== false) {
      const key = nav.getAttribute('data-tabs-url');
      if (key && !(wasActive && opts.replace)) {
        const u = new URL(location.href); u.searchParams.set(key, id);
        if (u.href !== location.href) {
          if (opts.replace) { history.replaceState(Object.assign({ snTab: 1 }, history.state || {}), '', u.href); }
          else { history.pushState({ snTab: 1 }, '', u.href); }
        }
      }
      const remember = nav.getAttribute('data-tabs-remember');
      if (remember) { try { sessionStorage.setItem('darsbox.tab.' + remember, id); } catch (e) { /* ignore */ } }
      const focusSel = t.getAttribute('data-tab-focus');
      if (focusSel) {
        const f = $(focusSel);
        if (f && typeof f.focus === 'function') { setTimeout(() => { try { f.focus({ preventScroll: true }); } catch (e) { f.focus(); } }, 60); }
      }
    }
    document.dispatchEvent(new CustomEvent('sn:tab', { detail: { id: id, tab: t, panel: panel, nav: nav, user: opts.user !== false } }));
    return true;
  }

  /* ---------------------------------------------------------------- پنل تنبل (با قفل جلوگیری از درخواست تکراری) */
  async function loadPanel(nav, tab, panel) {
    const url = panel.getAttribute('data-tab-lazy');
    if (!url || panel._tabInFlight) { return; }
    panel._tabInFlight = true;
    panel.setAttribute('data-tab-loaded', '1');
    panel.classList.add('is-loading');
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
    } finally {
      panel._tabInFlight = false;
      panel.classList.remove('is-loading');
    }
  }

  /* ---------------------------------------------------------------- راه‌اندازی */
  function init(nav) {
    if (!nav || nav._tabsInit) { return; } nav._tabsInit = true;
    nav._path = location.pathname;
    const key = nav.getAttribute('data-tabs-url');
    const sp = new URLSearchParams(location.search); if (key) { sp.delete(key); } nav._rest = sp.toString();
    const list = tabs(nav);
    let activeIdx = list.findIndex((t) => t.classList.contains('is-active'));
    // اگر URL پارامتر تب دارد و تب متناظر در لیست هست، سرور یا کش با آن هم‌راستا شود
    if (key && !nav.hasAttribute('data-tabs-links')) {
      const urlVal = new URLSearchParams(location.search).get(key);
      const urlIdx = urlVal ? list.findIndex((t) => tabId(t) === urlVal) : -1;
      if (urlIdx >= 0 && urlIdx !== activeIdx) {
        list.forEach((x, j) => x.classList.toggle('is-active', j === urlIdx));
        activeIdx = urlIdx;
      }
    }
    if (activeIdx < 0 && list.length) { list[0].classList.add('is-active'); activeIdx = 0; }

    list.forEach((t) => {
      const on = t.classList.contains('is-active');
      t.setAttribute('tabindex', on ? '0' : '-1');
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      const p = panelFor(nav, tabId(t));
      if (p) {
        p.hidden = !on;
        p.setAttribute('role', 'tabpanel');
        if (t.id && !p.hasAttribute('aria-labelledby')) { p.setAttribute('aria-labelledby', t.id); }
      }
    });

    // اگر این نوار از نوع پیوندی است و قبلاً از تب دیگری در همین گروه به اینجا آمده‌ایم، نشانگر از جای قبلی نرم به جای جدید بلغزد
    const snapKey = navKey(nav);
    const snap = nav.hasAttribute('data-tabs-links') ? linkSnapshots[snapKey] : null;
    if (snap && (Date.now() - snap.at) < 2000 && snap.idx !== activeIdx) {
      delete linkSnapshots[snapKey];
      nav.style.setProperty('--tab-n', String(Math.max(1, list.length)));
      nav.style.setProperty('--tab-i', String(snap.idx));
      if (snap.geom) {
        nav.style.setProperty('--tab-x', snap.geom.x + 'px');
        nav.style.setProperty('--tab-w', snap.geom.w + 'px');
      }
      if (typeof snap.scrollLeft === 'number') { nav.scrollLeft = snap.scrollLeft; }
      void nav.offsetWidth;
      nav.classList.add('is-ready');
      requestAnimationFrame(() => indicator(nav, activeIdx, { scroll: true, smooth: true }));
    } else {
      indicator(nav, activeIdx < 0 ? 0 : activeIdx, { scroll: true, smooth: false });
    }

    // حالت «یادآوری»: اگر آدرس تب ندارد و تب قبلی ذخیره شده، همان را نشان بده (بدون ورود اضافه به تاریخچه)
    const remember = nav.getAttribute('data-tabs-remember');
    if (remember && !nav.hasAttribute('data-tabs-links') && (!key || !new URLSearchParams(location.search).has(key)) && list.length) {
      let saved = ''; try { saved = sessionStorage.getItem('darsbox.tab.' + remember) || ''; } catch (e) { saved = ''; }
      const current = list[activeIdx < 0 ? 0 : activeIdx];
      if (saved && current && saved !== tabId(current) && list.some((t) => tabId(t) === saved)) {
        select(nav, saved, { user: true, replace: true, force: true });
      }
    }
  }

  /** SN.initTabs(root) — راه‌اندازی همهٔ تب‌های داخل root (پیش‌فرض: کل صفحه) */
  SN.initTabs = function (r) { $$('[data-tabs-animated]', r || document).forEach(init); };
  /** SN.selectTab(navOrSelector, id, opts) — API برنامه‌نویسی برای انتخاب تب از بیرون */
  SN.selectTab = function (navOrSel, id, opts) {
    const nav = typeof navOrSel === 'string' ? $(navOrSel) : navOrSel;
    if (!nav) { return false; }
    init(nav);
    return select(nav, id, opts);
  };

  /* ---------------------------------------------------------------- رویدادها */
  document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
    const retry = e.target.closest ? e.target.closest('[data-tab-retry]') : null;
    if (retry) { const panel = retry.closest('[data-tab-lazy]'); if (panel) { loadPanel(null, null, panel); } return; }
    const nav = e.target.closest ? e.target.closest('[data-tabs-animated]') : null; if (!nav) { return; }
    const t = e.target.closest('[role="tab"]'); if (!t || !nav.contains(t)) { return; }
    init(nav);
    // اگر این نوار غیرپیوندی است، جلوی پیمایش پیش‌فرض jsdom/مرورگر برای href="#" هم گرفته شود (فقط در صورت کلیک معمولی)
    if (!nav.hasAttribute('data-tabs-links')) {
      e.preventDefault();
      if (!t.classList.contains('is-active')) { select(nav, tabId(t), { user: true }); }
      return;
    }
    if (t.classList.contains('is-active')) {
      // جلوگیری از درخواست تکراری روی تب پیوندیِ از قبل فعال (مگر اینکه مقصد واقعاً متفاوت باشد)
      try {
        const dest = new URL(t.href, location.href);
        if (dest.pathname === location.pathname && dest.search === location.search) { e.preventDefault(); return; }
      } catch (err) { /* ignore */ }
    }
    // ثبت هندسهٔ تب فعلی پیش از ناوبری پاکتی تا در صفحهٔ مقصد نشانگر نرم از جای قبلی بلغزد
    const list = tabs(nav);
    const curIdx = list.findIndex((x) => x.classList.contains('is-active'));
    const curTab = curIdx >= 0 ? list[curIdx] : null;
    linkSnapshots[navKey(nav)] = { idx: Math.max(0, curIdx), geom: curTab ? measure(nav, curTab) : null, scrollLeft: nav.scrollLeft || 0, at: Date.now() };
    // nav.js پیوند را بدون رفرش باز می‌کند
  });

  document.addEventListener('keydown', (e) => {
    const t = e.target.closest ? e.target.closest('[role="tab"]') : null; if (!t) { return; }
    const nav = t.closest('[data-tabs-animated]'); if (!nav) { return; }
    init(nav);
    if ((e.key === ' ' || e.key === 'Enter') && !nav.hasAttribute('data-tabs-links')) {
      e.preventDefault();
      if (!t.classList.contains('is-active')) { select(nav, tabId(t), { user: true }); }
      return;
    }
    const list = tabs(nav); const i = list.indexOf(t); if (i < 0) { return; }
    const rtl = (getComputedStyle(nav).direction || document.documentElement.getAttribute('dir') || 'rtl') === 'rtl';
    let n = null;
    if (e.key === 'ArrowRight') { n = rtl ? i - 1 : i + 1; }
    else if (e.key === 'ArrowLeft') { n = rtl ? i + 1 : i - 1; }
    else if (e.key === 'Home') { n = 0; }
    else if (e.key === 'End') { n = list.length - 1; }
    if (n === null) { return; }
    e.preventDefault();
    const target = list[(n + list.length) % list.length];
    target.focus();
    if (!nav.hasAttribute('data-tabs-links')) {
      select(nav, tabId(target), { user: true });
    } else {
      scrollTabIntoView(nav, target, true);   // در تب‌های پیوندی فوکوس جابه‌جا می‌شود و با Enter صفحه باز می‌شود (استاندارد WAI-ARIA برای لینک-تب)
    }
  });

  // Back/Forward: اگر فقط پارامتر تبِ همین صفحه عوض شده، همان تب را نشان بده (بدون درخواست جدید)؛ وگرنه nav.js صفحه را می‌گیرد
  document.addEventListener('sn:popstate', (e) => {
    const url = new URL(e.detail.url, location.href);
    for (const nav of $$('[data-tabs-animated][data-tabs-url]')) {
      if (nav.hasAttribute('data-tabs-links')) { continue; }
      if (!nav._path || nav._path !== url.pathname) { continue; }
      const key = nav.getAttribute('data-tabs-url');
      const sp = new URLSearchParams(url.search); const id = sp.get(key); sp.delete(key);
      if (sp.toString() !== nav._rest) { continue; }
      const list = tabs(nav); const target = list.find((t) => tabId(t) === id) || list[0]; if (!target) { continue; }
      if (!target.classList.contains('is-active')) { select(nav, tabId(target), { user: false, force: true }); }
      e.preventDefault();
      return;
    }
  });

  // پیش از ناوبری بدون رفرش (مثلاً Back/Forward روی تب‌های پیوندی مثل تنظیمات/مدیریت)، هندسهٔ فعلی ذخیره شود تا انیمیشن حفظ گردد
  document.addEventListener('sn:before-navigate', () => {
    $$('[data-tabs-animated][data-tabs-links]').forEach((nav) => {
      const list = tabs(nav);
      const curIdx = list.findIndex((x) => x.classList.contains('is-active'));
      if (curIdx >= 0) {
        linkSnapshots[navKey(nav)] = { idx: curIdx, geom: measure(nav, list[curIdx]), scrollLeft: nav.scrollLeft || 0, at: Date.now() };
      }
    });
  });

  // بعد از ناوبری بدون رفرش (nav.js) تب‌های صفحهٔ تازه راه می‌افتند
  document.addEventListener('sn:navigated', () => { SN.initTabs(document); });

  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', () => SN.initTabs(), { once: true }); } else { SN.initTabs(); }
})(window.SN);
