/* ==========================================================================
   Study Nest — ابزارهای عمومی (اعداد فارسی، تاریخ شمسی، زمان دقیق، toast/modal)
   ========================================================================== */
'use strict';

const U = (() => {
  // ---------------------------------------------------------------- اعداد
  const FA_DIGITS = '۰۱۲۳۴۵۶۷۸۹';
  const fa = (v) => String(v).replace(/\d/g, (d) => FA_DIGITS[+d]);
  const en = (v) => String(v)
    .replace(/[۰-۹]/g, (d) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)))
    .replace(/[٠-٩]/g, (d) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)));
  const pad2 = (n) => String(n).padStart(2, '0');

  // ---------------------------------------------------------------- زمان
  /** ۳۹۰۰ → «۱:۰۵:۰۰» (فارسی) */
  const fmtHMS = (sec) => {
    sec = Math.max(0, Math.floor(sec));
    const h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60), s = sec % 60;
    return fa(`${h}:${pad2(m)}:${pad2(s)}`);
  };
  /** ۳۹۰۰ → «۱:۰۵» */
  const fmtHM = (sec) => {
    sec = Math.max(0, Math.floor(sec));
    const h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60);
    return fa(`${h}:${pad2(m)}`);
  };
  /** ۳۹۰۰ → «۱ ساعت و ۵ دقیقه» */
  const fmtDur = (sec) => {
    sec = Math.max(0, Math.round(sec));
    const h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60);
    const parts = [];
    if (h) parts.push(`${fa(h)} ساعت`);
    if (m || !h) parts.push(`${fa(m)} دقیقه`);
    return parts.join(' و ');
  };
  const fmtHMMin = (min) => fmtDur(min * 60);
  const timeToMin = (hhmm) => { const [h, m] = hhmm.split(':').map(Number); return h * 60 + m; };
  const minToTime = (m) => `${pad2(Math.floor(m / 60) % 24)}:${pad2(m % 60)}`;

  // ---------------------------------------------------------------- تاریخ شمسی
  const JALALI_MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
    'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
  const WEEKDAYS_FA = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];
  const WEEKDAYS_FA_SHORT = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];

  /** شاخص روز هفته؛ شنبه = ۰ */
  const weekdayIndex = (d) => (d.getDay() + 1) % 7;

  function gregorianToJalali(gy, gm, gd) {
    const g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    const gy2 = gm > 2 ? gy + 1 : gy;
    let days = 355666 + 365 * gy + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100)
      + Math.floor((gy2 + 399) / 400) + gd + g_d_m[gm - 1];
    let jy = -1595 + 33 * Math.floor(days / 12053);
    days %= 12053;
    jy += 4 * Math.floor(days / 1461);
    days %= 1461;
    if (days > 365) { jy += Math.floor((days - 1) / 365); days = (days - 1) % 365; }
    let jm, jd;
    if (days < 186) { jm = 1 + Math.floor(days / 31); jd = 1 + (days % 31); }
    else { jm = 7 + Math.floor((days - 186) / 30); jd = 1 + ((days - 186) % 30); }
    return [jy, jm, jd];
  }

  const toJalali = (d) => gregorianToJalali(d.getFullYear(), d.getMonth() + 1, d.getDate());

  /** کلید روز به شکل YYYY-MM-DD (میلادی، محلی) */
  const dateKey = (d = new Date()) => `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
  const todayKey = () => dateKey(new Date());
  const parseKey = (key) => { const [y, m, d] = key.split('-').map(Number); return new Date(y, m - 1, d); };
  const addDays = (key, n) => { const d = parseKey(key); d.setDate(d.getDate() + n); return dateKey(d); };

  /** «سه‌شنبه ۱۰ آذر ۱۴۰۵» */
  const fmtJalali = (d = new Date(), withWeekday = true) => {
    const [jy, jm, jd] = toJalali(d);
    const s = `${fa(jd)} ${JALALI_MONTHS[jm - 1]} ${fa(jy)}`;
    return withWeekday ? `${WEEKDAYS_FA[weekdayIndex(d)]} ${s}` : s;
  };
  const fmtJalaliShort = (d = new Date()) => {
    const [jy, jm, jd] = toJalali(d);
    return fa(`${jd} ${JALALI_MONTHS[jm - 1]}`);
  };
  const fmtKey = (key, withWeekday = true) => fmtJalali(parseKey(key), withWeekday);

  /** نام نسبی روز: امروز / فردا / پس‌فردا / نام روز هفته */
  const relativeDay = (key) => {
    const t = todayKey();
    const diff = Math.round((parseKey(key) - parseKey(t)) / 86400000);
    if (diff === 0) return 'امروز';
    if (diff === 1) return 'فردا';
    if (diff === 2) return 'پس‌فردا';
    if (diff === -1) return 'دیروز';
    return WEEKDAYS_FA[weekdayIndex(parseKey(key))];
  };

  // ---------------------------------------------------------------- متفرقه
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  }[c]));

  const uid = (prefix = 'id') => `${prefix}_${Date.now().toString(36)}${Math.random().toString(36).slice(2, 8)}`;

  /** کد گروه: SN-7K3Q9 (بدون حروف مبهم) */
  const groupCode = () => {
    const chars = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    let s = '';
    for (let i = 0; i < 5; i++) s += chars[Math.floor(Math.random() * chars.length)];
    return `SN-${s}`;
  };

  const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
  const rand = (a, b) => a + Math.random() * (b - a);
  const randInt = (a, b) => Math.floor(rand(a, b + 1));
  const pick = (arr) => arr[Math.floor(Math.random() * arr.length)];
  const shuffle = (arr) => { const a = arr.slice(); for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; };

  const debounce = (fn, ms = 200) => { let t; return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); }; };

  /** هش سادهٔ رشته (FNV-1a) برای انتخاب رنگ */
  const hash = (str) => { let h = 2166136261; for (let i = 0; i < str.length; i++) { h ^= str.charCodeAt(i); h = Math.imul(h, 16777619); } return h >>> 0; };

  /** هش رمز عبور (SHA-256 در صورت وجود، وگرنه FNV) */
  async function hashPass(pw) {
    try {
      if (window.crypto && crypto.subtle) {
        const buf = await crypto.subtle.digest('SHA-256', new TextEncoder().encode('studynest::' + pw));
        return Array.from(new Uint8Array(buf)).map((b) => b.toString(16).padStart(2, '0')).join('');
      }
    } catch (e) { /* fallthrough */ }
    return 'fnv_' + hash('studynest::' + pw).toString(16);
  }

  /** نرمال‌سازی متن فارسی/عربی برای مقایسه */
  const normalize = (s) => String(s ?? '')
    .replace(/[\u064B-\u065F\u0670]/g, '')      // اعراب
    .replace(/[يى]/g, 'ی').replace(/ك/g, 'ک').replace(/ة/g, 'ه').replace(/ؤ/g, 'و').replace(/إ|أ|آ/g, 'ا')
    .replace(/\u200c/g, ' ').replace(/\s+/g, ' ').trim().toLowerCase();

  const copyText = async (text) => {
    try { await navigator.clipboard.writeText(text); return true; } catch (e) {
      const ta = document.createElement('textarea'); ta.value = text; document.body.appendChild(ta); ta.select();
      try { document.execCommand('copy'); } catch (e2) { /* ignore */ }
      ta.remove(); return true;
    }
  };

  // ---------------------------------------------------------------- رابط: toast
  let toastHost = null;
  function toast(msg, type = 'info', ms = 3200) {
    if (!toastHost) { toastHost = document.createElement('div'); toastHost.className = 'toast-host'; document.body.appendChild(toastHost); }
    const el = document.createElement('div');
    el.className = `toast toast-${type}`;
    const icon = { info: 'ℹ️', success: '✅', warn: '⚠️', error: '⛔', ai: '✨' }[type] || 'ℹ️';
    el.innerHTML = `<span class="toast-icon">${icon}</span><span>${esc(msg)}</span>`;
    toastHost.appendChild(el);
    requestAnimationFrame(() => el.classList.add('show'));
    setTimeout(() => { el.classList.remove('show'); setTimeout(() => el.remove(), 300); }, ms);
    return el;
  }

  // ---------------------------------------------------------------- رابط: modal
  let modalHost = null;
  function ensureModalHost() {
    if (!modalHost) { modalHost = document.createElement('div'); modalHost.className = 'modal-host'; document.body.appendChild(modalHost); }
    return modalHost;
  }
  /**
   * modal({title, body(html), actions:[{label, kind, onClick(close)}], wide})
   * → returns {close, el}
   */
  function modal({ title = '', body = '', actions = [], wide = false, onClose = null, closable = true } = {}) {
    const host = ensureModalHost();
    const wrap = document.createElement('div');
    wrap.className = 'modal-wrap';
    wrap.innerHTML = `
      <div class="modal-backdrop"></div>
      <div class="modal glass ${wide ? 'modal-wide' : ''}" role="dialog" aria-modal="true">
        <div class="modal-head"><h3>${esc(title)}</h3>${closable ? '<button class="icon-btn modal-x" aria-label="بستن">✕</button>' : ''}</div>
        <div class="modal-body">${body}</div>
        <div class="modal-actions"></div>
      </div>`;
    const actionsEl = wrap.querySelector('.modal-actions');
    const close = () => { wrap.classList.remove('open'); setTimeout(() => wrap.remove(), 220); if (onClose) onClose(); };
    actions.forEach((a) => {
      const b = document.createElement('button');
      b.className = `btn ${a.kind || 'ghost'}`;
      b.innerHTML = a.label;
      b.onclick = () => a.onClick ? a.onClick(close, wrap) : close();
      actionsEl.appendChild(b);
    });
    if (closable) {
      wrap.querySelector('.modal-x').onclick = close;
      wrap.querySelector('.modal-backdrop').onclick = close;
    }
    host.appendChild(wrap);
    requestAnimationFrame(() => wrap.classList.add('open'));
    return { close, el: wrap };
  }

  return {
    fa, en, pad2, esc, uid, groupCode, clamp, rand, randInt, pick, shuffle, debounce, hash, hashPass, normalize, copyText,
    fmtHMS, fmtHM, fmtDur, fmtHMMin, timeToMin, minToTime,
    JALALI_MONTHS, WEEKDAYS_FA, WEEKDAYS_FA_SHORT, toJalali, weekdayIndex, fmtJalali, fmtJalaliShort, dateKey, todayKey, parseKey, addDays, fmtKey, relativeDay,
    toast, modal,
  };
})();
