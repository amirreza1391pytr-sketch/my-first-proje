/* =====================================================================================================
   DarsBox — پنل مدیریت مقالات (assets/js/admin-articles.js)
     • فهرست: فیلتر/جست‌وجو/صفحه‌بندی بدون رفرش (nav.js)؛ عملیات هر ردیف (انتشار/لغو/حذف/پاک‌سازی) با app.js (data-ajax → fetch + توست)
     • فرم: ویرایشگر سبک contenteditable بدون وابستگی (H2/H3/متن، پررنگ/مورب، فهرست شماره‌دار/نقطه‌ای، لینک، تصویر (آپلود)، نقل‌قول، خط افقی، واگرد)
       + اسلاگ خودکار از عنوان، شمارندهٔ نویسه‌ها، پیش‌نمایش سمت سرور (HTML پاک‌سازی‌شده)، ارسال با fetch و خطاهای درون‌خطی
     • بدون JS هم همه‌چیز کار می‌کند: فرم معمولی (textarea برای متن)، دکمه‌های ذخیره/انتشار، پیش‌نمایش در تب جدید، عملیات با ریدایرکت
     • امنیت سمت کلاینت فقط «راحتی» است؛ فیلتر نهایی متن، MIME تصویر و مجوزها همیشه در سرور بررسی می‌شوند.
   با ناوبری بدون رفرش سازگار: SN.page → بعد از هر جابه‌جایی دوباره اجرا و شنونده‌های قبلی قطع می‌شوند (cleanup)
   ===================================================================================================== */
(function () {
  'use strict';
  var SN = window.SN || (window.SN = {});
  var fa = function (n) { return (SN && typeof SN.fa === 'function') ? SN.fa(String(n)) : String(n); };

  /* ---------------------------------------------------------------- ابزارها */
  function cleanHtml(html) {
    // پاک‌سازی محتاطانهٔ محتوای چسبانده‌شده (قبل از ورود به contenteditable) — سرور دوباره با allowlist فیلتر می‌کند
    var doc = new DOMParser().parseFromString('<div id="r">' + html + '</div>', 'text/html');
    var bad = doc.querySelectorAll('script, style, iframe, object, embed, link, meta, base, form, input, button, textarea, select, svg, math, template, noscript');
    Array.prototype.forEach.call(bad, function (el) { el.parentNode.removeChild(el); });
    var all = doc.querySelectorAll('*');
    Array.prototype.forEach.call(all, function (el) {
      Array.prototype.slice.call(el.attributes).forEach(function (a) {
        var n = a.name.toLowerCase();
        if (n.indexOf('on') === 0 || n === 'style' || ((n === 'href' || n === 'src') && /^\s*(javascript|data|vbscript):/i.test(a.value))) { el.removeAttribute(a.name); }
      });
    });
    return doc.getElementById('r').innerHTML;
  }

  function slugify(text) {
    return String(text).toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 140);
  }

  /* مودال دریافت لینک (همان ظاهر SN.confirm؛ بدون window.prompt) */
  function promptModal(title, label, placeholder) {
    if (typeof SN._nativePrompt === 'function') { return Promise.resolve(SN._nativePrompt(title)); }
    return new Promise(function (resolve) {
      var root = document.getElementById('modalRoot') || document.body;
      var wrap = document.createElement('div'); wrap.className = 'modal-backdrop';
      wrap.innerHTML = '<div class="modal art-link-modal" role="dialog" aria-modal="true" aria-labelledby="artPromptTitle">' +
        '<h3 id="artPromptTitle"></h3><label class="field"><span class="hint"></span><input type="url" dir="ltr" placeholder=""></label>' +
        '<div class="modal-actions"><button type="button" class="btn btn-primary pressable" data-ok>درج لینک</button><button type="button" class="btn btn-ghost pressable" data-cancel>انصراف</button></div></div>';
      wrap.querySelector('h3').textContent = title; wrap.querySelector('.hint').textContent = label; wrap.querySelector('input').placeholder = placeholder || '';
      root.appendChild(wrap);
      var input = wrap.querySelector('input');
      var done = function (v) { document.removeEventListener('keydown', onKey); wrap.remove(); resolve(v); };
      var ok = function () { var v = input.value.trim(); if (!v) { input.focus(); return; } done(v); };
      var onKey = function (e) { if (e.key === 'Escape') { done(null); } if (e.key === 'Enter') { e.preventDefault(); ok(); } };
      wrap.querySelector('[data-ok]').addEventListener('click', ok);
      wrap.querySelector('[data-cancel]').addEventListener('click', function () { done(null); });
      wrap.addEventListener('click', function (e) { if (e.target === wrap) { done(null); } });
      document.addEventListener('keydown', onKey);
      input.focus();
    });
  }

  /* ---------------------------------------------------------------- فهرست */
  function filterUrl(form) {
    var u = new URL(form.getAttribute('action') || location.href, location.href); u.search = '';
    Array.prototype.forEach.call(form.querySelectorAll('input[name], select[name]'), function (el) { if (el.value !== '') { u.searchParams.set(el.name, el.value); } });
    return u.href;
  }

  function initList(root) {
    var page = root.querySelector('.admin-articles-page[data-admin-articles="list"]');
    if (!page || !SN.nav) { return function () {}; }
    var form = page.querySelector('[data-admin-filter]');
    if (!form) { return function () {}; }
    var onSubmit = function (e) { e.preventDefault(); SN.nav.go(filterUrl(form), { push: true }); };
    var onChange = function () { SN.nav.go(filterUrl(form), { push: true }); };
    form.addEventListener('submit', onSubmit);
    Array.prototype.forEach.call(form.querySelectorAll('select'), function (sel) { sel.addEventListener('change', onChange); });
    return function () { form.removeEventListener('submit', onSubmit); };
  }

  /* ---------------------------------------------------------------- فرم + ویرایشگر */
  function initForm(root) {
    var page = root.querySelector('.admin-article-form-page[data-admin-articles="form"]');
    var form = page ? page.querySelector('[data-article-form]') : null;
    if (!form) { return function () {}; }
    var editor = form.querySelector('[data-editor]');
    var area = form.querySelector('[data-editor-area]');
    var source = form.querySelector('[data-editor-source]');
    var msg = form.querySelector('[data-form-msg]');
    var canExec = typeof document.execCommand === 'function';
    var cleanups = [];
    var on = function (el, ev, fn, opts) { if (!el) { return; } el.addEventListener(ev, fn, opts); cleanups.push(function () { el.removeEventListener(ev, fn, opts); }); };

    var setMsg = function (type, text) {
      if (!msg) { return; }
      msg.className = 'art-form-msg' + (type ? ' is-' + type : '');
      msg.textContent = text || '';
    };
    var busy = function (b) { form.classList.toggle('is-busy', b); form.setAttribute('aria-busy', b ? 'true' : 'false'); };

    var showErrors = function (errors, text) {
      Array.prototype.forEach.call(form.querySelectorAll('.field.has-error'), function (f) { f.classList.remove('has-error'); });
      Array.prototype.forEach.call(form.querySelectorAll('[data-error-for]'), function (s) { if (!(s.getAttribute('data-error-for') in errors)) { s.remove(); } });
      Object.keys(errors || {}).forEach(function (k) {
        var input = form.querySelector('[name="' + k + '"]');
        var wrap = input ? (input.closest('.field') || input.parentElement) : null;
        var span = form.querySelector('[data-error-for="' + k + '"]');
        if (!span) { span = document.createElement('span'); span.className = 'error'; span.setAttribute('data-error-for', k); if (wrap) { wrap.appendChild(span); } }
        span.textContent = errors[k];
        if (wrap) { wrap.classList.add('has-error'); }
        if (input && typeof SN.shake === 'function') { SN.shake(wrap || form); }
      });
      setMsg('error', text || 'لطفاً خطاهای فرم را برطرف کن.');
      var first = form.querySelector('.field.has-error input, .field.has-error textarea, .field.has-error select');
      if (first) { first.focus(); }
    };

    /* --- ویرایشگر --- */
    if (area && source && editor) {
      editor.classList.add('is-enhanced');
      var wordsEl = form.querySelector('[data-words]');
      var updateWords = function () {
        if (!wordsEl) { return; }
        var text = (area.textContent || '').replace(/\s+/g, ' ').trim();
        var n = text === '' ? 0 : text.split(' ').length;
        wordsEl.textContent = fa(n) + ' واژه';
      };
      var sync = function () { source.value = area.innerHTML; updateWords(); };
      var insertHtml = function (html) {
        if (!canExec) { area.innerHTML += html; sync(); return; }
        area.focus();
        document.execCommand('insertHTML', false, html);
        sync();
      };
      var cmd = function (name, value) { if (!canExec) { return; } area.focus(); document.execCommand(name, false, value || null); sync(); };
      var block = function (tag) { if (!canExec) { return; } area.focus(); document.execCommand('formatBlock', false, tag.toUpperCase()); sync(); };

      on(area, 'input', sync);
      on(area, 'paste', function (e) {
        var cd = e.clipboardData; if (!cd || !cd.getData) { return; }
        var html = cd.getData('text/html'); if (!html) { return; }
        e.preventDefault();
        insertHtml(cleanHtml(html));
      });
      on(form.querySelector('[data-editor] .editor-toolbar'), 'click', function (e) {
        var btn = e.target.closest ? e.target.closest('.ed-btn') : null; if (!btn) { return; }
        var c = btn.getAttribute('data-cmd'); var b = btn.getAttribute('data-block');
        if (b) { block(b); return; }
        if (!c) { return; }
        if (c === 'hr') { insertHtml('<hr><p><br></p>'); }
        else if (c === 'link') {
          var sel = window.getSelection(); var selected = (sel && sel.rangeCount && !sel.isCollapsed && area.contains(sel.anchorNode)) ? sel.toString() : '';
          promptModal('درج لینک', 'آدرس کامل لینک (https://…)', 'https://example.com').then(function (url) {
            if (!url) { return; }
            if (!/^(https?:\/\/|mailto:|\/)/i.test(url)) { url = 'https://' + url; }
            area.focus();
            if (selected && canExec) { document.execCommand('insertHTML', false, '<a href="' + url.replace(/"/g, '&quot;') + '" target="_blank" rel="noopener">' + selected.replace(/</g, '&lt;') + '</a>'); }
            else { insertHtml('<a href="' + url.replace(/"/g, '&quot;') + '" target="_blank" rel="noopener">' + (selected ? selected.replace(/</g, '&lt;') : url) + '</a>&nbsp;'); }
            sync();
          });
        }
        else if (c === 'image') {
          if (e.shiftKey) {   // Shift+کلیک: تصویر از آدرس (بدون آپلود)
            promptModal('درج تصویر از آدرس', 'آدرس تصویر (https://… یا /assets/…)', 'https://').then(function (url) {
              if (!url) { return; }
              insertHtml('<img src="' + url.replace(/"/g, '&quot;') + '" alt="">');
            });
            return;
          }
          var input = form.querySelector('[data-image-input]'); if (input) { input.click(); }
        }
        else if (c === 'undo') { cmd('undo'); }
        else { cmd(c); }
      });
      var fileInput = form.querySelector('[data-image-input]');
      var upBox = form.querySelector('[data-editor-upload]');
      on(fileInput, 'change', function () {
        var file = fileInput.files && fileInput.files[0]; fileInput.value = '';
        if (!file) { return; }
        var fd = new FormData(); fd.append('image', file, file.name);
        if (upBox) { upBox.hidden = false; }
        setMsg('loading', 'در حال آپلود تصویر…');
        SN.api.postForm(page.getAttribute('data-upload-url') || '/admin/articles/upload-image', fd).then(function (r) {
          if (upBox) { upBox.hidden = true; }
          var d = r.data || {};
          if (!r.ok || !d.url) { showErrors({}, d.error || 'آپلود تصویر ناموفق بود.'); return; }
          setMsg('', '');
          if (SN.toast) { SN.toast('تصویر آپلود شد و در متن قرار گرفت.', 'success'); }
          insertHtml('<img src="' + String(d.url).replace(/"/g, '&quot;') + '" alt="">');
        }).catch(function () { if (upBox) { upBox.hidden = true; } showErrors({}, 'ارتباط با سرور برقرار نشد.'); });
      });
      // وضعیت دکمه‌ها (پررنگ/مورب/نوع بلوک) با حرکت نشانگر
      if (canExec) {
        var onSel = function () {
          var sel = window.getSelection(); if (!sel || !sel.rangeCount || !area.contains(sel.anchorNode)) { return; }
          try {
            Array.prototype.forEach.call(editor.querySelectorAll('[data-cmd="bold"], [data-cmd="italic"]'), function (btn) { btn.classList.toggle('is-active', !!document.queryCommandState(btn.getAttribute('data-cmd'))); });
            var blk = (document.queryCommandValue('formatBlock') || '').toLowerCase().replace(/[<>]/g, '');
            Array.prototype.forEach.call(editor.querySelectorAll('[data-block]'), function (btn) { btn.classList.toggle('is-active', btn.getAttribute('data-block') === blk); });
          } catch (err) { /* مرورگرهای قدیمی */ }
        };
        document.addEventListener('selectionchange', onSel);
        cleanups.push(function () { document.removeEventListener('selectionchange', onSel); });
      }
      updateWords();
    }

    /* --- اسلاگ خودکار --- */
    var title = form.querySelector('[data-slug-source]'); var slug = form.querySelector('[data-slug-target]');
    if (title && slug) {
      var touched = slug.value !== '';
      on(slug, 'input', function () { touched = true; });
      on(title, 'input', function () { if (!touched) { slug.value = slugify(title.value); } });
    }

    /* --- شمارندهٔ نویسه‌ها --- */
    Array.prototype.forEach.call(form.querySelectorAll('[data-counter]'), function (ta) {
      var out = document.getElementById(ta.getAttribute('data-counter')); if (!out) { return; }
      var upd = function () { out.textContent = fa(String(ta.value.length)); };
      on(ta, 'input', upd); upd();
    });

    /* --- پیش‌نمایش تصویر شاخص --- */
    var coverInput = form.querySelector('[data-cover-input]'); var coverBox = form.querySelector('[data-cover-box]'); var removeCover = form.querySelector('[data-remove-cover]');
    on(coverInput, 'change', function () {
      var f = coverInput.files && coverInput.files[0]; if (!f || !coverBox) { return; }
      var img = coverBox.querySelector('img'); var empty = coverBox.querySelector('[data-cover-empty]');
      if (img) { img.src = URL.createObjectURL(f); }
      else if (empty) { empty.outerHTML = '<img src="' + URL.createObjectURL(f) + '" alt="پیش‌نمایش تصویر شاخص" data-cover-img>'; }
      if (removeCover) { removeCover.checked = false; }
      coverBox.classList.remove('is-removing');
    });
    on(removeCover, 'change', function () { if (coverBox) { coverBox.classList.toggle('is-removing', !!(removeCover && removeCover.checked)); } });

    /* --- پیش‌نمایش مقاله (سمت سرور) --- */
    var previewBtn = form.querySelector('[data-preview-btn]');
    var doPreview = function () {
      if (previewBtn) { previewBtn.disabled = true; previewBtn.classList.add('is-busy'); }
      var fd = new FormData();
      fd.append('title', title ? title.value : '');
      fd.append('summary', (form.querySelector('[name="summary"]') || {}).value || '');
      fd.append('category', (form.querySelector('[name="category"]') || {}).value || '');
      fd.append('body', (area && editor && editor.classList.contains('is-enhanced')) ? area.innerHTML : ((source || {}).value || ''));
      setMsg('loading', 'در حال ساخت پیش‌نمایش…');
      SN.api.postForm(page.getAttribute('data-preview-url') || '/admin/articles/preview', fd).then(function (r) {
        if (previewBtn) { previewBtn.disabled = false; previewBtn.classList.remove('is-busy'); }
        var d = r.data || {};
        if (!r.ok) { showErrors(d.errors || {}, d.error || 'پیش‌نمایش ناموفق بود.'); return; }
        var card = form.querySelector('[data-preview-card]'); var body = form.querySelector('[data-preview-body]'); var meta = form.querySelector('[data-preview-meta]');
        if (body) { body.innerHTML = d.html || ''; }
        if (meta) { meta.textContent = fa(d.words || 0) + ' واژه · حدود ' + fa(d.reading_minutes || 1) + ' دقیقه مطالعه' + (d.toc && d.toc.length ? ' · ' + fa(d.toc.length) + ' تیتر' : ''); }
        setMsg('', '');
        if (card) { card.hidden = false; if (card.scrollIntoView) { card.scrollIntoView({ behavior: 'smooth', block: 'start' }); } }
      }).catch(function () { if (previewBtn) { previewBtn.disabled = false; previewBtn.classList.remove('is-busy'); } setMsg('error', 'ارتباط با سرور برقرار نشد.'); });
    };
    on(previewBtn, 'click', function (e) { e.preventDefault(); e.stopPropagation(); doPreview(); });

    /* --- ارسال با fetch (بدون رفرش) --- */
    on(form, 'submit', function (e) {
      var submitter = e.submitter || document.activeElement;
      if (submitter && submitter.hasAttribute && submitter.hasAttribute('data-preview-btn')) { e.preventDefault(); doPreview(); return; }
      e.preventDefault();
      if (area && editor && editor.classList.contains('is-enhanced')) { source.value = area.innerHTML; }
      var fd = new FormData(form);
      if (submitter && submitter.name) { fd.set(submitter.name, submitter.value); }
      var action = (submitter && submitter.getAttribute('formaction')) || form.getAttribute('action') || location.pathname;
      Array.prototype.forEach.call(form.querySelectorAll('.field.has-error'), function (f) { f.classList.remove('has-error'); });
      busy(true); setMsg('loading', 'در حال ذخیره…');
      SN.api.postForm(action, fd).then(function (r) {
        busy(false);
        var d = r.data || {};
        if (!r.ok) { showErrors(d.errors || {}, d.error || 'ذخیره ناموفق بود.'); return; }
        setMsg('success', d.message || 'ذخیره شد.');
        if (SN.toast) { SN.toast(d.message || 'ذخیره شد.', 'success'); }
        if (d.redirect) { setTimeout(function () { if (SN.nav) { SN.nav.go(d.redirect, { replace: true }); } else { location.href = d.redirect; } }, 350); }
      }).catch(function (err) { busy(false); showErrors({}, (err && err.data && err.data.error) || 'ارتباط با سرور برقرار نشد.'); });
    });

    return function () { cleanups.forEach(function (fn) { try { fn(); } catch (err) { /* ignore */ } }); };
  }

  /* ---------------------------------------------------------------- ثبت راه‌انداز صفحه */
  SN.page(function () {
    var root = document.getElementById('pageRoot'); if (!root) { return function () {}; }
    var c1 = initList(root); var c2 = initForm(root);
    return function () { c1(); c2(); };
  });
})();
