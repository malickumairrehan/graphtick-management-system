<?php
$title = $title ?? '';
$body = $body ?? '';
$footer = $footer ?? '';
$icon = $icon ?? null;
$class = $class ?? '';
?>
<div class="gt-card <?= e($class) ?>">
<?php if ($title !== '' || $icon): ?>
    <div class="gt-card-header">
        <div class="d-flex align-items-center">
            <?php if ($icon): ?><i class="fas fa-<?= e($icon) ?> mr-2 text-muted"></i><?php endif; ?>
            <h3 class="gt-card-title"><?= e($title) ?></h3>
        </div>
    </div>
<?php endif; ?>
    <div class="gt-card-body"><?= $body ?></div>
<?php if ($footer !== ''): ?>
    <div class="gt-card-footer"><?= $footer ?></div>
<?php endif; ?>
</div>
