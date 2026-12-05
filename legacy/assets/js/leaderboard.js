/* ==========================================================================
   Study Nest — نفرات برتر
   «هوش مصنوعی» همهٔ گروه‌ها را اسکن می‌کند، زمان دقیق مطالعهٔ امروز هر نفر را
   (شامل جلسه‌های در حال اجرا) جمع می‌زند و رتبه‌بندی می‌کند؛ ساعت ۲۴:۰۰ سه نفر برتر
   روز با تبریک معرفی می‌شوند.
   ========================================================================== */
'use strict';

const Leaderboard = (() => {
  let mode = 'today'; // today | yesterday | week
  let liveTimer = null, scanTimer = null;
  function stop() { if (liveTimer) clearInterval(liveTimer); if (scanTimer) clearInterval(scanTimer); liveTimer = scanTimer = null; }

  function liveSeconds(userId) {
    const p = Store.getPresence(userId);
    if (!p || !p.studyingSince || p.onBreak) return 0;
    return Math.min(6 * 3600, Math.max(0, (Date.now() - p.studyingSince) / 1000));
  }

  /** رتبه‌بندی یک روز (یا هفته) */
  function compute(dayKey = U.todayKey(), m = mode) {
    const raw = Store.raw;
    const rows = Object.values(raw.users).map((u) => {
      let minutes;
      if (m === 'week') { minutes = Store.weekMinutes(u.id, dayKey); }
      else minutes = Store.dayMinutes(u.id, dayKey);
      const live = (m === 'today' && dayKey === U.todayKey()) ? liveSeconds(u.id) / 60 : 0;
      const prevDay = U.addDays(dayKey, -1);
      const prev = m === 'week' ? null : Store.dayMinutes(u.id, prevDay);
      const group = Store.groupsOf(u.id)[0] || null;
      return { user: u, minutes: minutes + live, base: minutes, sessions: Store.daySessions(u.id, dayKey), prev, group, trend: prev === null ? null : (minutes > prev ? 1 : minutes < prev ? -1 : 0) };
    }).filter((r) => r.minutes > 0 || r.sessions > 0);
    rows.sort((a, b) => b.minutes - a.minutes || a.user.name.localeCompare(b.user.name, 'fa'));
    return rows;
  }

  function render(root) {
    stop();
    Clock.unbindWithin(root);
    const dayKey = mode === 'yesterday' ? U.addDays(U.todayKey(), -1) : U.todayKey();
    const rows = compute(dayKey);
    const me = Store.me();
    const top = rows[0] ? rows[0].minutes : 0;
    const last = Store.raw.celebrations && Store.raw.celebrations[U.addDays(U.todayKey(), -1)];
    const myRank = rows.findIndex((r) => r.user.id === me.id) + 1;

    root.innerHTML = `
      <section class="page page-enter">
        <header class="page-head row-between">
          <div><span class="eyebrow">🏆 رقابت سالم</span><h1>نفرات برتر</h1>
          <p class="lead">هوش مصنوعی گروه‌ها را زیر و رو می‌کند و دقیق‌ترین زمان مطالعهٔ هر نفر را (حتی ثانیه‌های جلسهٔ در حال اجرا) رتبه‌بندی می‌کند.</p></div>
          <div class="seg" id="lbMode">
            <button class="${mode === 'today' ? 'on' : ''}" data-m="today">امروز</button>
            <button class="${mode === 'yesterday' ? 'on' : ''}" data-m="yesterday">دیروز</button>
            <button class="${mode === 'week' ? 'on' : ''}" data-m="week">این هفته</button>
          </div>
        </header>
        <div class="glass card scan-overlay" id="scan"><div class="orb"></div><h3>هوش مصنوعی در حال اسکن گروه‌ها…</h3><ul class="think-list" id="scanSteps"></ul></div>
        <div id="lbContent" class="hidden">
          <div class="lb-grid">
            <div class="glass card lb-table-card">
              <div class="section-head"><h3>جدول رده‌بندی <small>${U.esc(U.fmtKey(dayKey))}</small></h3>${myRank ? `<span class="badge me">جایگاه تو: ${U.fa(myRank)}</span>` : '<span class="badge">هنوز امروز نساختی!</span>'}</div>
              ${rows.length ? `
              <div class="rank-list">
                ${rows.map((r, i) => rankRow(r, i, top, me)).join('')}
              </div>` : '<p class="hint">هنوز کسی امروز مطالعه نکرده. اولین نفر باش!</p>'}
            </div>
            <aside class="lb-side">
              <div class="glass card midnight-card">
                <div class="mc-icon">🕛</div>
                <h3>جشن پایان روز</h3>
                <p>ساعت ۲۴:۰۰ دقیق، سه نفر برتر امروز با ساعت مطالعه‌شان معرفی و تبریک گفته می‌شود.</p>
                <div class="countdown mono" data-clock="countdown">--:--:--</div>
                <small>تا نیمه‌شب</small>
                <button class="btn soft wide" id="btnPreview">🎬 پیش‌نمایش جشن امشب</button>
              </div>
              ${last ? `<div class="glass card last-card">
                <h3>🎉 نفرات برتر ${U.esc(U.fmtKey(U.addDays(U.todayKey(), -1)))}</h3>
                <ol class="podium-mini">${last.map((e, i) => `<li><span class="rank-n">${['🥇', '🥈', '🥉'][i] || U.fa(i + 1)}</span>${Avatar.chip((Store.user(e.userId) || {}).avatar, 32, Store.userName(e.userId))}<b>${U.esc(Store.userName(e.userId))}</b><span class="mono">${U.fmtHM(e.minutes * 60)}</span></li>`).join('')}</ol>
              </div>` : ''}
              <div class="glass card ai-note"><span class="eyebrow">✨ تحلیل هوش مصنوعی</span><p id="aiInsight"></p></div>
            </aside>
          </div>
        </div>
      </section>`;

    Clock.bind(root.querySelector('[data-clock=countdown]'), 'countdown');
    root.querySelectorAll('#lbMode button').forEach((b) => b.onclick = () => { mode = b.dataset.m; render(root); });
    root.querySelector('#btnPreview').onclick = () => celebrate(U.todayKey(), true);
    root.querySelector('#aiInsight').textContent = insight(rows, me);

    // انیمیشن اسکن
    const steps = ['اتصال به میزهای مطالعه…', 'خواندن جلسات ثبت‌شدهٔ هر دانش‌آموز…', 'افزودن ثانیه‌های جلسه‌های زنده…', 'گروه‌بندی و مقایسهٔ زمان‌ها…', 'ساخت جدول رده‌بندی…'];
    const ul = root.querySelector('#scanSteps');
    ul.innerHTML = steps.map((s) => `<li>○ ${s}</li>`).join('');
    const lis = ul.querySelectorAll('li'); let i = 0;
    const t = scanTimer = setInterval(() => {
      if (i < lis.length) { lis[i].textContent = `✓ ${lis[i].textContent.slice(2)}`; lis[i].classList.add('done'); i++; }
      else {
        clearInterval(t);
        root.querySelector('#scan').classList.add('fade-out');
        setTimeout(() => { root.querySelector('#scan').remove(); root.querySelector('#lbContent').classList.remove('hidden'); root.querySelectorAll('.rank-row').forEach((r, k) => setTimeout(() => r.classList.add('in'), k * 60)); }, 300);
      }
    }, 380);
    // به‌روزرسانی زمان‌های زنده هر ۱ ثانیه بدون رندر کامل
    const live = liveTimer = setInterval(() => {
      if (!root.isConnected || !root.querySelector('#lbContent')) { clearInterval(live); liveTimer = null; return; }
      const fresh = compute(dayKey);
      fresh.forEach((r, idx) => {
        const el = root.querySelector(`.rank-row[data-uid="${r.user.id}"] .rank-time`);
        if (el) el.textContent = U.fmtHMS(r.minutes * 60);
        const bar = root.querySelector(`.rank-row[data-uid="${r.user.id}"] .rank-bar i`);
        if (bar) bar.style.width = `${top ? Math.round(r.minutes / top * 100) : 0}%`;
      });
    }, 1000);
  }

  function rankRow(r, i, top, me) {
    const medal = ['🥇', '🥈', '🥉'][i];
    return `
      <div class="rank-row ${i < 3 ? 'top' : ''} ${r.user.id === me.id ? 'me' : ''}" data-uid="${r.user.id}">
        <div class="rank-n">${medal || `<span class="mono">${U.fa(i + 1)}</span>`}</div>
        ${Avatar.chip(r.user.avatar, 46, r.user.name)}
        <div class="rank-main">
          <b>${U.esc(r.user.name)} ${r.user.id === me.id ? '<span class="badge">شما</span>' : ''} ${r.user.sample ? '<span class="badge">نمونه</span>' : ''}</b>
          <small>${U.esc(r.user.grade || '')} · ${r.group ? `👥 ${U.esc(r.group.name)}` : '🧘 مطالعهٔ فردی'} · ${U.fa(r.sessions)} جلسه</small>
          <div class="rank-bar"><i style="width:${top ? Math.round(r.minutes / top * 100) : 0}%"></i></div>
        </div>
        <div class="rank-side">
          <b class="mono rank-time">${U.fmtHMS(r.minutes * 60)}</b>
          <small>${r.trend === null ? '—' : r.trend > 0 ? '▲ بیشتر از دیروز' : r.trend < 0 ? '▼ کمتر از دیروز' : '＝ مثل دیروز'}</small>
        </div>
      </div>`;
  }

  function insight(rows, me) {
    if (!rows.length) return 'هنوز داده‌ای برای تحلیل نیست. با یک جلسهٔ ۲۵ دقیقه‌ای شروع کن؛ رتبه‌ات همین‌جا ثبت می‌شود.';
    const total = rows.reduce((a, r) => a + r.minutes, 0);
    const avg = total / rows.length;
    const mine = rows.find((r) => r.user.id === me.id);
    const leaders = rows.slice(0, 3).map((r) => r.user.name.split(' ')[0]).join('، ');
    let s = `امروز ${U.fa(rows.length)} دانش‌آموز در مجموع ${U.fmtDur(total * 60)} درس خوانده‌اند (میانگین ${U.fmtHM(avg * 60)}). صدرنشین‌ها: ${leaders}. `;
    if (mine) s += mine.minutes >= avg ? `تو با ${U.fmtHM(mine.minutes * 60)} بالاتر از میانگین هستی؛ عالی ادامه بده 🔥` : `تو ${U.fmtHM(Math.max(0, avg - mine.minutes) * 60)} از میانگین عقب‌تری؛ یک جلسهٔ ۴۵ دقیقه‌ای این فاصله را کم می‌کند.`;
    else s += 'هنوز امروز جلسه‌ای ثبت نکرده‌ای؛ سر میز مطالعه شروع کن.';
    return s;
  }

  // ---------------------------------------------------------------- جشن پایان روز
  function celebrate(dayKey, preview = false) {
    const rows = compute(dayKey, 'today').slice(0, 3);
    if (!rows.length) { U.toast('برای این روز داده‌ای برای تبریک نیست.', 'warn'); return; }
    if (!preview) Store.setCelebration(dayKey, rows.map((r) => ({ userId: r.user.id, minutes: Math.round(r.minutes) })));
    confetti();
    const me = Store.me();
    const imIn = rows.some((r) => r.user.id === me.id);
    const m = U.modal({
      title: preview ? `🎬 پیش‌نمایش جشن پایان روز ${U.esc(U.fmtKey(dayKey))}` : `🎉 ساعت ۲۴:۰۰ — تبریک به نفرات برتر ${U.esc(U.fmtKey(dayKey))}`,
      wide: true, closable: true,
      body: `
        <p class="celebrate-lead">${imIn ? '<b>تو هم بین سه نفر برتری! 🎊</b> ' : ''}این‌ها سه نفری هستند که امروز بیشتر از همه پشت میز نشستند و درس خواندند. ساعت‌ها دقیق و از روی جلسه‌های ثبت‌شده است:</p>
        <div class="podium">
          ${rows.map((r, i) => `
            <div class="podium-card p${i + 1} glass-inset ${r.user.id === me.id ? 'me' : ''}">
              <div class="podium-medal">${['🥇', '🥈', '🥉'][i]}</div>
              ${Avatar.chip(r.user.avatar, 72, r.user.name)}
              <b>${U.esc(r.user.name)}</b>
              <small>${r.group ? `👥 ${U.esc(r.group.name)}` : '🧘 مطالعهٔ فردی'}</small>
              <div class="podium-time mono">${U.fmtHM(r.minutes * 60)}</div>
              <span>${U.fmtDur(r.minutes * 60)} مطالعه</span>
            </div>`).join('')}
        </div>
        <p class="celebrate-msg">${['🏆 قهرمان امروز! تمرکزت عالی بود.', '🥈 نایب‌قهرمان! فقط چند دقیقه تا صدر فاصله داشتی.', '🥉 سکوی سوم! ثباتت تحسین‌برانگیزه.'].map((t, i) => rows[i] ? `${U.esc(rows[i].user.name.split(' ')[0])} عزیز، ${t}` : '').filter(Boolean).join(' ')}</p>
        ${preview ? '<p class="hint">این فقط پیش‌نمایش است؛ نتیجهٔ نهایی ساعت ۲۴:۰۰ با اعداد همان لحظه ثبت می‌شود.</p>' : ''}`,
      actions: [{ label: '👏 آفرین!', kind: 'primary' }],
    });
    return m;
  }

  function confetti() {
    const c = document.createElement('canvas'); c.className = 'confetti'; document.body.appendChild(c);
    const ctx = c.getContext && c.getContext('2d');
    if (!ctx) { c.remove(); return; }
    const resize = () => { c.width = innerWidth; c.height = innerHeight; };
    resize(); window.addEventListener('resize', resize);
    const colors = ['#8b5cf6', '#22d3ee', '#f59e0b', '#ec4899', '#10b981', '#e6e9f2'];
    const parts = Array.from({ length: 160 }, () => ({ x: Math.random() * c.width, y: -20 - Math.random() * c.height * 0.5, vx: (Math.random() - 0.5) * 2, vy: 2 + Math.random() * 3, r: 4 + Math.random() * 6, c: U.pick(colors), a: Math.random() * Math.PI, va: (Math.random() - 0.5) * 0.2 }));
    const t0 = Date.now();
    (function frame() {
      ctx.clearRect(0, 0, c.width, c.height);
      for (const p of parts) { p.x += p.vx; p.y += p.vy; p.a += p.va; if (p.y > c.height + 20) { p.y = -20; p.x = Math.random() * c.width; } ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.a); ctx.fillStyle = p.c; ctx.fillRect(-p.r / 2, -p.r / 4, p.r, p.r / 2); ctx.restore(); }
      if (Date.now() - t0 < 4500) requestAnimationFrame(frame); else { c.remove(); window.removeEventListener('resize', resize); }
    })();
  }

  /** تشخیص گذشتن نیمه‌شب (در app.js به Clock.onMidnight وصل می‌شود) + جشن عقب‌افتاده */
  function onMidnight(oldDay) {
    celebrate(oldDay, false);
    U.toast('🕛 نیمه‌شب گذشت — نفرات برتر امروز معرفی شدند!', 'ai', 5000);
  }
  function checkRollover() {
    const raw = Store.raw;
    const today = U.todayKey();
    if (raw.lastDaySeen && raw.lastDaySeen < today) {
      const y = U.addDays(today, -1);
      if (!raw.celebrations[y] && Object.keys(Store.allDayStats(y)).length) celebrate(y, false);
    }
    if (raw.lastDaySeen !== today) { raw.lastDaySeen = today; Store.save(); }
  }

  return { render, stop, compute, celebrate, onMidnight, checkRollover };
})();
