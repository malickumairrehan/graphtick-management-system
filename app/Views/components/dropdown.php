<?php
$trigger = $trigger ?? '';
$items = $items ?? [];
$class = $class ?? '';
?>
<div class="dropdown <?= e($class) ?>">
    <button class="dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><?= $trigger ?></button>
    <div class="dropdown-menu dropdown-menu-right">
        <?php foreach ($items as $item): ?>
            <?php if (!empty($item['divider'])): ?><div class="dropdown-divider"></div><?php continue; endif; ?>
            <?php if (!empty($item['header'])): ?><span class="dropdown-header"><?= e($item['header']) ?></span><?php continue; endif; ?>
            <a class="dropdown-item" href="<?= e($item['href'] ?? '#') ?>">
                <?php if (!empty($item['icon'])): ?><i class="fas fa-<?= e($item['icon']) ?> mr-2"></i><?php endif; ?>
                <?= e($item['label'] ?? '') ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>
