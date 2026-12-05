/* ==========================================================================
   Study Nest — صفحهٔ اتاق: تب‌ها، حضور زندهٔ اعضا (نظرسنجی)، گفتگو، شمارنده‌ها
   ========================================================================== */
'use strict';
(function (SN) {
  const $ = (s, r) => (r || document).querySelector(s);
  const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
  const fa = SN.fa, esc = SN.esc;
  function fmtMin(min) { min = +min || 0; if (min <= 0) return 'بدون داده'; const h = Math.floor(min / 60), m = min % 60; if (!h) return fa(m) + ' دقیقه'; return fa(h) + ' ساعت' + (m ? ' و ' + fa(m) + ' دقیقه' : ''); }
  const page = $('#roomPage');
  if (page) initRoomPage();
  if ($('#roomFilter')) initFilter();

  function initFilter() {
    const f = $('#roomFilter');
    const initial = f.getAttribute('data-initial');
    if (initial && $('.seg[data-target="' + initial + '"]', f)) { /* حالت اولیه از سرور */ }
  }

  function initRoomPage() {
    const slug = page.getAttribute('data-slug');
    const isMember = page.getAttribute('data-member') === '1';
    const chatOn = page.getAttribute('data-chat') === '1';
    let lastSeq = parseInt(page.getAttribute('data-last-seq') || '0', 10);
    let unreadChat = 0;
    let lastPendingBreaks = null;

    /* تب‌ها بدون بارگذاری */
    $$('.room-tabs .tab').forEach((a) => a.addEventListener('click', (e) => {
      e.preventDefault();
      const id = a.getAttribute('data-tab');
      $$('.room-tabs .tab').forEach((t) => t.classList.toggle('is-active', t === a));
      $$('.room-tab-panel').forEach((p) => { p.hidden = p.id !== 'tab-' + id; });
      history.replaceState(null, '', SN.url('/rooms/' + slug + '?tab=' + id));
    }));

    /* حضور و رتبه‌بندی */
    async function presence() {
      if (!isMember) return;
      try {
        const r = await SN.api.get('/api/rooms/' + slug + '/presence');
        const d = r.data; if (!d || !d.ok) return;
        if (d.capped) { SN.toast('جلسهٔ مطالعه به سقف ۱۸۰ دقیقه رسید و خودکار بسته شد.', 'info'); setTimeout(() => location.reload(), 900); return; }
        renderMembers(d.members || []);
        renderRanking(d.ranking || []);
        const me = $('[data-me]', $('#membersGrid'));
        $$('[data-online-members]').forEach((el) => { el.textContent = fa(d.online | 0); });
        $$('[data-studying-count]').forEach((el) => { el.textContent = fa(d.studying_count | 0); });
        const breaks = (d.pending_breaks || []).length;
        if (lastPendingBreaks !== null && breaks > lastPendingBreaks) { SN.toast('درخواست استراحت جدید دارید (تب جزئیات).', 'info'); if (!$('#tab-details').hidden) setTimeout(() => location.reload(), 1200); }
        lastPendingBreaks = breaks;
        // وضعیت مطالعهٔ خودم (اگر جای دیگری شروع/پایان شده)
        const runningHere = !!$('[data-running-since]').getAttribute('data-running-since');
        if ((!!d.running) !== runningHere) { location.reload(); }
      } catch (e) { /* ignore */ }
    }
    function avatarHtml(m, size) {
      const name = m.display_name || m.name || m.username || '؟';
      const initial = esc(String(name).trim().charAt(0) || '؟');
      const pal = [['#ede9fe', '#6d28d9'], ['#ffedd5', '#c2410c'], ['#dcfce7', '#15803d'], ['#e0f2fe', '#0369a1'], ['#fce7f3', '#be185d'], ['#fef9c3', '#a16207']];
      let sum = 0; for (const ch of String(m.id || 'x')) sum += ch.charCodeAt(0);
      const p = pal[sum % pal.length];
      return '<span class="avatar avatar-initial" style="width:' + size + 'px;height:' + size + 'px"><svg viewBox="0 0 64 64" width="' + size + '" height="' + size + '"><rect width="64" height="64" rx="32" fill="' + p[0] + '"/><text x="32" y="43" font-size="30" text-anchor="middle" font-family="Tahoma,sans-serif" fill="' + p[1] + '">' + initial + '</text></svg></span>';
    }
    function renderMembers(members) {
      const grid = $('#membersGrid'); if (!grid) return;
      const meId = grid.getAttribute('data-me');
      const focus = page.getAttribute('data-focus') === '1';
      const list = focus ? members.filter((m) => +m.is_studying === 1) : members;
      grid.innerHTML = list.length ? list.map((m) => {
        const studying = +m.is_studying === 1, online = !!m.online, onBreak = +m.on_break > 0, isMe = String(m.id) === meId;
        const status = studying ? '<span class="chip chip-live"><span class="dot"></span> در حال مطالعه</span>' : onBreak ? '<span class="chip chip-soft">استراحت</span>' : online ? '<span class="chip chip-soft">آنلاین</span>' : '<span class="chip chip-muted">آفلاین</span>';
        const since = studying && m.studying_since ? new Date(m.studying_since.replace(' ', 'T') + 'Z').getTime() / 1000 : 0;
        return '<article class="member-card ' + (isMe ? 'is-me ' : '') + (studying ? 'is-studying' : '') + '" data-user="' + esc(m.id) + '" data-since="' + esc(m.studying_since || '') + '">' +
          '<div class="member-avatar">' + avatarHtml(m, 52) + (online ? '<span class="presence-dot" title="آنلاین"></span>' : '') + '</div>' +
          '<div class="member-info"><a class="member-name" href="' + SN.url('/profile/' + esc(m.username)) + '">' + esc(m.display_name) + '</a><span class="member-username">@' + esc(m.username) + '</span></div>' +
          '<div class="member-status">' + status + '</div>' +
          '<div class="member-duration"><span class="duration-live" ' + (studying ? '' : 'hidden') + ' data-live-timer data-since="' + esc(m.studying_since || '') + '">' + (studying ? '۰۰:۰۰' : '') + '</span><span class="duration-today">امروز ' + fmtMin(m.today_minutes) + '</span></div></article>';
      }).join('') : '<div class="empty-state"><div class="empty-icon">' + SN.icon('users') + '</div><h3>عضوی در حال مطالعه نیست</h3><p>در حالت تمرکز فقط اعضای در حال مطالعه نمایش داده می‌شوند.</p></div>';
      $$('[data-members-count]').forEach((el) => { el.textContent = fa(members.length); });
    }
    function renderRanking(ranking) {
      const body = $('#rankingBody'); if (!body) return;
      const meId = ($('#membersGrid') || page).getAttribute('data-me');
      body.innerHTML = ranking.map((m, i) => '<tr class="' + (String(m.id) === meId ? 'is-me' : '') + '"><td>' + fa(i + 1) + '</td><td class="rank-user">' + avatarHtml(m, 32) + '<span>' + esc(m.display_name) + '</span></td><td>' + (+m.is_studying === 1 ? '<span class="chip chip-live">در حال مطالعه</span>' : m.online ? '<span class="chip chip-soft">آنلاین</span>' : '<span class="chip chip-muted">آفلاین</span>') + '</td><td><strong>' + fmtMin(m.today_minutes) + '</strong></td></tr>').join('');
    }

    /* گفتگو */
    const drawer = $('#chatDrawer');
    function openChat() { if (!drawer) return; drawer.hidden = false; unreadChat = 0; updateBadge(); scrollChat(); }
    function closeChat() { if (drawer) drawer.hidden = true; }
    function updateBadge() { const b = $('#chatBadge'); if (!b) return; b.hidden = unreadChat === 0; b.textContent = fa(unreadChat); }
    function scrollChat() { const b = $('#chatBody'); if (b) b.scrollTop = b.scrollHeight; }
    function appendMsgs(msgs) {
      const body = $('#chatBody'); if (!body || !msgs.length) return;
      const wasOpen = drawer && !drawer.hidden;
      msgs.forEach((m) => {
        if ($('.msg[data-seq="' + m.seq + '"]', body)) return;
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
        if (!mine && +m.is_system !== 1 && !wasOpen) unreadChat++;
      });
      while (body.children.length > 120) body.removeChild(body.firstChild);
      updateBadge(); if (wasOpen) scrollChat();
    }
    async function pollChat() {
      if (!chatOn || !isMember) return;
      try {
        const r = await SN.api.get('/api/rooms/' + slug + '/chat?after=' + lastSeq);
        const d = r.data; if (!d || !d.ok) return;
        if (!d.messages.length && d.last_seq < lastSeq) lastSeq = 0; // ریست
        appendMsgs(d.messages);
        if (d.last_seq > lastSeq + 60) lastSeq = d.last_seq - 60;
      } catch (e) { /* ignore */ }
    }
    const chatForm = $('#chatForm');
    if (chatForm) chatForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const input = chatForm.querySelector('input'); const text = input.value.trim(); if (!text) return;
      input.value = ''; input.disabled = true;
      try {
        const r = await SN.api.postForm('/rooms/' + slug + '/chat', new FormData(chatForm));
        if (!r.ok) { SN.toast((r.data && r.data.error) || 'ارسال نشد.', 'error'); input.value = text; }
        else { await pollChat(); }
      } catch (err) { SN.toast('ارتباط با سرور برقرار نشد.', 'error'); input.value = text; }
      finally { input.disabled = false; input.focus(); }
    });
    const ct = $('#chatToggle'); if (ct) ct.addEventListener('click', openChat);
    const cc = $('#chatClose'); if (cc) cc.addEventListener('click', closeChat);

    if (isMember) { setInterval(presence, 15000); if (chatOn) setInterval(pollChat, 5000); }
    if (chatOn) setTimeout(pollChat, 1500);
  }
})(window.SN);
