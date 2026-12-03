/* ==========================================================================
   Study Nest — هستهٔ برنامه: ورود/ثبت‌نام، جملهٔ انگیزشی، مسیریابیِ مسیرمحور
   (History API؛ آدرس‌های واقعی مثل /desk/group/<id> و /chat/<id>)، ناوبری،
   هدر با ساعت دقیق و نشانگر جلسهٔ زنده، و صفحهٔ «اطلاعات دانش‌آموز»
   ========================================================================== */
'use strict';

const App = (() => {
  const GRADES = ['هفتم', 'هشتم', 'نهم', 'دهم', 'یازدهم', 'دوازدهم', 'کنکوری', 'پیش‌دانشگاهی', 'دانشجو'];
  const ROUTES = {
    '/profile': { title: 'اطلاعات دانش‌آموز', icon: 'user', render: renderProfile },
    '/planner': { title: 'برنامه‌ریز هفتگی هوشمند', icon: 'sparkles', render: (r) => Planner.render(r) },
    '/desk': { title: 'میز مطالعه', icon: 'desk', render: (r) => Desk.render(r) },
    '/chat': { title: 'گفتگو', icon: 'chat', render: (r) => Chat.render(r) },
    '/leaderboard': { title: 'نفرات برتر', icon: 'trophy', render: (r) => Leaderboard.render(r) },
    '/assistant': { title: 'دستیار هوشمند', icon: 'bot', render: (r) => Assistant.render(r) },
  };
  const ICONS = {
    user: '<path d="M20 21a8 8 0 1 0-16 0"/><circle cx="12" cy="8" r="4"/>',
    sparkles: '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3z"/><path d="M19 17l.8 2.2L22 20l-2.2.8L19 23l-.8-2.2L16 20l2.2-.8L19 17z"/>',
    desk: '<path d="M4 10h16"/><path d="M6 10v10M18 10v10"/><path d="M3 10l2-5h14l2 5"/><path d="M8 14h8"/>',
    chat: '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
    trophy: '<path d="M8 21h8M12 17v4M7 4h10v4a5 5 0 0 1-10 0V4z"/><path d="M17 5h3a2 2 0 0 1-2 4h-1M7 5H4a2 2 0 0 0 2 4h1"/>',
    bot: '<rect x="4" y="8" width="16" height="12" rx="3"/><path d="M12 4v4M8 14h.01M16 14h.01M9 17h6"/>',
  };
  const svgIcon = (name) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[name] || ''}</svg>`;

  let current = '/profile';
  const $ = (s) => document.querySelector(s);
  /** اجرای امن: خطای یک مرحله (مثلاً فایل JS که روی سرور نیست) نباید بقیهٔ صفحه را بیفتاند */
  const safe = (fn) => { try { return fn(); } catch (e) { console.error(e); return undefined; } };
  /** فایل‌های JS که بارگذاری نشده‌اند (مثلاً موقع آپلود دستی جا افتاده‌اند) — صفحه‌های مربوطه به‌جای صفحهٔ سیاه، پیام دقیق می‌دهند */
  function missingModules() {
    const miss = [];
    if (typeof Avatar === 'undefined') miss.push('assets/js/avatar.js');
    if (typeof Planner === 'undefined') miss.push('assets/js/planner.js');
    if (typeof Desk === 'undefined') miss.push('assets/js/desk.js');
    if (typeof Chat === 'undefined') miss.push('assets/js/chat.js');
    if (typeof Leaderboard === 'undefined') miss.push('assets/js/leaderboard.js');
    if (typeof Assistant === 'undefined') miss.push('assets/js/assistant.js');
    return miss;
  }
  const ROUTE_FILE = { '/planner': 'planner.js', '/desk': 'desk.js', '/chat': 'chat.js', '/leaderboard': 'leaderboard.js', '/assistant': 'assistant.js' };
  function missingBanner(miss) {
    if (!miss.length) return '';
    return `<div class="alert-warn" role="alert">⚠️ <span>این فایل‌ها روی سرور پیدا نشدند: <b class="mono">${miss.join('، ')}</b>. آن‌ها را از مخزن آپلود کن و صفحه را تازه کن؛ تا آن موقع بخش‌های وابسته کار نمی‌کنند.</span></div>`;
  }

  // ---------------------------------------------------------------- init
  function init() {
    Store.load();
    Clock.start();
    if (typeof Leaderboard !== 'undefined') Clock.onMidnight((old) => Leaderboard.onMidnight(old));
    bindHeaderClock();
    wireAuth();
    Store.onChange((src) => {
      if (src === 'external') {
        updateNavBadge();
        // در صحنهٔ میز، desk.js خودش به external گوش می‌دهد و رندر می‌کند (رندر دوباره = دو برابر کار)؛ در «گفتگو» هم chat.js خودش فهرست/رشته را به‌روز می‌کند
        if (current === '/desk' && Desk.externalHandled) return;
        if (current === '/chat' && typeof Chat !== 'undefined' && Chat.externalHandled) return;
        if (current === '/desk' || current === '/leaderboard') refresh();
        else refreshHeader();
      } else if (src === 'presence') {   // نشستن/بلند شدن/استراحت اعضا → فقط صندلی‌ها سبک به‌روز شوند
        if (!(current === '/desk' && Desk.refreshLive())) refreshHeader();
      } else refreshHeader();
    });
    // حفظ حضور (presence) وقتی جلسه‌ای فعال است ولی کاربر سر میز نیست
    setInterval(() => { const me = Store.me(); const s = Desk.session; if (me && s && s.userId === me.id) Store.setPresence(me.id, { studyingSince: Date.now() - Desk.elapsedMs(), groupId: s.groupId, onBreak: !!s.pausedAt }); }, 10000);
    // جملهٔ روز برای صفحهٔ انگیزشی پس از ورود
    $('#quoteText').textContent = quoteOfDay();
    if (Store.server && Store.server()) {   // حالت سرور: متن راهنمای «فقط مرورگر» درست نیست
      const h = document.querySelector('.auth-card .hint'); if (h) h.textContent = 'داده‌ها روی سرور (MySQL) ذخیره می‌شود و با حساب خودت از هر دستگاهی در دسترس است. برای گروه واقعی، دوستان‌تان را با کد گروه دعوت کن.';
    }
    // اگر لایهٔ سرور (api/ + MySQL) فعال باشد: با توکنِ ذخیره‌شده وارد می‌شویم یا حساب محلی را منتقل می‌کنیم
    const finish = () => { if (Store.me()) afterLogin(false); else showAuth(); window.addEventListener('popstate', route); window.addEventListener('hashchange', route); route(); };
    if (typeof Remote !== 'undefined' && Remote.enabled) Remote.afterLoad().then(finish, finish); else finish();
  }

  function quoteOfDay() {
    const d = new Date();
    const start = new Date(d.getFullYear(), 0, 0);
    const day = Math.floor((d - start) / 86400000);
    return QUOTES[(day - 1 + QUOTES.length) % QUOTES.length];
  }

  // ---------------------------------------------------------------- هدر
  function bindHeaderClock() {
    const tb = $('.topbar');
    Clock.bind(tb.querySelector('[data-clock=time]'), 'time');
    Clock.bind(tb.querySelector('[data-clock=date]'), 'date');
    Clock.bind(tb.querySelector('[data-clock=weekday]'), 'weekday');
  }

  function refreshHeader() {
    const me = Store.me(); if (!me) return;
    const pill = $('#userPill');
    pill.innerHTML = `${Avatar.chip(me.avatar, 34, me.name)}<span>${U.esc(me.name)}</span>`;
    const live = $('#liveSession');
    const s = Desk.session;
    if (s && s.userId === me.id) {
      live.classList.remove('hidden');
      live.innerHTML = `<a class="live-pill ${s.pausedAt ? 'paused' : ''}" href="${s.groupId ? `/desk/group/${s.groupId}` : '/desk/solo'}" title="بازگشت به میز"><span class="dot-live"></span><span class="mono" id="liveTime"></span></a><button class="icon-btn" id="liveStop" title="پایان جلسه">⏹</button>`;
      Clock.bind($('#liveTime'), 'timer-digital', Date.now() - Desk.elapsedMs());
      $('#liveStop').onclick = () => U.modal({ title: 'پایان جلسه؟', body: `<p>این جلسه <b>${U.fmtDur(Desk.elapsedMs() / 1000)}</b> طول کشیده. ثبت و پایان می‌دهم؟</p>`, actions: [{ label: 'ادامه' }, { label: 'پایان و ثبت', kind: 'danger', onClick: (close) => { close(); Desk.endSession(); refreshHeader(); refresh(); } }] });
    } else { live.classList.add('hidden'); live.innerHTML = ''; }
    const su = $('#sideUser');
    if (su) su.innerHTML = `${Avatar.chip(me.avatar, 38, me.name)}<div><b>${U.esc(me.name)}</b><small>${U.esc(me.grade || '')}</small></div><button class="icon-btn" id="sideLogout" title="خروج">⎋</button>`;
    const lo = $('#sideLogout'); if (lo) lo.onclick = logout;
  }

  // ---------------------------------------------------------------- ورود / ثبت‌نام
  let authMode = 'login';
  function wireAuth() {
    $('#authTabs').querySelectorAll('button').forEach((b) => b.onclick = () => {
      authMode = b.dataset.t;
      $('#authTabs').querySelectorAll('button').forEach((x) => x.classList.toggle('on', x === b));
      $('#authForm').querySelectorAll('.reg-only').forEach((x) => x.classList.toggle('hidden', authMode !== 'register'));
      $('#authSubmit').textContent = authMode === 'login' ? 'ورود ←' : 'ساخت حساب و ورود ←';
      $('#authError').classList.add('hidden');
    });
    $('#authForm').onsubmit = async (e) => {
      e.preventDefault();
      const err = $('#authError'); err.classList.add('hidden');
      const btn = $('#authSubmit'); btn.disabled = true; btn.textContent = '…';
      const username = $('#authUser').value.trim(), pass = $('#authPass').value;
      const res = authMode === 'login' ? await Store.login(username, pass) : await Store.register({ username, pass, name: $('#authName').value, grade: $('#authGrade').value });
      btn.disabled = false; btn.textContent = authMode === 'login' ? 'ورود ←' : 'ساخت حساب و ورود ←';
      if (!res.ok) { err.textContent = res.error; err.classList.remove('hidden'); return; }
      $('#authPass').value = '';
      afterLogin(true);
    };
    $('#quoteGo').onclick = () => { $('#quoteScreen').classList.add('hidden'); showApp(); };
  }

  function showAuth() {
    $('#app').classList.add('hidden');
    $('#quoteScreen').classList.add('hidden');
    $('#authScreen').classList.remove('hidden');
    document.title = 'Study Nest — ورود';
    setTimeout(() => $('#authUser').focus(), 100);
  }

  function afterLogin(withQuote) {
    Leaderboard.checkRollover();
    $('#authScreen').classList.add('hidden');
    if (withQuote) {
      $('#quoteText').textContent = quoteOfDay();
      $('#quoteScreen').classList.remove('hidden');
      document.title = 'Study Nest — جملهٔ امروز';
      clearTimeout(afterLogin._t);
      afterLogin._t = setTimeout(() => { $('#quoteScreen').classList.add('hidden'); showApp(); }, 9000);
    } else showApp();
  }

  function showApp() {
    $('#quoteScreen').classList.add('hidden');
    $('#authScreen').classList.add('hidden');
    $('#app').classList.remove('hidden');
    refreshHeader();
    route();
  }

  function logout() {
    U.modal({
      title: 'خروج از حساب', body: '<p>اگر جلسهٔ مطالعهٔ فعالی داشته باشی، ثبت و پایان می‌یابد. مطمئنی؟</p>',
      actions: [{ label: 'ماندن' }, { label: 'خروج', kind: 'danger', onClick: (close) => {
        close();
        const s = Desk.session; if (s) Desk.endSession();
        Store.logout();
        setURL('/', true);
        showAuth();
      } }],
    });
  }

  // ---------------------------------------------------------------- مسیریابی (History API؛ مسیرهای واقعی مثل /desk/group/<id>)
  const SPA_PATH = /^\/(?:profile|planner|desk|chat|leaderboard|assistant)(?:\/[A-Za-z0-9_-]+)*\/?$/;   // فقط مسیرهای برنامه؛ api/ و assets/ و فایل‌های واقعی نه
  /** مسیر فعلی از آدرس مرورگر؛ شکل قدیمی (#/… یا index.html#/…) هم قبول می‌شود */
  function readPath() {
    const h = location.hash || '';
    if (h.startsWith('#/')) return { path: h.slice(1).split('?')[0], legacy: true };
    let p = location.pathname || '/';
    if (p === '/index.html') p = '/';
    if (p.length > 1 && p.endsWith('/')) p = p.slice(0, -1);
    return { path: p || '/', legacy: false };
  }
  /** مسیر نرمال‌شدهٔ فعلی (همیشه با / شروع می‌شود؛ ریشه = /profile) */
  function path() { const p = readPath().path; return (p === '/' || p === '/index.html') ? '/profile' : p; }
  function setURL(p, replace) { try { history[replace ? 'replaceState' : 'pushState'](null, '', p); return true; } catch (e) { return false; } }   // file:// یا هاست بدون اجازه → فقط URL عوض نمی‌شود
  /** رفتن به یک مسیر داخلی بدون بارگذاری کامل صفحه */
  function go(to, opts = {}) {
    const p = String(to || '/').startsWith('/') ? String(to) : '/' + to;
    setURL(p, !!(opts.replace || p === path()));
    route();
  }
  function route() {
    const me = Store.me();
    if (!me) { showAuth(); return; }
    if ($('#app').classList.contains('hidden') && $('#quoteScreen').classList.contains('hidden')) { $('#app').classList.remove('hidden'); refreshHeader(); }   // نمایش برنامه بدون فراخوانی تودرتوی route
    const { path: rawPath, legacy } = readPath();
    let p = (legacy || rawPath === '/' || rawPath === '/index.html') ? path() : rawPath;   // #/desk/group/x → /desk/group/x ؛ / → /profile
    let base = '/' + (p.split('/')[1] || 'profile');
    if (!ROUTES[base]) { base = '/profile'; p = '/profile'; }
    if (legacy || p !== rawPath) setURL(p, true);   // آدرس مرورگر تمیز می‌شود؛ صفحه دوباره بارگذاری نمی‌شود
    const r = ROUTES[base];
    current = base;
    const view = $('#view');
    safe(() => Clock.unbindWithin(view));
    safe(() => Desk.stop()); safe(() => Leaderboard.stop()); safe(() => Chat.stop());   // تایمرهای صفحهٔ قبلی
    document.title = `${r.title} · Study Nest`;
    $('#pageTitle').textContent = r.title;
    safe(() => renderNav(base));
    closeSidebar();
    const miss = missingModules();
    const need = ROUTE_FILE[base];
    if (need && miss.some((f) => f.endsWith('/' + need))) {
      view.innerHTML = `<div class="glass card empty center"><div class="choice-icon solo">⚠️</div><h2>این بخش هنوز روی سرور کامل نیست</h2><p>فایل <b class="mono">assets/js/${need}</b> بارگذاری نشد؛ آن را از مخزن آپلود کن و صفحه را تازه کن.</p></div>`;
    } else {
      try { r.render(view); } catch (err) { console.error(err); view.innerHTML = `<div class="glass card empty center"><h2>خطایی رخ داد</h2><p>${U.esc(err.message)}</p></div>`; }
    }
    const banner = missingBanner(miss); if (banner) view.insertAdjacentHTML('afterbegin', banner);
    refreshHeader();
    window.scrollTo({ top: 0 });
  }

  /** نشان «پیام نخوانده» کنار «گفتگو» در ناوبری */
  function unreadBadge() {
    const me = Store.me(); const n = (me && typeof Chat !== 'undefined') ? safe(() => Chat.totalUnread(me.id)) || 0 : 0;
    return `<span class="nav-badge ${n ? '' : 'hidden'}" data-badge="chat" title="پیام نخوانده">${n ? U.fa(n) : ''}</span>`;
  }
  function updateNavBadge() {
    const me = Store.me(); const n = (me && typeof Chat !== 'undefined') ? safe(() => Chat.totalUnread(me.id)) || 0 : 0;
    document.querySelectorAll('[data-badge="chat"]').forEach((el) => { el.textContent = n ? U.fa(n) : ''; el.classList.toggle('hidden', !n); });
  }
  function renderNav(active) {
    const nav = $('#nav');
    nav.innerHTML = Object.entries(ROUTES).map(([path, r]) => `<a href="${path}" class="nav-item ${path === active ? 'active' : ''}" data-path="${path}"${path === active ? ' aria-current="page"' : ''}>${svgIcon(r.icon)}<span>${r.title}</span>${path === '/chat' ? unreadBadge() : ''}</a>`).join('');
    const bottom = $('#bottomNav');
    if (bottom) bottom.innerHTML = Object.entries(ROUTES).map(([path, r]) => `<a href="${path}" class="bnav-item ${path === active ? 'active' : ''}">${svgIcon(r.icon)}<span>${r.title.split(' ')[0]}</span>${path === '/chat' ? unreadBadge() : ''}</a>`).join('');
  }

  function closeSidebar() { $('.sidebar')?.classList.remove('open'); $('#sidebarBackdrop')?.classList.remove('show'); }
  function refresh() { route(); }

  // ---------------------------------------------------------------- اطلاعات دانش‌آموز
  function renderProfile(root) {
    const me = Store.me();
    const av = me.avatar || Store.defaultAvatar(me.username);
    const swatches = (arr, key) => `<div class="swatches">${arr.map((c, i) => `<button type="button" class="swatch ${av[key] === i ? 'on' : ''}" data-key="${key}" data-i="${i}" style="background:${c}" title="${U.fa(i + 1)}"></button>`).join('')}</div>`;
    const choices = (names, key) => `<div class="chips">${names.map((n, i) => `<button type="button" class="chip ${av[key] === i ? 'on' : ''}" data-key="${key}" data-i="${i}">${n}</button>`).join('')}</div>`;
    root.innerHTML = `
      <section class="page page-enter">
        <header class="page-head">
          <div><span class="eyebrow">👤 پروندهٔ من</span><h1>اطلاعات دانش‌آموز</h1>
          <p class="lead">فقط مشخصات خودت این‌جاست. کاریکاتور و میزت را هم هم‌جا شخصی‌سازی کن؛ همین شکل را بقیه در میز گروهی می‌بینند.</p></div>
        </header>
        <div class="profile-grid">
          <div class="glass card avatar-card">
            <div class="avatar-scene" id="avatarScene">${Avatar.scene(av)}</div>
            <div class="field"><span>رنگ پوست</span>${swatches(Avatar.SKINS, 'skin')}</div>
            <div class="field"><span>مدل مو</span>${choices(Avatar.HAIR_NAMES, 'hair')}</div>
            <div class="field"><span>رنگ مو</span>${swatches(Avatar.HAIR_COLORS, 'hairColor')}</div>
            <div class="field"><span>رنگ لباس</span>${swatches(Avatar.SHIRTS, 'shirt')}</div>
            <div class="field"><span>رنگ دیوار</span>${swatches(Avatar.WALLS, 'wall')}</div>
            <div class="field"><span>رنگ میز</span>${swatches(Avatar.DESKS, 'desk')}</div>
            <div class="row-gap wrap">
              <button type="button" class="chip ${av.glasses ? 'on' : ''}" data-key="glasses" data-i="1">👓 عینک</button>
              <button type="button" class="chip ${av.phones ? 'on' : ''}" data-key="phones" data-i="1">🎧 هدفون</button>
              <button type="button" class="chip ${av.plant ? 'on' : ''}" data-key="plant" data-i="1">🪴 گلدان</button>
              <button type="button" class="chip ${av.lamp ? 'on' : ''}" data-key="lamp" data-i="1">💡 چراغ</button>
            </div>
          </div>
          <div class="glass card profile-form">
            <div class="grid-2">
              <label class="field"><span>نام نمایشی</span><input class="input" id="pName" value="${U.esc(me.name)}" maxlength="30"></label>
              <label class="field"><span>نام کاربری</span><input class="input" value="${U.esc(me.username)}" disabled></label>
              <label class="field"><span>پایهٔ تحصیلی</span><select class="input" id="pGrade">${GRADES.map((g) => `<option ${me.grade === g ? 'selected' : ''}>${g}</option>`).join('')}</select></label>
              <label class="field"><span>مدرسه / دانشگاه</span><input class="input" id="pSchool" value="${U.esc(me.school || '')}" maxlength="50" placeholder="مثلاً: دفتر شماره ۲"></label>
              <label class="field"><span>شهر</span><input class="input" id="pCity" value="${U.esc(me.city || '')}" maxlength="30"></label>
              <label class="field"><span>ایمیل</span><input class="input" id="pEmail" type="email" value="${U.esc(me.email || '')}" placeholder="you@example.com" dir="ltr"></label>
              <label class="field"><span>شمارهٔ تماس</span><input class="input" id="pPhone" value="${U.esc(me.phone || '')}" placeholder="09xx…" dir="ltr" inputmode="tel"></label>
              <label class="field"><span>تاریخ عضویت</span><input class="input" value="${U.esc(U.fmtJalali(new Date(me.createdAt)))}" disabled></label>
            </div>
            <div class="grid-2">
              <div class="field"><span>سبک ساعت من بالای میز</span>
                <div class="seg" id="pClock"><button type="button" class="${me.clockStyle !== 'analog' ? 'on' : ''}" data-v="digital">🔢 دیجیتال</button><button type="button" class="${me.clockStyle === 'analog' ? 'on' : ''}" data-v="analog">⏱ عقربه‌ای</button></div></div>
              <label class="field"><span>هدف مطالعهٔ روزانه</span><select class="input" id="pGoal">${[60, 90, 120, 180, 240, 300, 360, 480].map((m) => `<option value="${m}" ${(me.dailyGoalMin || 180) === m ? 'selected' : ''}>${U.fmtHMMin(m)}</option>`).join('')}</select></label>
            </div>
            <div class="row-between" style="margin-top:14px;flex-wrap:wrap;gap:10px">
              <div class="row-gap"><button class="btn ghost danger" id="btnLogout">خروج از حساب</button>${!Store.raw.sampleCleared ? '<button class="btn ghost" id="btnClearSamples">🧹 حذف داده‌های نمونه</button>' : ''}</div>
              <button class="btn primary" id="btnSave">💾 ذخیرهٔ اطلاعات</button>
            </div>
            <p class="hint">${Store.server() ? 'اطلاعات روی سرور ذخیره می‌شود؛ رمز عبور فقط به‌صورت هش‌شده نگهداری می‌شود.' : 'اطلاعات فقط در مرورگر خودت ذخیره می‌شود؛ رمز عبور به‌صورت هش‌شده نگهداری می‌شود.'}</p>
          </div>
        </div>
      </section>`;

    let draft = Object.assign({}, av);
    const redraw = () => { root.querySelector('#avatarScene').innerHTML = Avatar.scene(draft); };
    root.querySelectorAll('.swatch, .chip[data-key]').forEach((b) => b.onclick = () => {
      const key = b.dataset.key;
      if (['glasses', 'phones', 'plant', 'lamp'].includes(key)) { draft[key] = draft[key] ? 0 : 1; b.classList.toggle('on', !!draft[key]); }
      else { draft[key] = parseInt(b.dataset.i, 10); b.parentElement.querySelectorAll('.on').forEach((x) => x.classList.remove('on')); b.classList.add('on'); }
      redraw();
    });
    let clockStyle = me.clockStyle || 'digital';
    root.querySelectorAll('#pClock button').forEach((b) => b.onclick = () => { clockStyle = b.dataset.v; root.querySelectorAll('#pClock button').forEach((x) => x.classList.toggle('on', x === b)); });
    root.querySelector('#btnSave').onclick = () => {
      const name = root.querySelector('#pName').value.trim();
      if (name.length < 2) { U.toast('نام نمایشی را وارد کن.', 'warn'); return; }
      Store.updateUser(me.id, { name, grade: root.querySelector('#pGrade').value, school: root.querySelector('#pSchool').value.trim(), city: root.querySelector('#pCity').value.trim(), email: root.querySelector('#pEmail').value.trim(), phone: root.querySelector('#pPhone').value.trim(), avatar: draft, clockStyle, dailyGoalMin: parseInt(root.querySelector('#pGoal').value, 10) || 180 });
      U.toast('اطلاعات ذخیره شد ✅', 'success'); refreshHeader();
    };
    root.querySelector('#btnLogout').onclick = logout;
    const cs = root.querySelector('#btnClearSamples');
    if (cs) cs.onclick = () => U.modal({ title: 'حذف داده‌های نمونه', body: '<p>گروه‌ها و دانش‌آموزان نمونه (برچسب «نمونه») و آمارشان حذف می‌شوند. حساب و گروه‌های خودت می‌مانند.</p>', actions: [{ label: 'انصراف' }, { label: 'حذف کن', kind: 'danger', onClick: (close) => { close(); Store.clearSamples(); U.toast('داده‌های نمونه حذف شد.'); refresh(); } }] });
  }

  // ---------------------------------------------------------------- سایدبار موبایل + لینک‌های داخلی
  document.addEventListener('click', (e) => {
    if (e.target.closest('#menuBtn')) { $('.sidebar').classList.add('open'); $('#sidebarBackdrop').classList.add('show'); }
    if (e.target.closest('#sidebarBackdrop')) closeSidebar();
    // لینک‌های مسیرمحورِ برنامه (href="/desk/group/<id>" و …) بدون بارگذاری کامل صفحه: pushState + route
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const a = e.target instanceof Element ? e.target.closest('a[href]') : null;
    if (!a || a.target || a.hasAttribute('download')) return;
    const href = (a.getAttribute('href') || '').split('?')[0];
    if (!SPA_PATH.test(href)) return;
    e.preventDefault();
    go(href);
  });

  return { init, route, refresh, refreshHeader, go, path, updateNavBadge, current: () => current };
})();

document.addEventListener('DOMContentLoaded', () => (typeof Remote !== 'undefined' ? Remote.ready() : Promise.resolve(false)).then(() => App.init()));
