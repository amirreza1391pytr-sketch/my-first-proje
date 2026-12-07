<?php
declare(strict_types=1);
/**
 * DarsBox — تنظیمات امنیتی (سقف‌های محدودسازی نرخ، نشست، آپلود)
 */
return [
    'session_name' => 'sn_sess',
    'session_lifetime' => 1209600,      // ۱۴ روز
    'login_max_per_user' => 10,         // در ۱۵ دقیقه
    'login_window' => 900,
    'login_max_per_ip' => 60,
    'register_max_per_ip' => 20,        // در ساعت
    'room_create_max_per_hour' => 30,
    'chat_max_per_10s' => 20,
    'assistant_max_per_min' => 20,
    'avatar_max_bytes' => 2097152,      // ۲ مگابایت
    'avatar_max_pixels' => 40000000,
    'article_image_max_bytes' => 3145728,   // ۳ مگابایت — تصویر شاخص/داخل متن مقالات (مرحلهٔ ۵)
    'password_min_len' => 8,
    'csrf_header' => 'X-CSRF-Token',
];
