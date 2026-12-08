/* ==========================================================================
   DarsBox — لندینگ: سربرگ هنگام اسکرول، حرکت ملایم قاب گوشی با نشانگر (فقط دسکتاپ)،
   شمارش نرم آمار وقتی وارد دید می‌شود، پیشنهاد نسخهٔ دانلود متناسب با سیستم‌عامل (فقط راهنما).
   انیمیشن‌های تیتر/خطوط/کلمه در motion.js هستند.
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
  const visual = document.querySelector('.ln-hero-visual'), phone = document.querySelector('.ln-phone');
  if (visual && phone && !SN.reducedMotion() && window.matchMedia('(pointer:fine)').matches) {
    // چرخش ملایم قاب گوشی با حرکت نشانگر (از طریق متغیرهای CSS؛ مقیاس --ph-s دست‌نخورده می‌ماند)
    const tilt = (x, y) => { phone.style.setProperty('--rx', (-7 + x * -6).toFixed(2) + 'deg'); phone.style.setProperty('--ry', (3 - y * 5).toFixed(2) + 'deg'); };
    visual.addEventListener('pointermove', (e) => {
      const r = visual.getBoundingClientRect(); tilt((e.clientX - r.left) / r.width - .5, (e.clientY - r.top) / r.height - .5);
    });
    visual.addEventListener('pointerleave', () => { phone.style.removeProperty('--rx'); phone.style.removeProperty('--ry'); });
  }
  // نسخهٔ مناسب دستگاه: فقط برچسب/راهنما (بدون درخواست شبکه، بدون تغییر لینک‌ها)
  const dl = document.querySelector('.ln-dl');
  if (dl) {
    const ua = navigator.userAgent || '';
    const os = /Android/i.test(ua) ? 'android' : (/Windows/i.test(ua) ? 'windows' : (/iPhone|iPad|iPod/i.test(ua) ? 'ios' : (/Mac/i.test(ua) ? 'mac' : '')));
    const card = os ? dl.querySelector('[data-os="' + os + '"]') : null;
    if (card) { card.classList.add('is-suggested'); const b = document.createElement('span'); b.className = 'ln-dl-badge'; b.textContent = 'مناسب دستگاه شما'; card.appendChild(b); }
    const hint = dl.querySelector('[data-dl-hint]');
    const text = { android: 'دستگاهت اندروید است؛ فایل APK را بگیر و نصب کن.', windows: 'دستگاهت ویندوز است؛ فایل EXE را بگیر و اجرا کن.', ios: 'آیفون: نسخهٔ وب را با «اشتراک‌گذاری ← افزودن به صفحهٔ اصلی» نصب کن.', mac: 'مک: نسخهٔ وب (PWA) را از منوی مرورگر نصب کن.' }[os];
    if (hint && text) { hint.textContent = text; hint.hidden = false; }
  }
})(window.SN);
