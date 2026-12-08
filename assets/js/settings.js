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
  // «بررسی وضعیت نصب» در تب اپلیکیشن: هنگام باز بودن یا ورود به تب اپلیکیشن، تشخیص خودکار اجرا شود
  function maybeDiag() {
    const diag = document.querySelector('[data-pwa-diag]');
    const panel = document.getElementById('set-app');
    if (diag && (!panel || !panel.hidden) && typeof SN.runDiag === 'function' && !diag._diagScheduled) {
      diag._diagScheduled = true;
      setTimeout(() => SN.runDiag(), 300);
    }
  }
  maybeDiag();
  });
  document.addEventListener('sn:tab', function (e) {
    if (e.detail && e.detail.id === 'app' && typeof SN.runDiag === 'function') {
      const diag = document.querySelector('[data-pwa-diag]');
      if (diag && !diag._diagScheduled) { diag._diagScheduled = true; setTimeout(() => SN.runDiag(), 150); }
    }
  });
})(window.SN);
