<?php /** @var string $content @var string $title @var array $page_js @var string|null $body_class */ ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light">
<title><?= e($title ?? 'Study Nest') ?></title>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/variables.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/layout.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/auth.css')) ?>">
<?= isset($extra_css) ? (string)$extra_css : '' ?>
</head>
<body class="bare <?= e($body_class ?? '') ?>">
<main class="bare-main"><?= $content ?></main>
<script type="application/json" id="sn-boot"><?= \App\Helpers\JsBridge::boot() ?></script>
<script src="<?= e(asset('js/api.js')) ?>" defer></script>
<?php foreach (($page_js ?? []) as $js): ?><script src="<?= e(asset($js)) ?>" defer></script><?php endforeach; ?>
<?= isset($extra_js) ? (string)$extra_js : '' ?>
</body>
</html>
