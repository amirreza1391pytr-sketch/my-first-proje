/* ==========================================================================
   DarsBox — خانه: انیمیشن نرم حلقهٔ هدف و میله‌های هفته (فقط stroke-dashoffset/height؛ بدون CLS)
   با SN.page: بعد از هر ناوبری بدون رفرش دوباره اجرا می‌شود. فیلتر اتاق‌ها با کامپوننت مشترک tabs.js کار می‌کند.
   ========================================================================== */
'use strict';
(function (SN) {
  (SN.page || ((fn) => fn()))(function () {
    const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('.goal-ring .ring-fg').forEach((ring) => {
      const pct = ring.getAttribute('style') || '';
      if (reduce) { return; }
      ring.style.setProperty('--pct', '0');
      requestAnimationFrame(() => requestAnimationFrame(() => { ring.setAttribute('style', pct); }));
    });
    document.querySelectorAll('.week-bars .wb-bar').forEach((b) => {
      const h = b.style.height; if (reduce || !h) { return; }
      b.style.height = '0%';
      requestAnimationFrame(() => requestAnimationFrame(() => { b.style.height = h; }));
    });
  });
})(window.SN);
