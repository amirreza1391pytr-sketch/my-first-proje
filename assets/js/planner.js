/* ==========================================================================
   Study Nest — برنامه‌ریز هفتگی هوشمند
   پرسش‌نامهٔ دقیق (کارها → امتحان → زمان آزاد → استراتژی) و موتور برنامه‌ریزی که
   خودش تصمیم می‌گیرد کارها در یک روز یا در طول هفته بچینند.
   ========================================================================== */
'use strict';

const Planner = (() => {
  const SUBJECTS = [
    ['ریاضی', '#8b5cf6'], ['حسابان', '#7c3aed'], ['هندسه', '#a78bfa'], ['مثلثات', '#6d28d9'], ['آمار و احتمال', '#818cf8'],
    ['فیزیک', '#06b6d4'], ['شیمی', '#22d3ee'], ['زیست‌شناسی', '#10b981'], ['علوم تجربی', '#34d399'],
    ['ادبیات فارسی', '#f59e0b'], ['علوم و فنون ادبی', '#fbbf24'], ['زبان انگلیسی', '#3b82f6'], ['عربی', '#14b8a6'], ['دینی', '#84cc16'],
    ['تاریخ', '#f97316'], ['جغرافی', '#eab308'], ['فلسفه و منطق', '#ec4899'], ['جامعه‌شناسی', '#f43f5e'], ['روان‌شناسی', '#d946ef'],
    ['برنامه‌نویسی', '#0ea5e9'], ['عمومی', '#94a3b8'],
  ];
  const subjectColor = (name) => { const s = SUBJECTS.find((x) => x[0] === name); return s ? s[1] : '#94a3b8'; };

  const SLOTS = [
    { id: 'morning', label: 'صبح', range: '۶ تا ۱۲', from: 6 * 60, to: 12 * 60 },
    { id: 'noon', label: 'ظهر', range: '۱۲ تا ۱۶', from: 12 * 60, to: 16 * 60 },
    { id: 'afternoon', label: 'عصر', range: '۱۶ تا ۲۰', from: 16 * 60, to: 20 * 60 },
    { id: 'night', label: 'شب', range: '۲۰ تا ۲۴', from: 20 * 60, to: 24 * 60 },
  ];
  const KIND_LABEL = { study: 'درس', test: 'تست', sample: 'نمونه سوال', review: 'مرور', task: 'کار', break: 'استراحت' };
  const KIND_ICON = { study: '📘', test: '✅', sample: '📝', review: '🔁', task: '📌', break: '☕' };

  // ---------------------------------------------------------------- پرسش‌نامه
  let wiz = null;
  function resetWiz() {
    const today = new Date();
    wiz = {
      step: 0,
      tasks: [{ title: '', subject: 'ریاضی', hours: 2, priority: 2, due: '' }],
      exam: { has: false, subject: 'فیزیک', dayOffset: 5, tests: 60, testMin: 1.5, samples: 2, sampleMin: 60, reviews: 2 },
      avail: Array.from({ length: 7 }, (_, i) => 3),
      slots: ['afternoon', 'evening'],
      sessionLen: 45, breakLen: 10, energy: 'afternoon',
      strategy: 'auto',
      days: Array.from({ length: 7 }, (_, i) => { const d = new Date(today); d.setDate(d.getDate() + i); return d; }),
    };
  }
  resetWiz();

  const DUE_OPTIONS = [['', 'بدون موعد'], ['0', 'امروز'], ['1', 'فردا'], ['2', 'پس‌فردا'], ['3', '۳ روز دیگر'], ['4', '۴ روز دیگر'], ['5', '۵ روز دیگر'], ['6', '۶ روز دیگر'], ['7', 'هفتهٔ بعد']];
  const DAY_OFFSET_OPTIONS = Array.from({ length: 7 }, (_, i) => [String(i + 1), i === 0 ? 'فردا' : U.WEEKDAYS_FA[U.weekdayIndex(new Date(Date.now() + (i + 1) * 86400000))]]);
  const STEPS = ['کارها و درس‌ها', 'امتحان', 'زمان آزاد', 'استراتژی'];

  // ---------------------------------------------------------------- رندر
  function render(root) {
    Clock.unbindWithin(root);
    if (!wiz) resetWiz();
    root.innerHTML = `
      <section class="page page-enter">
        <header class="page-head">
          <div>
            <span class="eyebrow">✨ هوش مصنوعی برنامه‌ریز</span>
            <h1>برنامه‌ریز هفتگی هوشمند</h1>
            <p class="lead">کارهات رو بگو؛ هوش مصنوعی اول چند تا سؤال دقیق ازت می‌پرسه، بعد خودش تصمیم می‌گیره برنامه رو روی یک روز بچینه یا روی کل هفته، و آخرش یک جدول کامل بهت می‌ده.</p>
          </div>
        </header>
        <div class="glass card wizard">
          <ol class="steps" id="wizSteps">${STEPS.map((s, i) => `<li class="${i === wiz.step ? 'active' : ''} ${i < wiz.step ? 'done' : ''}"><span class="step-n">${i < wiz.step ? '✓' : U.fa(i + 1)}</span><span>${s}</span></li>`).join('')}</ol>
          <div class="wiz-body" id="wizBody"></div>
          <div class="wiz-nav">
            <button class="btn ghost" id="wizPrev" ${wiz.step === 0 ? 'disabled' : ''}>→ مرحلهٔ قبل</button>
            <div class="wiz-progress"><span style="width:${((wiz.step + 1) / STEPS.length) * 100}%"></span></div>
            <button class="btn primary" id="wizNext">${wiz.step < STEPS.length - 1 ? 'مرحلهٔ بعد ←' : 'ساخت برنامه با هوش مصنوعی ✨'}</button>
          </div>
        </div>
      </section>`;
    root.querySelector('#wizPrev').onclick = () => { if (wiz.step > 0) { readForm(root.querySelector('#wizBody'), wiz.step); wiz.step--; renderBody(root); } };
    root.querySelector('#wizNext').onclick = () => next(root);
    renderBody(root);
  }

  function renderBody(root) {
    const body = root.querySelector('#wizBody');
    // فقط اگر DOM هنوز برای همین مرحله رندر شده باشد، مقادیر فرم را بخوان (وگرنه caller قبلاً خوانده)
    const domStep = body && body.dataset.step !== undefined ? parseInt(body.dataset.step, 10) : null;
    if (domStep !== null && domStep === wiz.step) readForm(body, domStep);
    root.querySelectorAll('#wizSteps li').forEach((li, i) => { li.className = `${i === wiz.step ? 'active' : ''} ${i < wiz.step ? 'done' : ''}`; li.querySelector('.step-n').textContent = i < wiz.step ? '✓' : U.fa(i + 1); });
    root.querySelector('#wizPrev').disabled = wiz.step === 0;
    root.querySelector('#wizNext').innerHTML = wiz.step < STEPS.length - 1 ? 'مرحلهٔ بعد ←' : 'ساخت برنامه با هوش مصنوعی ✨';
    root.querySelector('.wiz-progress span').style.width = `${((wiz.step + 1) / STEPS.length) * 100}%`;
    const fn = [stepTasks, stepExam, stepAvail, stepStrategy][wiz.step];
    body.innerHTML = fn();
    body.dataset.step = String(wiz.step);
    wire(root, body);
  }

  /** مقدارهای فرم فعلی را درwiz ذخیره می‌کند */
  function readForm(body, step) {
    if (step === 0) {
      wiz.tasks = Array.from(body.querySelectorAll('.task-row:not(.task-head)')).map((row) => ({
        title: row.querySelector('.t-title').value,
        subject: row.querySelector('.t-subject').value,
        hours: parseFloat(row.querySelector('.t-hours').value) || 0.5,
        priority: parseInt(row.querySelector('.t-prio').value, 10) || 2,
        due: row.querySelector('.t-due').value,
      }));
    } else if (step === 1) {
      const has = body.querySelector('#examHas').checked;
      wiz.exam.has = has;
      if (has) {
        wiz.exam.subject = body.querySelector('#examSubject').value;
        wiz.exam.dayOffset = parseInt(body.querySelector('#examDay').value, 10) || 1;
        wiz.exam.tests = parseInt(U.en(body.querySelector('#examTests').value), 10) || 0;
        wiz.exam.testMin = parseFloat(U.en(body.querySelector('#examTestMin').value)) || 1;
        wiz.exam.samples = parseInt(U.en(body.querySelector('#examSamples').value), 10) || 0;
        wiz.exam.sampleMin = parseInt(U.en(body.querySelector('#examSampleMin').value), 10) || 60;
        wiz.exam.reviews = parseInt(U.en(body.querySelector('#examReviews').value), 10) || 0;
      }
    } else if (step === 2) {
      wiz.avail = Array.from(body.querySelectorAll('.avail-hours')).map((i) => parseFloat(i.value) || 0);
      wiz.slots = Array.from(body.querySelectorAll('.slot-chk:checked')).map((i) => i.value);
      wiz.sessionLen = parseInt(body.querySelector('#sessionLen').value, 10) || 45;
      wiz.breakLen = parseInt(body.querySelector('#breakLen').value, 10) || 10;
    } else if (step === 3) {
      const s = body.querySelector('input[name=strategy]:checked'); if (s) wiz.strategy = s.value;
      const e = body.querySelector('input[name=energy]:checked'); if (e) wiz.energy = e.value;
    }
  }

  function next(root) {
    const body = root.querySelector('#wizBody');
    readForm(body, wiz.step);
    if (wiz.step === 0) {
      wiz.tasks = wiz.tasks.filter((t) => t.title.trim());
      if (!wiz.tasks.length && !wiz.exam.has) { U.toast('حداقل یک کار اضافه کن یا در مرحلهٔ بعد بگو امتحان داری.', 'warn'); return; }
      if (!wiz.tasks.length && !body.querySelector('#examHas')) { /* ok */ }
    }
    if (wiz.step === 1 && wiz.exam.has) {
      if (!wiz.exam.tests && !wiz.exam.samples && !wiz.exam.reviews) { U.toast('تعداد تست یا نمونه سوال امتحان را مشخص کن.', 'warn'); return; }
    }
    if (wiz.step === 2) {
      if (wiz.avail.every((h) => h <= 0)) { U.toast('زمان آزاد حداقل یک روز را مشخص کن.', 'warn'); return; }
      if (!wiz.slots.length) wiz.slots = ['afternoon', 'evening'];
    }
    if (wiz.step < STEPS.length - 1) { wiz.step++; renderBody(root); return; }
    runAI(root);
  }

  // ---------------------------------------------------------------- مراحل
  function stepTasks() {
    return `
      <div class="wiz-head"><h3>۱) چه کارهایی داری؟</h3><p>هر کار (درس، تمرین، پروژه، خلاصه‌نویسی…) را با برآورد زمان اضافه کن. هرچه دقیق‌تر، برنامهٔ بهتر.</p></div>
      <div class="task-list">
        <div class="task-row task-head"><span>عنوان کار</span><span>درس</span><span>ساعت</span><span>اولویت</span><span>موعد</span><span></span></div>
        ${wiz.tasks.map((t, i) => `
          <div class="task-row">
            <input class="input t-title" placeholder="مثلاً: حل تمرین فصل ۳" value="${U.esc(t.title)}">
            <select class="input t-subject">${SUBJECTS.map(([s]) => `<option ${s === t.subject ? 'selected' : ''}>${s}</option>`).join('')}</select>
            <input class="input t-hours" type="number" min="0.5" max="20" step="0.5" value="${t.hours}">
            <select class="input t-prio"><option value="1" ${t.priority === 1 ? 'selected' : ''}>کم</option><option value="2" ${t.priority === 2 ? 'selected' : ''}>متوسط</option><option value="3" ${t.priority === 3 ? 'selected' : ''}>زیاد</option></select>
            <select class="input t-due">${DUE_OPTIONS.map(([v, l]) => `<option value="${v}" ${t.due === v ? 'selected' : ''}>${l}</option>`).join('')}</select>
            <button class="icon-btn t-del" title="حذف">🗑</button>
          </div>`).join('')}
      </div>
      <div class="row-between">
        <button class="btn soft" id="addTask">+ افزودن کار</button>
        <div class="chips">${['تمرین ریاضی', 'خلاصهٔ زیست', 'لغت زبان', 'مطالعهٔ ادبیات'].map((q) => `<button class="chip quick" data-q="${q}">${q}</button>`).join('')}</div>
      </div>`;
  }

  function stepExam() {
    const e = wiz.exam;
    return `
      <div class="wiz-head"><h3>۲) امتحان داری؟</h3><p>اگه امتحان داری، بگو چند تست و چند نمونه‌سوال باید حل کنی و هر کدوم چقدر زمان می‌بره؛ هوش مصنوعی اون‌ها رو به جلسه‌های تمرین تقسیم می‌کنه و داخل جدول می‌ذاره.</p></div>
      <label class="toggle-row glass-inset"><input type="checkbox" id="examHas" ${e.has ? 'checked' : ''}><span class="switch"></span><span><b>بله، امتحان دارم</b><small>تست و نمونه‌سوال امتحان به برنامه اضافه می‌شود</small></span></label>
      <div class="exam-fields ${e.has ? '' : 'hidden'}" id="examFields">
        <div class="grid-2">
          <label class="field"><span>درس امتحان</span><select class="input" id="examSubject">${SUBJECTS.map(([s]) => `<option ${s === e.subject ? 'selected' : ''}>${s}</option>`).join('')}</select></label>
          <label class="field"><span>روز امتحان</span><select class="input" id="examDay">${DAY_OFFSET_OPTIONS.map(([v, l]) => `<option value="${v}" ${String(e.dayOffset) === v ? 'selected' : ''}>${l} (${U.fa(v)} روز دیگر)</option>`).join('')}</select></label>
          <label class="field"><span>چند تست باید حل کنم؟</span><input class="input" id="examTests" type="number" inputmode="numeric" min="0" max="2000" value="${e.tests}"></label>
          <label class="field"><span>زمان هر تست (دقیقه)</span><input class="input" id="examTestMin" type="number" inputmode="decimal" min="0.5" max="30" step="0.5" value="${e.testMin}"></label>
          <label class="field"><span>چند نمونه‌سوال کامل؟</span><input class="input" id="examSamples" type="number" inputmode="numeric" min="0" max="50" value="${e.samples}"></label>
          <label class="field"><span>زمان هر نمونه‌سوال (دقیقه)</span><input class="input" id="examSampleMin" type="number" inputmode="numeric" min="10" max="300" step="5" value="${e.sampleMin}"></label>
          <label class="field"><span>چند جلسه مرور جمع‌بندی؟</span><input class="input" id="examReviews" type="number" inputmode="numeric" min="0" max="10" value="${e.reviews}"></label>
        </div>
        <p class="hint">مثلاً ۶۰ تست با ۱٫۵ دقیقه برای هر تست ≈ ۹۰ دقیقه که در ${U.fa(Math.max(1, Math.ceil((e.tests * e.testMin) / Math.max(1, wiz.sessionLen))))} جلسه تقسیم می‌شود.</p>
      </div>`;
  }

  function stepAvail() {
    return `
      <div class="wiz-head"><h3>۳) چقدر وقت داری؟</h3><p>برای هر روزِ هفتهٔ پیشِ رو بگو چند ساعت می‌تونی بخونی و در چه بازه‌هایی بیشتر دوست داری درس بخونی.</p></div>
      <div class="avail-grid">
        ${wiz.days.map((d, i) => `
          <label class="field avail-day ${i === 0 ? 'today' : ''}">
            <span>${i === 0 ? 'امروز' : U.WEEKDAYS_FA[U.weekdayIndex(d)]}<small>${U.fmtJalaliShort(d)}</small></span>
            <input class="input avail-hours" type="range" min="0" max="12" step="0.5" value="${wiz.avail[i]}" oninput="this.nextElementSibling.textContent=U.fa(this.value)+' ساعت'">
            <output>${U.fa(wiz.avail[i])} ساعت</output>
          </label>`).join('')}
      </div>
      <div class="grid-2">
        <div class="field"><span>بازه‌های مورد علاقه برای درس خواندن</span>
          <div class="chips">${SLOTS.map((s) => `<label class="chip chk ${wiz.slots.includes(s.id) ? 'on' : ''}"><input class="slot-chk" type="checkbox" value="${s.id}" ${wiz.slots.includes(s.id) ? 'checked' : ''}>${s.label} <small>(${s.range})</small></label>`).join('')}</div>
        </div>
        <div class="grid-2" style="align-items:end">
          <label class="field"><span>طول هر جلسهٔ مطالعه</span><select class="input" id="sessionLen">${[25, 45, 60, 90, 105, 120, 150, 180].map((v) => `<option value="${v}" ${wiz.sessionLen === v ? 'selected' : ''}>${v >= 60 ? `${U.fa(Math.floor(v / 60))} ساعت${v % 60 ? ` و ${U.fa(v % 60)} دقیقه` : ''}` : `${U.fa(v)} دقیقه`}</option>`).join('')}</select></label>
          <label class="field"><span>استراحت بین جلسه‌ها</span><select class="input" id="breakLen">${[5, 10, 15].map((v) => `<option value="${v}" ${wiz.breakLen === v ? 'selected' : ''}>${U.fa(v)} دقیقه</option>`).join('')}</select></label>
        </div>
      </div>`;
  }

  function stepStrategy() {
    const opts = [
      ['auto', 'هوش مصنوعی خودش تصمیم بگیرد', 'بر اساس حجم کار، زمان آزاد و موعد امتحان، بین «یک روز» و «کل هفته» انتخاب می‌کند.'],
      ['spread', 'پخش یکنواخت در هفته', 'هر روز تقریباً به یک اندازه درس بخوان؛ برای یادگیری ماندگار بهترین حالت است.'],
      ['front', 'فشرده در روزهای اول', 'بیشتر کارها را زودتر تمام کن و آخر هفته برای مرور آزاد باشد.'],
      ['oneday', 'همه برای یک روز', 'همهٔ کارها را برای امروز (یا نزدیک‌ترین روز ممکن) بچین.'],
    ];
    return `
      <div class="wiz-head"><h3>۴) استراتژی برنامه</h3><p>هوش مصنوعی به‌صورت پیش‌فرض خودش تصمیم می‌گیرد؛ اگر ترجیح خاصی داری این‌جا بگو.</p></div>
      <div class="radio-cards">
        ${opts.map(([v, t, d]) => `<label class="radio-card glass-inset ${wiz.strategy === v ? 'on' : ''}"><input type="radio" name="strategy" value="${v}" ${wiz.strategy === v ? 'checked' : ''}><b>${t}</b><small>${d}</small></label>`).join('')}
      </div>
      <div class="field" style="margin-top:14px"><span>کی بیشترین انرژی رو داری؟ (کارهای سخت همون موقع چیده می‌شن)</span>
        <div class="chips">${SLOTS.map((s) => `<label class="chip chk ${wiz.energy === s.id ? 'on' : ''}"><input type="radio" name="energy" value="${s.id}" ${wiz.energy === s.id ? 'checked' : ''}>${s.label} (${s.range})</label>`).join('')}</div>
      </div>`;
  }

  function wire(root, body) {
    if (wiz.step === 0) {
      const list = body.querySelector('.task-list');
      list.addEventListener('click', (e) => {
        const del = e.target.closest('.t-del');
        if (del) { const rows = list.querySelectorAll('.task-row:not(.task-head)'); if (rows.length > 1) { readForm(body); wiz.tasks.splice(Array.from(rows).indexOf(del.closest('.task-row')), 1); renderBody(root); } else { U.toast('حداقل یک ردیف باید بماند.'); } }
      });
      body.querySelector('#addTask').onclick = () => { readForm(body); wiz.tasks.push({ title: '', subject: wiz.tasks[wiz.tasks.length - 1]?.subject || 'ریاضی', hours: 1, priority: 2, due: '' }); renderBody(root); };
      body.querySelectorAll('.quick').forEach((b) => b.onclick = () => { readForm(body); const last = wiz.tasks[wiz.tasks.length - 1]; if (last && !last.title.trim()) last.title = b.dataset.q; else wiz.tasks.push({ title: b.dataset.q, subject: 'ریاضی', hours: 1, priority: 2, due: '' }); renderBody(root); });
    }
    if (wiz.step === 1) {
      const has = body.querySelector('#examHas');
      has.onchange = () => { wiz.exam.has = has.checked; body.querySelector('#examFields').classList.toggle('hidden', !has.checked); };
      body.querySelectorAll('.radio-card, .chip.chk').forEach((el) => el.onclick = () => { setTimeout(() => { el.parentElement.querySelectorAll('.on').forEach((x) => x.classList.remove('on')); el.classList.add('on'); }, 0); });
    }
    if (wiz.step >= 2) {
      body.querySelectorAll('.chip.chk').forEach((el) => el.onclick = (ev) => {
        if (ev.target.tagName === 'INPUT') { if (el.querySelector('input[type=radio]')) { el.parentElement.querySelectorAll('.on').forEach((x) => x.classList.remove('on')); } el.classList.toggle('on', el.querySelector('input').checked); }
        else { const inp = el.querySelector('input'); inp.checked = !inp.checked; if (inp.type === 'radio') { el.parentElement.querySelectorAll('.on').forEach((x) => x.classList.remove('on')); } el.classList.toggle('on', inp.checked); }
      });
    }
    if (wiz.step === 3) {
      body.querySelectorAll('.radio-card').forEach((el) => el.onclick = () => { el.parentElement.querySelectorAll('.on').forEach((x) => x.classList.remove('on')); el.classList.add('on'); el.querySelector('input').checked = true; });
    }
  }

  // ---------------------------------------------------------------- موتور برنامه‌ریزی
  function buildChunks() {
    const chunks = [];
    const max = wiz.sessionLen;
    const split = (total) => {
      if (total <= max) return [total];
      const n = Math.ceil(total / max);
      const base = Math.floor(total / n); let rem = total - base * n;
      const arr = Array.from({ length: n }, () => { const m = base + (rem > 0 ? 1 : 0); if (rem > 0) rem -= 1; return m; });
      // تضمین حداقل ۱۵ دقیقه برای هر قطعه
      for (let i = 0; i < arr.length; i++) if (arr[i] < 15 && arr.length > 1) { arr[i] = 15; }
      return arr;
    };
    wiz.tasks.forEach((t, ti) => {
      const total = Math.max(15, Math.round((parseFloat(t.hours) || 0.5) * 60));
      const parts = split(total);
      parts.forEach((m, i) => chunks.push({
        title: parts.length > 1 ? `${t.title.trim()} (${U.fa(i + 1)} از ${U.fa(parts.length)})` : t.title.trim(),
        subject: t.subject, minutes: m, kind: 'study', priority: parseInt(t.priority, 10) || 2,
        due: t.due === '' ? null : parseInt(t.due, 10), group: `t${ti}`,
      }));
    });
    const e = wiz.exam;
    if (e.has) {
      const tmin = Math.max(0.5, parseFloat(e.testMin) || 1);
      const perSession = Math.max(1, Math.floor(max / tmin));
      const tests = Math.max(0, parseInt(e.tests, 10) || 0);
      const nS = Math.ceil(tests / perSession);
      for (let i = 0; i < nS; i++) {
        const count = Math.min(perSession, tests - i * perSession);
        chunks.push({ title: `حل ${U.fa(count)} تست ${e.subject} (دور ${U.fa(i + 1)} از ${U.fa(nS)})`, subject: e.subject, minutes: Math.max(15, Math.round(count * tmin)), kind: 'test', priority: 3, due: Math.max(0, e.dayOffset - 1), group: 'exam' });
      }
      const smin = Math.max(10, parseInt(e.sampleMin, 10) || 60);
      const samples = Math.max(0, parseInt(e.samples, 10) || 0);
      for (let i = 0; i < samples; i++) {
        // نمونه‌سوال مثل جلسهٔ امتحان واقعی، پیوسته و در یک نشست حل می‌شود
        chunks.push({ title: `نمونه‌سوال ${U.fa(i + 1)} ${e.subject} (زمان‌دار، ${U.fa(smin)} دقیقه)`, subject: e.subject, minutes: smin, kind: 'sample', priority: 3, due: Math.max(0, e.dayOffset - 1), group: 'exam' });
      }
      const reviews = Math.max(0, parseInt(e.reviews, 10) || 0);
      for (let i = 0; i < reviews; i++) chunks.push({ title: `مرور جمع‌بندی ${e.subject} (جلسهٔ ${U.fa(i + 1)})`, subject: e.subject, minutes: max, kind: 'review', priority: 3, due: Math.max(0, e.dayOffset - 1), group: 'exam' });
    }
    return chunks;
  }

  function plan(w = wiz) {
    const saved = wiz; wiz = w;
    const result = planWith(w);
    wiz = saved;
    return result;
  }
  function planWith(w) {
    const chunks = buildChunks();
    const totalMin = chunks.reduce((a, c) => a + c.minutes, 0);
    const cap = wiz.avail.map((h) => Math.round(h * 60));
    const deadlines = chunks.map((c) => c.due).filter((d) => d !== null);
    const hardLimit = deadlines.length ? Math.min(...deadlines) : 6;      // آخرین روز مجاز (اندیس)
    const notes = [];
    let strategy = wiz.strategy;

    // ---- تصمیم هوش مصنوعی دربارهٔ طول برنامه
    if (strategy === 'auto') {
      if (hardLimit <= 0) strategy = 'oneday';
      else if (totalMin <= cap[0] && totalMin <= 240 && hardLimit >= 3) strategy = 'oneday';
      else if (hardLimit <= 2) strategy = 'front';
      else strategy = 'spread';
      notes.push(`تصمیم هوش مصنوعی: ${{
        oneday: 'حجم کارها برای یک روز مناسب است، پس همه را برای امروز چیدم.',
        front: 'موعد(ها) نزدیک‌اند، پس کارها را در روزهای اول فشرده کردم تا قبل از موعد تمام شوند.',
        spread: 'حجم کار زیاد است و موعدی فوری نداری، پس برنامه را در طول هفته پخش کردم تا هر روز قابل‌تحمل باشد.',
      }[strategy]}`);
    }
    const windowEnd = strategy === 'oneday' ? 6 : hardLimit; // در حالت یک‌روزه اگر جا نشد، به روزهای بعد سرریز می‌شود
    const horizonDays = strategy === 'oneday' ? 1 : windowEnd + 1;

    // ---- بودجهٔ هر روز
    const budget = cap.map(() => 0);
    if (strategy === 'oneday') budget[0] = Infinity;
    else if (strategy === 'front') for (let d = 0; d <= windowEnd; d++) budget[d] = cap[d];
    else { // spread: توزیع متناسب با ظرفیت روزها
      const days = []; for (let d = 0; d <= windowEnd; d++) if (cap[d] > 0) days.push(d);
      const capSum = days.reduce((a, d) => a + cap[d], 0) || 1;
      days.forEach((d, i) => {
        // وزن کمی بیشتر برای روزهای اول (باف قبل از موعد)
        const w = cap[d] / capSum * (1.15 - 0.3 * (i / Math.max(1, days.length - 1)));
        budget[d] = Math.min(cap[d], Math.round((totalMin + chunks.length * wiz.breakLen) * w * 1.05) + 15);
      });
      if (days.length) budget[days[days.length - 1]] = Math.max(budget[days[days.length - 1]], cap[days[days.length - 1]]);
    }

    // ---- چینش: مرتب‌سازی بر اساس موعد، اولویت و نوع
    const kindRank = { test: 0, sample: 0, review: 2, study: 1, task: 1 };
    const sorted = chunks.slice().sort((a, b) => (a.due ?? 99) - (b.due ?? 99) || b.priority - a.priority || kindRank[a.kind] - kindRank[b.kind]);
    const days = wiz.days.map((d, i) => ({ date: U.dateKey(d), index: i, items: [], capacity: cap[i], budget: budget[i] }));
    let di = 0, movedCount = 0, lateCount = 0; const leftovers = [];
    for (const c of sorted) {
      // اولین روزی که بودجه دارد و از موعدش عقب نیست
      let placed = false;
      for (let k = Math.min(di, strategy === 'oneday' ? 6 : windowEnd); k < 7; k++) {
        if (strategy !== 'oneday' && k > windowEnd && c.due !== null && k > c.due) break;
        const day = days[k];
        if (day.budget <= 0 || day.capacity <= 0) continue;
        const used = day.items.filter((x) => x.kind !== 'break').reduce((a, x) => a + x.minutes, 0);
        if (strategy !== 'oneday' && used + c.minutes > day.budget + 1 && used > 0) continue;
        if (strategy !== 'oneday' && used === 0 && c.minutes > day.capacity) continue;
        day.items.push(Object.assign({}, c, { id: U.uid('s'), done: false }));
        placed = true; if (strategy === 'spread' || strategy === 'front') di = k;
        break;
      }
      if (!placed) {
        // در پنجرهٔ برنامه جا نشد → اولین روز بعدی که زمان آزاد دارد (نه دورترین روز)
        let target = null;
        for (let k = (strategy === 'oneday' ? 1 : windowEnd + 1); k < 7; k++) if (days[k].capacity > 0) { target = days[k]; break; }
        if (!target) for (const day of days) if (day.capacity > 0 && (!target || day.capacity > target.capacity)) target = day;
        if (target) { target.items.push(Object.assign({}, c, { id: U.uid('s'), done: false, moved: true, late: c.due !== null && target.index > c.due })); movedCount++; if (c.due !== null && target.index > c.due) lateCount++; }
        else leftovers.push(c);
      }
    }

    // ---- چینش زمانی داخل هر روز
    const allowed = SLOTS.filter((s) => wiz.slots.includes(s.id));
    const ranges = (allowed.length ? allowed : SLOTS.slice(1, 3)).slice();
    // بازهٔ پرانرژی اول
    ranges.sort((a, b) => (a.id === wiz.energy ? -1 : 0) - (b.id === wiz.energy ? -1 : 0));
    const out = [];
    for (const day of days) {
      if (!day.items.length) continue;
      const hardest = day.items.slice().sort((a, b) => b.priority - a.priority || kindRank[a.kind] - kindRank[b.kind]);
      const energyFirst = ranges[0] && ranges[0].id === wiz.energy ? hardest : day.items;
      let cursor = null, r = 0, slots = [], used = 0;
      energyFirst.forEach((c, i) => {
        if (cursor === null) cursor = ranges[0].from;
        if (cursor + c.minutes > ranges[r].to) { // برو بازهٔ بعدی
          let found = false;
          for (let k = r + 1; k < ranges.length; k++) if (ranges[k].from + c.minutes <= ranges[k].to) { r = k; cursor = ranges[k].from; found = true; break; }
          if (!found) { cursor = ranges[r].to; c.overflow = true; }
        }
        const start = cursor; cursor += c.minutes; used += c.minutes;
        slots.push({ id: c.id, start: U.minToTime(start), end: U.minToTime(cursor), title: c.title, subject: c.subject, kind: c.kind, minutes: c.minutes, done: false, priority: c.priority, overflow: !!c.overflow });
        if (i < energyFirst.length - 1) {
          if (cursor + wiz.breakLen <= ranges[r].to) { slots.push({ id: U.uid('b'), start: U.minToTime(cursor), end: U.minToTime(cursor + wiz.breakLen), kind: 'break', title: 'استراحت', minutes: wiz.breakLen }); cursor += wiz.breakLen; }
        }
      });
      out.push({ date: day.date, label: U.fmtKey(day.date), rel: U.relativeDay(day.date), slots, totalMin: used, capacity: day.capacity, overflow: slots.some((x) => x.overflow), moved: day.items.some((x) => x.moved) });
    }
    const exam = wiz.exam.has ? { subject: wiz.exam.subject, day: U.addDays(U.todayKey(), Math.min(7, wiz.exam.dayOffset || 1)), tests: wiz.exam.tests, samples: wiz.exam.samples, reviews: wiz.exam.reviews } : null;
    const usedDays = out.length;
    if (exam) {
      const tc = chunks.filter((c) => c.kind === 'test').length, sc = chunks.filter((c) => c.kind === 'sample').length;
      notes.push(`آماده‌سازی امتحان ${exam.subject}: ${U.fa(wiz.exam.tests)} تست در ${U.fa(tc)} جلسه، ${U.fa(wiz.exam.samples)} نمونه‌سوال در ${U.fa(sc)} جلسه و ${U.fa(wiz.exam.reviews)} جلسه مرور؛ همه قبل از روز امتحان (${U.fmtKey(exam.day)}).`);
    }
    if (out.some((d) => d.overflow)) notes.push('⚠️ بعضی کارها از بازه‌های زمانی مورد علاقه‌ات بیرون زد؛ یا زمان آزاد روزانه را بیشتر کن یا جلسه‌ها را کوتاه‌تر.');
    if (movedCount) notes.push(`📌 ${U.fa(movedCount)} کار در روزهای اصلی برنامه جا نشد و به ${out.filter((d) => d.moved).map((d) => d.rel).join('، ')} منتقل شد${lateCount ? `؛ ${U.fa(lateCount)} تای آن‌ها از موعدش عقب می‌افتد — زمان آزاد روزها را بیشتر کن.` : '.'}`);
    if (leftovers.length) notes.push(`❌ ${U.fa(leftovers.length)} کار هیچ‌جا جا نشد چون زمان آزاد کافی نداری.`);
    if (strategy === 'oneday' && totalMin > cap[0]) notes.push(`⚠️ حجم کارها (${U.fmtHM(totalMin * 60)}) بیشتر از زمان آزاد امروز (${U.fa(wiz.avail[0])} ساعت) است؛ برنامهٔ سنگینی می‌شود. اگر خواستی، استراتژی «پخش در هفته» را انتخاب کن.`);
    if (out.length) notes.push(`هر جلسه حداکثر ${U.fa(wiz.sessionLen)} دقیقه و استراحت بین جلسه‌ها ${U.fa(wiz.breakLen)} دقیقه است؛ کارهای سخت‌تر در ابتدای بازهٔ ${SLOTS.find((s) => s.id === wiz.energy)?.label || ''} (پرانرژی‌ترین زمان تو) چیده شدند.`);
    return {
      createdAt: new Date().toISOString(), strategy, horizonDays: usedDays, horizonLabel: usedDays === 1 ? 'یک روز' : `${U.fa(usedDays)} روز`,
      days: out, exam, totalMin, sessions: chunks.length, notes,
      settings: { sessionLen: wiz.sessionLen, breakLen: wiz.breakLen, slots: wiz.slots, energy: wiz.energy },
    };
  }

  // ---------------------------------------------------------------- اجرا با انیمیشن «فکر کردن»
  function runAI(root) {
    readForm(root.querySelector('#wizBody'));
    const body = root.querySelector('#wizBody');
    const steps = ['خواندن کارها و موعدها…', 'برآورد زمان واقعی هر کار…', 'بررسی زمان آزاد هر روز…', 'تصمیم‌گیری دربارهٔ طول برنامه (یک روز یا هفته)…', 'تقسیم تست و نمونه‌سوال امتحان به جلسه‌ها…', 'چینش جلسه‌ها در بهترین بازهٔ روز…'];
    root.querySelector('.wiz-nav').classList.add('hidden');
    body.innerHTML = `<div class="ai-thinking"><div class="orb"></div><h3>هوش مصنوعی در حال فکر کردن…</h3><ul class="think-list">${steps.map((s) => `<li>○ ${s}</li>`).join('')}</ul></div>`;
    const lis = body.querySelectorAll('.think-list li');
    let i = 0;
    const t = setInterval(() => {
      if (i < lis.length) { lis[i].textContent = `✓ ${lis[i].textContent.slice(2)}`; lis[i].classList.add('done'); i++; }
      else {
        clearInterval(t);
        try {
          const p = plan();
          if (!p.days.length) { U.toast('برنامه‌ای ساخته نشد؛ زمان آزاد را بیشتر کن.', 'warn'); wiz.step = 2; root.querySelector('.wiz-nav').classList.remove('hidden'); renderBody(root); return; }
          lastPlan = p; renderResult(root, p);
        } catch (err) { console.error(err); U.toast('خطا در ساخت برنامه.', 'error'); root.querySelector('.wiz-nav').classList.remove('hidden'); renderBody(root); }
      }
    }, 420);
  }

  let lastPlan = null;

  // ---------------------------------------------------------------- نتیجه
  function renderResult(root, p) {
    const me = Store.me();
    root.querySelector('#wizBody').innerHTML = `
      <div class="plan-result">
        <div class="result-hero">
          <div class="orb small"></div>
          <div><h3>برنامه‌ات آماده شد ✨</h3><p>${U.esc(p.horizonLabel)} · ${U.fa(p.sessions)} جلسه · ${U.fmtDur(p.totalMin * 60)} مطالعهٔ خالص</p></div>
        </div>
        <div class="stat-row">
          <div class="stat glass-inset"><b>${p.horizonLabel}</b><span>طول برنامه</span></div>
          <div class="stat glass-inset"><b>${U.fa(p.days.length)}</b><span>روز مطالعه</span></div>
          <div class="stat glass-inset"><b>${U.fa(p.sessions)}</b><span>جلسه</span></div>
          <div class="stat glass-inset"><b>${U.fmtHM(p.totalMin * 60)}</b><span>ساعت کل</span></div>
          ${p.exam ? `<div class="stat glass-inset"><b>${U.fa(p.exam.tests + p.exam.samples)}</b><span>تست و نمونه‌سوال</span></div>` : ''}
        </div>
        <ul class="notes">${p.notes.map((n) => `<li>✨ ${U.esc(n)}</li>`).join('')}</ul>
        <div class="plan-table-wrap glass-inset">
          <table class="plan-table">
            <thead><tr><th>روز</th><th>زمان</th><th>کار</th><th>نوع</th><th>مدت</th><th>انجام شد</th></tr></thead>
            <tbody>
              ${p.days.map((d) => `
                <tr class="day-row"><td colspan="6"><span class="day-name">${U.esc(d.rel)}</span><span class="day-date">${U.esc(d.label)}</span><span class="day-total">${U.fmtHM(d.totalMin * 60)} مطالعه${d.capacity ? ` از ${U.fa(d.capacity / 60)} ساعت آزاد` : ''}</span><span class="day-bar"><i style="width:${d.capacity ? Math.min(100, Math.round(d.totalMin / d.capacity * 100)) : 100}%"></i></span></td></tr>
                ${d.slots.map((s) => s.kind === 'break'
                  ? `<tr class="break-row"><td></td><td class="mono">${U.fa(s.start)}</td><td colspan="3">☕ استراحت ${U.fa(s.minutes)} دقیقه</td><td></td></tr>`
                  : `<tr class="${s.overflow ? 'overflow' : ''}"><td></td><td class="mono">${U.fa(s.start)}–${U.fa(s.end)}</td><td><span class="dot" style="background:${subjectColor(s.subject)}"></span>${U.esc(s.title)}<small>${U.esc(s.subject)}</small></td><td><span class="kind kind-${s.kind}">${KIND_ICON[s.kind]} ${KIND_LABEL[s.kind]}</span></td><td class="mono">${U.fa(s.minutes)} دقیقه</td><td><span class="fake-check"></span></td></tr>`).join('')}
              `).join('')}
            </tbody>
          </table>
        </div>
        <div class="row-between" style="margin-top:16px;flex-wrap:wrap;gap:10px">
          <div class="row-gap">
            <button class="btn ghost" id="planEdit">↩ ویرایش پرسش‌ها</button>
            <button class="btn ghost" id="planPrint">🖨 چاپ برنامه</button>
          </div>
          <div class="row-gap">
            <button class="btn soft" id="planAgain">🔄 ساخت دوباره</button>
            <button class="btn primary" id="planSave">💾 ذخیرهٔ برنامه و رفتن به میز مطالعه</button>
          </div>
        </div>
        <p class="hint">با ذخیره، کارهای امروزت در «میز مطالعه» کنار میزت می‌نشیند و می‌توانی تیکشان کنی.</p>
      </div>`;
    root.querySelector('.wiz-nav').classList.remove('hidden');
    root.querySelector('#wizPrev').onclick = () => { wiz.step = 3; renderBody(root); };
    root.querySelector('#wizNext').onclick = () => runAI(root);
    root.querySelector('#wizNext').innerHTML = 'ساخت دوباره ✨';
    root.querySelector('#planEdit').onclick = () => { wiz.step = 0; renderBody(root); };
    root.querySelector('#planAgain').onclick = () => runAI(root);
    root.querySelector('#planPrint').onclick = () => window.print();
    root.querySelector('#planSave').onclick = () => {
      if (!me) return;
      Store.savePlan(me.id, p);
      U.toast('برنامه ذخیره شد ✅ کارهای امروز سر میزت هستند.', 'success');
      setTimeout(() => { location.hash = '#/desk'; }, 600);
    };
  }

  /** نمای خلاصهٔ برنامهٔ ذخیره‌شده (برای استفاده در صفحه‌های دیگر) */
  function summaryHTML(plan) {
    if (!plan) return '';
    return `<div class="stat-row small">${plan.days.slice(0, 7).map((d) => `<div class="stat glass-inset ${d.date === U.todayKey() ? 'today' : ''}"><b>${U.fmtHM(d.totalMin * 60)}</b><span>${U.esc(d.rel)}</span></div>`).join('')}</div>`;
  }

  return { render, summaryHTML, subjectColor, KIND_LABEL, KIND_ICON, buildPlan: plan, setWiz: (w) => { wiz = w; }, get current() { return lastPlan; } };
})();
