/* ==========================================================================
   Study Nest — ورود / ثبت‌نام با AJAX (نمایش خطا درجا؛ بدون بارگذاری مجدد)
   ========================================================================== */
'use strict';
(function (SN) {
  const $ = (s) => document.querySelector(s);
  const form = $('.auth-card form[data-ajax]');
  if (!form) return;
  let box = $('.form-error', form);
  if (!box) { box = document.createElement('div'); box.className = 'flash flash-error form-error'; box.hidden = true; form.prepend(box); }
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    box.hidden = true;
    const btn = form.querySelector('button[type="submit"]'); btn.classList.add('is-busy'); btn.disabled = true;
    try {
      const r = await SN.submitForm(form);
      const d = r.data || {};
      if (r.ok && d.redirect) { location.href = d.redirect; return; }
      if (r.ok && d.ok) { location.reload(); return; }
      const msg = d.error || (d.errors && d.errors[0]) || 'نام کاربری یا رمز عبور درست نیست.';
      box.innerHTML = ''; const span = document.createElement('span'); span.textContent = msg; box.appendChild(span); box.hidden = false;
    } catch (err) {
      const d = (err && err.data) || {};
      if (d && d.redirect) { location.href = d.redirect; return; }
      const msg = d.error || (d.errors && d.errors[0]) || 'ارتباط با سرور برقرار نشد.';
      box.innerHTML = ''; const span = document.createElement('span'); span.textContent = msg; box.appendChild(span); box.hidden = false;
    } finally { btn.classList.remove('is-busy'); btn.disabled = false; }
  });
})(window.SN);
