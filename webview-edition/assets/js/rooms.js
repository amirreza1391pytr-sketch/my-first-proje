/* ==========================================================================
   DarsBox — سالن مطالعه (صفحهٔ اتاق): حضور زندهٔ اعضا با نظرسنجی هوشمند ۱ ثانیه‌ای،
   اعمال فقط تغییرات در DOM (بدون رندر دوبارهٔ کل لیست)، شروع/پایان بدون بارگذاری،
   رتبه‌بندی زنده، گفتگو. زمان تایمر از started_at سرور + SN.offset (در app.js).
   تب‌های اتاق با کامپوننت مشترک tabs.js (رویداد sn:tab → تازه‌سازی فوری). با SN.page: بعد از ناوبری بدون رفرش،
   نظرسنجی صفحهٔ قبلی با cleanup متوقف می‌شود و صفحهٔ تازه دوباره راه می‌افتد.
   ========================================================================== */
'use strict';
(function (SN) {
  const $ = (s, r) => (r || document).querySelector(s);
  const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
  const fa = SN.fa, esc = SN.esc;
  const fmtMin = (min) => SN.fmtMinutes ? SN.fmtMinutes(min) : (fa(+min || 0) + ' دقیقه');
  (SN.page || ((fn) => fn()))(function () {
    const page = $('#roomPage');
    if (!page || page._roomInit) { return; } page._roomInit = true;   // هر صفحهٔ اتاق فقط یک بار راه می‌افتد (عنصر تازه = راه‌اندازی تازه)
    return initRoomPage(page);
  });

  /** فقط اگر مقدار عوض شده باشد بنویس (بدون layout shift) */
  function setAll(sel, text) { $$(sel).forEach((el) => { if (el.textContent !== text) { el.textContent = text; } }); }

  function avatarHtml(m, size) {
    const name = m.display_name || m.name || m.username || '؟';
    const path = String(m.avatar_path || '').replace(/^\/+/, '');
    if (path) { return '<img class="avatar" src="' + SN.url('/uploads/' + path) + '" alt="' + esc(name) + '" width="' + size + '" height="' + size + '" loading="lazy">'; }
    const initial = esc(String(name).trim().charAt(0) || '؟');
    const pal = [['#ede9fe', '#6d28d9'], ['#ffedd5', '#c2410c'], ['#dcfce7', '#15803d'], ['#e0f2fe', '#0369a1'], ['#fce7f3', '#be185d'], ['#fef9c3', '#a16207']];
    let sum = 0; const id = String(m.id || 'x'); for (let i = 0; i < id.length; i++) { sum += id.charCodeAt(i); }
    const p = pal[sum % pal.length];
    return '<span class="avatar avatar-initial" style="width:' + size + 'px;height:' + size + 'px"><svg viewBox="0 0 64 64" width="' + size + '" height="' + size + '"><rect width="64" height="64" rx="32" fill="' + p[0] + '"/><text x="32" y="43" font-size="30" text-anchor="middle" font-family="Tahoma,sans-serif" fill="' + p[1] + '">' + initial + '</text></svg></span>';
  }
  function statusChip(studying, online, onBreak) {
    if (studying) { return '<span class="chip chip-live"><span class="dot"></span> در حال مطالعه</span>'; }
    if (onBreak) { return '<span class="chip chip-soft">استراحت</span>'; }
    if (online) { return '<span class="chip chip-soft">آنلاین</span>'; }
    return '<span class="chip chip-muted">آفلاین</span>';
  }
  function flags(m) { return { studying: +m.is_studying === 1, online: !!m.online, onBreak: +m.on_break > 0, since: +m.is_studying === 1 ? String(m.studying_since || '') : '' }; }
  function signature(m, f) { return [f.studying ? 1 : 0, f.online ? 1 : 0, f.onBreak ? 1 : 0, f.since, +m.today_minutes || 0, m.display_name || m.name || '', m.username || ''].join('|'); }

  /** راه‌اندازی صفحهٔ اتاق؛ تابع پاک‌سازی برمی‌گرداند (توقف نظرسنجی/گفتگو و شنونده‌ها هنگام ترک صفحه بدون رفرش) */
  function initRoomPage(page) {
    const slug = page.getAttribute('data-slug');
    const isMember = page.getAttribute('data-member') === '1';
    const chatOn = page.getAttribute('data-chat') === '1';
    let lastSeq = parseInt(page.getAttribute('data-last-seq') || '0', 10);
    let unreadChat = 0;
    let lastPendingBreaks = null, lastPendingJoins = null;
    const P = { base: 1000, hidden: 15000, max: 10000, failures: 0, inFlight: false, timer: null, first: true, offlineToast: false };
    const C = { base: 5000, hidden: 15000, inFlight: false, timer: null, failures: 0 };
    const timers = new Set();   // تایمرهای موقت (تیک اسکلت/حذف کارت) برای پاک‌سازی هنگام ترک صفحه
    const later = (fn, ms) => { const id = setTimeout(() => { timers.delete(id); fn(); }, ms); timers.add(id); return id; };
    let disposed = false;

    /* ---------------------------------------------------------------- تب‌ها: کامپوننت مشترک tabs.js؛ با ورود به تب مطالعه/رتبه‌بندی داده فوراً تازه می‌شود */
    function onTab(e) { const id = e.detail && e.detail.id; if (page.isConnected && (id === 'study' || id === 'ranking')) { schedule(0); } }
    document.addEventListener('sn:tab', onTab);

    /* ---------------------------------------------------------------- حضور زنده: نظرسنجی هوشمند */
    function backoff(p) { return Math.min(p.max || p.base * 10, p.base * Math.pow(2, Math.min(p.failures, 4))); }
    function schedule(ms) { if (disposed) { return; } clearTimeout(P.timer); P.timer = setTimeout(presence, ms); }

    /* ---- اسکلتِ فهرست اعضا: فقط در اولین بارگذاری، تیک‌های ۱ ثانیه‌ای ----
       دادهٔ زنده آمد → در تیک بعدی کاربرها نشان داده می‌شوند؛ نیامده → اسکلت می‌ماند و ۱ ثانیه بعد دوباره بررسی می‌شود.
       اگر ارتباط قطع باشد (۳ خطا یا آفلاین) محتوای رندرشدهٔ سرور نشان داده می‌شود تا اسکلت بی‌نهایت نماند. بعد از اولین نمایش، دیگر هرگز اسکلت نمی‌آید. */
    const skel = { el: $('#membersSkeleton'), t0: Date.now(), data: false, done: false };
    function revealMembers() { if (!skel.el || skel.done) { return; } skel.done = true; SN.skeleton(skel.el, true); }
    function tickSkeleton() {
      if (!skel.el || skel.done || disposed) { return; }
      const offline = (SN.isOffline && SN.isOffline()) || P.failures >= 3;
      if (skel.data || offline) { revealMembers(); return; }
      later(tickSkeleton, 1000);
    }
    later(tickSkeleton, Math.max(0, 1000 - (Date.now() - skel.t0)));
    function scheduleChat(ms) { if (disposed) { return; } clearTimeout(C.timer); C.timer = setTimeout(pollChat, ms); }

    async function presence() {
      if (!isMember) { return; }
      if (P.inFlight) { return schedule(300); }                 // درخواست روی هم انباشته نمی‌شود
      if (document.hidden) { return schedule(P.hidden); }        // تب مخفی: تعداد درخواست کم می‌شود
      P.inFlight = true;
      const t0 = Date.now();
      try {
        const r = await SN.api.get('/api/rooms/' + slug + '/presence', { silent401: true });
        const d = r.data;
        if (!d || !d.ok) { P.failures++; return schedule(backoff(P)); }
        P.failures = 0;
        if (d.capped) { SN.toast('جلسهٔ مطالعه به سقف ۱۸۰ دقیقه رسید و خودکار بسته شد.', 'info'); setTimeout(() => { if (SN.nav) { SN.nav.refresh(); } else { location.reload(); } }, 900); return; }
        applyPresence(d);
        P.first = false; skel.data = true;   // نمایش در تیک ۱ ثانیه‌ایِ بعد (tickSkeleton)
        // دورهٔ ثابتِ ۱ ثانیه‌ای (زمان پاسخ را کم می‌کنیم تا فاصلهٔ واقعی درخواست‌ها ثابت بماند)
        schedule(Math.max(200, P.base - (Date.now() - t0)));
      } catch (e) {
        P.failures++;
        const offline = (e && e.data && e.data.error === 'offline') || (SN.isOffline && SN.isOffline());
        if (offline && !P.offlineToast) { P.offlineToast = true; SN.toast('ارتباط با سرور قطع است؛ وضعیت اعضا بعد از اتصال به‌روز می‌شود. تایمر تو متوقف نشده.', 'warn', { duration: 6000 }); }
        schedule(backoff(P));
      } finally { P.inFlight = false; }
    }

    function applyPresence(d) {
      setAll('[data-online-members]', fa(d.online | 0));
      setAll('[data-studying-count]', fa(d.studying_count | 0));
      renderMembers(d.members || []);
      renderRanking(d.ranking || []);
      if (d.my_today !== undefined) { SN.setTodayMinutes(fmtMin(+d.my_today)); }
      // نشان‌های مدیر (درخواست‌های پیوستن/استراحت)
      const breaks = (d.pending_breaks || []).length, joins = d.pending_joins | 0;
      setAll('[data-pending-breaks]', fa(breaks)); setAll('[data-pending-joins]', fa(joins));
      if (lastPendingBreaks !== null && breaks > lastPendingBreaks) { SN.toast('درخواست استراحت جدید داری (تب «جزئیات»).', 'info'); }
      if (lastPendingJoins !== null && joins > lastPendingJoins) { SN.toast('درخواست پیوستن جدید داری (تب «جزئیات»).', 'info'); }
      lastPendingBreaks = breaks; lastPendingJoins = joins;
      // همگام‌سازی وضعیت مطالعهٔ خودم (مثلاً از مرورگر دیگر)
      const runningHere = !!page.getAttribute('data-running-since');
      if (!!d.running !== runningHere) { SN.setRunning(d.running ? d.running.started_at : null, slug); }
      else if (d.running) { page.setAttribute('data-running-since', d.running.started_at); }
    }

    /* ---- کارت‌های اعضا: هر کارت با data-user کلید می‌خورد؛ فقط فیلدهای تغییرکرده عوض می‌شوند ---- */
    function memberCardHtml(m, f, isMe) {
      return '<div class="member-avatar">' + avatarHtml(m, 52) + (f.online ? '<span class="presence-dot" title="آنلاین"></span>' : '') + '</div>' +
        '<div class="member-info"><a class="member-name" href="' + SN.url('/profile/' + esc(m.username)) + '">' + esc(m.display_name) + '</a><span class="member-username" dir="ltr">@' + esc(m.username) + '</span></div>' +
        '<div class="member-status">' + statusChip(f.studying, f.online, f.onBreak) + '</div>' +
        '<div class="member-duration"><span class="duration-live" ' + (f.studying ? '' : 'hidden') + ' data-live-timer data-since="' + esc(f.since) + '">' + (f.studying ? '۰۰:۰۰' : '') + '</span><span class="duration-today">امروز ' + fmtMin(m.today_minutes) + '</span></div>';
    }
    function patchMemberCard(card, m, f, isMe) {
      card.classList.toggle('is-me', isMe); card.classList.toggle('is-studying', f.studying);
      card.setAttribute('data-since', f.since);
      const dot = $('.presence-dot', card);
      if (f.online && !dot) { $('.member-avatar', card).insertAdjacentHTML('beforeend', '<span class="presence-dot" title="آنلاین"></span>'); }
      if (!f.online && dot) { dot.remove(); }
      const st = $('.member-status', card); const chip = statusChip(f.studying, f.online, f.onBreak);
      if (st.getAttribute('data-chip') !== chip) { st.setAttribute('data-chip', chip); st.innerHTML = chip; }
      const live = $('.duration-live', card); if (live) { live.hidden = !f.studying; if (f.studying) { live.setAttribute('data-since', f.since); } else { live.removeAttribute('data-since'); live.textContent = ''; } }
      const today = $('.duration-today', card); const t = 'امروز ' + fmtMin(m.today_minutes); if (today && today.textContent !== t) { today.textContent = t; }
      const name = $('.member-name', card); if (name && name.textContent !== (m.display_name || '')) { name.textContent = m.display_name || m.username; }
    }
    function renderMembers(list) {
      const grid = $('#membersGrid'); if (!grid) { return; }
      const meId = grid.getAttribute('data-me');
      const focus = page.getAttribute('data-focus') === '1';
      const shown = focus ? list.filter((m) => +m.is_studying === 1) : list;
      const existing = new Map(); $$('.member-card', grid).forEach((c) => existing.set(c.getAttribute('data-user'), c));
      const order = [];
      shown.forEach((m) => {
        const key = String(m.id); const f = flags(m); const isMe = key === meId;
        let card = existing.get(key);
        if (!card) {
          card = document.createElement('article'); card.className = 'member-card is-new' + (isMe ? ' is-me' : '');
          card.setAttribute('data-user', esc(key)); card.setAttribute('data-since', esc(f.since)); card.setAttribute('data-sig', signature(m, f));
          card.innerHTML = memberCardHtml(m, f, isMe);
          later(() => card.classList.remove('is-new'), 480);
        } else {
          existing.delete(key);
          const sig = signature(m, f);
          if (card.getAttribute('data-sig') !== sig) { card.setAttribute('data-sig', sig); patchMemberCard(card, m, f, isMe); }
        }
        order.push(card);
      });
      existing.forEach((card) => { card.classList.add('is-leaving'); later(() => card.remove(), 240); });
      const current = $$('.member-card:not(.is-leaving)', grid);
      let reorder = current.length !== order.length;
      for (let i = 0; !reorder && i < order.length; i++) { if (current[i] !== order[i]) { reorder = true; } }
      if (reorder) { order.forEach((c) => grid.appendChild(c)); }
      let empty = $('.members-empty', grid);
      if (!shown.length) {
        const html = '<div class="empty-state"><div class="empty-icon">' + SN.icon('users') + '</div><h3>' + (list.length ? 'عضوی در حال مطالعه نیست' : 'عضوی در اتاق نیست') + '</h3><p>' + (list.length ? 'در حالت تمرکز فقط اعضای در حال مطالعه نمایش داده می‌شوند.' : 'با کد اتاق دوستانت را دعوت کن.') + '</p></div>';
        if (empty) { if (empty.getAttribute('data-html') !== html) { empty.setAttribute('data-html', html); empty.innerHTML = html; } } else { empty = document.createElement('div'); empty.className = 'members-empty'; empty.setAttribute('data-html', html); empty.innerHTML = html; grid.appendChild(empty); }
      } else if (empty) { empty.remove(); }
      setAll('[data-members-count]', fa(list.length));
    }

    /* ---- رتبه‌بندی: ردیف‌ها با data-user کلید می‌شوند؛ فقط وضعیت/دقیقه‌ها عوض می‌شوند ---- */
    function renderRanking(list) {
      const body = $('#rankingBody'); if (!body) { return; }
      const meId = ($('#membersGrid') || page).getAttribute('data-me');
      const existing = new Map(); $$('tr[data-user]', body).forEach((tr) => existing.set(tr.getAttribute('data-user'), tr));
      const order = [];
      list.forEach((m, i) => {
        const key = String(m.id); const f = flags(m);
        let tr = existing.get(key);
        if (!tr) {
          tr = document.createElement('tr'); tr.setAttribute('data-user', esc(key)); tr.className = 'rank-row is-new' + (key === meId ? ' is-me' : '');
          tr.innerHTML = '<td class="rank-n"></td><td class="rank-user">' + avatarHtml(m, 32) + '<span class="rank-name"></span></td><td class="rank-status"></td><td><strong class="rank-min"></strong></td>';
          later(() => tr.classList.remove('is-new'), 480);
        } else { existing.delete(key); }
        tr.classList.toggle('is-me', key === meId);
        const n = $('.rank-n', tr); const nt = fa(i + 1); if (n.textContent !== nt) { n.textContent = nt; }
        const nm = $('.rank-name', tr); const nmt = m.display_name || m.username || ''; if (nm.textContent !== nmt) { nm.textContent = nmt; }
        const st = $('.rank-status', tr); const chip = statusChip(f.studying, f.online, false); if (st.getAttribute('data-chip') !== chip) { st.setAttribute('data-chip', chip); st.innerHTML = chip; }
        const mn = $('.rank-min', tr); const mt = fmtMin(m.today_minutes); if (mn.textContent !== mt) { mn.textContent = mt; }
        order.push(tr);
      });
      existing.forEach((tr) => tr.remove());
      const current = $$('tr[data-user]', body);
      let reorder = current.length !== order.length;
      for (let i = 0; !reorder && i < order.length; i++) { if (current[i] !== order[i]) { reorder = true; } }
      if (reorder) { order.forEach((t) => body.appendChild(t)); }
    }

    /* ---------------------------------------------------------------- شروع/پایان مطالعه: بدون بارگذاری */
    const onStudy = () => { schedule(0); };
    document.addEventListener('sn:study', onStudy);
    // اگر مطالعه در همین اتاق از جای دیگری تمام شد و «حالت تمرکز» فعال است، لیست خودش تازه می‌شود (renderMembers)

    /* ---------------------------------------------------------------- گفتگو */
    const drawer = $('#chatDrawer');
    function openChat() { if (!drawer) { return; } drawer.hidden = false; unreadChat = 0; updateBadge(); scrollChat(); }
    function closeChat() { if (drawer) { drawer.hidden = true; } }
    function updateBadge() { const b = $('#chatBadge'); if (!b) { return; } b.hidden = unreadChat === 0; b.textContent = fa(unreadChat); }
    function scrollChat() { const b = $('#chatBody'); if (b) { b.scrollTop = b.scrollHeight; } }
    function appendMsgs(msgs) {
      const body = $('#chatBody'); if (!body || !msgs.length) { return; }
      const wasOpen = drawer && !drawer.hidden;
      msgs.forEach((m) => {
        if ($('.msg[data-seq="' + m.seq + '"]', body)) { return; }
        const mine = String(m.user_id || '') === String(SN.uid);
        const el = document.createElement('div');
        el.className = 'msg ' + (+m.is_system === 1 ? 'is-system' : mine ? 'is-mine' : '');
        el.setAttribute('data-seq', m.seq);
        const t = new Date(String(m.created_at).replace(' ', 'T') + 'Z');
        const time = isNaN(t) ? '' : new Intl.DateTimeFormat('fa-IR', { timeZone: 'Asia/Tehran', hour: '2-digit', minute: '2-digit', hour12: false }).format(t);
        el.innerHTML = (+m.is_system === 1 ? '' : '<span class="msg-author">' + (mine ? 'تو' : esc(m.user_name || m.username || '')) + '</span>') + '<span class="msg-text"></span><time class="msg-time"></time>';
        el.querySelector('.msg-text').textContent = m.body;
        el.querySelector('.msg-time').textContent = time;
        body.appendChild(el);
        lastSeq = Math.max(lastSeq, +m.seq);
        if (!mine && +m.is_system !== 1 && !wasOpen) { unreadChat++; }
      });
      while (body.children.length > 120) { body.removeChild(body.firstChild); }
      updateBadge(); if (wasOpen) { scrollChat(); }
    }
    async function pollChat() {
      if (!chatOn || !isMember) { return; }
      if (C.inFlight) { return scheduleChat(500); }
      if (document.hidden) { return scheduleChat(C.hidden); }
      C.inFlight = true;
      try {
        const r = await SN.api.get('/api/rooms/' + slug + '/chat?after=' + lastSeq);
        const d = r.data; if (!d || !d.ok) { C.failures++; return scheduleChat(backoff(C)); }
        C.failures = 0;
        if (!d.messages.length && d.last_seq < lastSeq) { lastSeq = 0; }
        appendMsgs(d.messages);
        if (d.last_seq > lastSeq + 60) { lastSeq = d.last_seq - 60; }
        scheduleChat(C.base);
      } catch (e) { C.failures++; scheduleChat(backoff(C)); } finally { C.inFlight = false; }
    }
    const chatForm = $('#chatForm');
    if (chatForm) {
      chatForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const input = chatForm.querySelector('input'); const text = input.value.trim(); if (!text) { return; }
        input.value = ''; input.disabled = true;
        try {
          const r = await SN.api.postForm('/rooms/' + slug + '/chat', new FormData(chatForm));
          if (!r.ok) { SN.toast((r.data && r.data.error) || 'ارسال نشد.', 'error'); input.value = text; }
          else { await pollChat(); }
        } catch (err) { SN.toast('ارتباط با سرور برقرار نشد.', 'error'); input.value = text; }
        finally { input.disabled = false; input.focus(); }
      });
    }
    const ct = $('#chatToggle'); if (ct) { ct.addEventListener('click', openChat); }
    const cc = $('#chatClose'); if (cc) { cc.addEventListener('click', closeChat); }

    /* ---------------------------------------------------------------- شروع/توقف با وضعیت تب */
    const onVisible = () => { if (!document.hidden) { P.failures = 0; C.failures = 0; schedule(0); if (chatOn) { scheduleChat(0); } } };
    const onOnline = () => { P.failures = 0; C.failures = 0; schedule(0); if (chatOn) { scheduleChat(0); } };
    document.addEventListener('visibilitychange', onVisible);
    document.addEventListener('sn:online', onOnline);
    if (isMember) { schedule(0); if (chatOn) { scheduleChat(1500); } }

    /* ---------------------------------------------------------------- پاک‌سازی: هنگام ترک صفحه بدون رفرش (nav.js) */
    return () => {
      disposed = true;
      clearTimeout(P.timer); clearTimeout(C.timer);
      timers.forEach((id) => clearTimeout(id)); timers.clear();
      document.removeEventListener('sn:tab', onTab);
      document.removeEventListener('sn:study', onStudy);
      document.removeEventListener('visibilitychange', onVisible);
      document.removeEventListener('sn:online', onOnline);
    };
  }
})(window.SN);
