<?php
/**
 * Study Nest — تنظیمات اتصال به MySQL
 * ---------------------------------------------------------------------
 * ۱) این فایل را به «config.php» کپی کن:        cp config.sample.php config.php
 * ۲) مقادیر را از صفحهٔ «MySQL Databases» هاستت بردار (همان‌جا که دیتابیس if0_43582146_amirreza ساخته شده).
 *    • DB_HOST معمولاً «localhost» نیست؛ نام هاست MySQL هاستت است (مثل sqlXXX.infinityfree.com).
 * ۳) config.php در .gitignore است و با api/.htaccess هم از دسترسی مستقیم محافظت می‌شود.
 *    اطلاعات ورود را هرگز در Git، چت یا فایل‌های عمومی ننویس.
 */

return [
    'DB_HOST'    => 'sqlXXX.infinityfree.com',   // نام هاست MySQL
    'DB_PORT'    => 3306,
    'DB_NAME'    => 'if0_43582146_amirreza',     // نام دیتابیس
    'DB_USER'    => 'if0_43582146',              // کاربر MySQL
    'DB_PASS'    => '',                          // رمز MySQL — فقط این‌جا
    'DB_PREFIX'  => 'sn_',                       // پیشوند جداول (باید با schema.sql یکی باشد)
    'TOKEN_DAYS' => 30,                          // اعتبار توکن ورود (روز)
    'TEST_KEY'   => '',                          // ⚠️ الزامی برای api/install.php و api/test.php: یک رشتهٔ تصادفی بلند (≥۱۶ کاراکتر)؛ هرگز به کسی نده. و بعد: api/test.php?key=sn-8f3k2
    'DEBUG'      => false,                       // روی هاست واقعی false بماند (نمایش خطا به بازدیدکننده = نشت اطلاعات)
];
