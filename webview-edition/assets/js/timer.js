/* ==========================================================================
   DarsBox — تایمر پومودورو و کرنومتر (ابزار کمکی؛ زمان رسمی مطالعه سمت سرور است)
   با SN.page: بعد از ناوبری بدون رفرش، تایمر/کرنومترِ صفحهٔ قبلی پاک می‌شود (cleanup) و ابزارهای تازه متصل می‌شوند.
   ========================================================================== */
'use strict';
(function (SN) {
  const fa = SN.fa, pad = (n) => String(n).padStart(2, '0');
  (SN.page || ((fn) => fn()))(function () {
    const cleanups = [];
    const pomo = document.getElementById('pomodoro');
    if (pomo) {
      const WORK = +pomo.getAttribute('data-work') * 60, BREAK = +pomo.getAttribute('data-break') * 60;
      let mode = 'work', left = WORK, timer = null, rounds = 0;
      const timeEl = document.getElementById('pomoTime'), stateEl = document.getElementById('pomoState'), roundsEl = document.getElementById('pomoRounds');
      const draw = () => { timeEl.textContent = fa(Math.floor(left / 60)) + ':' + fa(pad(left % 60)); };
      const stop = () => { clearInterval(timer); timer = null; };
      const setMode = (m) => { mode = m; left = m === 'work' ? WORK : BREAK; stop(); stateEl.textContent = m === 'work' ? 'آماده' : 'استراحت'; pomo.querySelectorAll('[data-mode]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-mode') === m)); draw(); };
      document.getElementById('pomoStart').addEventListener('click', () => {
        if (timer) return;
        stateEl.textContent = mode === 'work' ? 'در حال کار…' : 'استراحت…';
        timer = setInterval(() => {
          left--; draw();
          if (left <= 0) { stop(); if (mode === 'work') { rounds++; roundsEl.insertAdjacentHTML('beforeend', '<i class="is-done"></i>'); SN.toast('دور کار تمام شد؛ ۵ دقیقه استراحت کن.', 'info'); setMode('break'); } else { SN.toast('استراحت تمام شد؛ دور بعدی را شروع کن.', 'success'); setMode('work'); } }
        }, 1000);
      });
      document.getElementById('pomoPause').addEventListener('click', () => { stop(); stateEl.textContent = 'مکث'; });
      document.getElementById('pomoReset').addEventListener('click', () => { rounds = 0; roundsEl.innerHTML = ''; setMode(mode); });
      pomo.querySelectorAll('[data-mode]').forEach((b) => b.addEventListener('click', () => setMode(b.getAttribute('data-mode'))));
      draw();
      cleanups.push(stop);
    }
    const sw = document.getElementById('stopwatch');
    if (sw) {
      let running = false, startAt = 0, acc = 0, raf = null;
      const out = document.getElementById('swTime'), laps = document.getElementById('swLaps');
      const fmt = (ms) => { const cs = Math.floor(ms / 100); return fa(Math.floor(ms / 60000)) + ':' + fa(pad(Math.floor(ms / 1000) % 60)) + '.' + fa(cs % 10); };
      const render = () => { out.textContent = fmt(acc + (running ? Date.now() - startAt : 0)); if (running) { raf = requestAnimationFrame(render); } };
      document.getElementById('swStart').addEventListener('click', () => { running = !running; if (running) { startAt = Date.now(); render(); } else { acc += Date.now() - startAt; cancelAnimationFrame(raf); out.textContent = fmt(acc); } });
      document.getElementById('swLap').addEventListener('click', () => { if (!running && !acc) return; const li = document.createElement('li'); const n = laps.children.length + 1; li.innerHTML = '<span>دور ' + fa(n) + '</span><strong>' + fmt(acc + (running ? Date.now() - startAt : 0)) + '</strong>'; laps.prepend(li); });
      document.getElementById('swReset').addEventListener('click', () => { running = false; cancelAnimationFrame(raf); acc = 0; laps.innerHTML = ''; out.textContent = '۰۰:۰۰.۰'; });
      cleanups.push(() => { running = false; cancelAnimationFrame(raf); });
    }
    return () => { cleanups.forEach((c) => c()); };
  });
})(window.SN);
