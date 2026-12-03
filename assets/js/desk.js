/* ==========================================================================
   Study Nest — میز مطالعه
   • ورودی: مطالعهٔ فردی / مطالعهٔ گروهی (ایجاد گروه با کد، پیوستن با تأیید مدیر)
   • صحنهٔ میز: هر نفر سر صندلی خودش، ساعت مطالعهٔ زنده بالای سرش (عقربه‌ای/دیجیتال)
   • درخواست استراحت به مدیر، چت گروهی با فیلتر فحش، جدول کارهای امروز با تیک
   • شروع مطالعه فقط همین‌جاست؛ زمان همیشه از ساعت سیستم محاسبه می‌شود
   ========================================================================== */
'use strict';

const Desk = (() => {
  const SKEY = 'studynest.v2.session';
  let session = null;          // {userId, runStart, pausedAt, accumulated, groupId, taskId, breakEnd}
  let timers = [];             // intervalها برای پاک‌سازی هنگام رندر مجدد
  const bots = {};             // شبیه‌سازی اعضای نمونه: userId → {since, breakUntil}
  let root = null;
  let unsubChange = null;
  const cinemaDone = {};            // groupId → تا وقتی سر میزیم، سکانس تکرار نشود
  let cinemaActive = false, cinemaTimers = [], pendingRefresh = false;

  const clearIntervalAll = () => { timers.forEach(clearInterval); timers = []; };
  const later = (fn, ms) => timers.push(setTimeout(fn, ms));

  // ---------------------------------------------------------------- فیلتر فحش
  const BAD = ['کس', 'کص', 'کیر', 'کون', 'جنده', 'جاکش', 'مادرجنده', 'پدرسگ', 'مادرسگ', 'حرومزاده', 'حرامزاده', 'کونی', 'کسکش', 'کصدای', 'کیرم', 'کیرتو', 'لاشی', 'خنگ', 'احمق', 'عقده‌ای', 'داف', 'جیف', 'جف', 'جفیر', 'ممه', 'پستان', 'دونفری', 'دوصد', 'سیصد', 'شاشید', 'شاش', 'گوه', 'گوهی', 'خر', 'حیوان', 'کثافت', 'کثیف', 'بی‌شعور', 'بی‌شرف', 'بی‌آبرو', 'لعنتی', 'ملعون', 'فاحشه', 'روسپی', 'کونی‌تو', 'کسمه', 'کیرم تو', 'مادرتو', 'پدرتو'];
  const ALLOW = new Set(['کسی', 'کسب', 'خروس', 'خرید', 'خرداد', 'کثیفی', 'احمقی']); // کلمه‌های بی‌گناهی که پیشوندشان شبیه فحش است
  ALLOW.delete('احمقی');
  const SUFFIX = /^(?:ی|م|ش|تو|ام|ات|اش|ها|های|هایی|یی|تر|ترین|ون|ین|ان|مو|شو|مون|تون|شون|ه|ست)?$/;
  /** آیا پیام شامل فحش/توهین است؟ (توکن‌محور، با پسوندهای فارسی) */
  function filter(text) {
    const norm = U.normalize(text);
    const tokens = norm.split(/[\s.,!?،؛:()"'«»\-_/\\|*]+/).filter(Boolean);
    for (const w of BAD) {
      const nw = U.normalize(w);
      if (nw.includes(' ')) { if (norm.includes(nw)) return { clean: text, flagged: true, word: w }; continue; }
      for (const tok of tokens) {
        if (ALLOW.has(tok)) continue;
        if (tok === nw) return { clean: text, flagged: true, word: w };
        if (tok.length > nw.length && tok.startsWith(nw) && tok.length - nw.length <= 4 && SUFFIX.test(tok.slice(nw.length))) return { clean: text, flagged: true, word: w };
      }
    }
    return { clean: text, flagged: false };
  }

  // ---------------------------------------------------------------- جلسهٔ مطالعه
  function loadSession() {
    try { session = JSON.parse(localStorage.getItem(SKEY) || 'null'); } catch (e) { session = null; }
    if (session && session.userId !== (Store.me() || {}).id) session = null;
    return session;
  }
  function saveSession() { localStorage.setItem(SKEY, JSON.stringify(session)); }
  /** مدل زمان: accumulated (زمان مطالعهٔ قبلی) + (now - runStart) اگر در حال اجرا */
  function elapsedMs(s = session) {
    if (!s) return 0;
    return (s.accumulated || 0) + (s.runStart ? Date.now() - s.runStart : 0);
  }
  function startSession(groupId, taskId) {
    const me = Store.me(); if (!me) return;
    session = { userId: me.id, runStart: Date.now(), pausedAt: null, accumulated: 0, groupId: groupId || null, taskId: taskId || null };
    saveSession();
    Store.setPresence(me.id, { studyingSince: session.runStart, groupId: groupId || null, onBreak: false });
    U.toast('جلسهٔ مطالعه شروع شد 📚 فقط روی کارت تمرکز کن.', 'success', 2200);
  }
  function pauseSession() {
    if (!session || session.pausedAt) return;
    session.accumulated = elapsedMs(); session.runStart = null; session.pausedAt = Date.now(); saveSession();
  }
  function resumeSession() {
    if (!session || !session.pausedAt) return;
    session.runStart = Date.now(); session.pausedAt = null; session.breakEnd = null; saveSession();
    Store.setPresence(session.userId, { studyingSince: Date.now() - elapsedMs(), groupId: session.groupId, onBreak: false });
  }
  function endSession() {
    if (!session) return;
    const me = Store.me();
    const total = elapsedMs();
    const minutes = Store.addSession(session.userId, { start: Date.now() - total, end: Date.now(), groupId: session.groupId, taskId: session.taskId });
    // اگر کاری انتخاب شده بود و جلسه به اندازهٔ کافی طول کشید، تیک بخورد
    if (session.taskId && me) {
      const tasks = Store.dayTasks(me.id, U.todayKey());
      const t = tasks.find((x) => x.id === session.taskId);
      if (t && elapsedMs() >= Math.max(5, t.minutes) * 60000 * 0.8) { if (t._custom) Store.setTaskDone(me.id, t.id, true); else Store.setSlotDone(me.id, t.id, true); }
    }
    session = null; localStorage.removeItem(SKEY);
    Store.setPresence(me.id, { studyingSince: null, onBreak: false, groupId: null });
    U.toast(`جلسه ثبت شد ✅ ${U.fmtDur(minutes * 60)} به مطالعهٔ امروزت اضافه شد.`, 'success', 4000);
    App.refreshHeader();
  }

  // ---------------------------------------------------------------- رندر اصلی
  function render(container) {
    root = container;
    // متنِ تایپ‌شده ولی نفرستاده‌شده در چت، با رندر مجدد (پیام جدیدِ دیگران / حضور) نباید از بین برود
    const prevInput = root && root.querySelector ? root.querySelector('#chatText') : null;
    const draft = prevInput ? prevInput.value : ''; const hadFocus = !!(prevInput && document.activeElement === prevInput);
    clearIntervalAll();
    Clock.unbindWithin(root);
    loadSession();
    const me = Store.me(); if (!me) return;
    const hash = location.hash.replace(/^#\/desk\/?/, '');
    const parts = hash.split('/').filter(Boolean);
    for (const k of Object.keys(cinemaDone)) delete cinemaDone[k];   // با ترک میز، ورود بعدی دوباره سینمایی است
    if (!parts.length) renderLanding(root, me);
    else if (parts[0] === 'solo') renderDesk(root, me, null);
    else if (parts[0] === 'group' && parts[1]) renderDesk(root, me, parts[1]);
    else renderGroupHub(root, me);
    if (draft) { const inp = root.querySelector('#chatText'); if (inp) { inp.value = draft; if (hadFocus) inp.focus(); } }
  }

  /** به‌روزرسانی سبکِ صندلی‌ها (حضور/استراحت اعضا) بدون رندر کامل صفحه — برای رویداد presence؛ true اگر انجام شد */
  function refreshLive() {
    if (!root || !root.isConnected || cinemaActive) return false;
    const seats = root.querySelector('.seats'); if (!seats) return false;
    const me = Store.me(); if (!me) return false;
    const parts = location.hash.replace(/^#\/desk\/?/, '').split('/').filter(Boolean);
    const g = parts[0] === 'group' && parts[1] ? Store.group(parts[1]) : null;
    const members = (g ? g.memberIds : [me.id]).map((id) => memberState(id, me)).filter(Boolean);
    seats.style.setProperty('--n', members.length);
    seats.innerHTML = members.map((m) => seatHTML(m, g)).join('');
    bindSeatClocks(root, members);
    return true;
  }

  // ---------------------------------------------------------------- صفحهٔ ورودی
  function renderLanding(root, me) {
    const myGroups = Store.groupsOf(me.id);
    const pending = Store.pendingOf(me.id);
    root.innerHTML = `
      <section class="page page-enter">
        <header class="page-head">
          <div><span class="eyebrow">🪑 مرکز تمرکز</span><h1>میز مطالعه</h1>
          <p class="lead">تنهایی می‌خوانی یا با بقیه؟ شروع مطالعه فقط همین‌جا ممکنه؛ ساعتت از لحظه‌ای که می‌نشینی دقیق شمرده می‌شه.</p></div>
        </header>
        <div class="choice-grid">
          <a class="choice glass" href="#/desk/solo">
            <div class="choice-icon solo">🧘</div>
            <h2>۱- مطالعهٔ فردی</h2>
            <p>مستقیم برو سر میز خودت؛ تایمر دقیق، ساعت عقربه‌ای یا دیجیتال، و کارهای امروزت کنار دستت.</p>
            <span class="btn primary wide">ورود به میز فردی ←</span>
          </a>
          <a class="choice glass" href="#/desk/group">
            <div class="choice-icon group">👥</div>
            <h2>۲- مطالعهٔ گروهی</h2>
            <p>گروه بساز با کد اختصاصی، یا با کد یا اسم گروه به یک میز بپیوند (با تأیید مدیر) و با هم بخونید.</p>
            <span class="btn soft wide">ایجاد / پیوستن به گروه ←</span>
            ${myGroups.length ? `<div class="mini-groups">${myGroups.slice(0, 3).map((g) => `<a class="mini-group" href="#/desk/group/${g.id}">👥 ${U.esc(g.name)} <small>${U.fa(g.memberIds.length)} نفر</small></a>`).join('')}</div>` : ''}
            ${pending.length ? `<p class="hint">⏳ ${U.fa(pending.length)} درخواست پیوستن در انتظار تأیید مدیر است.</p>` : ''}
          </a>
        </div>
        ${session ? `<div class="glass-inset active-session">📚 یک جلسهٔ مطالعه فعال داری (${U.fmtHMS(elapsedMs() / 1000)}). <a href="${session.groupId ? `#/desk/group/${session.groupId}` : '#/desk/solo'}">بازگشت به میز</a></div>` : ''}
      </section>`;
  }

  // ---------------------------------------------------------------- هاب گروه‌ها
  function renderGroupHub(root, me) {
    const groups = Object.values(Store.raw.groups).sort((a, b) => (a.createdAt < b.createdAt ? 1 : -1));
    const mine = Store.groupsOf(me.id);
    root.innerHTML = `
      <section class="page page-enter">
        <header class="page-head row-between">
          <div><span class="eyebrow">👥 مطالعهٔ گروهی</span><h1>گروه‌های مطالعه</h1>
          <p class="lead">یه گروه بساز و کدش رو به بچه‌ها بده، یا با کد / اسم گروه درخواست بده؛ مدیر گروه تأیید کنه و با هم برید سر میز.</p></div>
          <a class="btn ghost" href="#/desk">→ بازگشت</a>
        </header>
        <div class="choice-grid two">
          <div class="choice glass small">
            <div class="choice-icon group">✨</div>
            <h2>۱- ایجاد گروه</h2>
            <p>اسم گروه رو وارد کن؛ یه کد اختصاصی ساخته می‌شه، شرط‌های گروه رو خودت تعیین می‌کنی و مدیر گروه تویی.</p>
            <button class="btn primary wide" id="btnCreate">ساخت گروه جدید</button>
          </div>
          <div class="choice glass small">
            <div class="choice-icon solo">🔍</div>
            <h2>۲- پیوستن به گروه</h2>
            <p>اسامی همهٔ گروه‌ها پایین اومده؛ می‌تونی کد یا اسم گروه رو هم جست‌وجو کنی و درخواست بدی.</p>
            <button class="btn soft wide" id="btnSearch">جست‌وجوی کد / اسم گروه</button>
          </div>
        </div>
        <div class="section-head"><h3>همهٔ گروه‌های مطالعه <small>(${U.fa(groups.length)})</small></h3></div>
        <div class="group-list">
          ${groups.map((g) => groupCard(g, me)).join('') || '<p class="hint">هنوز گروهی وجود ندارد؛ اولین گروه را تو بساز.</p>'}
        </div>
        ${mine.length ? `<div class="section-head"><h3>میزهای من</h3></div><div class="group-list">${mine.map((g) => groupCard(g, me)).join('')}</div>` : ''}
        <button class="fab" id="fabSearch" title="جست‌وجوی گروه">🔍</button>
      </section>`;

    root.querySelector('#btnCreate').onclick = () => openCreateModal(root);
    const openSearch = () => openSearchModal(root);
    root.querySelector('#btnSearch').onclick = openSearch;
    root.querySelector('#fabSearch').onclick = openSearch;
    wireGroupCards(root);
  }

  function groupCard(g, me) {
    const isMember = g.memberIds.includes(me.id), isManager = g.managerId === me.id, isPending = g.pending.some((p) => p.userId === me.id);
    const c = g.conditions || {};
    return `
      <article class="group-card glass ${isMember ? 'member' : ''}" data-gid="${g.id}">
        <div class="gc-top">
          <div class="gc-icon">👥</div>
          <div class="gc-main">
            <h4>${U.esc(g.name)} ${isManager ? '<span class="badge mgr">👑 مدیر</span>' : ''} ${g.sample ? '<span class="badge">نمونه</span>' : ''}</div>
            <p>${U.esc(g.desc || 'بدون توضیح')}</p>
            <div class="gc-meta">
              <span class="mono code">🔑 ${U.esc(g.code)}</span>
              <span>👤 ${U.esc(Store.userName(g.managerId))}</span>
              <span>🧑‍🎓 ${U.fa(g.memberIds.length)} عضو</span>
            </div>
            <div class="gc-rules">
              <span class="rule">⏱ حداقل ${U.fa(c.minDailyMin || 0)} دقیقه در روز</span>
              <span class="rule">☕ استراحت ${U.fa(c.maxBreakMin || 0)} دقیقه</span>
              <span class="rule">🚫 فحش ممنوع</span>
              ${c.focusMode ? '<span class="rule">🎯 حالت تمرکز</span>' : ''}
            </div>
          </div>
          <div class="gc-actions">
            ${isMember ? `<a class="btn primary" href="#/desk/group/${g.id}">ورود به میز ←</a>` : isPending ? `<a class="badge pending" href="#/desk/group/${g.id}">⏳ در انتظار تأیید مدیر</a>` : `<button class="btn soft act-join">درخواست پیوستن</button>`}
            ${isManager && g.pending.length ? `<button class="btn warn act-approve">✋ ${U.fa(g.pending.length)} درخواست</button>` : ''}
            ${isMember && !isManager ? '<button class="btn ghost act-leave">ترک گروه</button>' : ''}
            ${isManager ? '<button class="btn ghost danger act-delete">حذف گروه</button>' : ''}
          </div>
        </div>
        <div class="gc-members">${g.memberIds.slice(0, 8).map((id) => `<span class="member-chip" title="${U.esc(Store.userName(id))}">${Avatar.chip((Store.user(id) || {}).avatar, 28, Store.userName(id))}</span>`).join('')}</div>
      </article>`;
  }

  function wireGroupCards(root) {
    const me = Store.me();
    root.querySelectorAll('.group-card').forEach((card) => {
      const g = Store.group(card.dataset.gid); if (!g) return;
      const join = card.querySelector('.act-join');
      if (join) join.onclick = () => { Store.requestJoin(g.id, me.id, ''); U.toast(`درخواستت برای «${g.name}» ارسال شد؛ منتظر تأیید مدیر باش.`, 'info'); App.refresh(); };
      const approve = card.querySelector('.act-approve');
      if (approve) approve.onclick = () => openApproveModal(root, g);
      const leave = card.querySelector('.act-leave');
      if (leave) leave.onclick = () => U.modal({ title: 'ترک گروه', body: `<p>مطمئنی می‌خوای «${U.esc(g.name)}» رو ترک کنی؟</p>`, actions: [{ label: 'انصراف' }, { label: 'ترک گروه', kind: 'danger', onClick: (close) => { Store.leaveGroup(g.id, me.id); close(); U.toast('از گروه خارج شدی.'); App.refresh(); } }] });
      const del = card.querySelector('.act-delete');
      if (del) del.onclick = () => U.modal({ title: 'حذف گروه', body: `<p>گروه «${U.esc(g.name)}» برای همهٔ اعضا حذف می‌شود. مطمئنی؟</p>`, actions: [{ label: 'انصراف' }, { label: 'حذف کن', kind: 'danger', onClick: (close) => { const raw = Store.raw; delete raw.groups[g.id]; Store.save(); clearGroupBreaks(g.id); if (typeof Remote !== 'undefined' && Remote.enabled) Remote.op('group/delete', { id: g.id }); close(); U.toast('گروه حذف شد.'); App.refresh(); } }] });
    });
  }

  function clearGroupBreaks() { /* جایگاهی برای پاک‌سازی وضعیت استراحت گروه */ }

  function openCreateModal(root) {
    const me = Store.me();
    const m = U.modal({
      title: '✨ ایجاد گروه مطالعه', wide: true,
      body: `
        <div class="grid-2">
          <label class="field"><span>اسم گروه *</span><input class="input" id="gName" maxlength="40" placeholder="مثلاً: شب‌های امتحان ریاضی"></label>
          <label class="field"><span>توضیح کوتاه</span><input class="input" id="gDesc" maxlength="80" placeholder="هدف گروه چیست؟"></label>
        </div>
        <h4 class="sub-h">شرط‌های گروه (مدیر تعیین می‌کند)</h4>
        <div class="grid-3">
          <label class="field"><span>حداقل مطالعهٔ روزانه</span><select class="input" id="gMin">${[30, 60, 90, 120, 180, 240, 300, 360].map((v) => `<option value="${v}" ${v === 60 ? 'selected' : ''}>${U.fmtHMMin(v)}</option>`).join('')}</select></label>
          <label class="field"><span>حداکثر استراحت هر بار</span><select class="input" id="gBreak">${[5, 10, 15, 20, 30].map((v) => `<option value="${v}" ${v === 15 ? 'selected' : ''}>${U.fa(v)} دقیقه</option>`).join('')}</select></label>
          <label class="field"><span>حالت تمرکز</span><select class="input" id="gFocus"><option value="0">خاموش (چت آزاد)</option><option value="1">روشن (چت فقط در استراحت)</option></select></label>
        </div>
        <label class="toggle-row glass-inset"><input type="checkbox" checked disabled><span class="switch on"></span><span><b>فحش و توهین در چت ممنوع است</b><small>این قانون همیشه روشن است و پیام‌های بد حذف می‌شوند.</small></span></label>`,
      actions: [{ label: 'انصراف' }, { label: 'ساخت گروه و دریافت کد', kind: 'primary', onClick: (close) => {
        const name = m.el.querySelector('#gName').value.trim();
        if (name.length < 2) { U.toast('اسم گروه را وارد کن (حداقل ۲ حرف).', 'warn'); return; }
        const g = Store.createGroup({ name, desc: m.el.querySelector('#gDesc').value.trim(), conditions: { minDailyMin: +m.el.querySelector('#gMin').value, maxBreakMin: +m.el.querySelector('#gBreak').value, chatRules: true, focusMode: m.el.querySelector('#gFocus').value === '1' } }, me.id);
        close();
        showCodeModal(g);
      } }],
    });
    setTimeout(() => m.el.querySelector('#gName').focus(), 50);
  }

  function showCodeModal(g) {
    U.modal({
      title: '🎉 گروه ساخته شد',
      body: `<p>کد گروه رو به بچه‌ها بده؛ تو قسمت جست‌وجو واردش می‌کنن و درخواست می‌دن. با تأیید تو (مدیر) به میز می‌پیوندن.</p>
        <div class="code-box"><span class="mono">${U.esc(g.code)}</span><button class="btn soft" id="copyCode">📋 کپی</button></div>
        <p class="hint">اسامی گروه‌ها هم برای همه قابل‌مشاهده است، ولی عضویت فقط با تأیید مدیر ممکن است.</p>`,
      actions: [{ label: 'کپی کد', kind: 'ghost', onClick: (close, el) => { U.copyText(g.code); U.toast('کد کپی شد ✅'); } }, { label: 'ورود به میز ←', kind: 'primary', onClick: () => { location.hash = `#/desk/group/${g.id}`; } }],
    });
  }

  function openSearchModal(root) {
    const me = Store.me();
    const groups = Object.values(Store.raw.groups);
    const m = U.modal({
      title: '🔍 جست‌وجوی گروه', wide: true,
      body: `<label class="field"><span>کد گروه (مثلاً SN-7K3Q9) یا اسم گروه</span><input class="input" id="q" placeholder="کد یا اسم گروه را بنویس…" autocomplete="off"></label><div class="search-results" id="res"></div>`,
      actions: [{ label: 'بستن' }],
    });
    const q = m.el.querySelector('#q'), res = m.el.querySelector('#res');
    const draw = () => {
      const term = U.normalize(q.value).replace(/\s+/g, '');
      const list = groups.filter((g) => !term || U.normalize(g.code).replace(/\s+/g, '').replace(/-/g, '').includes(term.replace(/-/g, '')) || U.normalize(g.name).includes(term) || g.memberIds.some((id) => U.normalize(Store.userName(id)).includes(term)));
      res.innerHTML = list.length ? list.map((g) => {
        const isMember = g.memberIds.includes(me.id), isPending = g.pending.some((p) => p.userId === me.id);
        return `<div class="search-item glass-inset"><div><b>${U.esc(g.name)}</b> <span class="mono code">${U.esc(g.code)}</span><small>👤 مدیر: ${U.esc(Store.userName(g.managerId))} · ${U.fa(g.memberIds.length)} عضو</small></div>
          ${isMember ? `<a class="btn primary sm" href="#/desk/group/${g.id}">ورود به میز</a>` : isPending ? `<a class="badge pending" href="#/desk/group/${g.id}">⏳ در انتظار</a>` : `<button class="btn soft sm" data-req="${g.id}">درخواست پیوستن</button>`}</div>`;
      }).join('') : '<p class="hint">گروهی پیدا نشد. کد را دقیق (با حروف بزرگ) وارد کن.</p>';
      res.querySelectorAll('[data-req]').forEach((b) => b.onclick = () => {
        const g = Store.group(b.dataset.req); Store.requestJoin(g.id, me.id, '');
        U.toast(`درخواست پیوستن به «${g.name}» ارسال شد ⏳`, 'info'); draw();
      });
    };
    q.oninput = U.debounce(draw, 120);
    draw();
    setTimeout(() => q.focus(), 50);
  }

  function openApproveModal(root, g) {
    const m = U.modal({
      title: `✋ درخواست‌های پیوستن — ${U.esc(g.name)}`, wide: true,
      body: `<div class="approve-list">${g.pending.map((p) => `
        <div class="approve-item glass-inset" data-uid="${p.userId}">
          ${Avatar.chip((Store.user(p.userId) || {}).avatar, 44, Store.userName(p.userId))}
          <div><b>${U.esc(Store.userName(p.userId))}</b><small>${U.esc(((Store.user(p.userId) || {}).grade) || '')} · ${U.esc(U.fmtJalali(new Date(p.at)))}</small>${p.note ? `<p>«${U.esc(p.note)}»</p>` : ''}</div>
          <div class="row-gap"><button class="btn primary sm" data-ok="1">✓ تأیید</button><button class="btn ghost sm danger" data-ok="0">✕ رد</button></div>
        </div>`).join('')}</div>`,
      actions: [{ label: 'بستن', onClick: () => App.refresh() }],
    });
    m.el.querySelectorAll('[data-ok]').forEach((b) => b.onclick = () => {
      const item = b.closest('.approve-item'); const uid = item.dataset.uid;
      Store.decideJoin(g.id, uid, b.dataset.ok === '1');
      item.remove(); U.toast(b.dataset.ok === '1' ? `${Store.userName(uid)} به گروه پیوست ✅` : 'درخواست رد شد.');
      if (!m.el.querySelector('.approve-item')) { m.close(); App.refresh(); }
    });
  }

  // ---------------------------------------------------------------- صحنهٔ میز
  function memberState(uid, me) {
    const u = Store.user(uid);
    if (!u) return null;
    if (uid === me.id) {
      return { user: u, studying: !!session && !session.pausedAt, paused: !!(session && session.pausedAt), since: session ? (session.runStart || Date.now() - elapsedMs()) : null, self: true, present: true, breakPending: false };
    }
    if (u.sample) {
      let b = bots[uid];
      if (!b) b = bots[uid] = { since: Date.now() - U.randInt(4, 45) * 60000, breakUntil: 0 };
      const onBreak = b.breakUntil > Date.now();
      return { user: u, studying: !onBreak, paused: onBreak, since: b.since, self: false, present: true, breakPending: false };
    }
    const p = Store.getPresence(uid);
    const present = !!(p && p.at);
    return { user: u, studying: !!(p && p.studyingSince && !p.onBreak), paused: !!(p && p.onBreak), since: p ? p.studyingSince : null, self: false, present, breakPending: false };
  }

  function renderDesk(root, me, groupId) {
    const g = groupId ? Store.group(groupId) : null;
    if (groupId && !g) { root.innerHTML = `<section class="page"><div class="glass card empty">گروه پیدا نشد. <a href="#/desk/group">بازگشت به گروه‌ها</a></div></section>`; return; }
    if (g && !g.memberIds.includes(me.id)) {
      const pending = g.pending.some((p) => p.userId === me.id);
      // مدیر نمونه: تأیید خودکار پس از چند ثانیه (برای قابل‌آزمایش بودن جریان)
      if (g.sample && pending && !g._autoOk) { g._autoOk = true; later(() => { Store.decideJoin(g.id, me.id, true); U.toast(`${Store.userName(g.managerId)} (مدیر گروه) درخواستت رو تأیید کرد ✅`, 'success'); App.refresh(); }, 2500); }
      root.innerHTML = `<section class="page page-enter"><div class="glass card empty center">
        <div class="choice-icon group">⏳</div><h2>${pending ? 'درخواستت در انتظار تأیید مدیر است' : 'عضو این گروه نیستی'}</h2>
        <p>${pending ? `به محض تأیید ${U.esc(Store.userName(g.managerId))} می‌توانی سر میز بنشینی.` : `برای نشستن سر میز «${U.esc(g.name)}» اول درخواست بده.`}</p>
        <div class="row-gap center"><a class="btn ghost" href="#/desk/group">→ گروه‌ها</a>${pending ? '' : `<button class="btn primary" id="reqJoin">درخواست پیوستن</button>`}</div></div></section>`;
      const b = root.querySelector('#reqJoin'); if (b) b.onclick = () => { Store.requestJoin(g.id, me.id, ''); U.toast('درخواست ارسال شد ⏳', 'info'); App.refresh(); };
      return;
    }

    const members = g ? g.memberIds.map((id) => memberState(id, me)).filter(Boolean) : [memberState(me.id, me)];
    const tasks = Store.dayTasks(me.id, U.todayKey());
    const doneCount = tasks.filter((t) => t.done).length;
    const c = (g && g.conditions) || {};
    const pendingBreaks = g ? (g.breaks || []).filter((b) => b.status === 'pending') : [];
    let myBreak = g ? (g.breaks || []).find((b) => b.userId === me.id && b.status === 'approved' && !b.ended) : null;
    // همگام‌سازی وضعیت جلسه با تصمیم مدیر، «قبل» از رندر تا دکمه‌ها درست نمایش داده شوند
    if (myBreak && session && !session.pausedAt) { pauseSession(); Store.setPresence(me.id, { onBreak: true }); }
    if (myBreak && session && session.pausedAt && Date.now() - (myBreak.approvedAt || 0) > myBreak.minutes * 60000) {
      myBreak.ended = true; Store.save(); if (typeof Remote !== 'undefined' && Remote.enabled) Remote.op('break/end', { id: myBreak.id, groupId: g.id }); resumeSession(); myBreak = null; U.toast('☕ استراحتت تمام شد؛ ادامه بده 💪');
    }

    root.innerHTML = `
      <section class="page page-enter desk-page">
        <header class="page-head row-between">
          <div>
            <span class="eyebrow">${g ? '👥 مطالعهٔ گروهی' : '🧘 مطالعهٔ فردی'}</span>
            <h1>${g ? U.esc(g.name) : 'میز مطالعهٔ من'}</h1>
            <p class="lead">${g ? `🔑 کد گروه <b class="mono">${U.esc(g.code)}</b> · مدیر: ${U.esc(Store.userName(g.managerId))} · ${U.fa(members.length)} نفر سر میز` : 'تنهایی، بی‌سروصدا و دقیق. ساعتت بالای سرت در حال شمردن است.'}</p>
            ${g ? `<div class="gc-rules"><span class="rule">⏱ حداقل ${U.fa(c.minDailyMin)} دقیقه در روز</span><span class="rule">☕ استراحت ${U.fa(c.maxBreakMin)} دقیقه با تأیید مدیر</span><span class="rule">🚫 فحش ممنوع</span>${c.focusMode ? '<span class="rule">🎯 حالت تمرکز</span>' : ''}</div>` : ''}
          </div>
          <div class="head-tools">
            <a class="btn ghost" href="#/desk">→ خروج از میز</a>
            <div class="clock-card glass-inset"><div class="digital" data-clock="time">--:--:--</div><div class="clock-date"><span data-clock="weekday"></span> <span data-clock="date"></span></div></div>
          </div>
        </header>

        <div class="desk-layout">
          <div class="desk-main">
            <div class="desk-scene glass ${session && !session.pausedAt ? 'live' : ''}" id="deskScene">
              <div class="scene-bg"></div>
              <div class="scene-lamps"></div>
              <div class="scene-wall">
                <div class="scene-title">${g ? '📚 سالن مطالعه' : 'میز من'} <small>${U.fmtJalali(new Date(), false)}</small></div>
                <div class="scene-clock">${Clock.analogSVG(84)}</div>
              </div>
              <div class="seats" style="--n:${members.length}">
                ${members.map((m) => seatHTML(m, g)).join('')}
              </div>
              <div class="desk-table"><div class="table-sheen"></div><div class="table-objects"><span class="obj book" title="کتاب">📖</span><span class="obj pen" title="مداد">✏️</span><span class="obj cup" title="قهوه">☕</span><span class="obj lamp" title="چراغ مطالعه">💡</span></div></div>
              <div class="table-edge"></div>
            </div>

            <div class="controls glass">
              <div class="controls-main">
                ${session
                  ? (session.pausedAt
                    ? `<button class="btn primary big" id="btnResume">▶ ادامهٔ مطالعه</button><span class="status-pill paused">☕ در استراحت</span>`
                    : `<button class="btn danger big" id="btnStop">⏹ پایان جلسه</button><span class="status-pill live">● در حال مطالعه</span>`)
                  : `<div class="start-wrap"><select class="input" id="taskPick"><option value="">خواندن آزاد (بدون کار خاص)</option>${tasks.filter((t) => !t.done).map((t) => `<option value="${t.id}">${U.esc(t.title)} (${U.fa(t.minutes)} دقیقه)</option>`).join('')}</select>
                     <button class="btn primary big" id="btnStart">▶ شروع مطالعه</button></div><span class="status-pill idle">آماده‌ای؟</span>`}
                <div class="session-time">
                  <small>${session ? 'زمان این جلسه' : 'امروز'}</small>
                  <b class="mono" id="sessionClock">${session ? U.fmtHMS(elapsedMs() / 1000) : U.fmtHM(Store.dayMinutes(me.id) * 60)}</b>
                </div>
              </div>
              <div class="controls-side">
                <div class="seg" id="clockStyle">
                  <button class="${me.clockStyle !== 'analog' ? 'on' : ''}" data-v="digital">🔢 دیجیتال</button>
                  <button class="${me.clockStyle === 'analog' ? 'on' : ''}" data-v="analog">⏱ عقربه‌ای</button>
                </div>
                ${g ? `<div class="row-gap"><select class="input sm" id="breakLen">${[5, 10, 15, 20].map((v) => `<option value="${v}" ${v === (c.maxBreakMin || 15) ? 'selected' : ''}>${U.fa(v)} دقیقه</option>`).join('')}</select>
                  <button class="btn soft" id="btnBreak" ${session && !session.pausedAt ? '' : 'disabled'}>☕ درخواست استراحت</button></div>`
                  : `<div class="row-gap"><select class="input sm" id="breakLen">${[5, 10, 15, 20].map((v) => `<option value="${v}">${U.fa(v)} دقیقه</option>`).join('')}</select>
                  <button class="btn soft" id="btnBreak" ${session && !session.pausedAt ? '' : 'disabled'}>☕ استراحت</button></div>`}
                <div class="mini-stat">🔥 امروز: <b>${U.fmtHM(Store.dayMinutes(me.id) * 60)}</b> · جلسه‌ها: <b>${U.fa(Store.daySessions(me.id))}</b></div>
              </div>
            </div>
          </div>

          <aside class="desk-side glass">
            <div class="tabs" id="sideTabs">
              <button class="on" data-tab="tasks">✅ کارهای امروز <small>${U.fa(doneCount)}/${U.fa(tasks.length)}</small></button>
              ${g ? '<button data-tab="chat">💬 چت گروهی</button><button data-tab="members">👥 اعضا</button>' : ''}
            </div>
            <div class="tab-body" id="tab-tasks">
              <div class="progress"><span style="width:${tasks.length ? Math.round(doneCount / tasks.length * 100) : 0}%"></span></div>
              <div class="task-today-list">
                ${tasks.length ? tasks.map((t) => `
                  <div class="task-today ${t.done ? 'done' : ''} ${session && session.taskId === t.id ? 'current' : ''}" data-id="${t.id}" data-custom="${t._custom ? 1 : 0}">
                    <label class="check"><input type="checkbox" ${t.done ? 'checked' : ''}><span></span></label>
                    <div class="tt-main"><b>${U.esc(t.title)}</b><small><span class="dot" style="background:${Planner.subjectColor(t.subject)}"></span>${U.esc(t.subject || '')} · ${U.fa(t.minutes)} دقیقه${t.start ? ` · ${U.fa(t.start)}` : ''}</small></div>
                    ${t._custom ? `<button class="icon-btn tt-del" title="حذف">🗑</button>` : ''}
                  </div>`).join('') : '<p class="hint">برای امروز کاری ثبت نشده. از «برنامه‌ریز هوشمند» برنامه بساز یا پایین کار اضافه کن.</p>'}
              </div>
              <form class="add-task" id="addTaskForm">
                <input class="input" id="newTask" placeholder="کار جدید برای امروز…" maxlength="80">
                <input class="input sm" id="newTaskMin" type="number" inputmode="numeric" min="5" max="480" step="5" value="30" title="دقیقه">
                <button class="btn soft" type="submit">+</button>
              </form>
            </div>
            ${g ? `
            <div class="tab-body hidden" id="tab-chat">
              <div class="chat-list" id="chatList"></div>
              <form class="chat-form" id="chatForm"><input class="input" id="chatText" placeholder="پیام به گروه… (فحش ممنوع 🚫)" maxlength="240" autocomplete="off"><button class="btn primary" type="submit">➤</button></form>
            </div>
            <div class="tab-body hidden" id="tab-members">
              ${g.managerId === me.id && pendingBreaks.length ? `<div class="break-requests"><h5>☕ درخواست‌های استراحت</h5>${pendingBreaks.map((b) => `<div class="approve-item glass-inset" data-bid="${b.id}">${Avatar.chip((Store.user(b.userId) || {}).avatar, 36, Store.userName(b.userId))}<div><b>${U.esc(Store.userName(b.userId))}</b><small>${U.fa(b.minutes)} دقیقه</small></div><div class="row-gap"><button class="btn primary sm" data-bok="1">✓</button><button class="btn ghost sm danger" data-bok="0">✕</button></div></div>`).join('')}</div>` : ''}
              <div class="members-list">
                ${members.map((m) => `<div class="member-row ${m.self ? 'me' : ''} ${m.present ? '' : 'absent'}">
                  ${Avatar.chip(m.user.avatar, 40, m.user.name)}
                  <div><b>${U.esc(m.user.name)} ${m.self ? '<span class="badge">شما</span>' : ''} ${g.managerId === m.user.id ? '<span class="badge mgr">👑</span>' : ''}</b>
                  <small>${!m.present ? 'غایب' : m.studying ? '● در حال مطالعه' : m.paused ? '☕ در استراحت' : 'سر میز، آماده'}</small></div>
                  <span class="mono small">${U.fmtHM(Store.dayMinutes(m.user.id) * 60)}</span>
                </div>`).join('')}
              </div>
              ${g.managerId === me.id && g.pending.length ? `<button class="btn warn wide" id="btnApprove" style="margin-top:10px">✋ ${U.fa(g.pending.length)} درخواست پیوستن</button>` : ''}
            </div>` : ''}
          </aside>
        </div>
      </section>`;

    // --- ساعت‌ها
    Clock.bind(root.querySelector('[data-clock=time]'), 'time');
    Clock.bind(root.querySelector('[data-clock=date]'), 'date');
    Clock.bind(root.querySelector('[data-clock=weekday]'), 'weekday');
    const analog = root.querySelector('.scene-clock svg'); if (analog) Clock.bind(analog, 'analog');
    bindSeatClocks(root, members);
    bindSessionClock(root);

    // --- دکمه‌ها
    const start = root.querySelector('#btnStart');
    if (start) start.onclick = () => { startSession(g ? g.id : null, root.querySelector('#taskPick').value || null); App.refresh(); };
    const stop = root.querySelector('#btnStop');
    if (stop) stop.onclick = () => U.modal({ title: 'پایان جلسه؟', body: `<p>این جلسه <b>${U.fmtDur(elapsedMs() / 1000)}</b> طول کشیده. ثبت و پایان می‌دهم؟</p>`, actions: [{ label: 'ادامهٔ مطالعه' }, { label: 'پایان و ثبت', kind: 'danger', onClick: (close) => { close(); endSession(); App.refresh(); } }] });
    const resume = root.querySelector('#btnResume');
    if (resume) resume.onclick = () => {
      if (g && myBreak) { myBreak.ended = true; Store.save(); if (typeof Remote !== 'undefined' && Remote.enabled) Remote.op('break/end', { id: myBreak.id, groupId: g.id }); }
      resumeSession(); App.refresh();
    };
    const brk = root.querySelector('#btnBreak');
    if (brk) brk.onclick = () => {
      const len = +root.querySelector('#breakLen').value;
      if (g) {
        if (g.managerId === me.id) { approveBreak(g, { id: U.uid('b'), userId: me.id, minutes: len, status: 'pending', at: Date.now() }, true); pauseSession(); Store.setPresence(me.id, { onBreak: true }); U.toast(`استراحت ${U.fa(len)} دقیقه‌ای شروع شد ☕`); App.refresh(); return; }
        g.breaks = g.breaks || [];
        const br = { id: U.uid('b'), userId: me.id, minutes: len, status: 'pending', at: Date.now() };
        g.breaks.push(br);
        Store.save();
        if (typeof Remote !== 'undefined' && Remote.enabled) Remote.op('break/request', { id: br.id, groupId: g.id, minutes: len });
        Store.chat(g.id, { system: true, text: `${me.name} درخواست استراحت ${U.fa(len)} دقیقه‌ای داد.` });
        U.toast('درخواست استراحت برای مدیر ارسال شد ⏳', 'info');
        App.refresh();
      } else {
        pauseSession(); session.breakEnd = Date.now() + len * 60000; saveSession(); U.toast(`☕ استراحت ${U.fa(len)} دقیقه‌ای`); App.refresh();
      }
    };
    root.querySelectorAll('#clockStyle button').forEach((b) => b.onclick = () => { Store.updateUser(me.id, { clockStyle: b.dataset.v }); me = Store.me(); App.refresh(); U.toast(b.dataset.v === 'analog' ? 'ساعتت عقربه‌ای شد ⏱' : 'ساعتت دیجیتال شد 🔢', 'info', 1500); });

    // --- کارها
    root.querySelectorAll('.task-today').forEach((row) => {
      const cb = row.querySelector('input[type=checkbox]');
      cb.onchange = () => { if (row.dataset.custom === '1') Store.setTaskDone(me.id, row.dataset.id, cb.checked); else Store.setSlotDone(me.id, row.dataset.id, cb.checked); row.classList.toggle('done', cb.checked); App.refreshHeader(); };
      const del = row.querySelector('.tt-del'); if (del) del.onclick = () => { Store.removeTask(me.id, row.dataset.id); App.refresh(); };
    });
    const form = root.querySelector('#addTaskForm');
    form.onsubmit = (e) => {
      e.preventDefault();
      const title = root.querySelector('#newTask').value.trim(); if (!title) return;
      Store.addTask(me.id, { title, minutes: parseInt(U.en(root.querySelector('#newTaskMin').value), 10) || 30 });
      U.toast('کار اضافه شد ✅'); App.refresh();
    };

    // --- تب‌ها
    root.querySelectorAll('#sideTabs button').forEach((b) => b.onclick = () => {
      root.querySelectorAll('#sideTabs button').forEach((x) => x.classList.remove('on')); b.classList.add('on');
      root.querySelectorAll('.tab-body').forEach((x) => x.classList.add('hidden'));
      root.querySelector(`#tab-${b.dataset.tab}`).classList.remove('hidden');
    });
    const activeTab = (g && g.managerId === me.id && pendingBreaks.length) ? 'members' : (g ? 'chat' : 'tasks');
    if (g) { root.querySelectorAll('#sideTabs button').forEach((x) => x.classList.toggle('on', x.dataset.tab === activeTab)); root.querySelectorAll('.tab-body').forEach((x) => x.classList.add('hidden')); root.querySelector(`#tab-${activeTab}`).classList.remove('hidden'); }

    // --- چت
    if (g) {
      renderChat(root, g, me);
      const cf = root.querySelector('#chatForm');
      cf.onsubmit = (e) => {
        e.preventDefault();
        const input = root.querySelector('#chatText'); const text = input.value.trim(); if (!text) return;
        const f = filter(text);
        if (f.flagged) { U.toast('فحش و توهین در چت گروه ممنوع است! 🚫 پیام ارسال نشد.', 'error', 3500); input.value = ''; return; }
        if (c.focusMode && session && !session.pausedAt) { U.toast('در حالت تمرکز فقط در استراحت می‌توانی چت کنی.', 'warn'); return; }
        Store.chat(g.id, { userId: me.id, text });
        input.value = ''; renderChat(root, g, me);
      };
      // تصمیم‌های مدیر دربارهٔ استراحت
      root.querySelectorAll('[data-bok]').forEach((b) => b.onclick = () => {
        const item = b.closest('[data-bid]'); const br = g.breaks.find((x) => x.id === item.dataset.bid); if (!br) return;
        approveBreak(g, br, b.dataset.bok === '1'); item.remove(); App.refresh();
      });
      const ap = root.querySelector('#btnApprove'); if (ap) ap.onclick = () => openApproveModal(root, g);
      startBots(g, me);
      // همگام‌سازی زنده
      const tick = setInterval(() => { if (session) Store.setPresence(me.id, { studyingSince: Date.now() - elapsedMs(), groupId: g.id, onBreak: !!session.pausedAt }); }, 4000);
      timers.push(tick);
      later(() => { if (root.isConnected) renderChat(root, g, me); bindSeatClocks(root, members.map((m) => memberState(m.user.id, me))); }, 15000);
    } else {
      const tick = setInterval(() => { if (session) Store.setPresence(me.id, { studyingSince: Date.now() - elapsedMs(), groupId: null, onBreak: !!session.pausedAt }); }, 5000);
      timers.push(tick);
      // استراحت فردی خودکار
      if (session && session.pausedAt && session.breakEnd && Date.now() > session.breakEnd) { resumeSession(); U.toast('☕ استراحتت تمام شد؛ ادامه بده 💪'); App.refresh(); }
    }
    if (!unsubChange) unsubChange = Store.onChange((src) => {
      if (src !== 'external' || !root.isConnected || App.current() !== '/desk') return;
      if (cinemaActive) { pendingRefresh = true; return; }   // وسط سکانس، رندر مجدد نکن
      App.refresh();
    });
    // 🎬 ورود سینمایی به کتابخانه (برای گروه) / ورود سبک (برای میز فردی)
    if (g && !cinemaDone[g.id]) { cinemaDone[g.id] = true; later(() => playCinema(root, g, members.length), 60); }
    else if (!g && !cinemaDone.solo) { cinemaDone.solo = true; later(() => playEnterLite(root), 60); }
  }

  function approveBreak(g, br, ok) {
    br.status = ok ? 'approved' : 'rejected'; br.approvedAt = Date.now();
    Store.save();
    if (typeof Remote !== 'undefined' && Remote.enabled) Remote.op('break/decide', { id: br.id, groupId: g.id, accept: !!ok, minutes: br.minutes });
    Store.chat(g.id, { system: true, text: ok ? `☕ استراحت ${U.fa(br.minutes)} دقیقه‌ای ${Store.userName(br.userId)} تأیید شد.` : `درخواست استراحت ${Store.userName(br.userId)} رد شد.` });
    U.toast(ok ? 'استراحت تأیید شد ☕' : 'درخواست رد شد.', ok ? 'success' : 'info');
  }

  function seatHTML(m, g) {
    const style = m.user.clockStyle || 'digital';
    const todaySec = Store.dayMinutes(m.user.id) * 60;
    const live = m.self && session ? elapsedMs() / 1000 : (m.studying && m.since ? Math.min((Date.now() - m.since) / 1000, 3600 * 6) : 0);
    const totalSec = todaySec + live;
    const startTs = Date.now() - totalSec * 1000;
    const status = !m.present ? 'غایب' : m.studying ? 'در حال مطالعه' : m.paused ? 'در استراحت' : 'آماده';
    return `
      <div class="seat ${m.self ? 'me' : ''} ${m.studying ? 'studying' : ''} ${m.paused ? 'paused' : ''} ${m.present ? '' : 'absent'}" data-uid="${m.user.id}" data-style="${style}" data-start="${Math.round(startTs)}" data-live="${m.studying || (m.self && session && !session.pausedAt) ? 1 : 0}">
        <div class="seat-timer">${style === 'analog' ? Clock.analogSVG(62, 'mini') : `<b class="mono">${U.fmtHMS(totalSec)}</b><small>${m.studying || (m.self && session && !session.pausedAt) ? '● زنده' : 'امروز'}</small>`}</div>
        <div class="chair" aria-hidden="true"></div>
        <div class="seat-char">${Avatar.character(m.user.avatar, { studying: m.studying || (m.self && !!session && !session.pausedAt), label: m.user.name })}</div>
        <div class="nameplate"><b>${U.esc(m.user.name)}</b><small>${status}${g && g.managerId === m.user.id ? ' · 👑' : ''}</small></div>
      </div>`;
  }

  function bindSeatClocks(root, members) {
    Clock.unbindWithin(root.querySelector('.seats') || root);
    root.querySelectorAll('.seat').forEach((el) => {
      const live = el.dataset.live === '1'; const start = +el.dataset.start;
      if (el.dataset.style === 'analog') { const svg = el.querySelector('.seat-timer svg'); if (svg) Clock.bind(svg, live ? 'timer-analog' : 'analog'); }
      else { const b = el.querySelector('.seat-timer b'); if (b && live) Clock.bind(b, 'timer-digital', start); }
    });
  }

  function bindSessionClock(root) {
    const el = root.querySelector('#sessionClock'); if (!el) return;
    if (session) { Clock.bind(el, 'timer-digital', Date.now() - elapsedMs()); const small = el.previousElementSibling; if (small) small.textContent = 'زمان این جلسه'; }
    else el.textContent = U.fmtHM(Store.dayMinutes(Store.me().id) * 60);
  }

  function renderChat(root, g, me) {
    const list = root.querySelector('#chatList'); if (!list) return;
    const msgs = (g.chat || []).slice(-80);
    list.innerHTML = msgs.map((m) => m.system
      ? `<div class="msg system">${U.esc(m.text)} <small>${U.fa(new Date(m.at).toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' }))}</small></div>`
      : `<div class="msg ${m.userId === me.id ? 'me' : ''}">${Avatar.chip((Store.user(m.userId) || {}).avatar, 30, Store.userName(m.userId))}<div class="bubble"><b>${U.esc(Store.userName(m.userId))}</b><p>${U.esc(m.text)}</p><small>${U.fa(new Date(m.at).toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' }))}</small></div></div>`).join('');
    list.scrollTop = list.scrollHeight;
  }

  // ---------------------------------------------------------------- شبیه‌سازی اعضای نمونه (تا میز زنده به نظر برسد)
  const BOT_LINES = ['کسی فصل ۴ رو خونده؟ 🤔', 'یه تست سخت بود، جوابش می‌شه ۲؟', 'بریم ۲۵ دقیقه دیگه، بعد استراحت ☕', 'امروز ۲ ساعت خوندم، عالیه 🔥', 'یادتون نره فردا مرور داریم.', 'تمرکز 👀 بچه‌ها', 'فرمول صفحهٔ ۱۲ رو حفظ کنید، مهمه.', 'من استراحت می‌خوام، به مدیر می‌گم.'];
  function startBots(g, me) {
    const botMembers = g.memberIds.filter((id) => { const u = Store.user(id); return u && u.sample; });
    if (!botMembers.length) return;
    const t = setInterval(() => {
      if (!root.isConnected) return;
      const id = U.pick(botMembers); const b = bots[id] || (bots[id] = { since: Date.now() - U.randInt(5, 40) * 60000, breakUntil: 0 });
      const r = Math.random();
      if (r < 0.18) { b.breakUntil = Date.now() + U.randInt(40, 120) * 1000; Store.chat(g.id, { system: true, text: `${Store.userName(id)} به استراحت رفت ☕` }); }
      else if (r < 0.3 && b.breakUntil && b.breakUntil < Date.now()) { b.breakUntil = 0; b.since = Date.now(); Store.chat(g.id, { system: true, text: `${Store.userName(id)} برگشت سر میز 📚` }); }
      else if (r < 0.5) Store.chat(g.id, { userId: id, text: U.pick(BOT_LINES) });
      const seats = root.querySelector('.seats');
      if (seats) { const members = g.memberIds.map((x) => memberState(x, me)).filter(Boolean); seats.innerHTML = members.map((m) => seatHTML(m, g)).join(''); bindSeatClocks(root, members); renderChat(root, g, me); }
    }, 14000);
    timers.push(t);
  }

  // ---------------------------------------------------------------- 🎬 سکانس ورود به کتابخانه
  function clearCinemaTimers() { cinemaTimers.forEach(clearTimeout); cinemaTimers = []; }

  function playCinema(root, g, count) {
    const scene = root.querySelector('#deskScene');
    if (!scene || cinemaActive) return;
    cinemaActive = true;
    scene.classList.add('cinema');
    const dark = document.createElement('div'); dark.className = 'scene-dark'; scene.appendChild(dark);
    const layer = document.createElement('div');
    layer.className = 'cinema';
    layer.innerHTML = `
      <div class="bar top"></div><div class="bar bottom"></div>
      <div class="cinema-title">
        <small>📖 کتابخانهٔ Study Nest</small>
        <h2>${U.esc(g.name)}</h2>
        <p>${U.fa(count)} نفر در حال ورود به سالن مطالعه…</p>
      </div>
      <button class="btn ghost skip" type="button">رد کردن ⏭</button>`;
    document.body.appendChild(layer);
    requestAnimationFrame(() => layer.classList.add('on'));
    // اعضا یکی‌یکی (و هم‌زمان با هم) از سمت در وارد می‌شوند و سر میز می‌نشینند
    const seats = root.querySelectorAll('.seat');
    seats.forEach((el, i) => { el.style.setProperty('--d', `${900 + i * 420}ms`); el.classList.add('enter'); });
    const total = 1000 + Math.max(0, seats.length - 1) * 420 + 1500;
    let finished = false;
    const finish = () => {
      if (finished) return; finished = true;
      clearCinemaTimers();
      layer.classList.remove('on');
      setTimeout(() => layer.remove(), 500);
      const sc = root.querySelector('#deskScene');
      if (sc) { sc.classList.remove('cinema'); const d = sc.querySelector('.scene-dark'); if (d) { d.style.transition = 'opacity .5s'; d.style.opacity = '0'; setTimeout(() => d.remove(), 500); } }
      cinemaActive = false;
      const start = root.querySelector('#btnStart'); if (start) { start.classList.add('pulse'); setTimeout(() => start.classList.remove('pulse'), 3800); }
      U.toast(`🎬 همه نشستیم؛ ${U.esc(g.name)} آمادهٔ مطالعه است.`, 'ai', 3200);
      if (pendingRefresh) { pendingRefresh = false; App.refresh(); }
    };
    cinemaTimers.push(setTimeout(() => layer.querySelector('.cinema-title').classList.add('out'), total - 900));
    cinemaTimers.push(setTimeout(finish, total));
    layer.querySelector('.skip').onclick = finish;
  }

  /** ورود سبک برای میز فردی: چراغ‌ها روشن می‌شوند و کاربر سر میز می‌نشیند */
  function playEnterLite(root) {
    const scene = root.querySelector('#deskScene'); if (!scene) return;
    scene.classList.add('cinema');
    const dark = document.createElement('div'); dark.className = 'scene-dark'; dark.style.animationDuration = '1.6s'; dark.style.animationDelay = '.1s'; scene.appendChild(dark);
    const seat = scene.querySelector('.seat'); if (seat) { seat.style.setProperty('--d', '500ms'); seat.classList.add('enter'); }
    later(() => { const sc = root.querySelector('#deskScene'); if (sc) sc.classList.remove('cinema'); }, 2600);
  }

  /** توقف تایمرهای صفحه (هنگام ترک میز) */
  function stop() { clearIntervalAll(); clearCinemaTimers(); cinemaActive = false; document.querySelectorAll('.cinema').forEach((el) => el.remove()); }

  return { render, stop, startSession, endSession, pauseSession, resumeSession, loadSession, refreshLive, get session() { return session; }, elapsedMs, filter,
    get externalHandled() { return !!(unsubChange && root && root.isConnected && root.querySelector('#deskScene')); } };   // app.js: نگران دوباره‌کاری نباشد
})();
