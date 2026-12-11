<?php
$icon = $icon ?? 'ellipsis-h';
$label = $label ?? '';
$href = $href ?? null;
$class = $class ?? '';
$attrs = $attrs ?? '';
?>
<?php if ($href): ?>
<a href="<?= e($href) ?>" class="gt-icon-btn <?= e($class) ?>" title="<?= e($label) ?>" <?= $attrs ?>><i class="fas fa-<?= e($icon) ?>"></i></a>
<?php else: ?>
<button type="button" class="gt-icon-btn <?= e($class) ?>" title="<?= e($label) ?>" <?= $attrs ?>><i class="fas fa-<?= e($icon) ?>"></i></button>
<?php endif; ?>
