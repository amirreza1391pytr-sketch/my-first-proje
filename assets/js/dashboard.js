/* ==========================================================================
   DarsBox — داشبورد: انیمیشن نوار پیشرفت هدف (با SN.page: بعد از هر ناوبری بدون رفرش دوباره اجرا می‌شود)
   فیلتر اتاق‌ها و تب‌های داشبورد با کامپوننت مشترک tabs.js کار می‌کنند.
   ========================================================================== */
'use strict';
(function (SN) {
  (SN.page || ((fn) => fn()))(function () {
    document.querySelectorAll('.goal-strip .progress span').forEach((b) => { const w = b.style.width; b.style.width = '0%'; requestAnimationFrame(() => requestAnimationFrame(() => { b.style.width = w; })); });
  });
})(window.SN);
