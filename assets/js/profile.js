/* ==========================================================================
   Study Nest — پروفایل: انیمیشن نمودار ستونی (ارتفاع از صفر تا مقدار)
   ========================================================================== */
'use strict';
(function (SN) {
  const bars = document.querySelectorAll('.profile-page .bar');
  bars.forEach((b) => { const h = b.style.height; b.style.height = '0%'; requestAnimationFrame(() => requestAnimationFrame(() => { b.style.height = h; })); });
})(window.SN);
