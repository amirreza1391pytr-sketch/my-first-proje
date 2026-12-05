<?php
declare(strict_types=1);
/**
 * Study Nest — نمونهٔ تنظیمات اتصال به MySQL
 * ---------------------------------------------------------------------
 * این فایل را به «database.php» کپی کن (یا بگذار نصب‌کنندهٔ /install خودش بسازد):
 *     cp config/database.sample.php config/database.php
 * مقادیر را از صفحهٔ «MySQL Databases» هاستت بردار. DB_HOST روی InfinityFree معمولاً localhost نیست.
 * این فایل در .gitignore است و با config/.htaccess هم از دسترسی مستقیم محافظت می‌شود.
 * اطلاعات ورود را هرگز در Git، چت یا فایل‌های عمومی ننویس.
 */
return [
    'DB_HOST'   => 'sqlXXX.infinityfree.com',
    'DB_PORT'   => 3306,
    'DB_NAME'   => 'if0_00000000_example',
    'DB_USER'   => 'if0_00000000',
    'DB_PASS'   => '',          // رمز MySQL — فقط این‌جا
    'DB_PREFIX' => 'sn_',      // پیشوند جداول
    'TEST_KEY'  => '',          // کلید test.php و اجرای مجدد نصب: یک رشتهٔ تصادفی بلند (≥۱۶)؛ هرگز به کسی نده
    'DEBUG'     => false,
];
