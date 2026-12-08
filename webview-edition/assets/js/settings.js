/* ==========================================================================
   DarsBox — تنظیمات: پیش‌نمایش عکس پروفایل پیش از آپلود
   ========================================================================== */
'use strict';
(function (SN) {
  // با SN.page: بعد از ناوبری بدون رفرش یا بارگذاری تنبلِ تب «عکس پروفایل»، فیلد تازه هم متصل می‌شود
  (SN.page || ((fn) => fn()))(function () {
  const inp = document.getElementById('avatarFile'); if (!inp || inp._previewBound) return; inp._previewBound = true;
  inp.addEventListener('change', () => {
    const f = inp.files && inp.files[0]; if (!f) return;
    if (f.size > 2 * 1024 * 1024) { SN.toast('حجم عکس بیشتر از ۲ مگابایت است.', 'error'); inp.value = ''; return; }
    const url = URL.createObjectURL(f);
    const img = new Image(); img.onload = () => { const slot = document.querySelector('.avatar-preview'); slot.innerHTML = ''; slot.appendChild(img); img.className = 'avatar'; img.style.width = '120px'; img.style.height = '120px'; img.style.objectFit = 'cover'; URL.revokeObjectURL(url); };
    img.src = url;
  });
  // «بررسی وضعیت نصب» در تب اپلیکیشن: بعد از ورود به تب، تشخیص خودکار اجرا شود (pwa.js فقط در بارگذاری اول خودش اجرا می‌کند)
  if (document.querySelector('[data-pwa-diag]') && typeof SN.runDiag === 'function' && !document.querySelector('[data-pwa-diag]')._diagScheduled) { document.querySelector('[data-pwa-diag]')._diagScheduled = true; setTimeout(() => SN.runDiag(), 600); }
  });
})(window.SN);
