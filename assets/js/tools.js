/* ==========================================================================
   DarsBox — ابزارها: ماشین‌حساب امن، برنامه‌ریز هفتگی، محاسبه‌گر زمان، هدف روزانه، دستیار هوشمند
   ========================================================================== */
'use strict';
(function (SN) {
  const $ = (s, r) => (r || document).querySelector(s);
  function $$(s, r) { return Array.from((r || document).querySelectorAll(s)); }
  const fa = SN.fa, esc = SN.esc;
  // تب‌های ابزار (تایمر/کرنومتر/…) با کامپوننت مشترک tabs.js کار می‌کنند (پنل‌ها inline؛ آدرس ?w= همگام می‌شود).
  // با SN.page: بعد از هر ناوبری بدون رفرش به ابزارها، همهٔ ابزارهای صفحهٔ تازه دوباره متصل می‌شوند.
  const timers = [];
  (SN.page || ((fn) => fn()))(function () {
  const page = $('.tools-page');
  if (!page) return;
  return () => { timers.splice(0).forEach((t) => { clearTimeout(t); clearInterval(t); }); };

  /* ------------------------------------------------ ماشین‌حساب (تجزیه‌گر بازگشتی؛ بدون eval) */
  const calc = $('#calculator');
  if (calc) {
    const expr = $('#calcExpr'), out = $('#calcOut');
    const en = (s) => String(s).replace(/[۰-۹]/g, (d) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d))).replace(/[٠-٩]/g, (d) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d))).replace(/×/g, '*').replace(/÷/g, '/').replace(/−/g, '-').replace(/٫/g, '.');
    function evaluate(src) {
      const s = en(src).replace(/\s+/g, '');
      if (!s || !/^[0-9+\-*/().%]+$/.test(s)) throw new Error('bad');
      let i = 0;
      const peek = () => s[i], num = () => { const m = /^\d+(\.\d+)?/.exec(s.slice(i)); if (!m) throw new Error('num'); i += m[0].length; return parseFloat(m[0]); };
      function primary() { if (peek() === '(') { i++; const v = expr_(); if (peek() !== ')') throw new Error('paren'); i++; return v; } if (peek() === '-') { i++; return -primary(); } if (peek() === '+') { i++; return primary(); } return num(); }
      function factor() { let v = primary(); if (peek() === '%') { i++; v /= 100; } return v; }
      function term() { let v = factor(); while (peek() === '*' || peek() === '/') { const op = s[i++]; const r = factor(); if (op === '/') { if (!r) throw new Error('div0'); v /= r; } else v *= r; } return v; }
      function expr_() { let v = term(); while (peek() === '+' || peek() === '-') { const op = s[i++]; const r = term(); v = op === '+' ? v + r : v - r; } return v; }
      const v = expr_(); if (i !== s.length || !isFinite(v)) throw new Error('trailing'); return v;
    }
    function update() { try { const v = evaluate(expr.value); out.textContent = fa(String(Math.round(v * 10000) / 10000)); } catch (e) { out.textContent = '…'; } }
    expr.addEventListener('input', update);
    expr.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); try { out.textContent = fa(String(Math.round(evaluate(expr.value) * 10000) / 10000)); } catch (err) { SN.toast('عبارت معتبر نیست.', 'error'); } } });
    $$('.calc-keys button').forEach((b) => b.addEventListener('click', () => {
      const k = b.getAttribute('data-k');
      if (k === 'C') expr.value = '';
      else if (k === '⌫') expr.value = expr.value.slice(0, -1);
      else if (k === '=') { try { out.textContent = fa(String(Math.round(evaluate(expr.value) * 10000) / 10000)); } catch (err) { SN.toast('عبارت معتبر نیست.', 'error'); } return; }
      else expr.value += k;
      update(); expr.focus();
    }));
  }

  /* ------------------------------------------------ برنامه‌ریز هفتگی */
  const pl = $('#planner');
  if (pl) {
    const weekStart = new Date(page.getAttribute('data-week-start') + 'T00:00:00Z');
    const dayNames = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];
    let tasks = [], step = 1, plan = [];
    const go = (n) => { step = n; $$('.steps li', pl).forEach((li) => { const s = +li.getAttribute('data-step'); li.classList.toggle('is-active', s === n); li.classList.toggle('is-done', s < n); }); $$('.planner-step', pl).forEach((p) => { p.hidden = +p.getAttribute('data-step-panel') !== n; }); $('#plannerStep').textContent = 'مرحلهٔ ' + fa(n) + ' از ۴'; };
    const addTask = () => {
      const title = $('#plTitle').value.trim(), hours = parseFloat($('#plHours').value), due = $('#plDue').value;
      if (!title || !(hours > 0)) { SN.toast('عنوان و ساعت را بنویس.', 'error'); return; }
      tasks.push({ title, minutes: Math.round(hours * 60), due: due || null });
      $('#plTitle').value = ''; $('#plHours').value = ''; $('#plDue').value = ''; renderTasks();
    };
    const renderTasks = () => { $('#plTasks').innerHTML = tasks.map((t, i) => '<li class="' + (t.due && t.due < new Date().toISOString().slice(0, 10) ? 'is-late' : '') + '"><span>' + esc(t.title) + '</span><span class="muted small">' + fa(Math.round(t.minutes / 6) / 10) + ' ساعت' + (t.due ? ' · موعد ' + esc(t.due) : '') + '</span><button class="icon-btn" type="button" data-i="' + i + '" aria-label="حذف">' + SN.icon('x') + '</button></li>').join(''); };
    $('#plAddTask').addEventListener('click', addTask);
    $('#plTitle').addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); addTask(); } });
    $('#plTasks').addEventListener('click', (e) => { const b = e.target.closest('button[data-i]'); if (b) { tasks.splice(+b.getAttribute('data-i'), 1); renderTasks(); } });
    $('#plNext1').addEventListener('click', () => { if (!tasks.length && !$('#plHasExam').checked) { SN.toast('حداقل یک کار اضافه کن یا بگو آزمون داری.', 'error'); return; } go(2); });
    $('#plNext2').addEventListener('click', () => go(3));
    $$('[data-pl-back]', pl).forEach((b) => b.addEventListener('click', () => go(Math.max(1, step - 1))));
    const iso = (d) => d.toISOString().slice(0, 10);
    const minToTime = (m) => pad(Math.floor(m / 60) % 24) + ':' + pad(m % 60);
    function pad(n) { return String(n).padStart(2, '0'); }
    function generate() {
      const free = $$('#plFree input').map((i) => Math.max(0, +i.value || 0) * 60); // دقیقه در روز
      const hasExam = $('#plHasExam').checked;
      const examMin = hasExam ? ((+$('#plExamTests').value || 0) * (+$('#plExamTestMin').value || 1) + (+$('#plExamSamples').value || 0) * (+$('#plExamSampleMin').value || 1)) : 0;
      const items = tasks.slice().sort((a, b) => (a.due || '9999').localeCompare(b.due || '9999')).map((t) => ({ title: t.title, minutes: t.minutes, kind: 'درس' }));
      if (examMin > 0) items.push({ title: 'آزمون زمان‌دار (تست + نمونه‌سؤال)', minutes: examMin, kind: 'آزمون' });
      const total = items.reduce((a, it) => a + it.minutes, 0);
      const capacity = free.reduce((a, b) => a + b, 0);
      if (total === 0) { $('#plResult').innerHTML = '<p class="empty-inline">کاری برای برنامه‌ریزی نیست.</p>'; plan = []; return; }
      const cap = capacity || 7 * 120;
      // سهم هر روز نسبت به زمان آزاد
      const share = free.map((f) => capacity ? Math.round(total * f / capacity) : Math.round(total / 7));
      const overflow = total - share.reduce((a, b) => a + b, 0);
      if (overflow > 0) { let k = 0; for (let i = 0; i < overflow; i++, k++) share[k % 7]++; }
      // تقسیم آیتم‌ها به اسلات‌های ۵۰ دقیقه (۱۰ دقیقه استراحت)
      const slots = [];
      items.forEach((it) => { let rem = it.minutes; while (rem > 0) { const len = Math.min(50, rem); slots.push({ title: it.title, kind: it.kind, minutes: len }); rem -= len; } });
      plan = []; const summary = []; let idx = 0;
      for (let d = 0; d < 7; d++) {
        const date = new Date(weekStart.getTime() + d * 86400000);
        let used = 0, cursor = 8 * 60, daySlots = [];
        while (idx < slots.length && used < share[d]) { const s = slots[idx]; daySlots.push({ day: iso(date), start: minToTime(cursor), end: minToTime(cursor + s.minutes), title: s.title, subject: s.kind, minutes: s.minutes }); used += s.minutes; cursor += s.minutes + 10; idx++; }
        plan.push({ date: iso(date), name: dayNames[d], slots: daySlots, used });
        summary.push(dayNames[d] + ': ' + fa(Math.round(used / 6) / 10) + ' ساعت');
      }
      const leftOver = slots.length - idx;
      $('#plResult').innerHTML = plan.map((p) => '<div class="plan-day"><strong>' + esc(p.name) + ' ' + esc(p.date) + '</strong>' + (p.slots.length ? p.slots.map((s) => '<div class="plan-slot"><span class="ps-time" dir="ltr">' + esc(s.start) + '–' + esc(s.end) + '</span><span>' + esc(s.title) + '</span><span class="ps-kind">' + esc(s.subject) + '</span></div>').join('') : '<span class="muted small">استراحت</span>') + '</div>').join('') +
        '<p class="plan-summary">مجموع برنامه: ' + fa(Math.round(total / 6) / 10) + ' ساعت' + (leftOver > 0 ? ' · <span class="bad">' + fa(leftOver) + ' اسلات جا نیفتاد؛ زمان آزاد روزها را بیشتر کن.</span>' : '') + '</p>';
      go(4);
    }
    $('#plGenerate').addEventListener('click', generate);
    $('#plSaveForm').addEventListener('submit', (e) => {
      if (!plan.length) { e.preventDefault(); SN.toast('اول برنامه را بساز.', 'error'); return; }
      e.preventDefault();
      const items = []; plan.forEach((p) => p.slots.forEach((s) => items.push(s)));
      SN.api.post('/calendar/plan', { items }).then((r) => { if (r.ok) { SN.toast(r.data.message || 'ذخیره شد.', 'success'); timers.push(setTimeout(() => { if (SN.nav) { SN.nav.go(SN.url('/calendar')); } else { location.href = SN.url('/calendar'); } }, 900)); } else SN.toast((r.data && r.data.error) || 'ذخیره نشد.', 'error'); }).catch(() => SN.toast('ارتباط با سرور برقرار نشد.', 'error'));
    });
  }

  /* ------------------------------------------------ محاسبه‌گر زمان مطالعه */
  const sc = $('#studycalc');
  if (sc) {
    const calc = () => {
      const n = +$('#scPages').value || 0, rate = +$('#scRate').value || 0, days = +$('#scDays').value || 1;
      const total = n * rate; const perDay = total / days;
      $('#scResult').innerHTML = 'مجموع: <b>' + fa(Math.round(total / 6) / 10) + ' ساعت</b> · هر روز (' + fa(days) + ' روز): <b>' + fa(Math.round(perDay / 6) / 10) + ' ساعت</b>' + (perDay > 600 ? ' · <span class="bad">بیش از ۱۰ ساعت در روز؛ واقع‌بینانه نیست.</span>' : '');
      const goal = +$('#scGoal').value || 0;
      if (goal > 0) { const need = Math.ceil(total / goal); $('#scResult2').innerHTML = 'با هدف روزانهٔ ' + fa(goal) + ' دقیقه: <b>' + fa(need) + ' روز</b> لازم است' + (need <= days ? ' · <span class="ok">در زمان باقی‌مانده جا می‌شود.</span>' : ' · <span class="bad">از ' + fa(days) + ' روز باقی‌مانده بیشتر است.</span>'); }
    };
    ['#scPages', '#scRate', '#scDays', '#scGoal'].forEach((id) => $(id).addEventListener('input', calc)); calc();
  }

  /* ------------------------------------------------ هدف روزانه */
  $$('.goal-presets [data-goal]').forEach((b) => b.addEventListener('click', () => { const inp = $('#goalMin'); if (inp) { inp.value = b.getAttribute('data-goal'); inp.form.requestSubmit ? inp.form.requestSubmit() : inp.form.submit(); } }));

  /* ------------------------------------------------ دستیار هوشمند */
  const ast = $('#assistant');
  if (ast) {
    const body = $('#assistantBody'), form = $('#assistantForm'), chips = $('#assistantChips');
    const chips0 = JSON.parse(ast.getAttribute('data-chips') || '[]');
    const scroll = () => { body.scrollTop = body.scrollHeight; };
    const add = (html, mine) => { const el = document.createElement('div'); el.className = 'msg ' + (mine ? 'is-mine' : ''); if (!mine) { el.innerHTML = html; } else { el.innerHTML = '<span class="msg-text"></span>'; el.querySelector('.msg-text').textContent = html; } body.appendChild(el); scroll(); };
    const setChips = (list) => { chips.innerHTML = ''; (list || []).forEach((c) => { const b = document.createElement('button'); b.type = 'button'; b.className = 'chip-btn'; b.textContent = c; b.addEventListener('click', () => ask(c)); chips.appendChild(b); }); };
    const typing = () => { const el = document.createElement('div'); el.className = 'msg is-typing'; el.innerHTML = '<span class="msg-text loading"></span>'; body.appendChild(el); scroll(); return el; };
    async function ask(text) {
      text = String(text || '').trim(); if (!text) return;
      add(text, true); form.querySelector('input').value = ''; const t = typing();
      try {
        const r = await SN.api.post('/tools/assistant/ask', { q: text });
        t.remove();
        if (!r.ok) { add(esc((r.data && r.data.error) || 'پاسخی نگرفتم.'), false); return; }
        add(r.data.html || '', false);
        setChips(r.data.chips || chips0);
        if (r.data.link) { const a = document.createElement('a'); a.className = 'link-btn'; a.href = SN.url(r.data.link); a.textContent = 'رفتن به ' + (r.data.link.indexOf('rooms') !== -1 ? 'سالن مطالعه' : 'صفحه'); body.lastChild.appendChild(document.createElement('br')); body.lastChild.appendChild(a); }
        SN.setUnread && SN.setUnread(r.data.unread || 0);
      } catch (e) { t.remove(); add('ارتباط با سرور برقرار نشد.', false); }
    }
    form.addEventListener('submit', (e) => { e.preventDefault(); ask(form.querySelector('input').value); });
    setChips(chips0);
    const learnedBtn = $('#assistantLearned'), learnedList = $('#assistantLearnedList');
    learnedBtn.addEventListener('click', async () => {
      learnedList.hidden = !learnedList.hidden;
      if (learnedList.hidden) return;
      try {
        const r = await SN.api.get('/tools/assistant/learned'); const items = (r.data && r.data.items) || [];
        learnedList.innerHTML = items.length ? '<h4>چیزهایی که از تو یاد گرفته‌ام</h4><ul>' + items.map((k) => '<li><span><b>' + esc(k.question) + '</b> = ' + esc(k.answer) + '</span><button class="link-btn danger" type="button" data-id="' + esc(k.id) + '">فراموش کن</button></li>').join('') + '</ul>' : '<p class="empty-inline">هنوز چیزی از تو یاد نگرفته‌ام. «یاد بده: پرسش = پاسخ»</p>';
      } catch (e) { learnedList.innerHTML = '<p class="empty-inline">بارگذاری نشد.</p>'; }
    });
    learnedList.addEventListener('click', async (e) => {
      const b = e.target.closest('button[data-id]'); if (!b) return;
      const r = await SN.api.post('/tools/assistant/forget/' + b.getAttribute('data-id'), {});
      if (r.ok) { SN.toast('فراموش کردم.', 'success'); learnedBtn.click(); learnedBtn.click(); }
    });
  }
  });
})(window.SN);
