<?php
declare(strict_types=1);
/**
 * DarsBox (درس باکس) — تنظیمات عمومی برنامه (بدون هیچ مقدار حساس)
 * نام و برند فقط همین‌جا تعریف می‌شود؛ قالب‌ها/کنترلرها با brand() آن را می‌خوانند.
 */
return [
    'name' => 'DarsBox',
    'name_fa' => 'درس باکس',
    'tagline' => 'پلتفرم مطالعهٔ هوشمند',
    'description' => 'برنامه‌ریزی کن، پیشرفتت رو دنبال کن، با دیگران رقابت کن و در یک فضای مطالعاتی هوشمند به اهدافت نزدیک‌تر شو.',
    'env' => 'production',
    'debug' => false,           // روی هاست واقعی همیشه false
    'timezone' => 'Asia/Tehran',
    'url' => '',               // اختیاری: آدرس کامل سایت (مثل https://studynest.xo.je)؛ خالی = خودکار
    'base_path' => '',         // خودکار از Request پر می‌شود (برای نصب در زیرپوشه)
    'version' => '3.0.0',
    'theme_color' => '#6d28d9',        // رنگ نوار وضعیت / عنوان PWA
    'background_color' => '#ffffff',   // رنگ صفحهٔ اسپلش هنگام باز شدن اپ
    'per_page' => 30,
    'max_rooms_per_user' => 12,
    // فایل‌های نصب اپلیکیشن روی همین هاست (نسبی از ریشهٔ سایت؛ فایل‌ها در مخزن نیستند و فقط لینک می‌شوند)
    'downloads' => ['android' => '/download/DarsBox-android.apk', 'windows' => '/download/Darsbox-window.exe'],
];
