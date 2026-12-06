<?php /** @var string $type @var string $message */ $auth = \App\Core\Auth::check(); ?>
<section class="error-page">
  <div class="error-card">
    <div class="error-icon error-<?= e($type) ?>"><?= icon($type === 'error' ? 'alert' : ($type === 'success' ? 'check-circle' : 'info')) ?></div>
    <p><?= e($message) ?></p>
    <div class="error-actions"><a class="btn btn-primary" href="<?= e(url($auth ? '/dashboard' : '/login')) ?>">بازگشت</a><a class="btn btn-ghost" href="<?= e(url($auth ? '/dashboard' : '/login')) ?>"><?= $auth ? 'داشبورد' : 'ورود' ?></a></div>
  </div>
</section>
