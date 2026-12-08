<?php
/**
 * سرِ مشترک همهٔ چیدمان‌ها (DarsBox): متاها، رنگ تم، manifest و آیکون‌های PWA، فونت و CSSها
 * @var string $title @var array $css @var string|null $extra_head
 */
use App\Core\Config; ?>
<!doctype html>
<html lang="fa" dir="rtl" class="no-js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light">
<title><?= e($title) ?></title>
<meta name="application-name" content="<?= e(brand()) ?>">
<meta name="theme-color" content="<?= e((string)Config::get('app.theme_color', '#6d28d9')) ?>">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="<?= e(brand('fa')) ?>">
<link rel="manifest" href="<?= e(url('/manifest.webmanifest')) ?>">
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= e(asset('img/icons/apple-touch-icon.png')) ?>">
<?php foreach (($css ?? []) as $c): ?><link rel="stylesheet" href="<?= e(asset($c)) ?>"><?php endforeach; ?>
<?= isset($extra_head) ? (string)$extra_head : '' ?>
</head>
