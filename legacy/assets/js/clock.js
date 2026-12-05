/* ==========================================================================
   Study Nest — موتور ساعت دقیق
   • زمان همیشه از ساعت سیستم (Date.now) خوانده می‌شود، نه از شمارنده‌ها → بدون انحراف
   • حلقهٔ requestAnimationFrame عقربه‌ها را روان می‌چرخاند و متن دیجیتال فقط با تغییر ثانیه
   • تشخیص گذشتن نیمه‌شب برای «نفرات برتر»
   ========================================================================== */
'use strict';

const Clock = (() => {
  const bindings = []; // {el, kind, start?, last}
  const midnightCbs = [];
  let rafId = null;
  let lastDay = U.todayKey();
  let lastSecond = -1;

  const now = () => Date.now();
  const elapsed = (startTs) => Math.max(0, Date.now() - startTs);

  /** ثبت یک عنصر برای به‌روزرسانی خودکار
   *  kind: 'time' | 'date' | 'weekday' | 'analog' | 'timer-digital' | 'timer-analog' | 'countdown' */
  function bind(el, kind, startTs = null) {
    if (!el) return () => {};
    const b = { el, kind, start: startTs, last: null };
    bindings.push(b);
    tickOne(b, true);
    return () => { const i = bindings.indexOf(b); if (i >= 0) bindings.splice(i, 1); };
  }
  /** پاک‌کردن همهٔ bindingهای داخل یک عنصر (مثلاً هنگام تعویض صفحه) */
  function unbindWithin(root) {
    for (let i = bindings.length - 1; i >= 0; i--) if (root.contains(bindings[i].el)) bindings.splice(i, 1);
  }

  function setRot(el, deg) { el.style.transform = `rotate(${deg}deg)`; }

  function tickOne(b, force = false) {
    const { el, kind } = b;
    if (!el.isConnected) return;
    const d = new Date();
    const sec = d.getSeconds();
    switch (kind) {
      case 'time': {
        if (!force && sec === b.last) return;
        b.last = sec;
        el.textContent = U.fa(`${U.pad2(d.getHours())}:${U.pad2(d.getMinutes())}:${U.pad2(sec)}`);
        break;
      }
      case 'date': {
        const k = U.dateKey(d); if (!force && k === b.last) return; b.last = k;
        el.textContent = U.fmtJalali(d, false);
        break;
      }
      case 'weekday': {
        const k = U.dateKey(d); if (!force && k === b.last) return; b.last = k;
        el.textContent = U.WEEKDAYS_FA[U.weekdayIndex(d)];
        break;
      }
      case 'analog': {
        const ms = d.getMilliseconds();
        const s = sec + ms / 1000, m = d.getMinutes() + s / 60, h = (d.getHours() % 12) + m / 60;
        const sh = el.querySelector('.hand-s'), mh = el.querySelector('.hand-m'), hh = el.querySelector('.hand-h');
        if (sh) setRot(sh, s * 6); if (mh) setRot(mh, m * 6); if (hh) setRot(hh, h * 30);
        break;
      }
      case 'timer-digital': {
        const total = Math.floor(elapsed(b.start) / 1000);
        if (!force && total === b.last) return; b.last = total;
        el.textContent = U.fmtHMS(total);
        break;
      }
      case 'timer-analog': {
        const e = elapsed(b.start);
        const s = (e / 1000) % 60, m = (e / 60000) % 60, h = (e / 3600000) % 12;
        const sh = el.querySelector('.hand-s'), mh = el.querySelector('.hand-m'), hh = el.querySelector('.hand-h');
        if (sh) setRot(sh, s * 6); if (mh) setRot(mh, m * 6); if (hh) setRot(hh, h * 30);
        break;
      }
      case 'countdown': {
        const end = new Date(d); end.setHours(24, 0, 0, 0);
        const left = Math.max(0, Math.floor((end - d) / 1000));
        if (!force && left === b.last) return; b.last = left;
        el.textContent = U.fmtHMS(left);
        break;
      }
      default: break;
    }
  }

  function loop() {
    const d = new Date();
    // تشخیص نیمه‌شب
    const day = U.dateKey(d);
    if (day !== lastDay) { const old = lastDay; lastDay = day; midnightCbs.forEach((cb) => { try { cb(old, day); } catch (e) { console.error(e); } }); }
    const secChanged = d.getSeconds() !== lastSecond || d.getMilliseconds() < 20;
    lastSecond = d.getSeconds();
    for (const b of bindings) {
      const analogLike = b.kind === 'analog' || b.kind === 'timer-analog';
      if (analogLike || secChanged || b.last === null) tickOne(b, false);
    }
    rafId = requestAnimationFrame(loop);
  }

  function start() {
    if (rafId !== null) return;
    lastDay = U.todayKey();
    rafId = requestAnimationFrame(loop);
    // اگر صفحه در پس‌زمینه بود، rAF متوقف می‌شود؛ با برگشت، فوراً همگام کن
    document.addEventListener('visibilitychange', () => { if (!document.hidden) bindings.forEach((b) => tickOne(b, true)); });
  }

  function onMidnight(cb) { midnightCbs.push(cb); }

  /** SVG ساعت عقربه‌ای */
  function analogSVG(size = 120, cls = '') {
    const r = size / 2;
    return `<svg class="analog ${cls}" viewBox="0 0 ${size} ${size}" width="${size}" height="${size}" aria-label="ساعت عقربه‌ای">
      <defs><radialGradient id="ag${r}" cx="50%" cy="40%" r="70%"><stop offset="0" stop-color="rgba(255,255,255,.18)"/><stop offset="1" stop-color="rgba(255,255,255,.04)"/></radialGradient></defs>
      <circle cx="${r}" cy="${r}" r="${r - 2}" fill="url(#ag${r})" stroke="rgba(255,255,255,.25)" stroke-width="2"/>
      ${Array.from({ length: 60 }, (_, i) => {
        const a = (i / 60) * Math.PI * 2; const big = i % 5 === 0;
        const r1 = r - (big ? 10 : 6), r2 = r - 4;
        return `<line x1="${r + Math.sin(a) * r1}" y1="${r - Math.cos(a) * r1}" x2="${r + Math.sin(a) * r2}" y2="${r - Math.cos(a) * r2}" stroke="${big ? 'rgba(255,255,255,.85)' : 'rgba(255,255,255,.35)'}" stroke-width="${big ? 2 : 1}" stroke-linecap="round"/>`;
      }).join('')}
      ${[12, 3, 6, 9].map((n) => { const a = (n / 12) * Math.PI * 2; const rr = r - 20; return `<text x="${r + Math.sin(a) * rr}" y="${r - Math.cos(a) * rr + 4}" text-anchor="middle" font-size="${Math.round(size / 11)}" fill="rgba(255,255,255,.9)" font-weight="700">${U.fa(n)}</text>`; }).join('')}
      <line class="hand hand-h" x1="${r}" y1="${r}" x2="${r}" y2="${r - r * 0.5}" stroke="#e6e9f2" stroke-width="${Math.max(3, size / 30)}" stroke-linecap="round" style="transform-origin:${r}px ${r}px"/>
      <line class="hand hand-m" x1="${r}" y1="${r}" x2="${r}" y2="${r - r * 0.72}" stroke="#e6e9f2" stroke-width="${Math.max(2, size / 40)}" stroke-linecap="round" style="transform-origin:${r}px ${r}px"/>
      <line class="hand hand-s" x1="${r}" y1="${r + r * 0.18}" x2="${r}" y2="${r - r * 0.8}" stroke="#22d3ee" stroke-width="${Math.max(1.5, size / 60)}" stroke-linecap="round" style="transform-origin:${r}px ${r}px"/>
      <circle cx="${r}" cy="${r}" r="${Math.max(3, size / 30)}" fill="#22d3ee"/>
    </svg>`;
  }

  return { start, bind, unbindWithin, now, elapsed, onMidnight, analogSVG, get running() { return rafId !== null; } };
})();
