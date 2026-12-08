# 📦 DarsBox · درس باکس — نسخهٔ اپ (WebView)

نسخهٔ **پنل** درس باکس برای اجرا داخل اپلیکیشن موبایل (WebView اندروید/ios): ورود/ثبت‌نام + همهٔ صفحه‌های پنل،
بدون صفحهٔ معرفی (لندینگ)، با ناوبری پایین مخصوص موبایل و «حالت اپ» برای دکمهٔ Back و پنهان‌کردن نصب PWA.

> این پوشه (`webview-edition/`) یک نسخهٔ مستقل و خودکفاست: محتوای آن را می‌توانی مستقیم روی هاست اپ بارگذاری کنی،
> یا همان را به‌عنوان شاخهٔ `main` در مخزن جداگانهٔ خودت (مثلاً `my-first-proje2`) push کنی:
> `cd webview-edition && git init && git add -A && git commit -m init && git push <remote> main`
> (فقط همین پوشه را بارگذاری کن؛ پوشه‌های پروژهٔ اصلی در آن نقشی ندارند.)

> معماری: **PHP خالص (بدون فریم‌ورک/بدون Node/بدون build)**، MySQL با PDO، CSS/JS خالص. همهٔ صفحه‌ها RTL و واکنش‌گرا هستند.

---

## تفاوت با مخزن اصلی

| | مخزن اصلی | این مخزن (نسخهٔ اپ) |
|---|---|---|
| صفحهٔ معرفی `/` | لندینگ DarsBox | **ندارد** — مهمان → `/login`، کاربر واردشده → `/dashboard` |
| فایل‌های لندینگ | `views/landing`, `layouts/landing.php`, `landing.css/js`, `LandingController` | حذف‌شده |
| `tests/`, `docs/`, `legacy/`, `api/`, `tools/` | هست | نیست (فقط فایل‌های زمان اجرا) |
| حالت اپ | — | `Request::isApp()` + `assets/js/webview.js` (پایین را ببین) |

بقیهٔ کد (مسیرها، مدل‌ها، دسترسی‌ها، پایگاه داده) با مخزن اصلی یکسان است.

---

## 📁 ساختار

```
index.php  install.php  test.php   Front Controller، نصب‌کننده، تست سلامت (کلیددار)
.htaccess                           آدرس‌های تمیز + بستن مسیرهای داخلی (LiteSpeed-friendly)
app/        Core/ Models/ Services/ Controllers/ Helpers/ + routes.php
views/      layouts/ (app، bare/auth) components/ + صفحه‌های پنل (auth, dashboard, rooms, calendar, …)
assets/     css/ js/ img/ (آیکون‌های PWA)
config/     app.php  security.php  database.sample.php  (database.php را خودت می‌سازی؛ در git نیست)
database/   schema.sql (مرجع؛ نصب‌کننده خودش جداول را می‌سازد)
storage/    logs/     uploads/avatars/
sw.js       Service Worker (کش آفلاین سبک)
```

مسیرهای اصلی: `/` (ورود/داشبورد) · `/login` · `/register` · `/dashboard` · `/rooms` (مطالعه) · `/desk` · `/calendar` · `/settings` · `/profile` · `/notifications` · `/support` · `/admin` · `/install` · `/test?key=…`

---

## 🚀 نصب روی هاست (InfinityFree یا هر هاست MySQL)

1. همهٔ فایل‌ها را در `htdocs/` بارگذاری کن (ساختار پوشه‌ها حفظ شود).
2. `config/database.sample.php` را به `config/database.php` کپی کن و مقادیر را پر کن:
   ```php
   return ['DB_HOST' => 'sql213.infinityfree.com', 'DB_PORT' => 3306, 'DB_NAME' => 'if0_43582146_amirreza',
           'DB_USER' => 'if0_43582146', 'DB_PASS' => '…', 'DB_PREFIX' => 'sn_', 'TEST_KEY' => 'یک‌رشتهٔ تصادفی بلند', 'DEBUG' => false];
   ```
   (نصب‌کننده می‌تواند این فایل را خودش بنویسد اگر پوشهٔ `config/` قابل نوشتن باشد.)
3. آدرس `https://domain/install` را باز کن → «ساخت/به‌روزرسانی جداول» → گزارش را ببین (غیرمخرب؛ قابل تکرار).
4. اولین کاربر ثبت‌نام‌شده را مدیر کن: در phpMyAdmin `UPDATE sn_users SET role='admin' WHERE username='…';`
5. سلامت: `https://domain/test?key=<TEST_KEY>` (یا `&format=json`).
6. مجوز پوشه‌ها: `uploads/`، `uploads/avatars/`، `storage/logs/`، `config/` قابل نوشتن (۷۵۵/۷۷۵؛ **نه ۶۰۰/۰۰۰**).
7. اگر سایت در زیرپوشه است (مثلاً `/study/`)، در `.htaccess` خط `RewriteBase /study/` را فعال کن.

---

## 📱 اتصال به اپ (WebView)

### ۱) آدرس شروع
اپ این آدرس را باز می‌کند: `https://domain/?app=1`
- `?app=1` یک کوکی `darsbox_app` می‌سازد؛ بعد از آن همهٔ بارگذاری‌ها (حتی بدون پارامتر) در «حالت اپ» می‌مانند. `?app=0` آن را پاک می‌کند.
- راه بهتر (بدون وابستگی به کوکی): در اپ، User-Agent را سفارشی کن؛ سرور هر درخواستی را که UA آن `; wv)` (نشانهٔ پیش‌فرض WebView اندروید) یا عبارت `DarsBoxApp` دارد در حالت اپ می‌شناسد.

### ۲) حالت اپ چه می‌کند
- دکمهٔ «دانلود اپلیکیشن» (سایدبار/نوار بالا/تنظیمات) پنهان می‌شود و در تنظیمات ← اپلیکیشن فقط نسخه نمایش داده می‌شود.
- **دکمهٔ Back:** اگر پنجرهٔ تأیید («مطمئنی؟») باز باشد، Back فقط همان را می‌بندد؛ در بقیهٔ حالت‌ها Back/Forward بین صفحه‌ها و تب‌ها بدون رفرش کار می‌کند (ناوبری SPA با `pushState`).
- هیچ تغییری در دسترسی‌ها یا منطق نیست؛ فقط ظاهر.

### ۳) نمونهٔ اندروید (Kotlin؛ بدون کتابخانهٔ اضافی)
```kotlin
class MainActivity : AppCompatActivity() {
    private lateinit var web: WebView
    private val SITE = "https://domain"          // دامنهٔ خودت
    private var uploader: ValueCallback<Array<Uri>>? = null

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        web = WebView(this); setContentView(web)
        with(web.settings) {
            javaScriptEnabled = true; domStorageEnabled = true; databaseEnabled = true
            userAgentString = "$userAgentString DarsBoxApp/1.0"     // حالت اپ در سمت سرور
            allowFileAccess = false
        }
        CookieManager.getInstance().setAcceptCookie(true); CookieManager.getInstance().setAcceptThirdPartyCookies(web, true)
        web.webViewClient = object : WebViewClient() {
            override fun shouldOverrideUrlLoading(v: WebView, req: WebResourceRequest): Boolean {
                val host = req.url.host ?: ""
                if (host.endsWith(Uri.parse(SITE).host ?: "")) return false      // صفحه‌های خودِ سایت → داخل اپ
                try { startActivity(Intent(Intent.ACTION_VIEW, req.url)) } catch (_: Exception) { }   // لینک خارجی → مرورگر
                return true
            }
        }
        web.webChromeClient = object : WebChromeClient() {                      // آپلود عکس پروفایل
            override fun onShowFileChooser(v: WebView, cb: ValueCallback<Array<Uri>>, p: FileChooserParams): Boolean {
                uploader?.onReceiveValue(null); uploader = cb
                return try { startActivityForResult(p.createIntent(), 1); true } catch (_: Exception) { false }
            }
        }
        if (savedInstanceState == null) web.loadUrl("$SITE/?app=1") else web.restoreState(savedInstanceState)
    }
    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        super.onActivityResult(requestCode, resultCode, data)
        if (requestCode == 1) { uploader?.onReceiveValue(WebChromeClient.FileChooserParams.parseResult(resultCode, data)); uploader = null }
    }
    @Deprecated("Deprecated in Java")
    override fun onBackPressed() { if (web.canGoBack()) web.goBack() else super.onBackPressed() }   // Back = تاریخچهٔ اپ
    override fun onSaveInstanceState(out: Bundle) { super.onSaveInstanceState(out); web.saveState(out) }
}
```
در `AndroidManifest.xml`: `<uses-permission android:name="android.permission.INTERNET" />` و `android:usesCleartextTraffic="false"` (فقط HTTPS).

---

## 🔐 امنیت

- همهٔ کوئری‌ها PDO Prepared؛ خروجی‌ها با `e()` escape؛ توکن CSRF در همهٔ POSTها؛ اعتبارسنجی سمت سرور؛ محدودسازی نرخ؛ ACL (مدیر اتاق، مدیر سایت).
- آپلود: پسوند + MIME واقعی + حجم + ابعاد؛ پوشهٔ آپلود بدون اجرای PHP.
- هدرها: CSP (`script-src 'self'` — بدون اسکریپت درون‌خطی)، `X-Frame-Options`، `nosniff`، `Referrer-Policy`.
- `config/database.php` هرگز در git نیست؛ `test.php` فقط با `TEST_KEY`؛ `DEBUG=false` روی هاست.

---

## 📄 مجوز
پروژهٔ شخصی؛ استفادهٔ آزاد.
