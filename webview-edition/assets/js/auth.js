/* ==========================================================================
   DarsBox — ورود / ثبت‌نام با AJAX (نمایش خطا درجا؛ بدون بارگذاری مجدد)
   ========================================================================== */
'use strict';
(function (SN) {
  const $ = (s) => document.querySelector(s);
  // با SN.page: جابه‌جایی ورود ↔ ثبت‌نام بدون رفرش (nav.js) فرم تازه را هم متصل می‌کند
  (SN.page || ((fn) => fn()))(init);
  function init() {
  const form = $('.auth-card form[data-ajax]');
  if (!form || form._authBound) return; form._authBound = true;
  let box = $('.form-error', form);
  if (!box) { box = document.createElement('div'); box.className = 'flash flash-error form-error'; box.hidden = true; box.setAttribute('role', 'alert'); form.prepend(box); }
  const card = form.closest('.auth-card') || form;
  const isLogin = /\/auth\/login$/.test(form.getAttribute('action') || '');
  const showError = (msg) => {
    box.innerHTML = ''; const span = document.createElement('span'); span.textContent = msg; box.appendChild(span); box.hidden = false;
    // Error Shake: کارت می‌لرزد، فیلدهای مسئول حلقهٔ قرمز می‌گیرند (ورودی فوکوس/مقدارش را نگه می‌دارد)
    SN.clearErrors(form);
    (isLogin ? ['username', 'password'] : []).forEach((n) => { const f = form.querySelector('[name="' + n + '"]'); if (f) { (f.closest('.field') || f.parentElement).classList.add('has-error'); } });
    SN.shake(card);
  };
  form.addEventListener('input', (e) => { const f = e.target.closest('.has-error'); if (f) { f.classList.remove('has-error'); } });
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    box.hidden = true; SN.clearErrors(form);
    const btn = form.querySelector('button[type="submit"]'); btn.classList.add('is-busy'); btn.disabled = true;
    try {
      const r = await SN.submitForm(form);
      const d = r.data || {};
      if (r.ok && d.redirect) { location.href = d.redirect; return; }
      if (r.ok && d.ok) { if (SN.nav) { SN.nav.reload(); } else { location.reload(); } return; }   // چیدمان عوض می‌شود (ورود → پنل): بارگذاری کامل صفحهٔ مقصد
      const msg = d.error || (d.errors && d.errors[0]) || 'نام کاربری یا رمز عبور درست نیست.';
      showError(msg);
    } catch (err) {
      const d = (err && err.data) || {};
      if (d && d.redirect) { location.href = d.redirect; return; }
      const msg = (d && d.error === 'offline') ? 'اینترنت قطع است؛ بعد از اتصال دوباره تلاش کن.' : (d.error || (d.errors && d.errors[0]) || 'ارتباط با سرور برقرار نشد.');
      showError(msg);
    } finally { btn.classList.remove('is-busy'); btn.disabled = false; }
  });
  }
})(window.SN);
