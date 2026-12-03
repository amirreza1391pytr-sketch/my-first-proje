<?php
/**
 * Study Nest — بررسی استقرار روی هاست (deploy check)
 * ---------------------------------------------------------------------------
 * وقتی «File Manager فایل را نشان می‌دهد ولی سایت ۴۰۴ می‌دهد» یا صفحه سیاه/ناقص است،
 * این فایل را کنار index.html در htdocs/ بگذار و در مرورگر باز کن:
 *
 *     https://<your-domain>/deploy-check.php
 *
 * خروجی متن ساده است (قابل کپی): مسیر ریشهٔ واقعی سرور، فهرست assets/ با نام دقیق، حجم،
 * دسترسی و زمان تغییر هر فایل، فایل‌های انتظارشده که کم‌اند، و اینکه chat.js واقعاً کدِ درست است
 * یا صفحهٔ HTMLِ ذخیره‌شده از مرورگر. هیچ اطلاعات حساسی (config، کوکی، دیتابیس) نمایش داده نمی‌شود.
 * بعد از استفاده می‌توانی پاکش کنی (سایت به آن وابسته نیست).
 *
 * اجرای محلی (برای تست):  php tools/deploy-check.php /path/to/site
 */
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');

$root = (PHP_SAPI === 'cli' && isset($argv[1])) ? rtrim((string)$argv[1], '/') : __DIR__;
$out = function (string $s = ''): void { echo $s, "\n"; };

/** مسیرهای هاست را کمی پوشیده می‌کنیم (/home/volXX_X/… → /home/…/…) */
$mask = function (string $p): string { return (string)preg_replace('#^/home/[^/]+/#', '/home/…/', $p); };

/** هشدار برای نام‌های «ظاهراً درست ولی نه دقیقاً درست»: فاصلهٔ آخر یا کاراکترهای نادیدنی/غیر ASCII */
$odd = function (string $name): string {
    $w = [];
    if ($name !== trim($name)) $w[] = 'leading/trailing SPACE';
    if (!preg_match('/^[A-Za-z0-9._-]+$/', $name)) $w[] = 'non-ASCII/odd chars → hex ' . bin2hex($name);
    return $w ? '   ⚠ ' . implode('; ', $w) : '';
};

/**
 * فهرست یک پوشه را با نام دقیق/حجم/دسترسی/زمان تغییر چاپ می‌کند و فایل‌های انتظارشدهٔ غایب را علامت می‌زند.
 * $compact = true: فقط فایل‌های انتظارشده یا مشکل‌دار (ناخوانا/نام عجیب) را خط‌به‌خط نشان می‌دهد و بقیه را می‌شمارد.
 */
$section = function (string $title, string $rel, array $expect, bool $compact = false) use ($root, $out, $odd): void {
    $dir = "$root/$rel";
    $out("== $title  ($rel)");
    if (!is_dir($dir)) { $out('  ✗ DIRECTORY MISSING'); $out(''); return; }
    $names = []; $other = 0; $otherBytes = 0;
    foreach (scandir($dir) ?: [] as $f) {
        if ($f === '.' || $f === '..') continue;
        $names[] = $f;
        $p = "$dir/$f";
        if (is_dir($p)) { $out('  [DIR ] ' . $f . '/' . $odd($f)); continue; }
        $size = (int)@filesize($p); $readable = @is_readable($p); $warn = $odd($f);
        $interesting = !$compact || in_array($f, $expect, true) || !$readable || $warn !== '';
        if (!$interesting) { $other++; $otherBytes += $size; continue; }
        $perm = substr(sprintf('%04o', (int)@fileperms($p) & 07777), -3);
        $out(sprintf('  [file] %-32s %7d B  %s  %-9s  %s%s',
            $f, $size, $perm, $readable ? 'readable' : 'UNREADABLE',
            gmdate('Y-m-d H:i', (int)@filemtime($p)) . 'Z', $warn));
    }
    if ($other) $out("  (+ $other other file(s), " . round($otherBytes / 1024) . ' KB total — not referenced by the site, fine)');
    $missing = array_diff($expect, $names);
    foreach ($missing as $m) $out("  ✗ expected but MISSING: $m");
    $out('  → ' . (count($expect) - count($missing)) . '/' . count($expect) . ' expected files present' . ($missing ? '  ✗' : '  ✓'));
    $out('');
};

$out('== Study Nest — deploy check ==');
$out('web root (DOCUMENT_ROOT): ' . $mask((string)(($_SERVER['DOCUMENT_ROOT'] ?? '') !== '' ? $_SERVER['DOCUMENT_ROOT'] : '(not set in CLI)')));
$out('this file is in:          ' . $mask($root));
$out('index.html next to me:    ' . (is_file("$root/index.html") ? 'yes ✓' : 'NO ✗  → put deploy-check.php in htdocs/ next to index.html'));
$out('');

$section('JS modules', 'assets/js', ['chat.js', 'app.js', 'desk.js', 'assistant.js', 'avatar.js', 'remote.js', 'planner.js', 'leaderboard.js', 'clock.js', 'quotes.js', 'store.js', 'utils.js']);
$section('CSS', 'assets/css', ['style.css']);
$section('Fonts (referenced by style.css)', 'assets/fonts', [
    'Mahoor-Regular.woff2', 'Mahoor-Medium.woff2', 'Mahoor-SemiBold.woff2', 'Mahoor-Bold.woff2', 'Mahoor-ExtraBold.woff2',
    'Mahoor-SemiBold-HC.woff2', 'Mahoor-Bold-HC.woff2', 'Mahoor-ExtraBold-HC.woff2', 'Mahoor-Regular-LC.woff2', 'Mahoor-Medium-LC.woff2',
], true);
$section('Images', 'assets/img', ['library.jpg']);

$out('== root / api files');
foreach (['.htaccess', 'index.html', 'api/.htaccess', 'api/index.php', 'api/lib/actions.php', 'api/install.php', 'api/test.php'] as $f) {
    $p = "$root/$f";
    $out(sprintf('  %-24s %s', $f, is_file($p) ? (int)@filesize($p) . ' B' : 'MISSING ✗'));
}
$out('');

$out('== chat.js content check');
$c = "$root/assets/js/chat.js";
if (!is_file($c)) {
    $out('  ✗ assets/js/chat.js is not a file here (see listing above: missing, or a directory, or a different name)');
} else {
    $body = (string)@file_get_contents($c);
    $head = substr($body, 0, 90);
    $looksHtml = stripos($head, '<html') !== false || stripos($head, '<!doctype') !== false || stripos($head, '<!DOCTYPE') !== false;
    $out('  first 90 bytes: ' . str_replace(["\r", "\n"], '\n', trim($head)));
    $out('  looks like:     ' . ($looksHtml ? 'an HTML PAGE (saved from the browser — NOT the raw file) ✗' : 'plain text/JS ✓'));
    $out('  defines Chat:   ' . (strpos($body, 'const Chat') !== false ? 'yes ✓' : 'NO — wrong or truncated file ✗'));
    $out('  size:           ' . strlen($body) . ' bytes (expected 12433)');
    $out('  readable by web server user: ' . (@is_readable($c) ? 'yes ✓' : 'NO ✗ (permissions)'));
}
$out('');
$out('== done. Paste this output (or a screenshot) back.');
