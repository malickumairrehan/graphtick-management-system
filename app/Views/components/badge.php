<?php
$label = $label ?? '';
$color = in_array($color ?? 'neutral', ['neutral', 'blue', 'green', 'red', 'yellow', 'grey'], true) ? $color : 'neutral';
$dot = !empty($dot);
?>
<span class="gt-badge gt-badge-<?= e($color) ?>"><?php if ($dot): ?><span class="gt-dot"></span><?php endif; ?><?= e($label) ?></span>
