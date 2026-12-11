<?php
$label = $label ?? '';
$variant = in_array($variant ?? 'secondary', ['primary', 'dark', 'secondary', 'ghost', 'danger'], true) ? $variant : 'secondary';
$type = $type ?? 'button';
$href = $href ?? null;
$icon = $icon ?? null;
$size = in_array($size ?? '', ['sm', 'lg'], true) ? $size : '';
$class = $class ?? '';
$attrs = $attrs ?? '';
$tag = $href ? 'a' : 'button';
?>
<<?= $tag ?> <?= $href ? 'href="' . e($href) . '"' : 'type="' . e($type) . '"' ?> class="gt-btn gt-btn-<?= $variant ?> <?= $size ? 'gt-btn-' . $size : '' ?> <?= e($class) ?>" <?= $attrs ?>>
<?php if ($icon): ?><i class="fas fa-<?= e($icon) ?>"></i><?php endif; ?><?= e($label) ?>
</<?= $tag ?>>
