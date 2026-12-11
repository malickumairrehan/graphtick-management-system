<?php
$title = $title ?? 'Nothing here yet';
$message = $message ?? '';
$icon = $icon ?? 'inbox';
$action = $action ?? '';
?>
<div class="gt-empty">
    <div class="gt-empty-icon"><i class="fas fa-<?= e($icon) ?>"></i></div>
    <div class="gt-empty-title"><?= e($title) ?></div>
    <?php if ($message !== ''): ?><p><?= e($message) ?></p><?php endif; ?>
    <?= $action ?>
</div>
