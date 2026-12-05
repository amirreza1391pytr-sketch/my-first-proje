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
  // دکمهٔ «دانلود اپلیکیشن» همیشه visible است؛ کلیک → پنجرهٔ نصب مرورگر (beforeinstallprompt)
  // و اگر مرورگر پنجرهٔ نصب ندارد (iOS/Firefox/…) → راهنمای نصب دستی مخصوص همان پلتفرم.
  let deferredPrompt = null;
  let installed = isStandalone();
  const installButtons = () => Array.from(document.querySelectorAll('[data-install-btn]'));
  function setStatus(text) { document.querySelectorAll('[data-install-status]').forEach((el) => { el.textContent = text; }); }
  function paintInstallButtons() {
    installButtons().forEach((b) => {
      b.hidden = false;
      b.disabled = installed;
      b.classList.toggle('is-installed', installed);
      b.setAttribute('aria-disabled', installed ? 'true' : 'false');
      const label = b.querySelector('[data-install-label]'); if (label) { label.textContent = installed ? 'نصب‌شده ✓' : (label.getAttribute('data-install-label') || label.textContent); }
    });
  }
  function markInstalled() {
    installed = true; deferredPrompt = null;
    setStatus('نصب‌شده'); paintInstallButtons();
  }
  SN.install = function () { const b = installButtons()[0]; if (b) { b.click(); } };
  SN.isInstalled = () => installed;
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault(); deferredPrompt = e; SN.installable = true;
    if (!installed) { setStatus('قابل نصب'); }
    document.dispatchEvent(new CustomEvent('sn:installable'));
  });
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-install-btn]'); if (!btn) { return; }
    e.preventDefault();
    if (installed) { SN.toast(brandFa() + ' روی این دستگاه نصب است؛ از صفحهٔ اصلی (یا منوی اپ‌ها) بازش کن.', 'info'); return; }
    if (!secure) { SN.installGuide('insecure'); return; }
    if (!deferredPrompt) { SN.installGuide(); return; }   // مرورگر پنجرهٔ نصب نمی‌دهد → راهنمای دستی
    const promptEvt = deferredPrompt; deferredPrompt = null;
    promptEvt.prompt();
    try {
      const choice = await promptEvt.userChoice;
      if (choice && choice.outcome === 'accepted') { markInstalled(); SN.toast(brandFa() + ' نصب شد؛ از صفحهٔ اصلی گوشی یا منوی اپ‌ها بازش کن.', 'success'); }
      else { setStatus('قابل نصب'); SN.toast('نصب انجام نشد؛ هر وقت خواستی دوباره همین دکمه را بزن.', 'info'); }
    } catch (err) { setStatus('قابل نصب'); }
  });
  window.addEventListener('appinstalled', () => { markInstalled(); SN.toast(brandFa() + ' روی دستگاه نصب شد.', 'success'); });
  // کروم/اج: اگر قبلاً نصب شده باشد (حتی وقتی standalone نیست) دکمه «نصب‌شده» نشان داده شود
  if (!installed && navigator.getInstalledRelatedApps) {
    navigator.getInstalledRelatedApps().then((apps) => {
      if ((apps || []).some((a) => a.platform === 'webapp' && String(a.url || '').indexOf(location.host) !== -1)) { installed = true; setStatus('نصب‌شده'); paintInstallButtons(); }
    }).catch(() => {});
  }
  if (installed) { setStatus('نصب‌شده'); } else if (secure) { setStatus('در حالت وب'); }
  paintInstallButtons();

  /** راهنمای نصب دستی (وقتی مرورگر beforeinstallprompt ندارد) */
  SN.installGuide = function (kind) {
    const ua = navigator.userAgent;
    const ios = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const android = /android/i.test(ua);
    const firefox = /firefox\//i.test(ua);
    const data = kind === 'insecure'
      ? { title: 'نصب فقط با https', steps: ['آدرس سایت را با https باز کن (قفل کنار آدرس)؛ نصب اپ در حالت http ممکن نیست.'], note: '' }
      : ios
        ? { title: 'افزودن به صفحهٔ اصلی (آیفون/آیپد)', steps: ['صفحه را در Safari باز کن (یا منوی مرورگر فعلی).', 'دکمهٔ «Share» (مربع با فلش رو به بالا) را بزن.', '«Add to Home Screen» را انتخاب کن و «Add» را بزن.'], note: 'درس باکس مثل یک اپ بین آیکون‌ها قرار می‌گیرد.' }
        : android
          ? { title: 'نصب روی اندروید', steps: ['منوی مرورگر (⋮) را باز کن.', '«Install app» / «Add to Home screen» (نصب برنامه / افزودن به صفحهٔ اصلی) را بزن.', 'در پنجرهٔ تأیید «Install» را انتخاب کن.'], note: firefox ? 'در فایرفاکس: منو ← «Install»؛ اگر نبود، صفحه را بوکمارک کن.' : 'در کروم/سامسونگ/اج اگر پنجرهٔ نصب خودش آمد، «Install» را بزن.' }
          : { title: 'نصب روی کامپیوتر', steps: ['آیکون نصب (نشانۀ + یا مانیتور) کنار نوار آدرس را بزن.', 'یا از منوی مرورگر: ⋮ ← «Cast, save, and share» ← «Install page as app» (کروم) · ⋯ ← Apps ← «Install this site as an app» (اج).', 'در پنجرهٔ تأیید «Install» را بزن.'], note: firefox ? 'فایرفاکس دسکتاپ نصب اپ ندارد؛ صفحه را بوکمارک کن.' : 'بعد از نصب، درس باکس از منوی اپ‌های ویندوز/مک باز می‌شود.' };
    SN.closeModal();
    const root = document.getElementById('modalRoot') || document.body;
    const wrap = document.createElement('div'); wrap.className = 'modal-backdrop';
    wrap.innerHTML = '<div class="modal install-guide" role="dialog" aria-modal="true" aria-labelledby="installGuideTitle">' +
      '<div class="modal-icon">' + SN.icon('download') + '</div>' +
      '<h3 id="installGuideTitle"></h3><p></p>' +
      '<ol class="install-steps"></ol>' +
      (data.note ? '<p class="install-note"></p>' : '') +
      '<div class="modal-actions"><button type="button" class="btn btn-primary pressable" data-guide-retry>نصب می‌کنم</button>' +
      '<button type="button" class="btn btn-ghost pressable" data-guide-close>بستن</button></div>';
    wrap.querySelector('h3').textContent = 'دانلود ' + brandFa();
    wrap.querySelector('p').textContent = data.title + ' — ' + (kind === 'insecure' ? '' : 'این مرورگر پنجرهٔ نصب خودکار ندارد؛ دستی نصب کن:');
    const ol = wrap.querySelector('ol');
    data.steps.forEach((t) => { const li = document.createElement('li'); li.textContent = t; ol.appendChild(li); });
    if (data.note) { wrap.querySelector('.install-note').textContent = data.note; }
    root.appendChild(wrap);
    const close = () => { document.removeEventListener('keydown', onKey); wrap.remove(); };
    const onKey = (ev) => { if (ev.key === 'Escape') { close(); } };
    wrap.querySelector('[data-guide-close]').addEventListener('click', close);
    wrap.querySelector('[data-guide-retry]').addEventListener('click', () => {
      close();
      if (installed) { SN.toast(brandFa() + ' روی این دستگاه نصب است.', 'info'); return; }
      if (deferredPrompt) { deferredPrompt.prompt(); const p = deferredPrompt; deferredPrompt = null; p.userChoice.then((c) => { if (c && c.outcome === 'accepted') { markInstalled(); SN.toast(brandFa() + ' نصب شد.', 'success'); } }).catch(() => {}); }
      else { SN.toast('راهنما را دنبال کن؛ اگر بعداً پنجرهٔ نصب آمد «Install» را بزن.', 'info'); }
    });
    wrap.addEventListener('click', (ev) => { if (ev.target === wrap) { close(); } });
    document.addEventListener('keydown', onKey);
    wrap.querySelector('[data-guide-close]').focus();
  };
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
