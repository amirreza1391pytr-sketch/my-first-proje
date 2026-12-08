/* ==========================================================================
   DarsBox — پروفایل: انیمیشن نمودار ستونی (ارتفاع از صفر تا مقدار)
   ========================================================================== */
'use strict';
(function (SN) {
  function animateBars(root) {
    const bars = (root || document).querySelectorAll('.profile-page .bar, .bar');
    bars.forEach((b) => {
      const h = b.getAttribute('data-h') || b.style.height;
      b.setAttribute('data-h', h);
      b.style.height = '0%';
      requestAnimationFrame(() => requestAnimationFrame(() => { b.style.height = h; }));
    });
  }
  // با SN.page: بعد از ناوبری بدون رفرش به پروفایل، نمودارهای تازه هم انیمیت می‌شوند
  (SN.page || ((fn) => fn()))(function () { animateBars(document); });
  // هنگام بازگشت به تب «تحلیل‌گر»، ستون‌ها دوباره نرم رشد کنند
  document.addEventListener('sn:tab', function (e) {
    if (e.detail && e.detail.id === 'analysis' && e.detail.panel) { animateBars(e.detail.panel); }
  });
})(window.SN);
