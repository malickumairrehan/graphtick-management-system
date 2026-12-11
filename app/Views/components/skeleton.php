<?php
$count = max(1, (int) ($count ?? 3));
$height = max(8, (int) ($height ?? 14));
$gap = max(0, (int) ($gap ?? 10));
?>
<div>
<?php for ($i = 0; $i < $count; $i++): ?>
    <div class="gt-skeleton" style="height:<?= $height ?>px;<?= $i < $count - 1 ? 'margin-bottom:' . $gap . 'px;' : '' ?>"></div>
<?php endfor; ?>
</div>
