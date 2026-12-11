<?php
$message = $message ?? '';
$type = in_array($type ?? 'info', ['success', 'error', 'info'], true) ? $type : 'info';
$icon = $type === 'success' ? 'check-circle' : ($type === 'error' ? 'exclamation-circle' : 'info-circle');
?>
<div class="gt-toast gt-toast-<?= e($type) ?>" data-gt-toast role="status">
    <span class="gt-toast-icon"><i class="fas fa-<?= $icon ?>"></i></span>
    <span class="gt-toast-message"><?= e($message) ?></span>
    <button type="button" class="gt-toast-close" aria-label="Dismiss"><i class="fas fa-times"></i></button>
</div>
