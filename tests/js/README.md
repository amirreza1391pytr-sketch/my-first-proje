# تست‌های رفتاری جاوااسکریپت (jsdom)

بدون مرورگر، با jsdom، رفتار واقعی `nav.js` / `tabs.js` / `rooms.js` / `app.js` روی HTML و پاکت‌های JSONِ **واقعیِ رندرشدهٔ PHP** بررسی می‌شود:

- کلیک تب تنبل → فقط همان پنل با هدر `X-DarsBox-Partial` گرفته می‌شود (نه صفحهٔ کامل)، `pushState`، ARIA، ذخیرهٔ تب
- کلیک پیوند داخلی → پاکت JSON، جایگزینی فقط `#pageRoot`، عنوان/تیتر/منوی فعال، تزریق یک‌بارهٔ اسکریپت صفحه
- Back/Forward (شامل Back به تب قبلیِ همان صفحه بدون درخواست جدید)
- اتاق: نظرسنجی حضور زنده با تعویض تب ادامه دارد و با ترک صفحه (cleanupِ `SN.page`) متوقف می‌شود
- قطعی شبکه → وضعیت خطای مشترک + «تلاش دوباره»
- نوار پایین موبایل (`components/bottom_nav.php`): دقیقاً ۴ آیتم (خانه/مطالعه/تقویم/تنظیمات) با آیکون + نام، وضعیت فعال (`is-active` + `aria-current`)
  هماهنگ با سایدبار، کلیک → پاکت JSON بدون رفرش، Back/Forward، بدون دکمهٔ منو/کشوی سایدبار

## اجرا

```bash
# ۱) فیکسچرها (HTML و پاکت‌های واقعی) — با همان محیط اجرای تست PHP
cd /tmp/phpwasm && node cli.mjs /site/tests/js/fixtures.php      # خروجی: tests/js/fixtures/ (gitignore)
# ۲) وابستگی و اجرا
cd tests/js && npm i jsdom@24 && node nav-tabs.test.mjs
```

`fixtures.php` همان bootstrap `tests/php/app.test.php` را می‌گیرد (SQLite در حافظه، بدون دادهٔ واقعی).
