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
  let wantedInstall = false;   // کاربر دکمه را زده ولی مرورگر هنوز پنجرهٔ نصب را آماده نکرده بود
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault(); deferredPrompt = e; SN.installable = true;
    if (!installed) { setStatus('قابل نصب'); }
    document.dispatchEvent(new CustomEvent('sn:installable')); window.dispatchEvent(new CustomEvent('sn:installable'));
    if (wantedInstall) { wantedInstall = false; SN.toast('نصب ' + brandFa() + ' آماده است؛ دوباره دکمهٔ «دانلود اپلیکیشن» را بزن.', 'success', { duration: 6000 }); installButtons().forEach((b) => b.classList.add('is-ready')); }
  });
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-install-btn]'); if (!btn) { return; }
    e.preventDefault();
    if (installed) { SN.toast(brandFa() + ' روی این دستگاه نصب است؛ از صفحهٔ اصلی (یا منوی اپ‌ها) بازش کن.', 'info'); return; }
    if (!secure) { SN.installGuide('insecure'); return; }
    if (!deferredPrompt) { wantedInstall = true; SN.installGuide(); return; }   // مرورگر هنوز پنجرهٔ نصب نمی‌دهد → راهنما (+ منتظر آماده‌شدن)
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

  /** راهنمای نصب: وقتی مرورگر پنجرهٔ نصب خودکار ندارد (iOS/Firefox/http) یا هنوز آن را آماده نکرده (کروم: چند ثانیه بعد از باز کردن صفحه) */
  SN.installGuide = function (kind) {
    const pf = platformInfo();
    const chromium = ['Chrome', 'Edge', 'Samsung Internet', 'Opera'].indexOf(pf.browser) !== -1 && !pf.ios;
    let data;
    if (kind === 'insecure') {
      data = { intro: 'نصب اپ فقط با https ممکن است.', steps: ['آدرس سایت را با https باز کن (علامت قفل کنار آدرس)؛ اگر مرورگر هشدار گواهی می‌دهد، اول آن را برطرف کن.'], note: '' };
    } else if (pf.ios) {
      data = { intro: 'در آیفون/آیپد، نصب از «Share» انجام می‌شود:', steps: ['صفحه را در Safari باز کن (یا منوی مرورگر فعلی).', 'دکمهٔ «Share» (مربع با فلش رو به بالا) را بزن.', '«Add to Home Screen» را انتخاب کن و «Add» را بزن.'], note: 'درس باکس مثل یک اپ بین آیکون‌ها قرار می‌گیرد.' };
    } else if (chromium) {
      data = { intro: 'مرورگرت پنجرهٔ نصب دارد؛ دو راه:', steps: ['سریع‌ترین: منوی مرورگر (⋮) ← «Install app» / «Add to Home screen» (نصب برنامه / افزودن به صفحهٔ اصلی).', 'یا چند لحظه در همین صفحه بمان؛ کروم چند ثانیه بعد پنجرهٔ نصب را آماده می‌کند و دکمهٔ «نصب کن» پایین فعال می‌شود.'], note: pf.android ? 'در کروم اندروید: منو ← «Install app» یا آیکون نصب کنار آدرس.' : 'در کامپیوتر: آیکون نصب کنار نوار آدرس، یا منو ← «Cast, save, and share» ← «Install page as app» (کروم) / ⋯ ← Apps ← «Install this site as an app» (اج).' };
    } else if (pf.browser === 'Firefox') {
      data = pf.android
        ? { intro: 'فایرفاکس اندروید پنجرهٔ نصب خودکار به سایت نمی‌دهد؛ از منو نصب کن:', steps: ['منوی مرورگر (⋮) را باز کن.', '«Install» (یا «Add to Home screen») را بزن و تأیید کن.'], note: 'اگر این گزینه نبود، صفحه را بوکمارک کن یا با کروم باز کن.' }
        : { intro: 'فایرفاکس دسکتاپ نصب اپ ندارد؛ یک راه جایگزین:', steps: ['صفحه را بوکمارک کن (Ctrl+D) یا از منوی ☰ ← «Pin to toolbar» استفاده کن.', 'یا سایت را با کروم/اج باز کن تا دکمهٔ «نصب کن» فعال شود.'], note: '' };
    } else {
      data = { intro: 'این مرورگر پنجرهٔ نصب خودکار ندارد؛ دستی نصب کن:', steps: ['منوی مرورگر را باز کن.', '«Install app» / «Add to Home screen» را بزن و تأیید کن.'], note: 'اگر چنین گزینه‌ای نبود، صفحه را بوکمارک کن یا با کروم/اج باز کن.' };
    }
    SN.closeModal();
    const root = document.getElementById('modalRoot') || document.body;
    const wrap = document.createElement('div'); wrap.className = 'modal-backdrop';
    wrap.innerHTML = '<div class="modal install-guide" role="dialog" aria-modal="true" aria-labelledby="installGuideTitle">' +
      '<div class="modal-icon">' + SN.icon('download') + '</div>' +
      '<h3 id="installGuideTitle"></h3><p></p>' +
      '<ol class="install-steps"></ol>' +
      '<p class="install-note"></p>' +
      '<div class="modal-actions"><button type="button" class="btn btn-primary pressable" data-guide-retry></button>' +
      '<button type="button" class="btn btn-ghost pressable" data-guide-close>بستن</button></div>';
    wrap.querySelector('h3').textContent = 'دانلود ' + brandFa();
    wrap.querySelector('p').textContent = data.intro;
    const ol = wrap.querySelector('ol');
    data.steps.forEach((t) => { const li = document.createElement('li'); li.textContent = t; ol.appendChild(li); });
    // دلیل نیامدنِ پنجرهٔ نصب (اگر تشخیص وضعیت اجرا شده یا مسئلهٔ واضحی هست)
    let why = '';
    if (kind !== 'insecure') {
      if (!secure) { why = 'صفحه با http باز شده؛ نصب فقط با https.'; }
      else if (inFrame()) { why = 'این صفحه داخل یک قاب (iframe/وب‌ویو) باز شده؛ مرورگر در این حالت پنجرهٔ نصب نمی‌دهد. آدرس را در تب جدید باز کن.'; }
      else if (SN.lastDiag) { const bad = SN.lastDiag.filter((c) => !c.ok && c.id !== 'installable').map((c) => c.label + ': ' + c.text + (c.hint ? ' — ' + c.hint : '')); if (bad.length) { why = bad.join(' | '); } }
    }
    wrap.querySelector('.install-note').textContent = [data.note, why].filter(Boolean).join(' — ');
    if (!wrap.querySelector('.install-note').textContent) { wrap.querySelector('.install-note').remove(); }
    root.appendChild(wrap);
    const retry = wrap.querySelector('[data-guide-retry]');
    const canPrompt = () => !!deferredPrompt && !installed;
    function paintRetry() {
      if (installed) { retry.textContent = 'نصب‌شده ✓'; retry.disabled = true; return; }
      if (canPrompt()) { retry.textContent = 'نصب کن'; retry.disabled = false; retry.classList.add('is-ready'); }
      else { retry.textContent = chromium ? 'در انتظار مرورگر…' : 'متوجه شدم'; retry.disabled = chromium; retry.classList.remove('is-ready'); }
    }
    const close = () => { document.removeEventListener('keydown', onKey); window.removeEventListener('sn:installable', onReady); wrap.remove(); };
    const onKey = (ev) => { if (ev.key === 'Escape') { close(); } };
    const onReady = () => { paintRetry(); };
    const doPrompt = () => {
      if (!canPrompt()) { return; }
      const p = deferredPrompt; deferredPrompt = null; close();
      p.prompt();
      p.userChoice.then((c) => { if (c && c.outcome === 'accepted') { markInstalled(); SN.toast(brandFa() + ' نصب شد؛ از صفحهٔ اصلی گوشی یا منوی اپ‌ها بازش کن.', 'success'); } else { setStatus('قابل نصب'); } }).catch(() => { setStatus('قابل نصب'); });
    };
    wrap.querySelector('[data-guide-close]').addEventListener('click', close);
    retry.addEventListener('click', () => { if (canPrompt()) { doPrompt(); } else if (installed) { close(); } else { close(); } });
    window.addEventListener('sn:installable', onReady);
    window.addEventListener('appinstalled', () => { paintRetry(); });
    wrap.addEventListener('click', (ev) => { if (ev.target === wrap) { close(); } });
    document.addEventListener('keydown', onKey);
    paintRetry();
    (canPrompt() ? retry : wrap.querySelector('[data-guide-close]')).focus();
  };

  /* بررسی دستی نسخهٔ جدید (تنظیمات ← اپلیکیشن) */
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

  /* ---------------------------------------------------------------- تشخیص وضعیت نصب (تنظیمات ← اپلیکیشن) */
  function platformInfo() {
    const ua = navigator.userAgent || '';
    const ios = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const android = /android/i.test(ua);
    const webview = /fbiav|fbios|instagram|line\/|micromessenger|telegrambot|twitter|whatsapp|snapchat|; wv\)/i.test(ua) ? ' (وب‌ویو داخل یک اپ)' : '';
    const browser = /edg\//i.test(ua) ? 'Edge' : /opr\/|opera/i.test(ua) ? 'Opera' : /samsungbrowser/i.test(ua) ? 'Samsung Internet' : /firefox\//i.test(ua) ? 'Firefox' : /chrome\//i.test(ua) ? 'Chrome' : /safari\//i.test(ua) ? 'Safari' : 'ناشناخته';
    return { ios, android, webview, browser, label: (ios ? 'آیفون/آیپد' : android ? 'اندروید' : 'کامپیوتر') + ' · ' + browser + webview };
  }
  function inFrame() { try { return window.top !== window.self; } catch (e) { return true; } }
  async function swState() {
    if (!('serviceWorker' in navigator) || !secure) { return { ok: false, text: secure ? 'مرورگر پشتیبانی نمی‌کند' : 'بدون https فعال نیست', hint: 'Service Worker فقط در https فعال است.' }; }
    try {
      const reg = await navigator.serviceWorker.getRegistration(SN.url('/'));
      if (!reg) { return { ok: false, text: 'ثبت نشده', hint: 'فایل sw.js در ریشهٔ سایت در دسترس نیست یا ثبت آن خطا داده؛ کنسول مرورگر (F12) را ببین.' }; }
      if (reg.active) { return { ok: true, text: 'فعال' }; }
      if (reg.installing) { return { ok: false, text: 'در حال نصب…', hint: 'یک لحظه صبر کن و دوباره بررسی کن.' }; }
      if (reg.waiting) { return { ok: true, text: 'نسخهٔ جدید در انتظار', hint: 'دکمهٔ «به‌روزرسانی» را بزن.' }; }
      return { ok: false, text: 'نامشخص' };
    } catch (e) { return { ok: false, text: 'خطا: ' + (e && e.message ? e.message : e), hint: 'معمولاً گواهی https نامعتبر است (هشدار کنار آدرس) یا sw.js با MIME اشتباه سرو می‌شود.' }; }
  }
  async function manifestCheck() {
    const link = document.querySelector('link[rel="manifest"]');
    if (!link) { return { ok: false, text: 'تگ manifest در صفحه نیست' }; }
    try {
      const r = await fetch(link.href, { cache: 'no-store', credentials: 'same-origin' });
      const ct = (r.headers.get('content-type') || '');
      const m = await r.json();
      const probs = [];
      if (!m.name && !m.short_name) { probs.push('name/short_name'); }
      if (!m.start_url) { probs.push('start_url'); }
      if (['standalone', 'fullscreen', 'minimal-ui'].indexOf(m.display) === -1) { probs.push('display'); }
      const sizes = (m.icons || []).map((i) => String(i.sizes || ''));
      if (sizes.indexOf('192x192') === -1 || sizes.indexOf('512x512') === -1) { probs.push('icons 192/512'); }
      if (probs.length) { return { ok: false, text: 'ناقص: ' + probs.join('، ') }; }
      const goodType = /json|manifest/i.test(ct);
      return { ok: r.ok && goodType, text: r.ok ? 'OK (' + ct.split(';')[0] + ')' : 'HTTP ' + r.status, hint: goodType ? '' : 'نوع محتوا باید application/manifest+json یا JSON باشد.', data: m };
    } catch (e) { return { ok: false, text: 'خوانده نشد', hint: 'manifest یا در دسترس نیست یا JSON معتبر برنمی‌گرداند.' }; }
  }
  async function serverCheck() {
    try {
      const r = await fetch(SN.url('/pwa-diag'), { cache: 'no-store', credentials: 'same-origin' });
      const d = await r.json();
      const bad = [];
      if (d.scheme !== 'https') { bad.push('سرور درخواست را http دیده'); }
      if (!d.sw_js || !d.sw_js.exists) { bad.push('sw.js در ریشه نیست'); }
      if (!d.htaccess || !d.htaccess.exists) { bad.push('.htaccess نیست'); } else { if (!d.htaccess.manifest_mime) { bad.push('.htaccess قدیمی (بدون AddType manifest)'); } if (!d.htaccess.rewrite) { bad.push('.htaccess بدون قاعدهٔ مسیریابی'); } }
      if (!d.db || !d.db.configured) { bad.push('config/database.php تنظیم نشده'); }
      else if (d.db.missing_tables && d.db.missing_tables.length) { bad.push('جدول غایب: ' + d.db.missing_tables.join('، ')); }
      if (d.db && d.db.error) { bad.push('خطای دیتابیس: ' + String(d.db.error).slice(0, 120)); }
      const iconBad = Object.keys(d.icons || {}).filter((k) => !d.icons[k]);
      if (iconBad.length) { bad.push('آیکون نیست: ' + iconBad.join('، ')); }
      const text = 'PHP ' + d.php + ' · ' + d.scheme + '://' + d.host + ' · ' + d.app + ' · sw.js ' + (d.sw_js && d.sw_js.exists ? d.sw_js.version : '—');
      return { ok: bad.length === 0, text: bad.length ? text : text + ' · همه‌چیز سرور ✓', hint: bad.join(' | '), data: d };
    } catch (e) { return { ok: false, text: '/pwa-diag خوانده نشد', hint: 'شاید .htaccess قدیمی باشد یا فایل‌های app/ کامل آپلود نشده باشند.' }; }
  }
  async function iconsCheck(m) {
    if (!m || !m.icons) { return { ok: false, text: 'بدون manifest' }; }
    const pick = (sz) => m.icons.find((i) => String(i.sizes) === sz && (i.purpose || 'any') === 'any');
    const list = [pick('192x192'), pick('512x512')].filter(Boolean);
    if (list.length < 2) { return { ok: false, text: 'آیکون ۱۹۲ یا ۵۱۲ تعریف نشده' }; }
    const out = await Promise.all(list.map(async (i) => { try { const r = await fetch(new URL(i.src, location.href).href, { cache: 'no-store' }); return r.ok && /image\//.test(r.headers.get('content-type') || ''); } catch (e) { return false; } }));
    return out.every(Boolean) ? { ok: true, text: list.map((i) => i.sizes).join(' + ') + ' بارگذاری شد' } : { ok: false, text: 'بعضی آیکون‌ها بارگذاری نشدند', hint: 'فایل‌های assets/img/icons باید روی هاست باشند.' };
  }
  /** SN.pwaDiag() → Promise<Array<{id,label,ok,text,hint}>> */
  SN.pwaDiag = async function () {
    const pf = platformInfo();
    const manifest = await manifestCheck();
    const [sw, icons, server] = await Promise.all([swState(), iconsCheck(manifest.data), serverCheck()]);
    return [
      { id: 'secure', label: 'اتصال امن (https معتبر)', ok: secure && window.isSecureContext !== false, text: secure ? (window.isSecureContext === false ? 'گواهی نامعتبر (isSecureContext=false)' : 'https') : 'http', hint: 'اگر کنار آدرس هشدار گواهی می‌بینی، مرورگر Service Worker و نصب را فعال نمی‌کند؛ اول هشدار را برطرف کن.' },
      { id: 'frame', label: 'صفحه داخل قاب (iframe) نیست', ok: !inFrame(), text: inFrame() ? 'داخل iframe' : 'تب مستقل', hint: 'مرورگر داخل iframe پنجرهٔ نصب نمی‌دهد؛ آدرس سایت را در تب جدید باز کن.' },
      { id: 'sw', label: 'Service Worker', ok: sw.ok, text: sw.text, hint: sw.hint || '' },
      { id: 'manifest', label: 'Manifest', ok: manifest.ok, text: manifest.text, hint: manifest.hint || '' },
      { id: 'icons', label: 'آیکون‌های ۱۹۲ و ۵۱۲', ok: icons.ok, text: icons.text, hint: icons.hint || '' },
      { id: 'server', label: 'سرور (PHP، https، sw.js، .htaccess، دیتابیس)', ok: server.ok, text: server.text, hint: server.hint || '' },
      { id: 'installable', label: 'مرورگر پنجرهٔ نصب می‌دهد', ok: !!deferredPrompt || installed, text: installed ? 'نصب‌شده' : (deferredPrompt ? 'بله (beforeinstallprompt)' : 'هنوز نه'), hint: pf.ios ? 'در iOS مرورگر پنجرهٔ نصب به سایت نمی‌دهد؛ نصب از Share ← Add to Home Screen.' : (pf.browser === 'Firefox' ? 'فایرفاکس beforeinstallprompt ندارد؛ نصب از منوی مرورگر.' : 'در کروم/اج اگر همهٔ موارد بالا ✔ است، چند ثانیه صبر کن تا Service Worker فعال شود یا صفحه را رفرش کن؛ از منوی مرورگر هم می‌توانی «Install app» را بزنی.') },
      { id: 'mode', label: 'حالت اجرا', ok: true, text: isStandalone() ? 'standalone (از آیکون اپ)' : 'مرورگر' },
      { id: 'browser', label: 'مرورگر / دستگاه', ok: true, text: pf.label },
    ];
  };
  SN.lastDiag = null;
  async function renderDiag(list) {
    const ul = document.querySelector('[data-pwa-diag]'); if (!ul) { return; }
    ul.innerHTML = '';
    list.forEach((c) => {
      const li = document.createElement('li'); li.className = 'diag-item ' + (c.ok ? 'is-ok' : 'is-bad');
      const dot = document.createElement('span'); dot.className = 'diag-dot'; dot.setAttribute('aria-hidden', 'true');
      const body = document.createElement('div'); body.className = 'diag-body';
      const b = document.createElement('b'); b.textContent = c.label;
      const s = document.createElement('small'); s.textContent = c.text + (c.hint && !c.ok ? ' — ' + c.hint : '');
      body.appendChild(b); body.appendChild(s); li.appendChild(dot); li.appendChild(body); ul.appendChild(li);
    });
  }
  async function runDiag() { SN.lastDiag = await SN.pwaDiag(); renderDiag(SN.lastDiag); return SN.lastDiag; }
  SN.runDiag = runDiag;
  document.addEventListener('click', (e) => { if (e.target.closest('[data-pwa-diag-run]')) { e.preventDefault(); runDiag(); } });
  if (document.querySelector('[data-pwa-diag]')) { setTimeout(runDiag, 2500); }   // بعد از ثبت SW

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
      // فقط CSSهای همین صفحه + حداکثر ۳ اسکریپت اصلی (بقیهٔ دارایی‌ها با SWR در طول استفاده کش می‌شوند)
      const css = Array.from(document.querySelectorAll('link[rel="stylesheet"][href]')).map((el) => el.href);
      const js = Array.from(document.scripts).map((s) => s.src).filter(Boolean).slice(0, 3);
      const urls = css.concat(js).filter((u) => u.indexOf(location.origin) === 0).slice(0, 12);
      if (reg.active && urls.length) { reg.active.postMessage({ type: 'CACHE_URLS', urls: urls }); }
    }).catch(() => {});
  }

  /* ---------------------------------------------------------------- نام برند برای پیام‌ها (از boot JSON) */
  try { const boot = document.getElementById('sn-boot'); if (boot) { const b = JSON.parse(boot.textContent || '{}'); if (b.brand) { SN.brand = b.brand; } } } catch (e) { /* ignore */ }
})(window.SN);
