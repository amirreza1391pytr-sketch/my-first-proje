/* ==========================================================================
   DarsBox — پروفایل: انیمیشن نمودار ستونی (ارتفاع از صفر تا مقدار)
   ========================================================================== */
'use strict';
(function (SN) {
  // با SN.page: بعد از ناوبری بدون رفرش به پروفایل، نمودارهای تازه هم انیمیت می‌شوند
  (SN.page || ((fn) => fn()))(function () {
    const bars = document.querySelectorAll('.profile-page .bar');
    bars.forEach((b) => { const h = b.style.height; b.style.height = '0%'; requestAnimationFrame(() => requestAnimationFrame(() => { b.style.height = h; })); });
  });
})(window.SN);
