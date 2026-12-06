/* ==========================================================================
   DarsBox — لایهٔ ارتباط با سرور (fetch + CSRF + JSON؛ بدون کتابخانه)
   ========================================================================== */
'use strict';
window.SN = window.SN || {};
(function (SN) {
  // دادهٔ راه‌اندازی از بلوک JSON (بدون اسکریپت درون‌خطی؛ سازگار با CSP)
  const boot = document.getElementById('sn-boot');
  if (boot) { try { Object.assign(SN, JSON.parse(boot.textContent || '{}')); } catch (e) { /* ignore */ } }
  const base = SN.base || '';
  /** مسیر داخلی → URL کامل (با پایهٔ نصب) */
  SN.url = (p) => {
    p = String(p || '/');
    if (/^https?:\/\//i.test(p)) return p;
    if (base && (p === base || p.indexOf(base + '/') === 0)) return p;
    return base + '/' + p.replace(/^\/+/, '');
  };
  /** اختلاف زمان مرورگر و سرور (ثانیه)؛ بعد از همگام‌سازی پر می‌شود */
  SN.offset = 0;
  SN.now = () => Math.floor(Date.now() / 1000) + SN.offset;

  async function request(method, path, body, opts) {
    opts = opts || {};
    const headers = Object.assign({ 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, opts.headers || {});
    let payload = body;
    if (body instanceof FormData) { payload = body; if (!payload.has('_csrf')) payload.append('_csrf', SN.csrf); }
    else if (body !== undefined && body !== null && typeof body === 'object') { headers['Content-Type'] = 'application/json'; payload = JSON.stringify(body); }
    if (method !== 'GET') headers['X-CSRF-Token'] = SN.csrf;
    const res = await fetch(SN.url(path), { method, body: payload, headers, credentials: 'same-origin', cache: 'no-store' });
    let data = null;
    const ct = res.headers.get('content-type') || '';
    if (ct.indexOf('application/json') !== -1) { try { data = await res.json(); } catch (e) { data = null; } }
    else { data = { ok: res.ok, html: await res.text(), status: res.status }; }
    if (res.status === 401 && !opts.silent401) { location.href = SN.url('/login?next=' + encodeURIComponent(location.pathname + location.search)); throw Object.assign(new Error('unauthorized'), { data }); }
    if (res.status === 503 && data && data.error === 'offline') { if (SN.netOffline) { SN.netOffline(); } throw Object.assign(new Error('offline'), { data }); }
    if (res.status === 419) { location.reload(); throw Object.assign(new Error('csrf'), { data }); }
    if (res.status === 503 && !(data && data.error)) {
      // ۵۰۳ِ خودِ هاست (صفحهٔ HTML «Service Unavailable») یا پاسخ خالی — یک بار به کاربر بگو
      if (!SN._host503Shown) { SN._host503Shown = true; if (SN.toast) { SN.toast('سرور موقتاً پاسخ نمی‌دهد (۵۰۳). اگر ادامه داشت چند دقیقه بعد دوباره امتحان کن.', 'warn'); } }
      throw Object.assign(new Error('host-503'), { data: { ok: false, error: 'host-503', status: res.status } });
    }
    if (res.status === 503 && data && data.error === 'not-installed') {
      // برنامه نصب نشده (تنظیمات دیتابیس نیست یا جدولی کم است) — یک بار در صفحه بگو
      if (!SN._notInstalledShown) { SN._notInstalledShown = true; if (SN.toast) { SN.toast('برنامه نصب نشده است (' + (data.reason === 'tables-missing' ? 'جدول‌های غایب: ' + (data.missing || []).join('، ') : 'تنظیمات دیتابیس نیست') + ') — صفحهٔ /install را اجرا کن.', 'error'); } }
      throw Object.assign(new Error('not-installed'), { data });
    }
    return { ok: res.ok && !(data && data.ok === false), status: res.status, data };
  }
  SN.api = {
    get: (p, o) => request('GET', p, undefined, o),
    post: (p, b, o) => request('POST', p, b || {}, o),
    postForm: (p, fd, o) => request('POST', p, fd, o),
  };

  /** ارسال فرم HTML با fetch (data-ajax) */
  SN.submitForm = async function (form, opts) {
    const fd = new FormData(form);
    if (form.hasAttribute('data-room') && form.getAttribute('data-room') !== '') fd.set('room', form.getAttribute('data-room'));
    const action = form.getAttribute('formaction') || form.getAttribute('action') || location.pathname;
    return request('POST', action, fd, opts);
  };
})(window.SN);
