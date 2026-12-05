/* ==========================================================================
   Study Nest — داشبورد: فیلتر اتاق‌ها (در app.js)، انیمیشن نوار پیشرفت هدف
   ========================================================================== */
'use strict';
(function (SN) {
  document.querySelectorAll('.goal-strip .progress span').forEach((b) => { const w = b.style.width; b.style.width = '0%'; requestAnimationFrame(() => requestAnimationFrame(() => { b.style.width = w; })); });
})(window.SN);
