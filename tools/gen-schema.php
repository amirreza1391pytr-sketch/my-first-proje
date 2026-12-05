<?php
declare(strict_types=1);
/**
 * Study Nest — تولید database/schema.sql از منبع واحد (app/Services/Schema.php)
 *   php tools/gen-schema.php [prefix]   →  database/schema.sql
 * در هاست نیازی به اجرا نیست؛ نصب‌کننده (/install) همین تعریف را مستقیم اجرا می‌کند.
 */
require __DIR__ . '/../app/Loader.php';
$prefix = $argv[1] ?? 'sn_';
$out = "-- Study Nest v2 — ساختار پایگاه داده (تولیدشده از app/Services/Schema.php؛ پیشوند: $prefix)\n"
    . "-- این فایل فقط مرجع است؛ نصب‌کننده (/install) جداول را می‌سازد و هیچ جدول/داده‌ای را حذف نمی‌کند.\n"
    . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n" . App\Services\Schema::mysqlSchema($prefix) . "\nSET FOREIGN_KEY_CHECKS = 1;\n";
file_put_contents(__DIR__ . '/../database/schema.sql', $out);
echo 'written database/schema.sql (' . strlen($out) . " bytes)\n";
