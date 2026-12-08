<?php /** @var string $icon @var string $title @var string $text @var string|null $action_href @var string|null $action_label */ ?>
<div class="empty-state">
  <div class="empty-icon"><?= icon($icon ?? 'info') ?></div>
  <h3><?= e($title) ?></h3>
  <?php if (!empty($text)): ?><p><?= e($text) ?></p><?php endif; ?>
  <?php if (!empty($action_href)): ?><a class="btn btn-primary" href="<?= e($action_href) ?>"><?= e($action_label ?? '') ?></a><?php endif; ?>
</div>
