<?php
$id = $id ?? 'gt-slide';
$title = $title ?? '';
$body = $body ?? '';
$footer = $footer ?? '';
?>
<div class="gt-slide-over-backdrop" id="<?= e($id) ?>-backdrop"></div>
<aside class="gt-slide-over" id="<?= e($id) ?>" role="dialog" aria-modal="true" aria-label="<?= e($title) ?>">
    <div class="gt-slide-over-header">
        <div class="gt-modal-title"><?= e($title) ?></div>
        <button type="button" class="gt-icon-btn" data-gt-slide-close aria-label="Close"><i class="fas fa-times"></i></button>
    </div>
    <div class="gt-slide-over-body"><?= $body ?></div>
    <?php if ($footer !== ''): ?><div class="gt-slide-over-footer"><?= $footer ?></div><?php endif; ?>
</aside>
