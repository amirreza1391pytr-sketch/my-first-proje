/* ==========================================================================
   DarsBox — PWA: ثبت Service Worker، نصب اپ (Android/دسکتاپ)، تشخیص حالت standalone،
   اطلاع‌رسانی نسخهٔ جدید، وضعیت آنلاین/آفلاین. بدون کتابخانه؛ فقط در https/localhost.
   ========================================================================== */
'use strict';
window.SN = window.SN || {};
(function (SN) {
  const doc = document.documentElement;
  const secure = location.protocol === 'https:' || ['localhost', '127.0.0.1', '::1'].indexOf(location.hostname) !== -1;
  const isStandalone = () => (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true || doc.hasAttribute('data-standalone');
  SN.isStandalone = isStandalone;
  if (isStandalone()) { doc.classList.add('is-standalone'); }

  /* ---------------------------------------------------------------- وضعیت شبکه */
  let banner = null, wasOffline = false;
  function showBanner(online) {
    if (banner) banner.remove();
    banner = document.createElement('div');
    banner.className = 'net-banner' + (online ? ' is-online' : '');
    banner.setAttribute('role', 'status');
    banner.innerHTML = SN.icon(online ? 'wifi' : 'wifi-off') + '<span></span>';
    banner.querySelector('span').textContent = online ? 'دوباره آنلاینی؛ در حال همگام‌سازی…' : 'اتصال اینترنت قطع است — تغییرات بعد از اتصال ثبت می‌شوند.';
    document.body.appendChild(banner);
    if (online) { setTimeout(() => { if (banner) { banner.remove(); banner = null; } }, 3200); }
  }
  SN.netOffline = function () { if (wasOffline) return; wasOffline = true; doc.body.classList.add('is-offline'); showBanner(false); };
  SN.netOnline = function () { if (!wasOffline) return; wasOffline = false; doc.body.classList.remove('is-offline'); showBanner(true); document.dispatchEvent(new CustomEvent('sn:online')); };
  SN.isOffline = () => wasOffline || navigator.onLine === false;
  window.addEventListener('offline', () => SN.netOffline());
  window.addEventListener('online', () => SN.netOnline());
  if (navigator.onLine === false) { SN.netOffline(); }

  /* ---------------------------------------------------------------- نصب اپ */
  let deferredPrompt = null;
  function installButtons() { return Array.from(document.querySelectorAll('[data-install-btn]')); }
  function showInstallButtons() { installButtons().forEach((b) => { b.hidden = false; }); }
  function hideInstallButtons() { installButtons().forEach((b) => { b.hidden = true; }); }
  function setStatus(text) { document.querySelectorAll('[data-install-status]').forEach((el) => { el.textContent = text; }); }
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault(); deferredPrompt = e; SN.installable = true; showInstallButtons(); setStatus('قابل نصب');
    document.dispatchEvent(new CustomEvent('sn:installable'));
  });
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-install-btn]'); if (!btn) return;
    e.preventDefault();
    if (!deferredPrompt) {
      // iOS Safari: beforeinstallprompt ندارد → راهنمای «افزودن به صفحهٔ اصلی»
      const ios = /iphone|ipad|ipod/i.test(navigator.userAgent) && !window.MSStream;
      SN.toast(ios ? 'در Safari: دکمهٔ Share ← «Add to Home Screen» را بزن.' : 'نصب از منوی مرورگر: «Install app» / «نصب برنامه».', 'info', { duration: 7000 });
      return;
    }
    deferredPrompt.prompt();
    try { const choice = await deferredPrompt.userChoice; if (choice && choice.outcome === 'accepted') { SN.toast(brandFa() + ' نصب شد؛ از صفحهٔ اصلی گوشی بازش کن.', 'success'); } } catch (err) { /* ignore */ }
    deferredPrompt = null; hideInstallButtons();
  });
  window.addEventListener('appinstalled', () => { deferredPrompt = null; hideInstallButtons(); setStatus('نصب‌شده'); SN.toast(brandFa() + ' روی دستگاه نصب شد.', 'success'); });
  if (isStandalone()) { setStatus('نصب‌شده'); hideInstallButtons(); } else if (secure) { setStatus('در حالت وب'); }
  // بررسی دستی نسخهٔ جدید (تنظیمات ← اپلیکیشن)
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-sw-check]'); if (!b) { return; }
    e.preventDefault(); b.disabled = true;
    if (!('serviceWorker' in navigator) || !secure) { SN.toast('نصب/به‌روزرسانی فقط در حالت https (یا localhost) فعال است.', 'info'); b.disabled = false; return; }
    navigator.serviceWorker.getRegistration(SN.url('/')).then((reg) => (reg ? reg.update() : Promise.reject(new Error('no-reg'))))
      .then(() => SN.toast('بررسی شد؛ اگر نسخهٔ جدیدی باشد چند لحظهٔ دیگر دکمهٔ «به‌روزرسانی» می‌آید.', 'info'))
      .catch(() => SN.toast('بررسی نسخه ممکن نشد؛ صفحه را دوباره باز کن.', 'error'))
      .finally(() => { b.disabled = false; });
  });
  function brandFa() { return (SN.brand && SN.brand.fa) ? SN.brand.fa : 'درس باکس'; }

  /* ---------------------------------------------------------------- Service Worker + به‌روزرسانی */
  SN.swReady = false;
  if (secure && 'serviceWorker' in navigator) {
    navigator.serviceWorker.register(SN.url('sw.js'), { scope: SN.url('/') }).then((reg) => {
      SN.swReady = true;
      notifyIfWaiting(reg);
      reg.addEventListener('updatefound', () => {
        const nw = reg.installing; if (!nw) { return; }
        nw.addEventListener('statechange', () => { if (nw.state === 'installed' && navigator.serviceWorker.controller) { notifyIfWaiting(reg); } });
      });
      // هر بار که صفحه باز می‌شود بررسی کن (مرورگر حداکثر هر ۲۴ ساعت خودش هم بررسی می‌کند)
      if (reg.update) { setInterval(() => { reg.update().catch(() => {}); }, 60 * 60 * 1000); }
    }).catch(() => { /* بدون SW هم برنامه کار می‌کند */ });

    let refreshing = false;
    navigator.serviceWorker.addEventListener('controllerchange', () => { if (refreshing) { return; } refreshing = true; location.reload(); });
    function notifyIfWaiting(reg) {
      if (!reg.waiting) { return; }
      if (SN._updateToastShown) { return; } SN._updateToastShown = true;
      SN.toast('نسخهٔ جدید ' + brandFa() + ' آماده است.', 'info', { duration: 0, action: { label: 'به‌روزرسانی', onClick: () => { if (reg.waiting) { reg.waiting.postMessage({ type: 'SKIP_WAITING' }); } } } });
    }
    // وقتی SW کنترل صفحه را گرفت، دارایی‌های همین صفحه را هم پیش‌کش کن (برای آفلاین)
    navigator.serviceWorker.ready.then((reg) => {
      if (!navigator.serviceWorker.controller) { return; }
      const urls = Array.from(document.querySelectorAll('link[rel="stylesheet"][href], script[src]')).map((el) => el.href || el.src).filter((u) => u.indexOf(location.origin) === 0);
      if (reg.active && urls.length) { reg.active.postMessage({ type: 'CACHE_URLS', urls: urls }); }
    }).catch(() => {});
  }

  /* ---------------------------------------------------------------- نام برند برای پیام‌ها (از boot JSON) */
  try { const boot = document.getElementById('sn-boot'); if (boot) { const b = JSON.parse(boot.textContent || '{}'); if (b.brand) { SN.brand = b.brand; } } } catch (e) { /* ignore */ }
})(window.SN);
