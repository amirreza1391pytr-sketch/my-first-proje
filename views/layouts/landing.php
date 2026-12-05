<?php
/**
 * چیدمان لندینگ DarsBox (مهمان): سربرگ، محتوا، پانوشت + متاهای SEO/Open Graph + PWA
 * @var string $content @var string $title @var array $page_js @var string $version
 */
use App\Core\Config;
$siteUrl = rtrim((string)Config::get('app.url', ''), '/');
$desc = (string)Config::get('app.description', '');
$ogImage = $siteUrl !== '' ? $siteUrl . url('/assets/img/icons/icon-512.png') : url('/assets/img/icons/icon-512.png');
$extra_head = '<meta name="description" content="' . e($desc) . '">'
    . '<meta property="og:type" content="website"><meta property="og:site_name" content="' . e(brand()) . '"><meta property="og:locale" content="fa_IR">'
    . '<meta property="og:title" content="' . e((string)($title ?? brand())) . '"><meta property="og:description" content="' . e($desc) . '">'
    . '<meta property="og:url" content="' . e($siteUrl !== '' ? $siteUrl . url('/') : url('/')) . '"><meta property="og:image" content="' . e($ogImage) . '">'
    . '<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="' . e((string)($title ?? brand())) . '"><meta name="twitter:description" content="' . e($desc) . '"><meta name="twitter:image" content="' . e($ogImage) . '">';
echo \App\Core\View::partial('components/head', ['title' => (string)($title ?? brand()), 'css' => ['css/variables.css', 'css/components.css', 'css/motion.css', 'css/landing.css'], 'extra_head' => $extra_head]); ?>
<body class="landing<?= isset($body_class) && $body_class ? ' ' . e((string)$body_class) : '' ?>">
<?php /* لودر ماتریسی (Matrix Loader): فقط تا اولین رندر کامل؛ motion.js/CSS آن را برمی‌دارند */ ?>
<div class="boot-loader" id="bootLoader" aria-hidden="true">
  <div class="mx-wrap"><?= brand_mark(44) ?><div class="mx" data-variant="scan" data-rounded="true" role="presentation"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div><span class="mx-label">در حال آماده‌سازی…</span></div>
</div>
<?= $content ?>
<div id="toasts" class="toasts" aria-live="polite"></div>
<div id="modalRoot"></div>
<script type="application/json" id="sn-boot"><?= \App\Helpers\JsBridge::boot() ?></script>
<script src="<?= e(asset('js/api.js')) ?>" defer></script>
<script src="<?= e(asset('js/motion.js')) ?>" defer></script>
<script src="<?= e(asset('js/pwa.js')) ?>" defer></script>
<?php foreach (($page_js ?? []) as $js): ?><script src="<?= e(asset($js)) ?>" defer></script><?php endforeach; ?>
</body>
</html>
