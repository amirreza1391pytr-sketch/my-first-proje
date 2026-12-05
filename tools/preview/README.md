# پیش‌نمایش محلی (فقط توسعه)

این پوشه هیچ نقشی در هاست ندارد. برای دیدن ظاهر سایت روی این ماشین (که PHP/MySQL ندارد) از PHP-WASM + SQLite استفاده می‌شود:

```bash
cd /tmp/phpwasm            # جایی که @php-wasm/node نصب است (npm i @php-wasm/node)
cp /home/user/my-first-proje/tools/preview/server.mjs .
rm -rf /tmp/sn-preview     # دیتابیس/نشست نمونه از نو ساخته می‌شود
node server.mjs 8080       # http://localhost:8080
```

- همهٔ مسیرها به `bootstrap.php` می‌روند؛ آن فایل دیتابیس SQLite را با همان `Installer` می‌سازد، دادهٔ نمونه می‌ریزد و با کاربر `demo` (مدیر) خودکار وارد می‌شود. صفحات `/login` و `/register` بدون ورود نمایش داده می‌شوند.
- آپلود فایل (آواتار) در این حالت کار نمی‌کند (PHP-WASM بدنهٔ multipart را پشتیبانی نمی‌کند)؛ بقیهٔ فرم‌ها کار می‌کنند.
- هدرهای HTTP از طریق بلوک متنی `--SN-HEADERS--` به سرور Node برمی‌گردند (`Response::send()` فقط وقتی `app.preview` روشن است).
- CSP در پیش‌نمایش ارسال نمی‌شود؛ روی هاست فعال است.
