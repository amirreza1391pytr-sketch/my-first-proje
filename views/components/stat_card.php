<?php /** @var string $label @var int $minutes @var string $icon @var bool $highlight */ $has = $minutes > 0; ?>
<div class="stat-card <?= !empty($highlight) ? 'is-highlight' : '' ?>">
  <div class="stat-icon"><?= icon($icon) ?></div>
  <div class="stat-body"><span class="stat-label"><?= e($label) ?></span>
    <?php if ($has): ?><strong class="stat-value"><?= e(minutes_fmt($minutes)) ?></strong>
    <?php else: ?><strong class="stat-value is-empty">بدون داده</strong><?php endif; ?>
  </div>
</div>
