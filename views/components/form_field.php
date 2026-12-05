<?php /** @var string $name @var string $label @var string $type @var mixed $value @var string $placeholder @var bool $required @var string $hint @var array $errors @var array $options @var string $extra @var bool $checked */
$err = $errors[$name] ?? null; $id = 'f_' . $name; $type = $type ?? 'text'; $isCheck = $type === 'checkbox'; ?>
<div class="field <?= $err ? 'has-error' : '' ?> <?= $isCheck ? 'field-check' : '' ?>">
  <?php if (!$isCheck): ?><label for="<?= e($id) ?>"><?= e($label) ?><?= !empty($required) ? ' <span class="req">*</span>' : '' ?></label><?php endif; ?>
  <?php if ($type === 'select'): ?>
    <select id="<?= e($id) ?>" name="<?= e($name) ?>" <?= !empty($required) ? 'required' : '' ?> <?= $extra ?? '' ?>>
      <?php foreach (($options ?? []) as $val => $lab): $v = (string)$val; ?><option value="<?= e($v) ?>" <?= (string)$value === $v ? 'selected' : '' ?>><?= e($lab) ?></option><?php endforeach; ?>
    </select>
  <?php elseif ($type === 'textarea'): ?>
    <textarea id="<?= e($id) ?>" name="<?= e($name) ?>" placeholder="<?= e($placeholder ?? '') ?>" <?= !empty($required) ? 'required' : '' ?> <?= $extra ?? '' ?>><?= e((string)($value ?? '')) ?></textarea>
  <?php elseif ($type === 'checkbox'): ?>
    <label class="switch"><input id="<?= e($id) ?>" type="checkbox" name="<?= e($name) ?>" value="1" <?= !empty($checked) ? 'checked' : '' ?> <?= $extra ?? '' ?>><span class="switch-track"></span><span class="switch-label"><?= e($label) ?></span></label>
  <?php else: ?>
    <input id="<?= e($id) ?>" type="<?= e($type) ?>" name="<?= e($name) ?>" value="<?= e((string)($value ?? '')) ?>" placeholder="<?= e($placeholder ?? '') ?>" <?= !empty($required) ? 'required' : '' ?> <?= $extra ?? '' ?>>
  <?php endif; ?>
  <?php if (!empty($hint)): ?><small class="hint"><?= e($hint) ?></small><?php endif; ?>
  <?php if ($err): ?><small class="error"><?= e($err) ?></small><?php endif; ?>
</div>
