/* ==========================================================================
   Study Nest — گفتگو (چت گروهی)
   • بخش مستقل کنارِ میز مطالعه: فهرست گفتگوهای من + رشتهٔ پیام‌های هر گروه
   • قوانین مثل قبل: فیلتر فحش (Desk.filter) و «حالت تمرکز» (چت فقط در استراحت)
   • پیام‌های سیستمِ گروه (پیوستن، ترک، استراحت) از همان گزارش گروه خوانده می‌شوند
   ========================================================================== */
'use strict';

const Chat = (() => {
  const RKEY = 'studynest.v2.chatRead';        // groupId → زمان (ISO) آخرین پیامِ خوانده‌شده
  let root = null, unsub = null;
  let currentGid = null;

  const clock = (iso) => { const d = new Date(iso); return isNaN(d) ? '' : U.fa(d.toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' })); };
  const lastAt = (g) => { const c = g.chat || []; const v = c.length ? c[c.length - 1].at : g.createdAt; return Date.parse(v) || 0; };

  // ---------------------------------------------------------------- خوانده‌شده / نخوانده
  function readMap() { try { return JSON.parse(localStorage.getItem(RKEY) || '{}') || {}; } catch (e) { return {}; } }
  function markRead(gid, iso) {
    const m = readMap(); if ((m[gid] || '') >= iso) return;
    m[gid] = iso; localStorage.setItem(RKEY, JSON.stringify(m));
    if (typeof App !== 'undefined' && App.updateNavBadge) App.updateNavBadge();
  }
  /** همهٔ پیام‌های فعلی گروه را «خوانده‌شده» علامت می‌زند */
  function markReadAll(g) {
    const c = g.chat || [];
    markRead(g.id, c.reduce((a, m) => (String(m.at || '') > a ? String(m.at || '') : a), '') || new Date().toISOString());
  }
  /** تعداد پیام‌های نخواندهٔ یک گروه برای این کاربر (پیام‌های سیستم نمی‌شمارند) */
  function unreadCount(g, meId) {
    const last = readMap()[g.id] || '';
    return (g.chat || []).filter((m) => !m.system && m.userId !== meId && String(m.at || '') > last).length;
  }
  function totalUnread(meId) { return Store.groupsOf(meId).reduce((n, g) => n + unreadCount(g, meId), 0); }

  /** حالت تمرکز: وقتی جلسهٔ مطالعه‌ای فعال است (و در استراحت نیستیم)، چت بسته است */
  function focusBlocked(g) {
    if (!(g.conditions && g.conditions.focusMode)) return false;
    const s = Desk.session || (Desk.loadSession ? Desk.loadSession() : null);
    return !!(s && !s.pausedAt);
  }

  // ---------------------------------------------------------------- رندر اصلی
  function render(container) {
    root = container;
    stop();
    const me = Store.me(); if (!me) return;
    currentGid = (App.path ? App.path() : '/chat').replace(/^\/chat\/?/, '').split('/').filter(Boolean)[0] || null;
    const g = currentGid ? Store.group(currentGid) : null;
    root.innerHTML = `
      <section class="page page-enter chat-page">
        <header class="page-head row-between">
          <div><span class="eyebrow">💬 گفتگو</span><h1>گفتگوهای گروهی</h1>
          <p class="lead">پیام‌های گروه‌هایت این‌جا، جدا از میز مطالعه. فحش و توهین ممنوع است؛ اگر مدیر «حالت تمرکز» را روشن کرده باشد، فقط در استراحت می‌توانی بنویسی.</p></div>
          <div class="head-tools">${currentGid ? '<a class="btn ghost" href="/chat">← همهٔ گفتگوها</a>' : '<a class="btn ghost" href="/desk/group">ساخت / پیوستن به گروه</a>'}</div>
        </header>
        <div class="chat-layout ${currentGid ? 'has-thread' : ''}">
          <aside class="chat-side glass" id="chatSide" aria-label="فهرست گفتگوها"></aside>
          <div class="chat-main glass" id="chatMain"></div>
        </div>
      </section>`;
    renderSide(me);
    if (currentGid) { if (g && g.memberIds.includes(me.id)) renderThread(me, g); else renderClosed(me, g); }
    else renderPlaceholder(me);
    // همگام‌سازی زنده: پیام جدیدِ دیگران (poll سرور / تب دیگر) → فقط فهرست و رشته به‌روز می‌شوند (پیش‌نویس تایپ‌شده نمی‌پرد)
    unsub = Store.onChange((src) => {
      if (src !== 'external' || !root || !root.isConnected) return;
      const m = Store.me(); if (!m) return;
      renderSide(m);
      if (currentGid) { const gg = Store.group(currentGid); if (gg && gg.memberIds.includes(m.id)) renderMessages(m, gg); else renderClosed(m, gg); }
    });
  }

  function emptyState(title, desc, action) {
    return `<div class="empty center chat-placeholder"><div class="choice-icon solo">🔒</div><h2>${title}</h2><p>${desc}</p><div class="row-gap center">${action}</div></div>`;
  }

  // ---------------------------------------------------------------- فهرست گفتگوها
  function renderSide(me) {
    const side = root.querySelector('#chatSide'); if (!side) return;
    const groups = Store.groupsOf(me.id).sort((a, b) => lastAt(b) - lastAt(a));
    side.innerHTML = groups.length
      ? groups.map((g) => groupRow(g, me)).join('')
      : '<p class="hint">هنوز عضو هیچ گروهی نیستی. از «میز مطالعه» گروه بساز یا به یک گروه بپیوند؛ گفتگوی گروه این‌جا ساخته می‌شود.</p>';
  }

  function groupRow(g, me) {
    const msgs = (g.chat || []).slice().reverse();
    const last = msgs.find((m) => !m.system) || msgs[0];
    const unread = unreadCount(g, me.id);
    const preview = !last ? 'هنوز پیامی نیست' : last.system ? last.text : `${last.userId === me.id ? 'شما' : Store.userName(last.userId)}: ${last.text}`;
    return `<a class="chat-group ${g.id === currentGid ? 'active' : ''}" href="/chat/${g.id}" data-gid="${g.id}">
      <span class="cg-icon">👥</span>
      <span class="cg-main"><b><span class="cg-name">${U.esc(g.name)}</span>${last ? `<small class="mono">${clock(last.at)}</small>` : ''}</b><p>${U.esc(preview)}</p></span>
      ${unread ? `<span class="chat-unread" title="پیام نخوانده">${U.fa(unread)}</span>` : ''}
    </a>`;
  }

  function renderPlaceholder(me) {
    const groups = Store.groupsOf(me.id);
    root.querySelector('#chatMain').innerHTML = `
      <div class="empty center chat-placeholder">
        <div class="choice-icon solo">💬</div>
        <h2>${groups.length ? 'یک گفتگو را از فهرست انتخاب کن' : 'هنوز گفتگویی نداری'}</h2>
        <p>${groups.length ? 'پیام‌های هر گروه، جدا از میز مطالعه، این‌جا نمایش داده می‌شود و پیام نخوانده کنار نام گروه می‌آید.' : 'اول عضو یک گروه مطالعه شو؛ گفتگوی همان گروه این‌جا ساخته می‌شود.'}</p>
        <div class="row-gap center">${groups.length ? `<a class="btn primary" href="/chat/${groups[0].id}">باز کردن «${U.esc(groups[0].name)}»</a>` : ''}<a class="btn ghost" href="/desk/group">ساخت / پیوستن به گروه</a></div>
      </div>`;
  }

  function renderClosed(me, g) {
    const main = root.querySelector('#chatMain');
    if (!g) { main.innerHTML = emptyState('گروه پیدا نشد', 'این گروه وجود ندارد یا حذف شده است.', '<a class="btn ghost" href="/desk/group">→ گروه‌ها</a>'); return; }
    const pending = g.pending.some((p) => p.userId === me.id);
    main.innerHTML = emptyState(pending ? 'درخواستت در انتظار تأیید مدیر است' : 'عضو این گروه نیستی',
      pending ? `به محض تأیید ${U.esc(Store.userName(g.managerId))} می‌توانی در گفتگوی «${U.esc(g.name)}» بنویسی.` : `برای شرکت در گفتگوی «${U.esc(g.name)}» اول عضو گروه شو.`,
      `<a class="btn ghost" href="/desk/group/${g.id}">→ صفحهٔ گروه</a>`);
  }

  // ---------------------------------------------------------------- رشتهٔ پیام‌ها
  function renderThread(me, g) {
    const c = g.conditions || {};
    root.querySelector('#chatMain').innerHTML = `
      <div class="chat-head">
        <span class="cg-icon">👥</span>
        <div class="chat-head-main"><b>${U.esc(g.name)}</b><small>🔑 <span class="mono">${U.esc(g.code)}</span> · مدیر: ${U.esc(Store.userName(g.managerId))} · ${U.fa(g.memberIds.length)} عضو</small></div>
        <div class="gc-rules">${c.focusMode ? '<span class="rule">🎯 حالت تمرکز: چت فقط در استراحت</span>' : ''}<span class="rule">🚫 فحش ممنوع</span></div>
        <div class="head-tools"><a class="btn soft" href="/desk/group/${g.id}">🪑 ورود به میز</a></div>
      </div>
      <div class="chat-thread">
        <div class="chat-list" id="chatList" role="log" aria-live="polite" aria-label="گفتگوی ${U.esc(g.name)}"></div>
        <p class="chat-rules" id="chatRules"></p>
        <form class="chat-form" id="chatForm" autocomplete="off">
          <input class="input" id="chatText" placeholder="پیام به گروه… (فحش ممنوع 🚫)" maxlength="240" autocomplete="off">
          <button class="btn primary" type="submit" aria-label="ارسال پیام">➤</button>
        </form>
      </div>`;
    root.querySelector('#chatForm').onsubmit = (e) => { e.preventDefault(); send(me, g); };
    renderMessages(me, g);
    const inp = root.querySelector('#chatText'); if (inp && window.innerWidth > 720) inp.focus();
  }

  function send(me, g) {
    const input = root.querySelector('#chatText'); const text = input.value.trim(); if (!text) return;
    if (Desk.filter(text).flagged) { U.toast('فحش و توهین در چت گروه ممنوع است! 🚫 پیام ارسال نشد.', 'error', 3500); input.value = ''; return; }
    if (focusBlocked(g)) { U.toast('در حالت تمرکز فقط در استراحت می‌توانی چت کنی.', 'warn'); return; }
    Store.chat(g.id, { userId: me.id, text });
    input.value = ''; input.focus();
    const gg = Store.group(g.id) || g;
    renderMessages(me, gg); renderSide(me);
  }

  function renderMessages(me, g) {
    const list = root.querySelector('#chatList'); if (!list || !g) return;
    const msgs = (g.chat || []).slice(-150);
    const stick = list.scrollHeight - list.scrollTop - list.clientHeight < 60;   // اگر پایین بودیم، بعد از رندر هم پایین می‌مانیم
    const today = U.todayKey();
    let day = '';
    list.innerHTML = msgs.map((m) => {
      const d = new Date(m.at); const key = U.dateKey(isNaN(d) ? new Date() : d);
      let html = '';
      if (key !== day) { day = key; html += `<div class="msg-day">${U.esc(U.fmtJalali(isNaN(d) ? new Date() : d, false))}${key === today ? ' · امروز' : ''}</div>`; }
      const t = clock(m.at);
      if (m.system) return html + `<div class="msg system">${U.esc(m.text)} <small>${t}</small></div>`;
      const mine = m.userId === me.id; const u = Store.user(m.userId);
      return html + `<div class="msg ${mine ? 'me' : ''}">${mine ? '' : Avatar.chip((u || {}).avatar, 30, Store.userName(m.userId))}<div class="bubble"><b>${U.esc(Store.userName(m.userId))}</b><p>${U.esc(m.text)}</p><small>${t}</small></div></div>`;
    }).join('') || '<p class="hint chat-empty">هنوز پیامی ننوشته‌اید. اولین پیام را تو بنویس.</p>';
    if (stick) list.scrollTop = list.scrollHeight;
    const rules = root.querySelector('#chatRules');
    if (rules) rules.textContent = focusBlocked(g) ? '🎯 حالت تمرکز روشن است و جلسهٔ مطالعه‌ات فعال است؛ تا استراحت، چت بسته است.' : '';
    markReadAll(g);
  }

  /** تابع‌های صفحه (هنگام ترک بخش) */
  function stop() { if (unsub) { unsub(); unsub = null; } }

  return { render, stop, send, focusBlocked, unreadCount, totalUnread, markRead, markReadAll,
    get externalHandled() { return !!(unsub && root && root.isConnected && root.querySelector('.chat-page')); } };   // app.js: نگران دوباره‌کاری نباشد
})();
