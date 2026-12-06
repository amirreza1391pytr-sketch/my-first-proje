/* ==========================================================================
   DarsBox — حالت «اپ» (WebView اندروید/ios؛ فقط در پنل)
   فعال فقط وقتی body کلاس webview دارد (سمت سرور: Request::appMode() — UA شامل «; wv)» یا «DarsBoxApp»،
   یا پارامتر ?app=1 که به کوکی darsbox_app تبدیل می‌شود). در مرورگر عادی هیچ کاری نمی‌کند.
   • دکمهٔ Back دستگاه: اگر پنجرهٔ تأیید (SN.confirm) باز است، فقط همان را می‌بندد و به صفحهٔ قبل نمی‌رود
     (یک ورودی سبک تاریخچه {snModal} که با بسته‌شدن پنجره خودش برداشته می‌شود). بقیهٔ Back/Forward همان
     ناوبری بدون رفرش nav.js (pushState) است.
   • «دانلود اپلیکیشن» در این حالت پنهان است (CSS: body.webview) چون کاربر داخل اپ است.
   ========================================================================== */
'use strict';
(function (SN) {
  if (!SN) { return; }
  SN.isApp = /(^|\s)webview(\s|$)/.test(document.body.className || '');
  if (!SN.isApp) { return; }

  let modalEntry = false;   // ورودی تاریخچهٔ پنجرهٔ تأیید هنوز روی پشته است
  let popping = false;      // در حال برداشتن ورودیِ خودمان (پنجره با UI بسته شده، نه با Back)
  const hasModal = () => !!document.querySelector('.modal-backdrop');

  /* SN.confirm: با باز شدن پنجره یک ورودی تاریخچه اضافه می‌شود؛ با بسته‌شدن (هر راهی جز Back) همان ورودی برداشته می‌شود */
  const confirm = SN.confirm;
  if (typeof confirm === 'function') {
    SN.confirm = function (msg, opts) {
      const p = confirm(msg, opts);
      if (!hasModal() || modalEntry) { return p; }   // confirm بومی یا پنجرهٔ تودرتو
      modalEntry = true;
      history.pushState({ snModal: 1 }, '');
      const release = () => { if (!modalEntry) { return; } modalEntry = false; popping = true; history.back(); };
      p.then(release, release);
      return p;
    };
  }
  /* SN.closeModal (Esc / [data-close-modal]): بعد از بستن، ورودی تاریخچه برداشته می‌شود */
  const closeModal = SN.closeModal;
  if (typeof closeModal === 'function') {
    SN.closeModal = function () { closeModal(); if (modalEntry) { modalEntry = false; popping = true; history.back(); } };
  }

  /* دکمهٔ Back: popstate → رویداد sn:popstate از nav.js؛ با preventDefault از ناوبری صفحه جلوگیری می‌شود */
  document.addEventListener('sn:popstate', (e) => {
    if (hasModal()) {   // Back فقط پنجرهٔ تأیید را می‌بندد (مثل انصراف)
      modalEntry = false;
      const cancel = document.querySelector('.modal-backdrop [data-cancel]'); if (cancel) { cancel.click(); } else { closeModal(); }
      e.preventDefault(); return;
    }
    if (popping) { popping = false; e.preventDefault(); return; }   // ورودیِ خودمان بود؛ آدرس عوض نشده
  });
})(window.SN);
