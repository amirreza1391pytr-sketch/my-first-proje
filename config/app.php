<?php
declare(strict_types=1);
/**
 * Study Nest — تنظیمات عمومی برنامه (بدون هیچ مقدار حساس)
 */
return [
    'name' => 'Study Nest',
    'tagline' => 'لانهٔ مطالعه',
    'env' => 'production',
    'debug' => false,           // روی هاست واقعی همیشه false
    'timezone' => 'Asia/Tehran',
    'url' => '',               // اختیاری: آدرس کامل سایت (مثل https://studynest.xo.je)؛ خالی = خودکار
    'base_path' => '',         // خودکار از Request پر می‌شود (برای نصب در زیرپوشه)
    'version' => '2.0.0',
    'per_page' => 30,
    'max_rooms_per_user' => 12,
];
