# 📦 DarsBox · درس باکس — نسخهٔ ۳ (PHP ۸ + MySQL + PWA)

لانهٔ مطالعهٔ هوشمند: اتاق‌های مطالعهٔ گروهی، تایمر واقعی با زمان سمت سرور، تقویم جلالی، پروفایل با تحلیل پیشرفت، ابزارک‌ها (پومودورو، کرنومتر، ماشین‌حساب، برنامه‌ریز، دستیار هوشمند)، اعلان‌های واقعی و پنل مدیر.

> معماری: **PHP خالص (بدون فریم‌ورک/بدون Node/بدون build)**، MySQL با PDO، قالب‌های PHP چندفایلی، CSS/JS جدا، آدرس‌های تمیز (`/dashboard`, `/rooms/<slug>`, …)، RTL کامل با فونت **ماهور**، سازگار با **InfinityFree / LiteSpeed**.

---

## ✨ امکانات

| بخش | چه کار می‌کند |
|---|---|
| **احراز هویت** | ثبت‌نام، ورود، خروج، تغییر رمز، ویرایش پروفایل، آپلود آواتار (JPEG/PNG/WebP، ≤۲ مگابایت، بررسی MIME واقعی)، فهرست نشست‌ها با ابطال تک‌تک/بقیه، محدودسازی تلاش (throttle)، `password_hash`، توکن CSRF در همهٔ فرم‌ها، جلوگیری از Session Fixation، کوکی `HttpOnly`/`SameSite=Lax`/`Secure` در HTTPS. |
| **داشبورد** (`/dashboard`) | سایدبار دسکتاپ «باکس به باکس» (جعبهٔ برند با لوگو/نام/جمع‌کردن، جعبهٔ ناوبری با پنج مسیر اصلی: خانه/مطالعه/تقویم/مقالات/تنظیمات (نشانگر لغزانِ آیتم فعال)، جعبهٔ حساب با آواتار/نام/وضعیت/پروفایل/خروج؛ جمع‌شونده با عرض استاندارد) + نوار پایین شناور موبایل/تبلت (همان پنج مسیر)، نوار بالا (آواتار، شمارش معکوس تیزهوشان، ساعت زندهٔ ایران همگام با سرور، تعداد آنلاین، «دانلود اپلیکیشن»، منوی حساب)، **خانهٔ یکپارچه بدون تب**: خوشامد + تاریخ، کارت وضعیت مطالعه (تایمر زنده)، حلقهٔ هدف روزانه و پیاپی، نمودار هفته، خلاصهٔ عملکرد و روند ۱۴ روز، برنامهٔ امروز (کارها/رویدادها/پیش رو)، اتاق‌های من با فیلتر، فعالیت‌های اخیر و آخرین جلسه‌ها — همه واقعی. |
| **مطالعه** (`/rooms`) | «اتاق‌های خودم» / «همهٔ اتاق‌ها» / «ایجاد اتاق جدید» / «پیوستن با کد `SN-XXXXX`. اتاق: عمومی/خصوصی، پیوستن با تأیید مدیر، حداقل مطالعهٔ روزانه، بیشینهٔ استراحت، حالت تمرکز، گفتگو. |
| **صفحهٔ اتاق** (`/rooms/<slug>`) | هدر فرمول‌دار، نام اتاق، تنظیمات/بازگشت، تب‌های **رتبه‌بندی / اتاق مطالعه / جزئیات**، نوار شروع/پایان مطالعه، کارت‌های اعضای حاضر (آواتار، نام، وضعیت، مدت زنده)، کارت تیرهٔ کاربر فعلی، بخش تمرکز قابل‌توسعه، گفتگوی کشویی، درخواست/تأیید/رد/پایان استراحت، تاریخچهٔ جلسات. |
| **مطالعه** | زمان **سمت سرور** (شروع/پایان در DB؛ `started_at`)، ضربان هر ۶۰ ثانیه، سقف خودکار ۱۸۰ دقیقه، مطالعه در اتاق یا میز شخصی (`/desk`)، ثبت دستی (مطالعه/تست/تشریحی/کلاس/موبایل) فقط برای امروز و گذشته. |
| **پروفایل** (`/profile`) | کارت کاربر (آواتار، نام، نام کاربری، سطح، دنبال‌کننده/دنبال‌شونده، زنجیره، نوار پیشرفت)، تب‌های **تحلیل‌گر / دستاوردها**، فیلتر این هفته/هفته قبل/این ماه/ماه قبل، ۵ کارت آمار، نمودار هفتگی شنبه…جمعه، پیوستگی، روند. بدون داده → «بدون داده». دنبال‌کردن/لغو. |
| **تقویم جلالی** (`/calendar`) | نمای ماه و روز، رویداد (برنامه/هدف/یادآوری/امتحان) با ویرایش و حذف، کارهای روز با تیک، ذخیرهٔ خروجی برنامه‌ریز. |
| **ابزارک‌ها** (`/tools`) | پومودورو، کرنومتر با دور، ماشین‌حساب امن (بدون `eval`)، برنامه‌ریز ۴ مرحله‌ای، محاسبه‌گر زمان مطالعه، هدف روزانه، دستیار هوشمند (پایگاه دانش ۱۰ درس، مشاورهٔ شخصی از آمار واقعی، ماشین‌حساب، یادگیری «یاد بده: پرسش = پاسخ» با تأیید و فراموشی). |
| **مقالات** (`/articles`, `/articles/<slug>`, `/admin/articles`) | بخش عمومی مقالات آموزشی (جدول `articles`؛ محتوا در دیتابیس): فهرست کارت‌محور با تصویر شاخص/دسته/نویسنده/تاریخ جلالی/زمان مطالعه، جست‌وجو، فیلتر دسته، صفحه‌بندی، وضعیت خالی؛ صفحهٔ جزئیات با محتوای پاک‌سازی‌شده (allowlist + lazy img)، فهرست مطالب، مقالات مرتبط، اشتراک/کپی لینک؛ SEO سمت سرور (title/description با اولویت `seo_description`/canonical/Open Graph/Twitter/JSON-LD)؛ خواندن برای مهمان هم آزاد؛ پیش‌نویس/ناموجود → ۴۰۴ + noindex. **پنل مدیریت مقالات (`/admin/articles`؛ فقط مدیر):** فهرست با جست‌وجو/فیلتر وضعیت/دسته و صفحه‌بندی، ساخت/ویرایش با ویرایشگر متن سبک (contenteditable + بازگشت امن به textarea)، آپلود امن تصویر شاخص و تصاویر داخل متن (JPEG/PNG/WebP، ≤۳ مگابایت، بررسی MIME واقعی، بازکدگذاری GD در صورت وجود)، انتشار/لغو انتشار، پیش‌نمایش با همان فیلتر صفحهٔ عمومی، حذف مقاله با پاک‌سازی تصاویر اختصاصی، و پاک‌سازی تصاویر بی‌استفاده. |
| **مشاوره** (`/consultation`) | صفحهٔ اختصاصی با **COMING SOON** و فهرست انتظار (ذخیره در DB). |
| **اعلان‌ها** (`/notifications`) | واقعی از DB (اتاق، استراحت، دنبال‌کردن، سیستم، پشتیبانی) + زنگ نوار بالا با نظرسنجی ۳۰ ثانیه. |
| **پشتیبانی** (`/support`) | تیکت → اعلان به مدیران → پاسخ/بستن در پنل مدیر. |
| **مدیر** (`/admin`, `/admin/articles`) | نمای کلی، کاربران (تغییر نقش)، تیکت‌ها، لاگ‌ها، مدیریت مقالات. |
| **نصب و تست** | `install.php` / `/install` (ساخت جداول، تکمیل ستون‌ها، مهاجرت v1، غیرمخرب، قابل تکرار) و `test.php?key=…` / `/test?key=…`. |

---

## 📁 ساختار

```
index.php                 Front Controller (تنها نقطهٔ ورود صفحات)
install.php  test.php     نصب‌کننده و تست سلامت (مستقل)
.htaccess                  آدرس‌های تمیز + بستن مسیرهای داخلی (LiteSpeed-friendly)
app/
  Loader.php  routes.php  autoload و جدول مسیرها
  Core/       Config Database Request Response Session Auth Router View Validator Jalali Logger
  Models/     User Room RoomMember StudySession StudyLog Task CalendarEvent Notification Follow Message BreakRequest
  Services/   Schema Installer Throttle Profanity RoomService SessionService Stats Assistant ExamCountdown
  Controllers/ Auth Dashboard Study Room Profile Calendar Settings Notification Tools Consultation Support Search Api Admin Install Error
  Middleware/ installed auth guest csrf admin
  Helpers/    helpers Icons JsBridge      Data/ AssistantKb Quotes
config/     app.php security.php database.sample.php (+ database.php روی هاست؛ در git نیست)
database/   schema.sql (مرجع؛ تولید با tools/gen-schema.php)
views/      layouts/{app,bare,auth}  components/*  auth/ dashboard/ rooms/ profile/ calendar/ settings/ notifications/ tools/ consultation/ support/ search/ admin/ install/ errors/
assets/     css/{variables,layout,sidebar,components,dashboard,rooms,profile,calendar,tools,settings,auth,responsive}.css
            js/{api,app,auth,rooms,timer,calendar,profile,dashboard,settings,tools}.js   img/ images/rooms/ fonts/ (ماهور)
uploads/    avatars/ (با .htaccess ضد اجرای PHP)
storage/    logs/
tests/php/  app.test.php (۲۲۳ تست یکپارچه روی SQLite در حافظه)
legacy/     نسخهٔ قبلی SPA — فقط مرجع؛ با .htaccess بسته است؛ پس از تأیید v2 روی هاست حذف شود
api/        بک‌اند نسخهٔ قبلی — تا استقرار v2 روی هاست دست‌نخورده
```

---

## 🚀 نصب (InfinityFree یا هر هاست MySQL)

1. همهٔ فایل‌ها را در `htdocs/` بارگذاری کن (ساختار پوشه‌ها حفظ شود).
2. `config/database.sample.php` را به `config/database.php` کپی کن و مقادیر را پر کن:
   ```php
   return ['DB_HOST' => 'sql213.infinityfree.com', 'DB_PORT' => 3306, 'DB_NAME' => 'if0_43582146_amirreza',
           'DB_USER' => 'if0_43582146', 'DB_PASS' => '…', 'DB_PREFIX' => 'sn_', 'TEST_KEY' => 'یک‌رشتهٔ تصادفی بلند', 'DEBUG' => false];
   ```
   (نصب‌کننده می‌تواند این فایل را خودش بنویسد اگر پوشهٔ `config/` قابل نوشتن باشد.)
3. آدرس `https://domain/install` را باز کن → «ساخت/به‌روزرسانی جداول» → «مهاجرت داده‌های نسخهٔ قبلی» (اختیاری، غیرمخرب) → گزارش را ببین.
4. اولین کاربر ثبت‌نام‌شده را مدیر کن: در phpMyAdmin `UPDATE sn_users SET role='admin' WHERE username='…';` (یا از پنل مدیر توسط یک مدیر دیگر).
5. سلامت: `https://domain/test?key=<TEST_KEY>` (یا `&format=json`).
6. مجوز پوشه‌ها: `uploads/`، `uploads/avatars/`، `storage/logs/`، `config/` قابل نوشتن (۷۵۵/۷۷۵). **نه ۶۰۰/۰۰۰** (روی InfinityFree باعث ۴۰۳ می‌شود).
7. اگر سایت در زیرپوشه است (مثلاً `/study/`)، در `.htaccess` خط `RewriteBase /study/` را فعال کن. آدرس‌ها خودکار با پایهٔ نصب ساخته می‌شوند.

---

## 🔐 امنیت

- همهٔ کوئری‌ها PDO Prepared؛ خروجی‌ها با `e()` escape؛ توکن CSRF در همهٔ POSTها (فرم و `X-CSRF-Token` برای AJAX).
- اعتبارسنجی سمت سرور (Validator)، فیلتر فحش، محدودسازی نرخ (ورود/ثبت‌نام/ساخت اتاق/چت/دستیار)، ACL (مدیر اتاق، مدیر سایت).
- آپلود: پسوند + MIME واقعی + حجم + ابعاد؛ پوشهٔ آپلود بدون اجرای PHP.
- هدرها: CSP (`script-src 'self'` — بدون اسکریپت درون‌خطی)، `X-Frame-Options`, `nosniff`, `Referrer-Policy`.
- خطاهای DB به کاربر نشان داده نمی‌شوند (`DEBUG=false`)؛ لاگ در `storage/logs/` (خارج از دسترس وب).
- `config/database.php` هرگز در git نیست؛ `test.php` فقط با `TEST_KEY`.

---

## 🧪 تست

```bash
php tests/php/app.test.php        # نیاز به pdo_sqlite؛ ۲۲۳ بررسی
```
(در این محیط با PHP-WASM اجرا شد: همه سبز.)

---

## 📄 مجوز
پروژهٔ شخصی؛ استفادهٔ آزاد.
