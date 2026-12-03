<?php
/**
 * Study Nest — بارگذاریٔ پایه (تنظیمات + کتابخانه‌ها)
 * فقط از طریق index.php یا test.php (که SN_API را define می‌کنند) قابل اجراست.
 */

if (!defined('SN_API')) { http_response_code(403); exit('Forbidden'); }

define('SN_VERSION', '1.0.0');
define('SN_API_ROOT', dirname(__DIR__));

$snCfgFile = SN_API_ROOT . '/config.php';
if (!is_file($snCfgFile)) {
    // config.php ساخته نشده → API غیرفعال؛ کلاینت به‌صورت خودکار به حالت محلی (localStorage) برمی‌گردد
    if (!headers_sent()) { header('Content-Type: application/json; charset=utf-8'); http_response_code(503); }
    echo json_encode(['ok' => false, 'error' => 'api-not-configured'], JSON_UNESCAPED_UNICODE);
    exit;
}

$SN_CONFIG = $GLOBALS['SN_CONFIG'] = (array)require $snCfgFile;   // در هر دو شکل (سراسری/آرایهٔ GLOBALS) قابل دسترسی
foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $k) {
    if (!array_key_exists($k, $SN_CONFIG)) { http_response_code(500); exit('config.php incomplete: ' . $k); }
}
// فاصله‌های ابتدا/انتهای مقادیر (اشتباه رایج هنگام تایپ در config.php) → خطای اتصال؛ پس trim می‌شوند (رمز دست‌نخورده می‌ماند)
foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PORT', 'DB_PREFIX', 'TEST_KEY'] as $k) if (isset($SN_CONFIG[$k]) && is_string($SN_CONFIG[$k])) $SN_CONFIG[$k] = trim($SN_CONFIG[$k]);
$SN_CONFIG += ['DB_PORT' => 3306, 'DB_PREFIX' => 'sn_', 'TOKEN_DAYS' => 30, 'TEST_KEY' => '', 'DEBUG' => false];
$GLOBALS['SN_CONFIG'] = $SN_CONFIG;

error_reporting(E_ALL);
ini_set('display_errors', $SN_CONFIG['DEBUG'] ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');

require_once SN_API_ROOT . '/lib/db.php';
require_once SN_API_ROOT . '/lib/auth.php';
require_once SN_API_ROOT . '/lib/profanity.php';
require_once SN_API_ROOT . '/lib/actions.php';
