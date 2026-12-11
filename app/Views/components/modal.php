<?php
$id = $id ?? 'gt-modal';
$title = $title ?? '';
$body = $body ?? '';
$footer = $footer ?? '';
$size = $size ?? '';
?>
<div class="gt-modal-backdrop" id="<?= e($id) ?>" role="dialog" aria-modal="true" aria-label="<?= e($title) ?>">
    <div class="gt-modal <?= $size === 'lg' ? 'gt-modal-lg' : '' ?>">
        <div class="gt-modal-header">
            <div class="gt-modal-title"><?= e($title) ?></div>
            <button type="button" class="gt-icon-btn" data-gt-modal-close aria-label="Close"><i class="fas fa-times"></i></button>
        </div>
        <div class="gt-modal-body"><?= $body ?></div>
        <?php if ($footer !== ''): ?><div class="gt-modal-footer"><?= $footer ?></div><?php endif; ?>
    </div>
</div>
