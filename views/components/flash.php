<?php $flashes = \App\Core\Session::pullFlash(); ?>
<?php if ($flashes !== []): ?>
  <div class="flash-list">
    <?php foreach ($flashes as $f): ?>
      <div class="flash flash-<?= e($f['type']) ?>" role="status"><?= icon($f['type'] === 'success' ? 'check-circle' : ($f['type'] === 'error' ? 'alert' : 'info')) ?><span><?= e($f['message']) ?></span><button type="button" class="icon-btn flash-close" aria-label="بستن"><?= icon('x') ?></button></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
