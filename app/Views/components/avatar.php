<?php
$name = $name ?? '';
$src = $src ?? null;
$size = max(20, (int) ($size ?? 34));
$words = preg_split('/\s+/', trim($name)) ?: [];
$initials = strtoupper(substr($words[0] ?? '', 0, 1) . substr($words[1] ?? '', 0, 1));
?>
<span class="gt-avatar" style="width:<?= $size ?>px;height:<?= $size ?>px;font-size:<?= (int) round($size * 0.4) ?>px">
<?php if ($src): ?><img src="<?= e($src) ?>" alt="<?= e($name) ?>"><?php else: ?><?= e($initials !== '' ? $initials : '?') ?><?php endif; ?>
</span>
