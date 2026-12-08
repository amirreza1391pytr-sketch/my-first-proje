/* =====================================================================================================
   DarsBox — مقالات (assets/js/articles.js): فقط تعامل‌های سبک صفحهٔ مقاله؛ همهٔ محتوا سمت سرور رندر می‌شود
     • اشتراک‌گذاری: Web Share API در پشتیبانی (موبایل)؛ وگرنه کپی لینک + توست
     • کپی لینک: Clipboard API با fallback انتخاب متن؛ بازخورد با توست مشترک
     • فهرست مطالب: IntersectionObserver برای پررنگ‌کردن تیتر جاری (فقط صفحهٔ جزئیات و فقط وقتی ≥۳ تیتر)
     • تصاویر: lazy loading از سمت سرور (loading="lazy")؛ اینجا کاری نمی‌کند
   با ناوبری بدون رفرش سازگار: SN.page → بعد از هر جابه‌جایی دوباره اجرا و Observer قبلی قطع می‌شود (cleanup)
   ===================================================================================================== */
(function () {
  'use strict';
  var SN = window.SN || (window.SN = {});

  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) { return navigator.clipboard.writeText(text); }
    return new Promise(function (resolve, reject) {
      try {
        var ta = document.createElement('textarea'); ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0'; ta.style.top = '0';
        document.body.appendChild(ta); ta.select(); var ok = document.execCommand('copy'); document.body.removeChild(ta);
        if (ok) { resolve(); } else { reject(new Error('copy-failed')); }
      } catch (e) { reject(e); }
    });
  }

  function init() {
    var root = document.getElementById('pageRoot'); if (!root) { return; }
    var page = root.querySelector('.article-page'); if (!page) { return; }
    var shareUrl = null, shareTitle = '';
    var shareBtn = page.querySelector('[data-share-url]');
    if (shareBtn) { shareUrl = shareBtn.getAttribute('data-share-url') || location.href; shareTitle = shareBtn.getAttribute('data-share-title') || document.title; }

    // اشتراک‌گذاری (وب‌شیر یا کپی)
    if (shareBtn) {
      shareBtn.addEventListener('click', function () {
        var abs = new URL(shareUrl, location.href).href;
        if (navigator.share) {
          navigator.share({ title: shareTitle, url: abs }).catch(function () { /* انصراف کاربر */ });
          return;
        }
        copyText(abs).then(function () { SN.toast('لینک مقاله کپی شد.', 'success'); }, function () { SN.toast('کپی لینک ممکن نشد؛ آدرس را از نوار مرورگر بردار.', 'error'); });
      });
    }

    // کپی لینک (پانوشت)
    page.querySelectorAll('[data-copy-url]').forEach(function (btn) {
      var label = btn.querySelector('span');
      btn.addEventListener('click', function () {
        var abs = new URL(btn.getAttribute('data-copy-url') || location.href, location.href).href;
        copyText(abs).then(function () {
          if (label) { var old = label.textContent; label.textContent = 'کپی شد ✓'; setTimeout(function () { label.textContent = old; }, 1800); }
          SN.toast('لینک مقاله کپی شد.', 'success');
        }, function () { SN.toast('کپی لینک ممکن نشد؛ آدرس را از نوار مرورگر بردار.', 'error'); });
      });
    });

    // فهرست مطالب: پررنگ‌کردن تیتر جاری
    var toc = page.querySelector('[data-toc]');
    var headings = page.querySelectorAll('.article-body h2[id], .article-body h3[id]');
    if (!toc || headings.length === 0 || !('IntersectionObserver' in window)) { return; }
    var links = {}; toc.querySelectorAll('[data-toc-link]').forEach(function (a) { links[a.getAttribute('data-toc-link')] = a; });
    var current = null;
    function setCurrent(id) {
      if (id === current) { return; }
      if (current && links[current]) { links[current].classList.remove('is-current'); }
      current = id;
      if (id && links[id]) { links[id].classList.add('is-current'); }
    }
    var visible = {}; var raf = null;
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { visible[en.target.id] = en.isIntersecting ? en.boundingClientRect.top : null; });
      if (raf) { return; }
      raf = requestAnimationFrame(function () {
        raf = null;
        var best = null, bestTop = Infinity;
        Object.keys(visible).forEach(function (id) { var t = visible[id]; if (t !== null && t < bestTop) { bestTop = t; best = id; } });
        // اگر هیچ تیتری در دید نیست (مثلاً بین دو تیتر بلند)، نزدیک‌ترین تیتر بالای دید را نگه می‌داریم
        if (best === null) {
          var above = null, aboveTop = -Infinity;
          headings.forEach(function (h) { var r = h.getBoundingClientRect(); if (r.top <= 120 && r.top > aboveTop) { aboveTop = r.top; above = h.id; } });
          best = above;
        }
        setCurrent(best);
      });
    }, { rootMargin: '-80px 0px -60% 0px', threshold: 0 });
    headings.forEach(function (h) { io.observe(h); });
    return function () { if (raf) { cancelAnimationFrame(raf); } io.disconnect(); };
  }

  if (typeof SN.page === 'function') { SN.page(init); } else if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
