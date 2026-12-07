/* ==========================================================================
   DarsBox — هستهٔ رابط: ساعت همگام با سرور، تایمرهای زنده، نظرسنجی، ضربان،
   نوار کناری، منوهای کشویی، جست‌وجو، اعلان‌ها، فرم‌های AJAX، شروع/پایان مطالعه بدون بارگذاری
   ========================================================================== */
'use strict';
(function (SN) {
  // ابزارهای مشترک (fa/esc/toast/confirm/icon) در motion.js تعریف شده‌اند
  const $ = SN.$, $$ = SN.$$, fa = SN.fa, esc = SN.esc;
  const pad = (n) => String(n).padStart(2, '0');

  /* ---------------------------------------------------------------- تأیید مبتنی بر مودال برای فرم‌های data-confirm */
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.hasAttribute('data-confirm') && !f.dataset.confirmed) {
      e.preventDefault();
      SN.confirm(f.getAttribute('data-confirm'), { danger: true }).then((ok) => { if (ok) { f.dataset.confirmed = '1'; f.requestSubmit ? f.requestSubmit() : f.submit(); } });
    }
  });
  document.addEventListener('click', (e) => { if (e.target.closest('[data-close-modal]')) SN.closeModal(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { SN.closeModal(); closeDropdowns(); } });

  /* ---------------------------------------------------------------- ساعت (همگام با سرور) و تایمرهای زنده */
  let clockReady = false;
  async function syncClock() {
    try {
      const t0 = Date.now();
      const r = await SN.api.get('/api/clock', { silent401: true });
      const rtt = (Date.now() - t0) / 2000;
      if (r.data && r.data.server_time) SN.offset = r.data.server_time + rtt - Date.now() / 1000;
      clockReady = true;
    } catch (e) { clockReady = true; }
  }
  const timeFmt = new Intl.DateTimeFormat('fa-IR', { timeZone: 'Asia/Tehran', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
  const dateFmt = new Intl.DateTimeFormat('fa-IR', { timeZone: 'Asia/Tehran', weekday: 'long', day: 'numeric', month: 'long' });
  const hmFmt = new Intl.DateTimeFormat('fa-IR', { timeZone: 'Asia/Tehran', hour: '2-digit', minute: '2-digit', hour12: false });
  function parseServer(s) { // 'YYYY-MM-DD HH:MM:SS' UTC → ms
    if (!s) return null;
    const m = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2}):(\d{2})/.exec(s);
    if (!m) return null;
    return Date.UTC(+m[1], +m[2] - 1, +m[3], +m[4], +m[5], +m[6]);
  }
  function fmtElapsed(sec, withHours) {
    sec = Math.max(0, Math.floor(sec));
    const h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60), s = sec % 60;
    return withHours || h > 0 ? fa(h + ':' + pad(m) + ':' + pad(s)) : fa(pad(m) + ':' + pad(s));
  }
  function tick() {
    const nowMs = Date.now() + SN.offset * 1000;
    const d = new Date(nowMs);
    const ct = $('[data-clock]'); if (ct) ct.textContent = timeFmt.format(d);
    const cd = $('[data-clock-date]'); if (cd) cd.textContent = dateFmt.format(d);
    $$('[data-since]').forEach((el) => {
      const since = parseServer(el.getAttribute('data-since'));
      const hidden = el.hasAttribute('hidden');
      if (!since) { if (!hidden && el.hasAttribute('data-live-timer')) el.textContent = ''; return; }
      if (el.hasAttribute('data-live-timer') || el.classList.contains('live-timer') || el.classList.contains('timer-big')) {
        el.textContent = fmtElapsed((nowMs - since) / 1000, true);
      }
    });
    const ft = $('[data-focus-timer]'); const fr = $('[data-running-since]');
    if (ft && fr) { const since = parseServer(fr.getAttribute('data-running-since')); ft.textContent = since ? fmtElapsed((nowMs - since) / 1000, true) : '—'; }
    const st = $('[data-study-state]'); if (st && fr) { const since = parseServer(fr.getAttribute('data-running-since')); if (since) { const dt = new Date(since); st.textContent = 'در حال مطالعه — از ' + hmFmt.format(dt); } }
    analog(d);
  }
  function analog(d) {
    const c = $('#liveClock'); if (!c || c.getAttribute('data-style') !== 'analog') return;
    let svg = $('.clock-analog', c); if (!svg) { c.insertAdjacentHTML('afterbegin', '<svg class="clock-analog" viewBox="0 0 60 60" width="40" height="40"><circle cx="30" cy="30" r="28" fill="#fff" stroke="#ddd6fe"/><line class="h" x1="30" y1="30" x2="30" y2="16" stroke="#6d28d9" stroke-width="3" stroke-linecap="round"/><line class="m" x1="30" y1="30" x2="30" y2="8" stroke="#1e1b2e" stroke-width="2" stroke-linecap="round"/></svg>'); svg = $('.clock-analog', c); }
    const h = (d.getHours() % 12) + d.getMinutes() / 60, m = d.getMinutes() + d.getSeconds() / 60;
    const tz = new Date(d.toLocaleString('en-US', { timeZone: 'Asia/Tehran' }));
    const hh = (tz.getHours() % 12) + tz.getMinutes() / 60, mm = tz.getMinutes() + tz.getSeconds() / 60;
    svg.querySelector('.h').setAttribute('transform', 'rotate(' + (hh * 30) + ' 30 30)');
    svg.querySelector('.m').setAttribute('transform', 'rotate(' + (mm * 6) + ' 30 30)');
  }

  /* ---------------------------------------------------------------- کشوهای نوار بالا */
  function closeDropdowns() { $$('.dropdown-panel').forEach((p) => { p.hidden = true; }); $$('.dropdown > button').forEach((b) => b.setAttribute('aria-expanded', 'false')); }
  document.addEventListener('click', (e) => {
    const toggle = e.target.closest('.dropdown > button');
    if (toggle) { const panel = $('.dropdown-panel', toggle.parentElement); const willOpen = panel.hidden; closeDropdowns(); panel.hidden = !willOpen; toggle.setAttribute('aria-expanded', String(willOpen)); if (willOpen && toggle.classList.contains('bell')) loadNotifications(panel); e.stopPropagation(); return; }
    if (!e.target.closest('.dropdown')) closeDropdowns();
    if (!e.target.closest('#globalSearch')) { const sb = $('#searchSuggest'); if (sb) { sb.hidden = true; } }   // جست‌وجو: با رویداد نماینده (بعد از ناوبری بدون رفرش هم کار می‌کند)
    if (e.target.closest('.flash-close')) e.target.closest('.flash').remove();
    if (e.target.closest('#sidebarCollapse')) toggleCollapse();
    if (e.target.closest('.copy-code')) { const t = e.target.closest('.copy-code').textContent.trim(); navigator.clipboard && navigator.clipboard.writeText(t).then(() => SN.toast('کپی شد: ' + t, 'success')).catch(() => SN.toast(t)); }
  });
  function toggleCollapse() {
    const sb = $('#sidebar'); sb.classList.toggle('is-collapsed'); document.body.classList.toggle('sidebar-collapsed');
    const btn = $('#sidebarCollapse'); const collapsed = sb.classList.contains('is-collapsed');   // aria/عنوان دکمه همگام با وضعیت
    if (btn) { const label = collapsed ? 'باز کردن منو' : 'جمع‌کردن منو'; btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true'); btn.setAttribute('aria-label', label); btn.title = label; }
    const fd = new FormData(); fd.append('sidebar_collapsed', sb.classList.contains('is-collapsed') ? '1' : '');
    SN.api.postForm('/settings/appearance', fd, { silent401: true }).catch(() => {});
    setTimeout(syncNavIndicator, 320);
  }

  /* ---------------------------------------------------------------- نشانگر لغزان منوی دسکتاپ (الگوی navigation-menu: انتقال نرم بین آیتم‌ها) */
  /** جای نشانگر (`.sb-indicator`) را زیر آیتم فعال می‌برد؛ بدون JS همان پس‌زمینهٔ ثابتِ .is-active دیده می‌شود */
  function syncNavIndicator() {
    const nav = $('.sb-nav'); if (!nav) { return; }
    const a = nav.querySelector('.nav-item.is-active'), ind = nav.querySelector('.sb-indicator'); if (!a || !ind) { return; }
    nav.classList.add('has-indicator');
    nav.style.setProperty('--ind-y', a.offsetTop + 'px'); nav.style.setProperty('--ind-h', a.offsetHeight + 'px');
    if (!nav.classList.contains('is-ready')) { requestAnimationFrame(() => nav.classList.add('is-ready')); }   // بار اول بدون لغزش؛ بعد از آن انتقال نرم
  }
  SN.syncNavIndicator = syncNavIndicator;
  let navIndTimer = null;
  window.addEventListener('resize', () => { clearTimeout(navIndTimer); navIndTimer = setTimeout(syncNavIndicator, 120); });
  window.addEventListener('load', syncNavIndicator);

  /* ---------------------------------------------------------------- اعلان‌ها */
  async function loadNotifications(panel) {
    const list = $('[data-notif-list]', panel); if (!list) return;
    try {
      const r = await SN.api.get('/api/poll', { silent401: true });
      const items = (r.data && r.data.latest) || [];
      if (!items.length) { list.innerHTML = '<li class="muted">اعلان نخوانده‌ای نداری.</li>'; return; }
      list.innerHTML = items.map((n) => '<li class="is-unread"><a href="' + SN.url(n.link || '/notifications') + '"><strong>' + esc(n.title) + '</strong><br><span class="muted">' + esc(n.body) + '</span></a></li>').join('') + '<li><a class="link-btn" href="' + SN.url('/notifications') + '">همهٔ اعلان‌ها</a></li>';
    } catch (e) { /* ignore */ }
  }
  function setUnread(n) { $$('[data-unread]').forEach((b) => { if (n > 0) { b.textContent = fa(n); b.hidden = false; } else { b.hidden = true; } }); }
  SN.setUnread = setUnread;

  /* ---------------------------------------------------------------- نظرسوب + ضربان */
  let since = $('[data-running-since]');
  function runningSince() { const b = document.body.getAttribute('data-running-since'); if (b) { return b; } const el = $('[data-running-since]'); return el && el.getAttribute('data-running-since') ? el.getAttribute('data-running-since') : ''; }
  function roomSlug() { const rp = $('#roomPage'); return rp ? rp.getAttribute('data-slug') : ''; }
  async function poll() {
    try {
      const r = await SN.api.get('/api/poll', { silent401: true });
      if (!r.data || !r.data.ok) return;
      setUnread(r.data.unread | 0);
      lastOnline = fa(r.data.online | 0);
      $$('[data-online]').forEach((el) => { el.textContent = lastOnline; });
    } catch (e) { /* ignore */ }
  }
  async function heartbeat() {
    if (!runningSince()) return;
    try {
      const r = await SN.api.post('/api/heartbeat', { room: roomSlug() }, { silent401: true });
      if (r.data && r.data.capped) { SN.toast('جلسهٔ مطالعه به سقف ۱۸۰ دقیقه رسید و خودکار بسته شد.', 'info'); setTimeout(() => location.reload(), 900); }
    } catch (e) { /* ignore */ }
  }

  /* ---------------------------------------------------------------- جست‌وجو */
  let searchTimer = null;
  // با رویداد نماینده: فیلد جست‌وجو داخل محتوای صفحه است و بعد از ناوبری بدون رفرش عوض می‌شود
  document.addEventListener('input', (e) => {
    const searchInput = e.target.closest ? e.target.closest('#globalSearch input') : null;
    if (searchInput) {
      clearTimeout(searchTimer);
      const q = searchInput.value.trim();
      const box = $('#searchSuggest'); if (!box) return;
      if (q.length < 2) { box.hidden = true; return; }
      searchTimer = setTimeout(async () => {
        try {
          const r = await SN.api.get('/search?q=' + encodeURIComponent(q), { silent401: true });
          const d = r.data || { rooms: [], users: [] };
          const rooms = (d.rooms || []).slice(0, 5).map((rm) => '<a href="' + SN.url('/rooms/' + rm.slug) + '">' + SN.icon('users') + '<span><span class="ss-title">' + esc(rm.name) + '</span><br><span class="ss-sub">اتاق · ' + fa(rm.members_count | 0) + ' عضو</span></span></a>').join('');
          const users = (d.users || []).slice(0, 5).map((u) => '<a href="' + SN.url('/profile/' + u.username) + '">' + SN.icon('users') + '<span><span class="ss-title">' + esc(u.name || u.username) + '</span><br><span class="ss-sub" dir="ltr">@' + esc(u.username) + '</span></span></a>').join('');
          box.innerHTML = (rooms ? '<div class="ss-group">اتاق‌ها</div>' + rooms : '') + (users ? '<div class="ss-group">کاربران</div>' + users : '') || '<div class="ss-group">نتیجه‌ای نیست — Enter برای جست‌وجوی کامل</div>';
          box.hidden = false;
        } catch (e) { /* ignore */ }
      }, 250);
    }
  });

  /* ---------------------------------------------------------------- فرم‌های AJAX */
  async function submitAjax(form) {
    form.classList.add('is-busy');
    try {
      const r = await SN.submitForm(form);
      const d = r.data || {};
      if (!r.ok) { SN.toast(d.error || 'خطا در انجام عملیات.', 'error'); return; }
      const action = form.getAttribute('formaction') || form.getAttribute('action') || '';
      if (form.hasAttribute('data-toggle')) { // تیک کار/رویداد بدون بارگذاری مجدد
        const li = form.closest('li'); if (li && typeof d.done === 'boolean') { li.classList.toggle('is-done', d.done); const b = form.querySelector('.check-box'); if (b) b.setAttribute('aria-pressed', String(d.done)); }
        if (d.message) SN.toast(d.message, 'success');
        return;
      }
      if (/\/(start|stop)$/.test(action)) { studyChanged(d, /\/start$/.test(action), form); return; }
      if (d.message) SN.toast(d.message, 'success');
      if (form.hasAttribute('data-reload') || form.hasAttribute('data-reload-page')) { // تازه‌سازی صفحهٔ جاری بدون رفرش (مثلاً افزودن کار/رویداد)
        if (d.reload !== false) { setTimeout(() => { if (SN.nav) { SN.nav.refresh(); } else { location.reload(); } }, 400); }
        return;
      }
      if (d.redirect) { if (SN.nav) { SN.nav.go(d.redirect, { replace: true }); } else { location.href = d.redirect; } return; }   // صفحهٔ مقصد (مثل ریدایرکت سرور) بدون رفرش کامل؛ بدون ورود تکراری به تاریخچه
    } catch (e) {
      SN.toast((e && e.data && e.data.error) || 'ارتباط با سرور برقرار نشد.', 'error');
    } finally { form.classList.remove('is-busy'); }
  }
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (!f.hasAttribute('data-ajax')) return;
    if (f.hasAttribute('data-confirm') && !f.dataset.confirmed) return;
    e.preventDefault(); submitAjax(f);
  });

  /* ---------------------------------------------------------------- وضعیت مطالعه (بدون بارگذاری صفحه) */
  let lastOnline = (() => { const el = $('[data-online]'); return el ? el.textContent : ''; })();
  function studyChipHtml(since) {
    const rp = $('#roomPage'); const href = rp ? SN.url('/rooms/' + rp.getAttribute('data-slug')) : SN.url('/desk');
    return '<a class="study-chip is-studying" href="' + href + '" title="برای دیدن جلسه کلیک کن"><span class="dot"></span> در حال مطالعه · <span class="live-timer" data-since="' + esc(since) + '">۰۰:۰۰</span></a>';
  }
  function onlineHtml() { return '<span class="dot online"></span> <span data-online>' + fa(lastOnline) + '</span> نفر آنلاین‌اند'; }
  /** همهٔ نشانگرهای «در حال مطالعه» صفحه را با زمان شروع سرور همگام می‌کند */
  SN.setRunning = function (since, slug) {
    $$('[data-running-since]').forEach((el) => { if (since) el.setAttribute('data-running-since', since); else el.setAttribute('data-running-since', ''); });
    $$('form[data-study="start"]').forEach((f) => { f.hidden = !!since; });
    $$('form[data-study="stop"]').forEach((f) => { f.hidden = !since; });
    $$('[data-study-state]').forEach((el) => { el.textContent = since ? 'در حال مطالعه' : 'آماده‌ای؟'; });
    $$('.live-timer.big[data-since], .timer-big[data-since]').forEach((el) => { if (since) { el.setAttribute('data-since', since); el.hidden = false; } else { el.setAttribute('data-since', ''); if (el.classList.contains('live-timer')) el.hidden = true; } });
    const fl = $('[data-focus-label]'); if (fl) fl.textContent = since ? 'از ' + jalaliHm(since) : 'برای شروع، «شروع مطالعه» را بزن';
    const ft = $('[data-focus-timer]'); if (ft) ft.textContent = since ? '۰۰:۰۰:۰۰' : '—';
    const sub = $('.page-sub'); if (sub) sub.innerHTML = since ? studyChipHtml(since) : onlineHtml();
    $$('.nav-live').forEach((d) => d.remove());
    const roomsLink = $('.sidebar .nav-item[data-nav="/rooms"]'); if (since && roomsLink && !$('.nav-live', roomsLink)) roomsLink.insertAdjacentHTML('beforeend', '<span class="nav-live" title="در حال مطالعه"></span>');
    const bnRooms = $('.bottom-nav .bn-item[data-nav="/rooms"] .bn-icon'); if (bnRooms) { const dot = $('.bn-live', bnRooms); if (since && !dot) { bnRooms.insertAdjacentHTML('beforeend', '<i class="bn-live" title="در حال مطالعه"></i>'); } else if (!since && dot) { dot.remove(); } }   // همان نشان روی «مطالعه» در نوار پایین
    document.dispatchEvent(new CustomEvent('sn:study', { detail: { since: since || null, slug: slug || null } }));
    tick();
  };
  function jalaliHm(since) { const t = new Date(String(since).replace(' ', 'T') + 'Z'); return isNaN(t) ? '' : fa(hmFmt.format(t)); }
  SN.setTodayMinutes = function (text) { $$('[data-my-today]').forEach((el) => { el.textContent = text; }); };
  function studyChanged(d, isStart, form) {
    if (isStart) {
      const s = d.session || {}; const since = s.started_at || null;
      SN.setRunning(since, s.room_id ? (form && form.getAttribute('data-room')) || null : null);
      SN.toast('مطالعه شروع شد؛ زمان از حالا ثبت می‌شود.', 'success');
    } else {
      SN.setRunning(null);
      if (d.today_minutes !== undefined && typeof SN.fmtMinutes === 'function') SN.setTodayMinutes(SN.fmtMinutes(d.today_minutes));
      SN.toast(d.minutes > 0 ? 'جلسه ثبت شد: ' + (typeof SN.fmtMinutes === 'function' ? SN.fmtMinutes(d.minutes) : fa(d.minutes) + ' دقیقه') + ' مطالعه.' : 'جلسهٔ فعالی در جریان نبود.', d.minutes > 0 ? 'success' : 'info');
    }
  }
  SN.fmtMinutes = function (min) { min = +min || 0; if (min <= 0) return 'بدون داده'; const h = Math.floor(min / 60), m = min % 60; if (!h) return fa(m) + ' دقیقه'; return fa(h) + ' ساعت' + (m ? ' و ' + fa(m) + ' دقیقه' : ''); };

  /* ---------------------------------------------------------------- شروع */
  syncClock().then(tick);
  setInterval(tick, 1000);
  setInterval(poll, 30000); poll();
  setInterval(heartbeat, 60000);
  // نشست مطالعهٔ باز: هشدار هنگام بستن صفحه لازم نیست (زمان سمت سرور است)
  // ناوبری بدون رفرش (nav.js): بستن کشوها/پیشنهادهای جست‌وجو قبل از رفتن؛ انیمیشن‌های ورود برای محتوای تازه
  document.addEventListener('sn:before-navigate', () => { closeDropdowns(); const sb = $('#searchSuggest'); if (sb) { sb.hidden = true; } });
  document.addEventListener('sn:navigated', () => { if (typeof SN.initMotion === 'function') { SN.initMotion(); } syncNavIndicator(); });   // nav.js پیش از این رویداد is-active را به‌روز کرده → نشانگر به آیتم جدید می‌لغزد
  syncNavIndicator();
})(window.SN);
