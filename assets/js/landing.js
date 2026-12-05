/* ==========================================================================
   DarsBox — لندینگ: سربرگ هنگام اسکرول، حرکت ملایم پیش‌نمایش با نشانگر (فقط دسکتاپ)،
   شمارش نرم آمار وقتی وارد دید می‌شود. انیمیشن‌های تیتر/خطوط/کلمه در motion.js هستند.
   ========================================================================== */
'use strict';
(function (SN) {
  const nav = document.getElementById('lnNav');
  if (nav) {
    const onScroll = () => nav.classList.toggle('is-scrolled', window.scrollY > 8);
    window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
  }
  // شمارش نرم اعداد آمار (از ۰ تا مقدار؛ فقط transform/opacity در انیمیشن‌های دیگر)
  const counters = document.querySelectorAll('.ln-stat strong[data-stat]');
  if (counters.length && !SN.reducedMotion() && typeof IntersectionObserver !== 'undefined') {
    const fa = SN.fa;
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (!en.isIntersecting) return;
        const el = en.target; io.unobserve(el);
        const target = parseInt(String(el.textContent).replace(/[^\d]/g, ''), 10) || 0;
        const t0 = performance.now(), dur = 900;
        const step = (t) => { const k = Math.min(1, (t - t0) / dur); const e = 1 - Math.pow(1 - k, 3); el.textContent = fa(Math.round(target * e)); if (k < 1) requestAnimationFrame(step); };
        requestAnimationFrame(step);
      });
    }, { threshold: 0.4 });
    counters.forEach((c) => io.observe(c));
  }
  // اریبِ ملایم پیش‌نمایش با حرکت نشانگر (فقط پوینتر دقیق؛ در لمسی خاموش)
  const visual = document.querySelector('.ln-hero-visual'), mock = document.querySelector('.ln-mock');
  if (visual && mock && !SN.reducedMotion() && window.matchMedia('(pointer:fine)').matches) {
    visual.addEventListener('pointermove', (e) => {
      const r = visual.getBoundingClientRect(); const x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
      mock.style.transform = 'rotateY(' + (-6 + x * -6) + 'deg) rotateX(' + (3 - y * 5) + 'deg)';
    });
    visual.addEventListener('pointerleave', () => { mock.style.transform = ''; });
  }
})(window.SN);
