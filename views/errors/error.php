<?php /** @var int $code @var string $message @var string|null $debug */ $auth = \App\Core\Auth::check(); ?>
<section class="error-page">
  <div class="error-card">
    <div class="error-code"><?= e(fa($code)) ?></div>
    <h2><?= e($title) ?></h2>
    <p><?= e($message) ?></p>
    <?php if (!empty($debug)): ?><pre class="error-debug"><?= e($debug) ?></pre><?php endif; ?>
    <div class="error-actions">
      <a class="btn btn-primary" href="<?= e(url($auth ? '/dashboard' : '/login')) ?>"><?= $auth ? 'بازگشت به داشبورد' : 'ورود' ?></a>
      <?php if ($auth): ?><a class="btn btn-ghost" href="<?= e(url('/rooms')) ?>">سالن مطالعه</a><?php endif; ?>
    </div>
  </div>
</section>
