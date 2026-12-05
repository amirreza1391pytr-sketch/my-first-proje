<?php /** @var array $tabs [['id'=>..,'label'=>..,'href'=>..,'active'=>bool]] */ ?>
<nav class="tabs" role="tablist">
  <?php foreach ($tabs as $t): ?>
    <a class="tab <?= !empty($t['active']) ? 'is-active' : '' ?>" role="tab" aria-selected="<?= !empty($t['active']) ? 'true' : 'false' ?>" href="<?= e($t['href']) ?>"><?= e($t['label']) ?><?php if (isset($t['count'])): ?><span class="tab-count"><?= e(fa($t['count'])) ?></span><?php endif; ?></a>
  <?php endforeach; ?>
</nav>
