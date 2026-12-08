/* ==========================================================================
   DarsBox — تقویم: مودال ویرایش رویداد + انتخاب نوع رویداد در فرم افزودن سریع
   ========================================================================== */
'use strict';
(function (SN) {
  const $ = (s, r) => (r || document).querySelector(s);
  const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
  (SN.page || ((fn) => fn()))(init);
  function init() {
  const page = $('.calendar-page'); if (!page) return;
  const modal = $('#eventModal'), form = $('#eventEditForm');
  if (modal && form) {
    $$('.ev-edit').forEach((b) => b.addEventListener('click', () => {
      form.action = SN.url('/calendar/events/' + b.getAttribute('data-id'));
      form.querySelector('[name="title"]').value = b.getAttribute('data-title') || '';
      form.querySelector('[name="type"]').value = b.getAttribute('data-type') || 'plan';
      form.querySelector('[name="subject"]').value = b.getAttribute('data-subject') || '';
      form.querySelector('[name="start_time"]').value = b.getAttribute('data-start') || '';
      form.querySelector('[name="end_time"]').value = b.getAttribute('data-end') || '';
      form.querySelector('[name="body"]').value = b.getAttribute('data-body') || '';
      modal.hidden = false; form.querySelector('[name="title"]').focus();
    }));
    modal.addEventListener('click', (e) => { if (e.target === modal) SN.closeModal(); });
  }
  const add = $('#eventForm');
  if (add) {
    const typeInput = add.querySelector('[name="type"]');
    const wrap = document.createElement('div'); wrap.className = 'ev-type-picker';
    [['plan', 'برنامه'], ['goal', 'هدف'], ['reminder', 'یادآوری'], ['exam', 'امتحان']].forEach(([v, l]) => {
      const b = document.createElement('button'); b.type = 'button'; b.className = 'chip-btn' + (v === 'plan' ? ' is-on' : ''); b.textContent = l; b.setAttribute('data-type', v);
      b.addEventListener('click', () => { typeInput.value = v; $$('.chip-btn', wrap).forEach((x) => x.classList.toggle('is-on', x === b)); });
      wrap.appendChild(b);
    });
    add.prepend(wrap);
  }
  }
})(window.SN);
