/* ==========================================================================
   Study Nest — هستهٔ رابط: ساعت همگام با سرور، تایمرهای زنده، نظرسنجی، ضربان،
   نوار کناری، منوهای کشویی، جست‌وجو، اعلان‌ها، فرم‌های AJAX، توست، مودال، تأیید
   ========================================================================== */
'use strict';
(function (SN) {
  const $ = (sel, root) => (root || document).querySelector(sel);
  const $$ = (sel, root) => Array.from((root || document).querySelectorAll(sel));
  const FA = '۰۱۲۳۴۵۶۷۸۹';
  const fa = (v) => String(v).replace(/\d/g, (d) => FA[+d]);
  const pad = (n) => String(n).padStart(2, '0');
  SN.$ = $; SN.$$ = $$; SN.fa = fa;

  /* ---------------------------------------------------------------- توست */
  SN.toast = function (message, type) {
    const box = $('#toasts'); if (!box) return;
    const el = document.createElement('div');
    el.className = 'toast toast-' + (type || 'info');
    el.innerHTML = '<span class="icon-wrap"></span><span></span>';
    el.lastChild.textContent = message;
    el.querySelector('.icon-wrap').outerHTML = SN.icon(type === 'error' ? 'alert' : type === 'success' ? 'check-circle' : 'info');
    box.appendChild(el);
    setTimeout(() => { el.classList.add('is-leaving'); setTimeout(() => el.remove(), 260); }, 3600);
  };
  const ICONS = {
    'check-circle': '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/>',
    'alert': '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>',
    'info': '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
    'x': '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
    'users': '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
  };
  SN.icon = (name) => '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (ICONS[name] || ICONS.info) + '</svg>';

  /* ---------------------------------------------------------------- تأیید و مودال */
  SN.confirm = (msg) => Promise.resolve(window.confirm(msg || 'مطمئنی؟'));
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.hasAttribute('data-confirm') && !f.dataset.confirmed) { e.preventDefault(); SN.confirm(f.getAttribute('data-confirm')).then((ok) => { if (ok) { f.dataset.confirmed = '1'; f.requestSubmit ? f.requestSubmit() : f.submit(); } }); }
  });
  SN.closeModal = () => { $$('.modal').forEach((m) => { m.hidden = true; }); };
  document.addEventListener('click', (e) => { if (e.target.closest('[data-close-modal]')) SN.closeModal(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { SN.closeModal(); closeDropdowns(); closeSidebar(); } });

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

  /* ---------------------------------------------------------------- نوار کناری و کشوها */
  function openSidebar() { const sb = $('#sidebar'), bd = $('#sidebarBackdrop'); if (!sb) return; sb.classList.add('is-open'); if (bd) bd.hidden = false; }
  function closeSidebar() { const sb = $('#sidebar'), bd = $('#sidebarBackdrop'); if (sb) sb.classList.remove('is-open'); if (bd) bd.hidden = true; }
  SN.openSidebar = openSidebar; SN.closeSidebar = closeSidebar;
  function closeDropdowns() { $$('.dropdown-panel').forEach((p) => { p.hidden = true; }); $$('.dropdown > button').forEach((b) => b.setAttribute('aria-expanded', 'false')); }
  document.addEventListener('click', (e) => {
    const toggle = e.target.closest('.dropdown > button');
    if (toggle) { const panel = $('.dropdown-panel', toggle.parentElement); const willOpen = panel.hidden; closeDropdowns(); panel.hidden = !willOpen; toggle.setAttribute('aria-expanded', String(willOpen)); if (willOpen && toggle.classList.contains('bell')) loadNotifications(panel); e.stopPropagation(); return; }
    if (!e.target.closest('.dropdown')) closeDropdowns();
    if (e.target.closest('#menuToggle')) openSidebar();
    if (e.target.closest('#sidebarClose') || e.target.id === 'sidebarBackdrop') closeSidebar();
    if (e.target.closest('.flash-close')) e.target.closest('.flash').remove();
    if (e.target.closest('#sidebarCollapse')) toggleCollapse();
    if (e.target.closest('.copy-code')) { const t = e.target.closest('.copy-code').textContent.trim(); navigator.clipboard && navigator.clipboard.writeText(t).then(() => SN.toast('کپی شد: ' + t, 'success')).catch(() => SN.toast(t)); }
    if (e.target.closest('.segmented .seg[data-target]')) { e.preventDefault(); showPanel(e.target.closest('.seg')); }
  });
  function toggleCollapse() {
    const sb = $('#sidebar'); sb.classList.toggle('is-collapsed'); document.body.classList.toggle('sidebar-collapsed');
    const fd = new FormData(); fd.append('sidebar_collapsed', sb.classList.contains('is-collapsed') ? '1' : '');
    SN.api.postForm('/settings/appearance', fd, { silent401: true }).catch(() => {});
  }
  function showPanel(seg) {
    const group = seg.closest('.segmented');
    $$('.seg', group).forEach((s) => s.classList.toggle('is-active', s === seg));
    const page = seg.closest('.page') || document;
    const target = seg.getAttribute('data-target');
    $$('.rooms-panel', page).forEach((p) => { p.hidden = p.id !== 'panel-' + target; });
    if (target === 'join') { const inp = $('#joinCode'); if (inp) inp.focus(); }
  }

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
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  SN.esc = esc;
  function setUnread(n) { $$('[data-unread]').forEach((b) => { if (n > 0) { b.textContent = fa(n); b.hidden = false; } else { b.hidden = true; } }); }
  SN.setUnread = setUnread;

  /* ---------------------------------------------------------------- نظرسوب + ضربان */
  let since = $('[data-running-since]');
  function runningSince() { const el = $('[data-running-since]'); return el && el.getAttribute('data-running-since') ? el.getAttribute('data-running-since') : ''; }
  function roomSlug() { const rp = $('#roomPage'); return rp ? rp.getAttribute('data-slug') : ''; }
  async function poll() {
    try {
      const r = await SN.api.get('/api/poll', { silent401: true });
      if (!r.data || !r.data.ok) return;
      setUnread(r.data.unread | 0);
      $$('[data-online]').forEach((el) => { el.textContent = fa(r.data.online | 0); });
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
  const searchInput = $('#globalSearch input');
  if (searchInput) {
    searchInput.addEventListener('input', () => {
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
    });
    document.addEventListener('click', (e) => { if (!e.target.closest('#globalSearch')) { const b = $('#searchSuggest'); if (b) b.hidden = true; } });
  }

  /* ---------------------------------------------------------------- فرم‌های AJAX */
  async function submitAjax(form) {
    form.classList.add('is-busy');
    try {
      const r = await SN.submitForm(form);
      const d = r.data || {};
      if (!r.ok) { SN.toast(d.error || 'خطا در انجام عملیات.', 'error'); return; }
      if (d.redirect) { location.href = d.redirect; return; }
      if (form.hasAttribute('data-toggle')) { // تیک کار/رویداد بدون بارگذاری مجدد
        const li = form.closest('li'); if (li && typeof d.done === 'boolean') { li.classList.toggle('is-done', d.done); const b = form.querySelector('.check-box'); if (b) b.setAttribute('aria-pressed', String(d.done)); }
        if (d.message) SN.toast(d.message, 'success');
        return;
      }
      if (d.message) SN.toast(d.message, 'success');
      const action = form.getAttribute('formaction') || form.getAttribute('action') || '';
      if (form.hasAttribute('data-ajax') && /\/(start|stop)$/.test(action)) { setTimeout(() => location.reload(), 350); return; }
      if (d.reload !== false && form.hasAttribute('data-reload')) { setTimeout(() => location.reload(), 400); return; }
      if (form.hasAttribute('data-reload-page')) { setTimeout(() => location.reload(), 400); }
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

  /* ---------------------------------------------------------------- شروع */
  syncClock().then(tick);
  setInterval(tick, 1000);
  setInterval(poll, 30000); poll();
  setInterval(heartbeat, 60000);
  // نشست مطالعهٔ باز: هشدار هنگام بستن صفحه لازم نیست (زمان سمت سرور است)
})(window.SN);
