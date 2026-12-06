/* ==========================================================================
   DarsBox — لایهٔ حرکت و بازخورد (بارگذاری در همهٔ صفحه‌ها، بعد از api.js)
   • Scroll Reveal / Line Rise / Text Reveal / Word Rotate / Animated Tabs (CSS در motion.css)
   • Matrix Loader (پایان بارگذاری اولیه)، Skeleton Reveal، Error Shake
   • Toast (با دکمهٔ عملیات)، Modal تأیید (به‌جای window.confirm)، وضعیت شبکه
   همه‌چیز با CSS استاندارد + IntersectionObserver؛ بدون کتابخانه؛ سازگار با CSP (بدون eval/inline)
   ========================================================================== */
'use strict';
window.SN = window.SN || {};
(function (SN) {
  const $ = (sel, root) => (root || document).querySelector(sel);
  const $$ = (sel, root) => Array.from((root || document).querySelectorAll(sel));
  const FA = '۰۱۲۳۴۵۶۷۸۹';
  const fa = (v) => String(v).replace(/\d/g, (d) => FA[+d]);
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const reduced = () => window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  SN.$ = $; SN.$$ = $$; SN.fa = fa; SN.esc = esc; SN.reducedMotion = reduced;

  /* ---------------------------------------------------------------- آیکون‌های درون‌خطی */
  const ICONS = {
    'check-circle': '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/>',
    'check': '<path d="M20 6 9 17l-5-5"/>',
    'alert': '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>',
    'info': '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
    'x': '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
    'users': '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'refresh': '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
    'wifi-off': '<line x1="2" x2="22" y1="2" y2="22"/><path d="M8.5 16.5a5 5 0 0 1 7 0"/><path d="M2 8.82a15 15 0 0 1 4.17-2.65"/><path d="M10.66 5c4.01-.36 8.14.9 11.34 3.76"/><path d="M16.85 11.25a10 10 0 0 1 2.22 1.68"/><path d="M5 12.859a10 10 0 0 1 5.17-2.69"/><line x1="12" x2="12.01" y1="20" y2="20"/>',
    'wifi': '<path d="M12 20h.01"/><path d="M2 8.82a15 15 0 0 1 4.17-2.65"/><path d="M10.66 5c4.01-.36 8.14.9 11.34 3.76"/><path d="M16.85 11.25a10 10 0 0 1 2.22 1.68"/><path d="M5 12.859a10 10 0 0 1 5.17-2.69"/>',
    'download': '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
  };
  SN.icon = (name) => '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (ICONS[name] || ICONS.info) + '</svg>';

  /* ---------------------------------------------------------------- Toast (با دکمهٔ عملیات اختیاری) */
  /** SN.toast(msg, type, { duration: 3600 | 0 (ماندگار), action: { label, onClick } }) */
  SN.toast = function (message, type, opts) {
    const box = $('#toasts') || (() => { const b = document.createElement('div'); b.id = 'toasts'; b.className = 'toasts'; b.setAttribute('aria-live', 'polite'); document.body.appendChild(b); return b; })();
    opts = opts || {};
    const el = document.createElement('div');
    el.className = 'toast toast-' + (type || 'info');
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    el.innerHTML = '<span class="icon-wrap"></span><span class="toast-text"></span>';
    el.querySelector('.icon-wrap').innerHTML = SN.icon(type === 'error' ? 'alert' : type === 'success' ? 'check-circle' : type === 'warn' ? 'alert' : 'info');
    el.querySelector('.toast-text').textContent = message;
    let timer = null;
    const dismiss = () => { el.classList.add('is-leaving'); setTimeout(() => el.remove(), 240); };
    if (opts.action && opts.action.label) {
      const b = document.createElement('button'); b.type = 'button'; b.className = 'toast-action pressable'; b.textContent = opts.action.label;
      b.addEventListener('click', () => { try { opts.action.onClick && opts.action.onClick(); } finally { dismiss(); } });
      el.appendChild(b);
    }
    const c = document.createElement('button'); c.type = 'button'; c.className = 'toast-close'; c.setAttribute('aria-label', 'بستن'); c.innerHTML = SN.icon('x');
    c.addEventListener('click', dismiss); el.appendChild(c);
    box.appendChild(el);
    while (box.children.length > 4) box.removeChild(box.firstChild);
    if (opts.duration !== 0) { timer = setTimeout(dismiss, opts.duration || 3600); el.addEventListener('mouseenter', () => clearTimeout(timer)); }
    return dismiss;
  };

  /* ---------------------------------------------------------------- Modal / Confirm (به‌جای window.confirm) */
  SN.closeModal = () => { $$('.modal-backdrop').forEach((m) => m.remove()); };
  /**
   * SN.confirm(msg, { danger, okLabel, cancelLabel }) → Promise<boolean>
   * با Esc/کلیک روی پس‌زمینه لغو می‌شود؛ فوکوس روی دکمهٔ تأیید.
   */
  SN.confirm = function (msg, opts) {
    opts = opts || {};
    if (typeof SN._nativeConfirm === 'function') { return Promise.resolve(SN._nativeConfirm(msg)); }
    return new Promise((resolve) => {
      const root = $('#modalRoot') || document.body;
      const wrap = document.createElement('div'); wrap.className = 'modal-backdrop';
      wrap.innerHTML = '<div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">' +
        '<div class="modal-icon ' + (opts.danger ? 'is-danger' : '') + '">' + SN.icon(opts.danger ? 'alert' : 'info') + '</div>' +
        '<h3 id="modalTitle"></h3><p></p>' +
        '<div class="modal-actions"><button type="button" class="btn ' + (opts.danger ? 'btn-danger' : 'btn-primary') + ' pressable" data-ok></button>' +
        '<button type="button" class="btn btn-ghost pressable" data-cancel></button></div></div>';
      wrap.querySelector('h3').textContent = opts.title || 'تأیید عملیات';
      wrap.querySelector('p').textContent = msg || 'مطمئنی؟';
      wrap.querySelector('[data-ok]').textContent = opts.okLabel || 'بله، انجام بده';
      wrap.querySelector('[data-cancel]').textContent = opts.cancelLabel || 'انصراف';
      root.appendChild(wrap);
      const done = (v) => { document.removeEventListener('keydown', onKey); wrap.remove(); resolve(v); };
      const onKey = (e) => { if (e.key === 'Escape') done(false); if (e.key === 'Enter' && document.activeElement !== wrap.querySelector('[data-cancel]')) { e.preventDefault(); done(true); } };
      wrap.querySelector('[data-ok]').addEventListener('click', () => done(true));
      wrap.querySelector('[data-cancel]').addEventListener('click', () => done(false));
      wrap.addEventListener('click', (e) => { if (e.target === wrap) done(false); });
      document.addEventListener('keydown', onKey);
      wrap.querySelector('[data-ok]').focus();
    });
  };

  /* ---------------------------------------------------------------- Error Shake */
  /** SN.shake(el, fieldNames?) — لرزش میرا؛ برای فیلدها حلقهٔ قرمز؛ هر بار از نو اجرا می‌شود */
  SN.shake = function (el, fields) {
    if (!el) return;
    if (fields && fields.length) {
      fields.forEach((n) => { const f = document.querySelector('[name="' + n + '"]'); if (f) { const w = f.closest('.field') || f.parentElement; w.classList.add('has-error'); } });
    }
    el.classList.remove('is-shake'); void el.offsetWidth; el.classList.add('is-shake');
    el.addEventListener('animationend', () => el.classList.remove('is-shake'), { once: true });
  };
  SN.clearErrors = function (root) { $$('.has-error', root || document).forEach((f) => f.classList.remove('has-error')); };

  /* ---------------------------------------------------------------- Skeleton Reveal */
  /** SN.skeleton(wrapper, loaded:true|false) — اسکلت↔محتوا بدون جابه‌جایی چیدمان */
  SN.skeleton = function (wrapper, loaded) {
    if (!wrapper) return;
    wrapper.classList.toggle('is-loaded', !!loaded);
    wrapper.setAttribute('aria-busy', loaded ? 'false' : 'true');
    const content = wrapper.querySelector('.sk-content'); if (content) { if (loaded) content.removeAttribute('inert'); else content.setAttribute('inert', ''); }
  };
  /** کارت‌های اسکلت آماده برای لیست اعضا */
  SN.skeletonCards = function (n) {
    let html = '';
    for (let i = 0; i < (n || 3); i++) { html += '<div class="sk-card"><span class="sk-bar sk-avatar"></span><span class="sk-lines"><span class="sk-bar w-60"></span><span class="sk-bar w-40"></span></span></div>'; }
    return '<div class="sk-pulse" style="display:grid;gap:12px">' + html + '</div>';
  };

  /* ---------------------------------------------------------------- Scroll Reveal + Line/Text Rise */
  function revealInit() {
    const items = $$('[data-reveal], .lr, .tr, .line-grow');
    if (!items.length) return;
    const vh = window.innerHeight || 800;
    const mark = (el) => el.classList.add('is-in');
    if (reduced() || typeof IntersectionObserver === 'undefined') { items.forEach(mark); return; }
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => { if (en.isIntersecting) { mark(en.target); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
    items.forEach((el) => {
      const r = el.getBoundingClientRect();
      if (r.top < vh && r.bottom > 0) { mark(el); return; }   // بالای صفحه: بدون انتظار (بدون پرش)
      io.observe(el);
    });
  }

  /* ---------------------------------------------------------------- Word Rotate */
  function wordRotateInit() {
    $$('[data-word-rotate]').forEach((el) => {
      if (el._wrInit) { return; } el._wrInit = true;   // با راه‌اندازی مجدد (ناوبری بدون رفرش) تایمر تکراری نسازد
      const words = (el.getAttribute('data-word-rotate') || '').split('|').map((w) => w.trim()).filter(Boolean);
      if (!words.length) return;
      const interval = parseInt(el.getAttribute('data-interval') || '2200', 10);
      const longest = words.reduce((a, b) => (b.length > a.length ? b : a), words[0]);
      el.classList.add('wr'); el.setAttribute('data-sizer', longest); el.setAttribute('aria-live', 'polite');
      let i = 0;
      const span = document.createElement('span'); span.className = 'wr-word'; span.textContent = words[0];
      el.textContent = ''; el.appendChild(span);
      if (reduced() || words.length === 1) return;
      setInterval(() => {
        i = (i + 1) % words.length;
        span.textContent = words[i];
        span.style.animation = 'none'; void span.offsetWidth; span.style.animation = '';   // اجرای دوبارهٔ انیمیشن ورود
      }, interval);
    });
  }

  /* ---------------------------------------------------------------- Animated Tabs (نشانگر لغزان پایه)
     کامپوننت کامل (پنل‌ها، تنبل، تاریخچه، صفحه‌کلید) در assets/js/tabs.js است و SN.initTabs را بازنویسی می‌کند؛
     این نسخهٔ حداقلی فقط متغیرهای نشانگر را می‌نشاند تا در نبود tabs.js هم تب فعال درست مشخص باشد. */
  SN.initTabs = function (root) {
    $$('[data-tabs-animated]', root || document).forEach((nav) => {
      const tabs = Array.from(nav.children).filter((c) => c.classList.contains('tab') || c.classList.contains('seg'));
      nav.style.setProperty('--tab-n', String(Math.max(1, tabs.length)));
      nav.style.setProperty('--tab-i', String(Math.max(0, tabs.findIndex((t) => t.classList.contains('is-active')))));
    });
  };

  /* ---------------------------------------------------------------- Matrix Loader (پایان بارگذاری اولیه) */
  function bootLoaderDone() {
    const l = document.querySelector('.boot-loader'); if (!l) return;
    const finish = () => { l.classList.add('is-done'); setTimeout(() => l.remove(), 400); document.documentElement.classList.add('is-booted'); };
    if (document.readyState === 'complete') { requestAnimationFrame(finish); }
    else { window.addEventListener('load', () => requestAnimationFrame(finish), { once: true }); setTimeout(finish, 1800); } // سقف: هرگز گیر نمی‌کند
  }

  /* ---------------------------------------------------------------- شروع */
  document.documentElement.classList.remove('no-js'); document.documentElement.classList.add('js');
  /** راه‌اندازی انیمیشن‌های ورود برای محتوای تازه (بار اول و بعد از هر ناوبری بدون رفرش) */
  SN.initMotion = function () {
    revealInit(); wordRotateInit();
    document.querySelectorAll('[data-reveal-run]').forEach((el) => el.classList.add('lr-run'));
    SN.initTabs();
  };
  const start = () => {
    SN.initMotion(); bootLoaderDone();
    // ایمنی: اگر داده‌ای نرسید، اسکلت هرگز محتوا را پنهان نگه نمی‌دارد
    setTimeout(() => $$('.sk-wrap:not(.is-loaded)').forEach((w) => SN.skeleton(w, true)), 6000);
  };
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start, { once: true }); } else { start(); }
})(window.SN);
