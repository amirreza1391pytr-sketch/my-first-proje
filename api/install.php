<?php
/**
 * Study Nest — نصب جداول از مرورگر (بدون نیاز به phpMyAdmin)
 *   api/install/?key=<TEST_KEY از config.php>     (شکل قدیمی: api/install.php?key=…)
 * schema.sql را اجرا می‌کند (فقط CREATE TABLE IF NOT EXISTS → هیچ داده‌ای حذف/تغییر نمی‌شود؛ قابل تکرار).
 */
define('SN_API', true);
require __DIR__ . '/lib/bootstrap.php';

$key = trim((string)($_GET['key'] ?? ''));
$want = (string)sn_config('TEST_KEY', '');
if ($want === '') { http_response_code(403); exit('TEST_KEY در api/config.php خالی است. یک مقدار دلخواه (مثل sn-8f3k2q) بگذار، ذخیره کن و دوباره همین آدرس را باز کن.'); }
if ($key === '' || !hash_equals($want, $key)) { http_response_code(403); exit('کلید اشتباه است. همین صفحه را با ?key=' . $want . ' باز کن (دقیقاً همان TEST_KEY که در api/config.php نوشته‌ای: بدون فاصله، با همین حروف بزرگ/کوچک).'); }

$ok = true; $done = []; $errors = []; $info = '';
try {
    $db = sn_db();
    $info = 'اتصال برقرار شد · سرور: ' . sn_val($db, 'SELECT VERSION()') . ' · دیتابیس: ' . sn_val($db, 'SELECT DATABASE()');
    $sql = file_get_contents(__DIR__ . '/schema.sql');
    if ($sql === false) throw new RuntimeException('schema.sql خوانده نشد');
    // کامنت‌ها حذف، سپس تفکیک بر اساس «;» در انتهای دستور
    $sql = preg_replace('/--[^\n]*/', '', $sql) ?? $sql;
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    foreach ($statements as $st) {
        if ($st === '') continue;
        try { $db->exec($st); $done[] = preg_match('/CREATE TABLE (?:IF NOT EXISTS )?(\w+)/i', $st, $m) ? $m[1] : substr($st, 0, 40); }
        catch (Throwable $e) { $ok = false; $errors[] = substr($st, 0, 60) . ' … → ' . $e->getMessage(); }
    }
} catch (Throwable $e) { $ok = false; $errors[] = $e->getMessage(); }

$pass = count($done); $total = $pass + count($errors);
header('Content-Type: text/html; charset=utf-8');
?><!doctype html>
<html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>Study Nest — نصب جداول</title>
<style>body{font-family:Tahoma,sans-serif;background:#0f172a;color:#e2e8f0;padding:24px;line-height:1.8}h1{font-size:20px}code{background:#1e293b;padding:2px 6px;border-radius:6px;direction:ltr;display:inline-block}.ok{color:#34d399}.bad{color:#f87171}.muted{color:#94a3b8}li{margin:2px 0}a{color:#67e8f9}</style></head>
<body>
<h1>📦 نصب جداول Study Nest</h1>
<p>نتیجه: <b class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? 'انجام شد ✅' : 'خطا ❌' ?></b> — <?= $pass ?> از <?= $total ?> دستور موفق</p>
<p class="muted"><?= htmlspecialchars($info, ENT_QUOTES, 'UTF-8') ?></p>
<?php if ($done): ?><h2>جدول‌هایی که ساخته/موجود بودند (<?= count($done) ?>)</h2><ul><?php foreach ($done as $t): ?><li><code><?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?></code></li><?php endforeach; ?></ul><?php endif; ?>
<?php if ($errors): ?><h2>خطاها</h2><ul class="bad"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul><?php endif; ?>
<p><a href="test/?key=<?= urlencode($key) ?>">→ اجرای تست کامل (test)</a></p>
</body></html>
