<?php /** @var string $content @var string $title @var array $page_js @var string|null $body_class — چیدمان ساده (ورود/ثبت‌نام/نصب/خطا) بدون نوار کناری */
echo \App\Core\View::partial('components/head', ['title' => (string)($title ?? brand()), 'css' => ['css/variables.css', 'css/layout.css', 'css/components.css', 'css/motion.css', 'css/auth.css', 'css/responsive.css'], 'extra_head' => isset($extra_css) ? (string)$extra_css : '']); ?>
<body class="bare <?= e(trim((string)($body_class ?? '') . (\App\Core\View::appMode() ? ' webview' : ''))) ?>" data-page="<?= e(trim(\App\Core\View::activePath(), '/')) ?>">
<main id="main" class="bare-main"><div id="pageRoot"><?= $content ?></div></main>
<div id="toasts" class="toasts" aria-live="polite"></div>
<div id="modalRoot"></div>
<script type="application/json" id="sn-boot"><?= \App\Helpers\JsBridge::boot() ?></script>
<script src="<?= e(asset('js/api.js')) ?>" defer></script>
<script src="<?= e(asset('js/motion.js')) ?>" defer></script>
<script src="<?= e(asset('js/nav.js')) ?>" defer></script>
<script src="<?= e(asset('js/tabs.js')) ?>" defer></script>
<script src="<?= e(asset('js/pwa.js')) ?>" defer></script>
<?php foreach (($page_js ?? []) as $js): ?><script src="<?= e(asset($js)) ?>" defer></script><?php endforeach; ?>
<?= isset($extra_js) ? (string)$extra_js : '' ?>
</body>
</html>
