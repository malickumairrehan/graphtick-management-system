<?php
$action = $action ?? '';
$method = strtolower($method ?? 'post') === 'get' ? 'get' : 'post';
$label = $label ?? 'Confirm';
$message = $message ?? 'This action cannot be undone.';
$variant = in_array($variant ?? 'primary', ['primary', 'dark', 'secondary', 'ghost', 'danger'], true) ? $variant : 'primary';
$icon = $icon ?? null;
$fields = $fields ?? '';
?>
<form method="post" action="<?= e($action) ?>" data-confirm="<?= e($message) ?>" class="d-inline">
    <?= csrf_field() ?><?= $fields ?>
    <button type="submit" class="gt-btn gt-btn-<?= $variant ?>"><?php if ($icon): ?><i class="fas fa-<?= e($icon) ?>"></i><?php endif; ?><?= e($label) ?></button>
</form>
